<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\SailingSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $parcels = $user->parcels()
            ->with(['route', 'events', 'parent'])
            ->latest()
            ->take(5)
            ->get();

        $metrics = [
            'active' => $user->parcels()->whereNull('parent_parcel_id')->where('status', '!=', 'delivered')->count(),
            'unpaid' => (float) $user->parcels()->where('payment_status', 'unpaid')->sum('balance_due'),
            'unread' => $user->alerts()->where('show_in_app', true)->whereNull('read_at')->count(),
            'prealerts' => $user->preAlerts()->where('status', 'expected')->count(),
            'requests' => $user->consolidations()->where('status', 'requested')->count(),
        ];

        return view('customer.dashboard', [
            'parcels' => $parcels,
            'metrics' => $metrics,
            'nextSailing' => SailingSchedule::nextSailing()->with('route')->first(),
        ]);
    }
}
