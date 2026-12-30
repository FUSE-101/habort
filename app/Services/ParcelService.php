<?php

namespace App\Services;

use App\Models\Parcel;
use App\Models\PreAlert;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParcelService
{
    public function __construct(
        private QuoteService $quotes,
        private PhotoService $photos,
        private AlertService $alerts,
    ) {
    }

    public function generateTrackingNumber(): string
    {
        do {
            $number = 'HB-'.random_int(100000, 999999);
        } while (Parcel::where('tracking_number', $number)->exists());

        return $number;
    }

    public function receive(User $staff, array $data, UploadedFile $photo): Parcel
    {
        $route = \App\Models\ShippingRoute::findOrFail($data['route_id']);
        $calc = $this->quotes->calculate(
            $route,
            (float) $data['weight_kg'],
            (float) $data['length_cm'],
            (float) $data['width_cm'],
            (float) $data['height_cm'],
            1,
        );

        $parcel = DB::transaction(function () use ($staff, $data, $route, $calc, $photo) {
            $parcel = Parcel::create([
                'tracking_number' => $this->generateTrackingNumber(),
                'customer_id' => $data['customer_id'],
                'route_id' => $route->id,
                'pre_alert_id' => $data['pre_alert_id'] ?? null,
                'description' => $data['description'],
                'actual_weight_kg' => $data['weight_kg'],
                'length_cm' => $data['length_cm'],
                'width_cm' => $data['width_cm'],
                'height_cm' => $data['height_cm'],
                'volume_cbm' => $calc['volume_cbm'],
                'pricing_basis' => $calc['rate']->pricing_basis,
                'chargeable_quantity' => $calc['chargeable_quantity'],
                'quoted_amount' => $calc['amount'],
                'balance_due' => $calc['amount'],
                'currency' => $calc['currency'],
                'status' => 'received',
                'payment_status' => 'unpaid',
                'received_at' => now(),
            ]);

            $this->recordEvent(
                $parcel,
                'status',
                'received',
                'Parcel received at the US warehouse and weighed.',
                Parcel::EVENT_LOCATIONS['received'],
                $staff,
            );

            $this->photos->storeParcelPhoto($photo, $parcel, $staff, 'arrival');

            if (! empty($data['pre_alert_id'])) {
                $preAlert = PreAlert::where('id', $data['pre_alert_id'])
                    ->where('customer_id', $parcel->customer_id)
                    ->where('status', 'expected')
                    ->first();
                if ($preAlert) {
                    $preAlert->update(['status' => 'matched', 'parcel_id' => $parcel->id]);
                }
            }

            return $parcel;
        });

        $parcel->load('customer');
        $this->alerts->statusChanged($parcel, 'received');

        return $parcel->fresh(['route', 'customer', 'events', 'photos']);
    }

    public function advanceStatus(Parcel $parcel, User $staff, ?string $note = null, ?string $location = null): Parcel
    {
        $parcel->refresh();
        $next = $parcel->nextStatus();

        if ($next === null) {
            throw ValidationException::withMessages(['status' => 'This parcel is already delivered.']);
        }

        if ($next === 'delivered') {
            throw ValidationException::withMessages([
                'status' => 'Use proof of delivery to mark this parcel as delivered. A signature or one-time code is required.',
            ]);
        }

        $parcel = DB::transaction(function () use ($parcel, $staff, $note, $location, $next) {
            $locked = Parcel::whereKey($parcel->id)->lockForUpdate()->firstOrFail();
            $locked->update(['status' => $next]);

            $this->recordEvent(
                $locked,
                'status',
                $next,
                $note ?: 'Status updated to '.Parcel::statusLabel($next).'.',
                $location ?: Parcel::EVENT_LOCATIONS[$next],
                $staff,
            );

            return $locked;
        });

        $parcel->load('customer');
        $this->alerts->statusChanged($parcel, $next, $note);

        return $parcel->fresh(['route', 'customer', 'events', 'photos', 'proof']);
    }

    public function setDelay(Parcel $parcel, User $staff, bool $delayed, ?string $reason = null): Parcel
    {
        $parcel->refresh();

        if ($parcel->status === 'delivered') {
            throw ValidationException::withMessages(['delay' => 'You cannot set a delay on a delivered parcel.']);
        }

        if ($delayed && blank($reason)) {
            throw ValidationException::withMessages(['delay_reason' => 'Say why the parcel is delayed.']);
        }

        $parcel = DB::transaction(function () use ($parcel, $staff, $delayed, $reason) {
            $locked = Parcel::whereKey($parcel->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'is_delayed' => $delayed,
                'delay_reason' => $delayed ? $reason : null,
            ]);

            $text = $delayed ? "Delayed: {$reason}" : 'Delay cleared. The parcel is moving again.';
            $this->recordEvent($locked, 'delay', null, $text, null, $staff);

            return $locked;
        });

        $parcel->load('customer');
        if ($delayed) {
            $this->alerts->delayReported($parcel, $reason);
        } else {
            $this->alerts->statusChanged($parcel, $parcel->status, 'The earlier delay is cleared.');
        }

        return $parcel->fresh(['route', 'customer', 'events', 'photos', 'proof']);
    }

    public function sendUnpaidReminder(Parcel $parcel): void
    {
        if ((float) $parcel->balance_due <= 0) {
            throw ValidationException::withMessages(['reminder' => 'This parcel has no unpaid balance.']);
        }

        $this->alerts->unpaidReminder($parcel);
    }

    public function sendPickupReminder(Parcel $parcel): void
    {
        if ($parcel->status === 'delivered') {
            throw ValidationException::withMessages(['reminder' => 'This parcel is already delivered.']);
        }

        $this->alerts->pickupReminder($parcel);
    }

    public function recordEvent(
        Parcel $parcel,
        string $type,
        ?string $status,
        ?string $note,
        ?string $location,
        ?User $actor = null,
        ?\DateTimeInterface $occurredAt = null,
        bool $isPublic = true,
    ): TrackingEvent {
        return TrackingEvent::create([
            'parcel_id' => $parcel->id,
            'event_type' => $type,
            'status' => $status,
            'note' => $note,
            'location' => $location,
            'is_public' => $isPublic,
            'created_by' => $actor?->id,
            'occurred_at' => $occurredAt ?: now(),
        ]);
    }
}
