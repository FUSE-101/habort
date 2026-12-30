<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\PreAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PreAlertController extends Controller
{
    public function index(Request $request): View
    {
        $preAlerts = $request->user()->preAlerts()
            ->with('parcel')
            ->latest()
            ->paginate(10);

        return view('customer.prealerts.index', ['preAlerts' => $preAlerts]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop' => ['required', 'string', 'max:120'],
            'order_ref' => ['required', 'string', 'max:80'],
            'item_description' => ['required', 'string', 'max:500'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'carrier_tracking' => ['nullable', 'string', 'max:100'],
            'expected_arrival_date' => [
                'required', 'date', 'after_or_equal:today',
                'before_or_equal:'.now()->addDays(90)->toDateString(),
            ],
        ], [
            'expected_arrival_date.before_or_equal' => 'The expected arrival date must be within the next 90 days.',
        ]);

        $request->user()->preAlerts()->create([
            'shop' => trim($data['shop']),
            'order_ref' => trim($data['order_ref']),
            'item_description' => trim($data['item_description']),
            'quantity' => $data['quantity'],
            'carrier_tracking' => filled($data['carrier_tracking'] ?? null) ? trim($data['carrier_tracking']) : null,
            'expected_arrival_date' => $data['expected_arrival_date'],
            'status' => 'expected',
        ]);

        return redirect()->route('customer.prealerts.index')
            ->with('success', 'Pre-alert saved. Staff will match it when your parcel reaches the US warehouse.');
    }

    public function cancel(Request $request, PreAlert $preAlert): RedirectResponse
    {
        abort_unless($preAlert->customer_id === $request->user()->id, 403, 'You can only change your own pre-alerts.');

        if ($preAlert->status !== 'expected') {
            return back()->with('error', 'Only pre-alerts that are waiting at the warehouse can be cancelled.');
        }

        $preAlert->update(['status' => 'cancelled']);

        return back()->with('success', 'Pre-alert cancelled.');
    }
}
