<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Parcel;
use App\Models\Payment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'metrics' => [
                'customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
                'staff' => User::where('role', User::ROLE_STAFF)->count(),
                'parcels' => Parcel::whereNull('parent_parcel_id')->count(),
                'in_transit' => Parcel::whereNull('parent_parcel_id')->whereNotIn('status', ['received', 'packed', 'delivered'])->count(),
                'test_revenue' => (float) Payment::where('status', 'paid')->where('is_test', true)->sum('amount'),
                'outstanding' => (float) Parcel::where('payment_status', 'unpaid')->sum('balance_due'),
                'open_chats' => Conversation::whereIn('status', ['waiting', 'assigned'])->count(),
            ],
            'recentParcels' => Parcel::with(['route', 'customer'])->latest()->take(6)->get(),
            'recentLogs' => AuditLog::with('user')->latest()->take(8)->get(),
        ]);
    }
}
