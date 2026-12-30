<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Consolidation;
use App\Models\Conversation;
use App\Models\Parcel;
use App\Models\PreAlert;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('staff.dashboard', [
            'metrics' => [
                'prealerts' => PreAlert::where('status', 'expected')->count(),
                'held' => Parcel::whereNull('parent_parcel_id')->whereIn('status', ['received', 'packed'])->count(),
                'active' => Parcel::whereNull('parent_parcel_id')->where('status', '!=', 'delivered')->count(),
                'delayed' => Parcel::whereNull('parent_parcel_id')->where('is_delayed', true)->where('status', '!=', 'delivered')->count(),
                'requests' => Consolidation::where('status', 'requested')->count(),
                'chats' => Conversation::whereIn('status', ['waiting', 'assigned'])->count(),
            ],
            'requests' => Consolidation::where('status', 'requested')
                ->with(['customer', 'route', 'items'])
                ->oldest()
                ->take(5)
                ->get(),
            'chats' => Conversation::whereIn('status', ['waiting', 'assigned'])
                ->with(['customer', 'messages'])
                ->orderByDesc('updated_at')
                ->take(5)
                ->get(),
            'parcels' => Parcel::with(['route', 'customer'])
                ->whereNull('parent_parcel_id')
                ->where('status', '!=', 'delivered')
                ->oldest('received_at')
                ->take(8)
                ->get(),
        ]);
    }
}
