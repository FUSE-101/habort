<?php

namespace App\Services;

use App\Models\NotificationDelivery;
use App\Models\NotificationPreference;
use App\Models\Parcel;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AlertService
{
    /**
     * Return one preference row for every alert type, creating missing rows with all channels on.
     *
     * @return Collection<string, NotificationPreference>
     */
    public function ensurePreferences(User $user): Collection
    {
        $existing = $user->alertPreferences()->get()->keyBy('alert_type');

        foreach (array_keys(config('hobort.alert_types')) as $type) {
            if (! $existing->has($type)) {
                $existing->put($type, NotificationPreference::create([
                    'user_id' => $user->id,
                    'alert_type' => $type,
                    'in_app' => true,
                    'sms' => true,
                    'whatsapp' => true,
                    'email' => true,
                ]));
            }
        }

        return $existing;
    }

    /**
     * Create an alert and record every chosen channel.
     * In-app alerts appear in the demo. SMS, WhatsApp and email are recorded as simulated only.
     */
    public function notify(User $user, string $alertType, string $title, string $body, ?Parcel $parcel = null): ?UserNotification
    {
        $preference = $this->ensurePreferences($user)->get($alertType);

        if (! $preference) {
            return null;
        }

        $channels = [];
        foreach (['in_app', 'sms', 'whatsapp', 'email'] as $channel) {
            if ($preference->{$channel}) {
                $channels[] = $channel;
            }
        }

        if ($channels === []) {
            return null;
        }

        return DB::transaction(function () use ($user, $alertType, $title, $body, $parcel, $preference, $channels) {
            $notification = UserNotification::create([
                'user_id' => $user->id,
                'parcel_id' => $parcel?->id,
                'alert_type' => $alertType,
                'title' => $title,
                'body' => $body,
                'show_in_app' => $preference->in_app,
            ]);

            foreach ($channels as $channel) {
                $destination = match ($channel) {
                    'in_app' => 'In-app',
                    'sms', 'whatsapp' => $user->phone,
                    'email' => $user->email,
                };

                $missing = ($channel === 'sms' || $channel === 'whatsapp') && blank($user->phone);

                NotificationDelivery::create([
                    'notification_id' => $notification->id,
                    'user_id' => $user->id,
                    'parcel_id' => $parcel?->id,
                    'alert_type' => $alertType,
                    'channel' => $channel,
                    'destination' => $destination,
                    'status' => $missing ? 'skipped' : ($channel === 'in_app' ? 'delivered' : 'simulated'),
                    'provider' => 'demo',
                    'provider_ref' => $channel === 'in_app' ? null : 'SIM-'.strtoupper(Str::random(10)),
                    'error' => $missing ? 'No phone number on the account.' : null,
                    'attempted_at' => now(),
                ]);
            }

            return $notification;
        });
    }

    public function statusChanged(Parcel $parcel, string $status, ?string $note = null): ?UserNotification
    {
        $customer = $parcel->customer;

        if (! $customer) {
            return null;
        }

        $label = Parcel::statusLabel($status);
        $body = "Your parcel {$parcel->tracking_number} is now: {$label}.";
        if (filled($note)) {
            $body .= ' Note: '.$note;
        }

        return $this->notify($customer, 'status', "{$parcel->tracking_number}: {$label}", $body, $parcel);
    }

    public function delayReported(Parcel $parcel, string $reason): ?UserNotification
    {
        $customer = $parcel->customer;

        if (! $customer) {
            return null;
        }

        return $this->notify(
            $customer,
            'delay',
            "Delay on parcel {$parcel->tracking_number}",
            "Your parcel is delayed. Reason: {$reason}",
            $parcel,
        );
    }

    public function unpaidReminder(Parcel $parcel): ?UserNotification
    {
        $customer = $parcel->customer;

        if (! $customer) {
            return null;
        }

        $amount = number_format((float) $parcel->balance_due, 2);

        return $this->notify(
            $customer,
            'unpaid',
            "Payment due for {$parcel->tracking_number}",
            "A balance of {$parcel->currency} {$amount} is still unpaid. Please pay in the demo app.",
            $parcel,
        );
    }

    public function pickupReminder(Parcel $parcel): ?UserNotification
    {
        $customer = $parcel->customer;

        if (! $customer) {
            return null;
        }

        return $this->notify(
            $customer,
            'pickup',
            "Pickup reminder for {$parcel->tracking_number}",
            "Your parcel {$parcel->tracking_number} is out for delivery. Please be ready to receive it. If you must reschedule, reply in support chat.",
            $parcel,
        );
    }

    public function supportReply(User $customer, string $preview): ?UserNotification
    {
        $short = Str::limit($preview, 140);

        return $this->notify(
            $customer,
            'support_reply',
            'Staff replied to your support chat',
            "New reply: {$short}",
        );
    }
}
