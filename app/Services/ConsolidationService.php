<?php

namespace App\Services;

use App\Models\Consolidation;
use App\Models\ConsolidationItem;
use App\Models\Parcel;
use App\Models\ShippingRoute;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsolidationService
{
    public function __construct(
        private QuoteService $quotes,
        private ParcelService $parcels,
        private AlertService $alerts,
    ) {
    }

    public function eligibleParcels(User $customer): Collection
    {
        return Parcel::eligibleForConsolidation($customer->id)
            ->with('route')
            ->orderBy('created_at')
            ->get();
    }

    public function preview(Collection $parcels, ShippingRoute $route): array
    {
        $separate = round((float) $parcels->sum(fn (Parcel $p) => (float) $p->quoted_amount), 2);
        $weight = round((float) $parcels->sum(fn (Parcel $p) => (float) $p->actual_weight_kg), 2);
        $volume = round((float) $parcels->sum(fn (Parcel $p) => (float) $p->volume_cbm), 6);

        $combined = $this->quotes->calculateAggregate($route, $weight, $volume);

        return [
            'separate_total' => $separate,
            'combined_total' => $combined['amount'],
            'estimated_saving' => round(max(0, $separate - $combined['amount']), 2),
            'weight_kg' => $weight,
            'volume_cbm' => $volume,
            'currency' => $combined['currency'],
            'calculation' => $combined,
        ];
    }

    public function request(User $customer, array $parcelIds): Consolidation
    {
        $parcelIds = array_values(array_unique(array_map('intval', $parcelIds)));

        if (count($parcelIds) < 2) {
            throw ValidationException::withMessages(['parcel_ids' => 'Choose at least two parcels to combine.']);
        }

        $parcels = Parcel::whereIn('id', $parcelIds)->lockForUpdate()->get();

        if ($parcels->count() !== count($parcelIds)) {
            throw ValidationException::withMessages(['parcel_ids' => 'One of the chosen parcels was not found.']);
        }

        foreach ($parcels as $parcel) {
            if ($parcel->customer_id !== $customer->id) {
                throw ValidationException::withMessages(['parcel_ids' => 'You can only combine your own parcels.']);
            }
            if ($parcel->parent_parcel_id !== null || $parcel->consolidation_id !== null || $parcel->is_consolidated) {
                throw ValidationException::withMessages(['parcel_ids' => "Parcel {$parcel->tracking_number} is already part of a consolidation."]);
            }
            if (! in_array($parcel->status, ['received', 'packed'], true)) {
                throw ValidationException::withMessages(['parcel_ids' => "Parcel {$parcel->tracking_number} must be held at the US warehouse to be combined."]);
            }
            if ($parcel->payment_status !== 'unpaid') {
                throw ValidationException::withMessages(['parcel_ids' => "Parcel {$parcel->tracking_number} is already paid or combined. Only unpaid warehouse parcels can be combined."]);
            }
        }

        $routeIds = $parcels->pluck('route_id')->unique()->values();
        if ($routeIds->count() > 1) {
            throw ValidationException::withMessages(['parcel_ids' => 'Choose parcels on the same route and freight type.']);
        }

        $route = ShippingRoute::findOrFail($routeIds->first());
        $preview = $this->preview($parcels, $route);

        return DB::transaction(function () use ($customer, $parcels, $route, $preview) {
            $consolidation = Consolidation::create([
                'customer_id' => $customer->id,
                'route_id' => $route->id,
                'status' => 'requested',
                'separate_total' => $preview['separate_total'],
                'combined_total' => $preview['combined_total'],
                'estimated_saving' => $preview['estimated_saving'],
                'currency' => config('hobort.currency'),
            ]);

            foreach ($parcels as $parcel) {
                ConsolidationItem::create([
                    'consolidation_id' => $consolidation->id,
                    'parcel_id' => $parcel->id,
                ]);
                $parcel->update(['consolidation_id' => $consolidation->id]);
            }

            return $consolidation->load('items.parcel', 'route');
        });
    }

    public function approve(Consolidation $consolidation, User $staff, ?string $note = null): Parcel
    {
        $consolidation = DB::transaction(function () use ($consolidation, $staff, $note) {
            $locked = Consolidation::whereKey($consolidation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'requested') {
                throw ValidationException::withMessages(['consolidation' => 'This consolidation was already reviewed.']);
            }

            $items = $locked->items()->with('parcel')->get();
            if ($items->count() < 2) {
                throw ValidationException::withMessages(['consolidation' => 'A consolidation needs at least two parcels.']);
            }

            $route = ShippingRoute::findOrFail($locked->route_id);
            $children = $items->pluck('parcel');
            $weight = round((float) $children->sum(fn (Parcel $p) => (float) $p->actual_weight_kg), 2);
            $volume = round((float) $children->sum(fn (Parcel $p) => (float) $p->volume_cbm), 6);
            $calc = $this->quotes->calculateAggregate($route, $weight, $volume);

            $master = Parcel::create([
                'tracking_number' => $this->parcels->generateTrackingNumber(),
                'customer_id' => $locked->customer_id,
                'route_id' => $route->id,
                'consolidation_id' => $locked->id,
                'description' => "Combined parcel of {$children->count()} parcels",
                'actual_weight_kg' => $weight,
                'length_cm' => null,
                'width_cm' => null,
                'height_cm' => null,
                'volume_cbm' => $volume,
                'pricing_basis' => $calc['rate']->pricing_basis,
                'chargeable_quantity' => $calc['chargeable_quantity'],
                'quoted_amount' => $locked->combined_total,
                'balance_due' => $locked->combined_total,
                'currency' => $locked->currency,
                'status' => 'packed',
                'payment_status' => 'unpaid',
                'is_consolidated' => true,
                'received_at' => now(),
            ]);

            $this->parcels->recordEvent(
                $master,
                'status',
                'received',
                'Parcels arrived at the US warehouse and were held for combining.',
                Parcel::EVENT_LOCATIONS['received'],
                $staff,
                now()->subSecond(),
            );
            $this->parcels->recordEvent(
                $master,
                'status',
                'packed',
                "{$children->count()} parcels packed into one combined parcel.",
                Parcel::EVENT_LOCATIONS['packed'],
                $staff,
            );

            foreach ($children as $child) {
                $wasPacked = $child->status === 'packed';
                $child->update([
                    'parent_parcel_id' => $master->id,
                    'status' => 'packed',
                    'payment_status' => 'consolidated',
                    'balance_due' => 0,
                ]);

                $this->parcels->recordEvent(
                    $child,
                    $wasPacked ? 'note' : 'status',
                    $wasPacked ? null : 'packed',
                    "Packed into combined parcel {$master->tracking_number}. Follow that tracking number for delivery updates.",
                    Parcel::EVENT_LOCATIONS['packed'],
                    $staff,
                );
            }

            $locked->update([
                'status' => 'packed',
                'master_parcel_id' => $master->id,
                'reviewed_by' => $staff->id,
                'reviewed_at' => now(),
                'staff_note' => $note,
            ]);

            return $master;
        });

        $master = $consolidation;
        $master->load('customer');
        $this->alerts->statusChanged($master, 'packed', 'Your parcels are now one combined parcel.');

        return $master->fresh(['route', 'customer', 'events', 'children', 'consolidation']);
    }

    public function cancel(Consolidation $consolidation, User $staff, ?string $note = null): Consolidation
    {
        return DB::transaction(function () use ($consolidation, $staff, $note) {
            $locked = Consolidation::whereKey($consolidation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'requested') {
                throw ValidationException::withMessages(['consolidation' => 'Only a waiting request can be cancelled.']);
            }

            foreach ($locked->items as $item) {
                Parcel::whereKey($item->parcel_id)
                    ->whereNull('parent_parcel_id')
                    ->update(['consolidation_id' => null]);
            }
            $locked->items()->delete();

            $locked->update([
                'status' => 'cancelled',
                'reviewed_by' => $staff->id,
                'reviewed_at' => now(),
                'staff_note' => $note,
            ]);

            return $locked->fresh(['customer', 'route']);
        });
    }
}
