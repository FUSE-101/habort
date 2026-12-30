<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use App\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function __construct(private AlertService $alerts)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $preferences = $this->alerts->ensurePreferences($user);

        $notifications = $user->alerts()
            ->with(['parcel', 'deliveries'])
            ->where('show_in_app', true)
            ->latest()
            ->paginate(15);

        return view('customer.alerts.index', [
            'notifications' => $notifications,
            'preferences' => $preferences,
        ]);
    }

    public function read(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if ($notification->show_in_app && ! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->alerts()
            ->where('show_in_app', true)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'All in-app alerts are marked as read.');
    }

    public function preferences(Request $request): RedirectResponse
    {
        $preferences = $this->alerts->ensurePreferences($request->user());

        foreach (array_keys(config('hobort.alert_types')) as $type) {
            $pref = $preferences->get($type);
            $pref->update([
                'in_app' => $request->boolean("prefs.{$type}.in_app"),
                'sms' => $request->boolean("prefs.{$type}.sms"),
                'whatsapp' => $request->boolean("prefs.{$type}.whatsapp"),
                'email' => $request->boolean("prefs.{$type}.email"),
            ]);
        }

        return back()->with('success', 'Alert choices saved. Sending SMS, WhatsApp and email is still simulated in this demo.');
    }
}
