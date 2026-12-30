<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Rate;
use App\Models\ShippingRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RateController extends Controller
{
    public function index(): View
    {
        return view('admin.rates.index', [
            'rates' => Rate::with('route')->orderBy('route_id')->orderByDesc('effective_from')->get(),
            'routes' => ShippingRoute::orderBy('freight_mode')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRate($request, true);
        $route = ShippingRoute::findOrFail($data['route_id']);
        $expectedBasis = $route->freight_mode === 'sea' ? 'cbm' : 'kg';

        if ($data['pricing_basis'] !== $expectedBasis) {
            throw ValidationException::withMessages([
                'pricing_basis' => "This route needs the {$expectedBasis} pricing basis.",
            ]);
        }

        $rate = Rate::create([
            'route_id' => $route->id,
            'pricing_basis' => $data['pricing_basis'],
            'unit_price' => $data['unit_price'],
            'minimum_charge' => $data['minimum_charge'],
            'volumetric_divisor' => $data['volumetric_divisor'],
            'effective_from' => $data['effective_from'],
            'effective_to' => $data['effective_to'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->deactivateOtherCurrentRates($rate);
        AuditLog::record('admin.rate_created', 'rate', $rate->id, [
            'route_id' => $rate->route_id,
            'unit_price' => $rate->unit_price,
            'minimum_charge' => $rate->minimum_charge,
        ]);

        return back()->with('success', 'Rate created. It applies to new quotes from its start date.');
    }

    public function update(Request $request, Rate $rate): RedirectResponse
    {
        $data = $this->validateRate($request, false);
        $rate->update([
            'unit_price' => $data['unit_price'],
            'minimum_charge' => $data['minimum_charge'],
            'volumetric_divisor' => $data['volumetric_divisor'],
            'effective_from' => $data['effective_from'],
            'effective_to' => $data['effective_to'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->deactivateOtherCurrentRates($rate);
        AuditLog::record('admin.rate_updated', 'rate', $rate->id, [
            'route_id' => $rate->route_id,
            'unit_price' => $rate->unit_price,
            'is_active' => $rate->is_active,
        ]);

        return back()->with('success', 'Rate updated. Old parcels keep the amount that was quoted when they were received.');
    }

    public function toggle(Rate $rate): RedirectResponse
    {
        $rate->update(['is_active' => ! $rate->is_active]);
        $this->deactivateOtherCurrentRates($rate);

        AuditLog::record('admin.rate_toggled', 'rate', $rate->id, ['is_active' => $rate->is_active]);

        return back()->with('success', $rate->is_active ? 'Rate switched on.' : 'Rate switched off.');
    }

    private function validateRate(Request $request, bool $withRoute): array
    {
        $rules = [
            'unit_price' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'minimum_charge' => ['required', 'numeric', 'min:0', 'max:100000'],
            'volumetric_divisor' => ['required', 'integer', 'min:1000', 'max:10000'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ];

        if ($withRoute) {
            $rules['route_id'] = ['required', 'integer', 'exists:routes,id'];
            $rules['pricing_basis'] = ['required', Rule::in(['kg', 'cbm'])];
        }

        return $request->validate($rules);
    }

    private function deactivateOtherCurrentRates(Rate $rate): void
    {
        if (! $rate->is_active || $rate->effective_from->toDateString() > now()->toDateString()) {
            return;
        }

        Rate::where('route_id', $rate->route_id)
            ->where('id', '!=', $rate->id)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', now()->toDateString())
            ->update(['is_active' => false]);
    }
}
