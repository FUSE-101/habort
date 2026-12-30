<?php

namespace App\Services;

use App\Models\Quote;
use App\Models\Rate;
use App\Models\ShippingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuoteService
{
    public function rateFor(ShippingRoute $route, ?string $date = null): ?Rate
    {
        return Rate::where('route_id', $route->id)->effective($date)->first();
    }

    /**
     * Calculate a quote for one parcel size and weight, multiplied by quantity.
     */
    public function calculate(
        ShippingRoute $route,
        float $weightKg,
        float $lengthCm,
        float $widthCm,
        float $heightCm,
        int $quantity = 1,
        ?Rate $rate = null,
    ): array {
        $rate ??= $this->rateFor($route);

        if (! $rate) {
            throw ValidationException::withMessages([
                'route_id' => 'This route has no active rate yet. Please choose another route or contact us.',
            ]);
        }

        $volumePerItem = ($lengthCm * $widthCm * $heightCm) / 1_000_000;
        $result = $this->charge(
            $rate,
            $weightKg,
            $lengthCm * $widthCm * $heightCm,
            $volumePerItem,
            $quantity,
        );

        return array_merge($result, [
            'rate' => $rate,
            'route' => $route,
            'currency' => config('hobort.currency'),
        ]);
    }

    /**
     * Calculate a quote for a combined load using total weight and total volume.
     */
    public function calculateAggregate(ShippingRoute $route, float $totalWeightKg, float $totalVolumeCbm, ?Rate $rate = null): array
    {
        $rate ??= $this->rateFor($route);

        if (! $rate) {
            throw ValidationException::withMessages([
                'route_id' => 'This route has no active rate yet.',
            ]);
        }

        if ($rate->pricing_basis === 'cbm') {
            $chargeable = max($totalVolumeCbm, $totalWeightKg / 1000);
            $chargeLabel = 'Chargeable volume (CBM)';
        } else {
            $volumetricKg = ($totalVolumeCbm * 1_000_000) / max(1, $rate->volumetric_divisor);
            $chargeable = max($totalWeightKg, $volumetricKg);
            $chargeLabel = 'Chargeable weight (kg)';
        }

        $chargeable = round($chargeable, 3);
        $subtotal = round($chargeable * (float) $rate->unit_price, 2);
        $amount = round(max((float) $rate->minimum_charge, $subtotal), 2);

        return [
            'rate' => $rate,
            'route' => $route,
            'weight_kg' => round($totalWeightKg, 2),
            'volume_cbm' => round($totalVolumeCbm, 6),
            'chargeable_quantity' => $chargeable,
            'charge_label' => $chargeLabel,
            'unit_price' => (float) $rate->unit_price,
            'minimum_charge' => (float) $rate->minimum_charge,
            'minimum_applied' => $subtotal < (float) $rate->minimum_charge,
            'amount' => $amount,
            'currency' => config('hobort.currency'),
        ];
    }

    public function createQuote(
        ShippingRoute $route,
        array $input,
        ?int $userId = null,
        ?Rate $rate = null,
    ): array {
        $calc = $this->calculate(
            $route,
            (float) $input['weight_kg'],
            (float) $input['length_cm'],
            (float) $input['width_cm'],
            (float) $input['height_cm'],
            (int) ($input['quantity'] ?? 1),
            $rate,
        );

        $quote = Quote::create([
            'reference' => 'Q-'.strtoupper(Str::random(8)),
            'user_id' => $userId,
            'route_id' => $route->id,
            'rate_id' => $calc['rate']->id,
            'weight_kg' => $input['weight_kg'],
            'length_cm' => $input['length_cm'],
            'width_cm' => $input['width_cm'],
            'height_cm' => $input['height_cm'],
            'quantity' => (int) ($input['quantity'] ?? 1),
            'pricing_basis' => $calc['rate']->pricing_basis,
            'chargeable_quantity' => $calc['chargeable_quantity'],
            'unit_price' => $calc['unit_price'],
            'minimum_charge' => $calc['minimum_charge'],
            'amount' => $calc['amount'],
            'currency' => $calc['currency'],
            'expires_at' => now()->addDays(7),
        ]);

        return ['quote' => $quote, 'calc' => $calc];
    }

    private function charge(Rate $rate, float $weightKg, float $volumeCm3, float $volumePerItemCbm, int $quantity): array
    {
        $divisor = max(1, $rate->volumetric_divisor);

        if ($rate->pricing_basis === 'cbm') {
            // Sea freight: compare the real volume with a weight-based volume (1 CBM = 1000 kg).
            $chargeablePerItem = max($volumePerItemCbm, $weightKg / 1000);
            $chargeLabel = 'Chargeable volume (CBM)';
            $volumetricChargeable = $weightKg / 1000;
        } else {
            // Air freight: compare real weight with volumetric weight.
            $chargeablePerItem = max($weightKg, $volumeCm3 / $divisor);
            $chargeLabel = 'Chargeable weight (kg)';
            $volumetricChargeable = $volumeCm3 / $divisor;
        }

        $chargeablePerItem = round($chargeablePerItem, 3);
        $chargeableTotal = round($chargeablePerItem * $quantity, 3);
        $subtotal = round($chargeableTotal * (float) $rate->unit_price, 2);
        $amount = round(max((float) $rate->minimum_charge, $subtotal), 2);

        return [
            'weight_kg' => round($weightKg, 2),
            'volume_cbm_per_item' => round($volumePerItemCbm, 6),
            'volume_cbm' => round($volumePerItemCbm * $quantity, 6),
            'volumetric_chargeable_per_item' => round($volumetricChargeable, 3),
            'chargeable_per_item' => $chargeablePerItem,
            'quantity' => $quantity,
            'chargeable_quantity' => $chargeableTotal,
            'charge_label' => $chargeLabel,
            'unit_price' => (float) $rate->unit_price,
            'minimum_charge' => (float) $rate->minimum_charge,
            'minimum_applied' => $subtotal < (float) $rate->minimum_charge,
            'subtotal' => $subtotal,
            'amount' => $amount,
            'pricing_basis' => $rate->pricing_basis,
        ];
    }
}
