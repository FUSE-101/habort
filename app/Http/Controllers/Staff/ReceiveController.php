<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PreAlert;
use App\Models\ShippingRoute;
use App\Models\User;
use App\Services\ParcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReceiveController extends Controller
{
    public function __construct(private ParcelService $parcels)
    {
    }

    public function create(Request $request): View
    {
        return view('staff.receive', [
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'routes' => ShippingRoute::active()->orderBy('freight_mode')->orderBy('name')->get(),
            'preAlerts' => PreAlert::with('customer')
                ->where('status', 'expected')
                ->orderBy('expected_arrival_date')
                ->get(),
            'selectedPreAlert' => $request->integer('pre_alert_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_CUSTOMER)->where('is_active', true)),
            ],
            'route_id' => ['required', 'integer', Rule::exists('routes', 'id')->where('is_active', true)],
            'pre_alert_id' => ['nullable', 'integer', 'exists:pre_alerts,id'],
            'description' => ['required', 'string', 'max:500'],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:2000'],
            'length_cm' => ['required', 'numeric', 'min:1', 'max:300'],
            'width_cm' => ['required', 'numeric', 'min:1', 'max:300'],
            'height_cm' => ['required', 'numeric', 'min:1', 'max:300'],
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ], [
            'customer_id.exists' => 'Choose an active customer.',
            'photo.max' => 'The arrival photo must be 5 MB or smaller.',
        ]);

        if (! empty($data['pre_alert_id'])) {
            $preAlert = PreAlert::find($data['pre_alert_id']);
            if (! $preAlert || $preAlert->customer_id !== (int) $data['customer_id'] || $preAlert->status !== 'expected') {
                throw ValidationException::withMessages([
                    'pre_alert_id' => 'That pre-alert does not belong to the chosen customer, or it is already matched or cancelled.',
                ]);
            }
        }

        $parcel = $this->parcels->receive($request->user(), $data, $request->file('photo'));

        AuditLog::record('parcel.received', 'parcel', $parcel->id, [
            'tracking' => $parcel->tracking_number,
            'customer_id' => $parcel->customer_id,
            'pre_alert_matched' => ! empty($data['pre_alert_id']),
        ]);

        return redirect()->route('staff.parcels.show', $parcel)
            ->with('success', "Parcel {$parcel->tracking_number} received. Tracking number, QR code and arrival photo are ready. Customer alerts were recorded for their chosen channels.");
    }
}
