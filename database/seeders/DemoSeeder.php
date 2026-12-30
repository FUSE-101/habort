<?php

namespace Database\Seeders;

use App\Models\Consolidation;
use App\Models\ConsolidationItem;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Parcel;
use App\Models\Payment;
use App\Models\PreAlert;
use App\Models\ProofOfDelivery;
use App\Models\Rate;
use App\Models\Receipt;
use App\Models\SailingSchedule;
use App\Models\ShippingRoute;
use App\Models\User;
use App\Services\AlertService;
use App\Services\PhotoService;
use App\Services\ParcelService;
use App\Services\QuoteService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $quotes = app(QuoteService::class);
        $parcels = app(ParcelService::class);
        $photos = app(PhotoService::class);
        $alerts = app(AlertService::class);

        $password = Hash::make('Demo1234!');

        $admin = User::create([
            'name' => 'Demo Admin',
            'email' => 'admin@demo.hobort.test',
            'phone' => '+233 20 000 0001',
            'password' => $password,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $staff = User::create([
            'name' => 'Kwesi Staff',
            'email' => 'staff@demo.hobort.test',
            'phone' => '+233 20 000 0002',
            'password' => $password,
            'role' => User::ROLE_STAFF,
            'is_active' => true,
        ]);

        $ama = User::create([
            'name' => 'Ama Mensah',
            'email' => 'ama@demo.hobort.test',
            'phone' => '+233 24 000 0003',
            'password' => $password,
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $kofi = User::create([
            'name' => 'Kofi Boateng',
            'email' => 'kofi@demo.hobort.test',
            'phone' => '+233 24 000 0004',
            'password' => $password,
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        foreach ([$admin, $staff, $ama, $kofi] as $user) {
            $alerts->ensurePreferences($user);
        }

        $air = ShippingRoute::create([
            'name' => 'US Warehouse to Accra (Air)',
            'freight_mode' => 'air',
            'origin' => 'New Jersey, USA',
            'destination' => 'Accra, Ghana',
            'transit_days' => 5,
            'is_active' => true,
        ]);

        $sea = ShippingRoute::create([
            'name' => 'US Warehouse to Accra (Sea)',
            'freight_mode' => 'sea',
            'origin' => 'New Jersey, USA',
            'destination' => 'Tema, Ghana',
            'transit_days' => 28,
            'is_active' => true,
        ]);

        $airRate = Rate::create([
            'route_id' => $air->id,
            'pricing_basis' => 'kg',
            'unit_price' => 120.00,
            'minimum_charge' => 180.00,
            'volumetric_divisor' => 6000,
            'effective_from' => now()->subDays(30)->toDateString(),
            'effective_to' => null,
            'is_active' => true,
        ]);

        $seaRate = Rate::create([
            'route_id' => $sea->id,
            'pricing_basis' => 'cbm',
            'unit_price' => 950.00,
            'minimum_charge' => 350.00,
            'volumetric_divisor' => 6000,
            'effective_from' => now()->subDays(30)->toDateString(),
            'effective_to' => null,
            'is_active' => true,
        ]);

        SailingSchedule::create([
            'route_id' => $sea->id,
            'vessel' => 'MV Gold Star (demo)',
            'departure_at' => now()->addDays(12)->setTime(10, 0),
            'booking_cutoff_at' => now()->addDays(8)->setTime(18, 0),
            'status' => 'scheduled',
        ]);

        SailingSchedule::create([
            'route_id' => $sea->id,
            'vessel' => 'MV Atlantic Bridge (demo)',
            'departure_at' => now()->addDays(30)->setTime(10, 0),
            'booking_cutoff_at' => now()->addDays(25)->setTime(18, 0),
            'status' => 'scheduled',
        ]);

        SailingSchedule::create([
            'route_id' => $air->id,
            'vessel' => 'Cargo flight KQ-509 (demo)',
            'departure_at' => now()->addDays(3)->setTime(8, 0),
            'booking_cutoff_at' => now()->addDays(2)->setTime(18, 0),
            'status' => 'scheduled',
        ]);

        $statusKeys = array_keys(Parcel::STATUSES);

        $makeParcel = function (array $opts) use ($quotes, $parcels, $photos, $alerts, $staff, $statusKeys) {
            /** @var ShippingRoute $route */
            $route = $opts['route'];
            $calc = $quotes->calculate($route, $opts['weight'], $opts['l'], $opts['w'], $opts['h']);

            $receivedAt = now()->subDays($opts['days_ago'])->setTime(9, 0)->startOfMinute();
            $steps = $opts['steps'];
            $status = $statusKeys[$steps - 1];
            $spanDays = $opts['span_days'] ?? max(1, $steps - 1);

            $parcel = Parcel::create([
                'tracking_number' => $opts['tracking'],
                'customer_id' => $opts['customer']->id,
                'route_id' => $route->id,
                'description' => $opts['description'],
                'actual_weight_kg' => $opts['weight'],
                'length_cm' => $opts['l'],
                'width_cm' => $opts['w'],
                'height_cm' => $opts['h'],
                'volume_cbm' => $calc['volume_cbm'],
                'pricing_basis' => $calc['rate']->pricing_basis,
                'chargeable_quantity' => $calc['chargeable_quantity'],
                'quoted_amount' => $calc['amount'],
                'balance_due' => $calc['amount'],
                'currency' => 'GHS',
                'status' => $status,
                'payment_status' => 'unpaid',
                'received_at' => $receivedAt,
            ]);

            $lastAt = $receivedAt;
            for ($i = 0; $i < $steps; $i++) {
                $key = $statusKeys[$i];
                $occurred = $receivedAt->copy()->addMinutes((int) round($spanDays * 24 * 60 * $i / max(1, $steps - 1)));
                $note = match ($key) {
                    'received' => 'Parcel received at the US warehouse and weighed.',
                    'packed' => 'Packed and ready for the next departure.',
                    'departed' => 'Left the US warehouse on the selected freight service.',
                    'arrived' => 'Arrived in Ghana and moving to the next step.',
                    'customs' => 'At customs for clearance.',
                    'out_for_delivery' => 'Out for delivery in Ghana.',
                    'delivered' => 'Delivered. Proof of delivery saved.',
                };

                $parcels->recordEvent($parcel, 'status', $key, $note, Parcel::EVENT_LOCATIONS[$key], $staff, $occurred);
                $alerts->statusChanged($parcel->fresh(['customer']), $key);
                $lastAt = $occurred;
            }

            $photos->createDemoParcelPhoto($parcel->fresh(), $opts['photo_label'] ?? 'Sample arrival photo', $opts['photo'] ?? null);

            if (! empty($opts['paid'])) {
                $amount = (float) $parcel->quoted_amount;
                $paidAt = $lastAt->copy()->addHours(3);
                $payment = Payment::create([
                    'parcel_id' => $parcel->id,
                    'customer_id' => $parcel->customer_id,
                    'amount' => $amount,
                    'currency' => 'GHS',
                    'method' => $opts['paid'],
                    'provider' => 'demo',
                    'provider_ref' => 'TEST-SEED-'.$opts['tracking'],
                    'status' => 'paid',
                    'is_test' => true,
                    'paid_at' => $paidAt,
                ]);
                Receipt::create([
                    'payment_id' => $payment->id,
                    'receipt_number' => 'RCPT-DEMO-'.$opts['tracking'],
                    'amount' => $amount,
                    'currency' => 'GHS',
                    'issued_at' => $paidAt,
                ]);
                $parcel->update(['payment_status' => 'paid', 'balance_due' => 0]);
            }

            if (! empty($opts['signature'])) {
                $parcel->update(['delivered_at' => $lastAt]);
                ProofOfDelivery::create([
                    'parcel_id' => $parcel->id,
                    'method' => 'signature',
                    'recipient_name' => $opts['signature'],
                    'signature_path' => $photos->createDemoSignature($parcel, $opts['signature']),
                    'verified_by' => $staff->id,
                    'delivered_at' => $lastAt,
                ]);
            }

            return $parcel->fresh();
        };

        // Ama: two free sea parcels that can be combined (separate 700 -> combined 350).
        $p1 = $makeParcel([
            'tracking' => 'HB-100001', 'customer' => $ama, 'route' => $sea,
            'description' => 'Two pairs of sneakers and a backpack', 'weight' => 3.5, 'l' => 40, 'w' => 30, 'h' => 25,
            'steps' => 1, 'days_ago' => 2, 'photo' => 'parcel-sneakers.jpg', 'photo_label' => 'Sample arrival photo: sneakers and backpack',
        ]);

        $p2 = $makeParcel([
            'tracking' => 'HB-100002', 'customer' => $ama, 'route' => $air,
            'description' => 'Makeup set and phone case', 'weight' => 1.2, 'l' => 25, 'w' => 20, 'h' => 15,
            'steps' => 2, 'days_ago' => 3, 'photo' => 'parcel-electronics.jpg', 'photo_label' => 'Sample arrival photo: makeup set and phone case',
        ]);

        $p3 = $makeParcel([
            'tracking' => 'HB-100003', 'customer' => $ama, 'route' => $sea,
            'description' => 'Three pairs of jeans and a jacket', 'weight' => 2.0, 'l' => 35, 'w' => 28, 'h' => 20,
            'steps' => 1, 'days_ago' => 1, 'photo' => 'parcel-clothes.jpg', 'photo_label' => 'Sample arrival photo: jeans and jacket',
        ]);

        // Kofi: out for delivery and unpaid, so the customer can test the one-time code.
        $p4 = $makeParcel([
            'tracking' => 'HB-100004', 'customer' => $kofi, 'route' => $air,
            'description' => 'Birthday gift: headphones and a watch', 'weight' => 2.0, 'l' => 30, 'w' => 20, 'h' => 20,
            'steps' => 6, 'days_ago' => 4, 'span_days' => 3,
            'photo' => 'parcel-electronics.jpg', 'photo_label' => 'Sample arrival photo: headphones and watch',
        ]);

        $p5 = $makeParcel([
            'tracking' => 'HB-100005', 'customer' => $kofi, 'route' => $sea,
            'description' => 'Box of shoes and clothes', 'weight' => 10.0, 'l' => 50, 'w' => 40, 'h' => 30,
            'steps' => 5, 'days_ago' => 20, 'span_days' => 18, 'paid' => 'mobile_money',
            'photo' => 'parcel-sneakers.jpg', 'photo_label' => 'Sample arrival photo: shoes and clothes box',
        ]);

        $p6 = $makeParcel([
            'tracking' => 'HB-100006', 'customer' => $ama, 'route' => $air,
            'description' => 'Laptop stand and cables', 'weight' => 2.5, 'l' => 30, 'w' => 20, 'h' => 15,
            'steps' => 7, 'days_ago' => 10, 'span_days' => 8, 'paid' => 'card', 'signature' => 'Ama Mensah',
            'photo' => 'parcel-electronics.jpg', 'photo_label' => 'Sample arrival photo: laptop stand and cables',
        ]);

        $p7 = $makeParcel([
            'tracking' => 'HB-100007', 'customer' => $kofi, 'route' => $sea,
            'description' => 'Household items: pots and pans', 'weight' => 8.0, 'l' => 55, 'w' => 40, 'h' => 35,
            'steps' => 1, 'days_ago' => 3, 'photo' => 'parcel-household.jpg', 'photo_label' => 'Sample arrival photo: pots and pans',
        ]);

        $p8 = $makeParcel([
            'tracking' => 'HB-100008', 'customer' => $kofi, 'route' => $sea,
            'description' => 'Box of books', 'weight' => 6.0, 'l' => 40, 'w' => 30, 'h' => 25,
            'steps' => 1, 'days_ago' => 2, 'photo' => 'parcel-household.jpg', 'photo_label' => 'Sample arrival photo: box of books',
        ]);

        $p9 = $makeParcel([
            'tracking' => 'HB-100009', 'customer' => $kofi, 'route' => $sea,
            'description' => 'Kitchen blender and mixer', 'weight' => 4.0, 'l' => 35, 'w' => 30, 'h' => 25,
            'steps' => 1, 'days_ago' => 1, 'photo' => 'parcel-household.jpg', 'photo_label' => 'Sample arrival photo: blender and mixer',
        ]);

        // Delay on HB-100005 (at customs).
        $p5->update(['is_delayed' => true, 'delay_reason' => 'Customs needs a copy of the invoice for the shoes.']);
        $parcels->recordEvent($p5, 'delay', null, 'Delayed: Customs needs a copy of the invoice for the shoes.', null, $staff, now()->subDays(2));
        $alerts->delayReported($p5->fresh(['customer']), 'Customs needs a copy of the invoice for the shoes.');

        // Reminder examples for Kofi's unpaid, out-for-delivery parcel.
        $alerts->unpaidReminder($p4->fresh(['customer']));
        $alerts->pickupReminder($p4->fresh(['customer']));

        // Pre-alerts: matched to parcels, plus two still expected.
        $makePreAlert = function (User $customer, string $shop, string $ref, string $desc, int $qty, ?string $carrier, string $date, string $status, ?Parcel $parcel = null) {
            $pre = PreAlert::create([
                'customer_id' => $customer->id,
                'parcel_id' => $parcel?->id,
                'shop' => $shop,
                'order_ref' => $ref,
                'item_description' => $desc,
                'quantity' => $qty,
                'carrier_tracking' => $carrier,
                'expected_arrival_date' => $date,
                'status' => $status,
            ]);

            if ($parcel) {
                $parcel->update(['pre_alert_id' => $pre->id]);
            }

            return $pre;
        };

        $makePreAlert($ama, 'Amazon', 'AMZ-1001', 'Two pairs of sneakers and a backpack', 1, 'UPS 1Z-DEMO-1001', now()->subDays(4)->toDateString(), 'matched', $p1);
        $makePreAlert($ama, 'Sephora', 'SEPH-2002', 'Makeup set and phone case', 2, 'USPS 9400-DEMO-2002', now()->subDays(6)->toDateString(), 'matched', $p2);
        $makePreAlert($ama, 'Amazon', 'AMZ-4006', 'Laptop stand and cables', 1, 'UPS 1Z-DEMO-1006', now()->subDays(13)->toDateString(), 'matched', $p6);
        $makePreAlert($ama, 'eBay', 'EB-7781', 'Phone stand and screen protector', 1, 'USPS 9400-DEMO-7781', now()->addDays(5)->toDateString(), 'expected');
        $makePreAlert($kofi, 'Best Buy', 'BB-3004', 'Headphones and a watch', 1, 'FedEx DEMO-3004', now()->subDays(6)->toDateString(), 'matched', $p4);
        $makePreAlert($kofi, 'eBay', 'EB-5505', 'Box of shoes and clothes', 1, 'USPS 9400-DEMO-5505', now()->subDays(25)->toDateString(), 'matched', $p5);
        $makePreAlert($kofi, 'Etsy', 'ETY-9001', 'Handmade bag', 1, null, now()->addDays(10)->toDateString(), 'expected');

        // Pending consolidation request for Kofi (HB-100008 + HB-100009): separate 700 -> combined 350.
        $consolidation = Consolidation::create([
            'customer_id' => $kofi->id,
            'route_id' => $sea->id,
            'status' => 'requested',
            'separate_total' => 700.00,
            'combined_total' => 350.00,
            'estimated_saving' => 350.00,
            'currency' => 'GHS',
        ]);

        foreach ([$p8, $p9] as $child) {
            ConsolidationItem::create(['consolidation_id' => $consolidation->id, 'parcel_id' => $child->id]);
            $child->update(['consolidation_id' => $consolidation->id]);
        }

        // Example waiting chat for the staff inbox.
        $conversation = Conversation::create([
            'customer_id' => $kofi->id,
            'subject' => 'Tracking question about HB-100005',
            'status' => 'waiting',
        ]);

        Message::create(['conversation_id' => $conversation->id, 'sender_type' => 'customer', 'sender_user_id' => $kofi->id, 'body' => 'Hello, can you check HB-100005?']);
        Message::create(['conversation_id' => $conversation->id, 'sender_type' => 'system', 'body' => "Parcel HB-100005 is at customs. It has a delay: Customs needs a copy of the invoice for the shoes.\n\nType \"person\" if you want a staff member to help you further."]);
        Message::create(['conversation_id' => $conversation->id, 'sender_type' => 'customer', 'sender_user_id' => $kofi->id, 'body' => 'person']);
        Message::create(['conversation_id' => $conversation->id, 'sender_type' => 'system', 'body' => 'A staff member will reply here as soon as possible. This demo does not send messages outside this chat page.']);

        $alerts->supportReply($kofi, 'A staff member will reply here as soon as possible.');

        // Keep the alert list realistic: leave the newest four unread for each customer.
        foreach ([$ama, $kofi] as $customer) {
            $keep = $customer->alerts()->where('show_in_app', true)->orderByDesc('id')->take(4)->pluck('id')->all();
            $customer->alerts()->whereNotIn('id', $keep)->whereNull('read_at')->update(['read_at' => now()]);
        }
    }
}
