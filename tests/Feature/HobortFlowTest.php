<?php

namespace Tests\Feature;

use App\Models\Consolidation;
use App\Models\Conversation;
use App\Models\NotificationDelivery;
use App\Models\Parcel;
use App\Models\ParcelPhoto;
use App\Models\Payment;
use App\Models\PreAlert;
use App\Models\ProofOfDelivery;
use App\Models\Receipt;
use App\Models\ShippingRoute;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\ParcelService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HobortFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $ama;
    private User $kofi;
    private ShippingRoute $air;
    private ShippingRoute $sea;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DemoSeeder::class);
        $this->admin = User::where('email', 'admin@demo.hobort.test')->firstOrFail();
        $this->staff = User::where('email', 'staff@demo.hobort.test')->firstOrFail();
        $this->ama = User::where('email', 'ama@demo.hobort.test')->firstOrFail();
        $this->kofi = User::where('email', 'kofi@demo.hobort.test')->firstOrFail();
        $this->air = ShippingRoute::where('freight_mode', 'air')->firstOrFail();
        $this->sea = ShippingRoute::where('freight_mode', 'sea')->firstOrFail();
    }

    private function parcel(string $tracking): Parcel
    {
        return Parcel::where('tracking_number', $tracking)->firstOrFail();
    }

    public function test_public_pages_and_public_tracking_work(): void
    {
        $this->get('/')->assertOk()->assertSee('Unofficial demo')->assertSee('MV Gold Star');
        $this->get('/services')->assertOk()->assertSee('Parcel consolidation');
        $this->get('/quote')->assertOk()->assertSee('Get a quote estimate');
        $this->get('/track')->assertOk()->assertSee('Sample parcels to try');
        $this->get('/support')->assertOk()->assertSee('Support chat');
        $this->get('/login')->assertOk()->assertSee('ama@demo.hobort.test');

        $this->get('/track/HB-100005')->assertOk()
            ->assertSee('HB-100005')
            ->assertSee('At customs')
            ->assertSee('Delayed')
            ->assertSee('Customs needs a copy of the invoice')
            ->assertDontSee('Ama Mensah')
            ->assertDontSee('Box of shoes and clothes');

        $this->get('/track/HB-999999')->assertRedirect(route('track.form'))->assertSessionHas('error');
    }

    public function test_quote_calculator_shows_working_for_air_and_sea(): void
    {
        $air = $this->post('/quote', [
            'route_id' => $this->air->id,
            'weight_kg' => 2,
            'length_cm' => 30,
            'width_cm' => 20,
            'height_cm' => 20,
            'quantity' => 1,
        ]);
        $air->assertOk()->assertSee('GHS 240.00')->assertSee('Size-based weight')->assertSee('Estimate Q-');

        $sea = $this->post('/quote', [
            'route_id' => $this->sea->id,
            'weight_kg' => 3.5,
            'length_cm' => 40,
            'width_cm' => 30,
            'height_cm' => 20,
            'quantity' => 1,
        ]);
        $sea->assertOk()->assertSee('GHS 350.00')->assertSee('The minimum charge applies');

        $bad = $this->post('/quote', ['route_id' => '', 'weight_kg' => 0]);
        $bad->assertSessionHasErrors(['route_id', 'weight_kg', 'length_cm']);
    }

    public function test_registration_login_logout_and_inactive_account(): void
    {
        $r = $this->post('/register', [
            'name' => 'New Customer',
            'email' => 'new@example.test',
            'phone' => '+233 20 111 2222',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);
        $r->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertSame(5, $user->alertPreferences()->count());
        $this->get('/admin')->assertForbidden();
        $this->get('/app')->assertOk();

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', ['email' => 'new@example.test', 'password' => 'Secret123'])
            ->assertRedirect(route('customer.dashboard'));
        $this->post('/logout');

        User::factory()->inactive()->create(['email' => 'off@example.test', 'password' => 'Secret123']);
        $this->post('/login', ['email' => 'off@example.test', 'password' => 'Secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'ama@demo.hobort.test', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_customers_only_see_their_own_parcels_receipts_and_payment_pages(): void
    {
        $p1 = $this->parcel('HB-100001');
        $p4 = $this->parcel('HB-100004');
        $receiptAma = Receipt::whereHas('payment.parcel', fn ($q) => $q->where('tracking_number', 'HB-100006'))->firstOrFail();
        $receiptKofi = Receipt::whereHas('payment.parcel', fn ($q) => $q->where('tracking_number', 'HB-100005'))->firstOrFail();

        $this->actingAs($this->ama)->get('/app')->assertOk()->assertSee('Hello, Ama Mensah');
        $this->actingAs($this->ama)->get(route('customer.parcels.show', $p1))->assertOk()->assertSee('HB-100001');
        $this->actingAs($this->ama)->get(route('customer.parcels.show', $p4))->assertForbidden();
        $this->actingAs($this->ama)->get(route('customer.payments.create', $p1))->assertOk()->assertSee('Pay in test mode');
        $this->actingAs($this->ama)->get(route('customer.payments.create', $p4))->assertForbidden();
        $this->actingAs($this->ama)->get(route('customer.receipts.show', $receiptAma))->assertOk()->assertSee('TEST / DEMO');
        $this->actingAs($this->ama)->get(route('customer.receipts.show', $receiptKofi))->assertForbidden();

        $this->actingAs($this->staff)->get('/admin')->assertForbidden();
        $this->actingAs($this->staff)->get('/app')->assertForbidden();
        $this->actingAs($this->kofi)->get('/staff')->assertForbidden();
        $this->actingAs($this->ama)->get('/admin')->assertForbidden();
    }

    public function test_staff_receive_parcel_with_photo_and_matching_prealert(): void
    {
        $pre = PreAlert::where('customer_id', $this->ama->id)->where('status', 'expected')->firstOrFail();
        $before = NotificationDelivery::count();

        $response = $this->actingAs($this->staff)->post(route('staff.receive.store'), [
            'customer_id' => $this->ama->id,
            'route_id' => $this->sea->id,
            'pre_alert_id' => $pre->id,
            'description' => 'Test box with shoes',
            'weight_kg' => 3.5,
            'length_cm' => 40,
            'width_cm' => 30,
            'height_cm' => 25,
            'photo' => UploadedFile::fake()->image('box.jpg', 640, 480),
        ]);

        $parcel = Parcel::latest('id')->firstOrFail();
        $response->assertRedirect(route('staff.parcels.show', $parcel));
        $this->assertSame($pre->id, $parcel->pre_alert_id);
        $this->assertSame('matched', $pre->fresh()->status);
        $this->assertSame($parcel->id, $pre->fresh()->parcel_id);
        $this->assertSame('received', $parcel->status);
        $this->assertSame('350.00', $parcel->quoted_amount);
        $this->assertSame('unpaid', $parcel->payment_status);
        $this->assertDatabaseHas('parcel_photos', ['parcel_id' => $parcel->id, 'kind' => 'arrival']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->ama->id, 'parcel_id' => $parcel->id, 'alert_type' => 'status']);
        $this->assertGreaterThan($before, NotificationDelivery::count());
        $this->assertDatabaseHas('notification_deliveries', ['parcel_id' => $parcel->id, 'channel' => 'sms', 'status' => 'simulated']);
        $this->assertDatabaseHas('notification_deliveries', ['parcel_id' => $parcel->id, 'channel' => 'in_app', 'status' => 'delivered']);

        $this->get(route('staff.parcels.show', $parcel))->assertOk()->assertSee('Test box with shoes');
    }

    public function test_staff_status_moves_in_order_and_delay_alerts(): void
    {
        $p1 = $this->parcel('HB-100001');
        $this->actingAs($this->staff)->post(route('staff.parcels.status', $p1), ['note' => 'Packed in one box'])->assertRedirect();
        $this->assertSame('packed', $p1->fresh()->status);
        $this->assertDatabaseHas('tracking_events', ['parcel_id' => $p1->id, 'event_type' => 'status', 'status' => 'packed', 'note' => 'Packed in one box']);
        $this->assertDatabaseHas('notifications', ['parcel_id' => $p1->id, 'alert_type' => 'status']);

        $this->actingAs($this->staff)->post(route('staff.parcels.delay', $p1), ['action' => 'set', 'delay_reason' => 'Truck broke down'])->assertRedirect();
        $this->assertTrue($p1->fresh()->is_delayed);
        $this->assertSame('Truck broke down', $p1->fresh()->delay_reason);
        $this->assertDatabaseHas('tracking_events', ['parcel_id' => $p1->id, 'event_type' => 'delay']);
        $this->assertDatabaseHas('notifications', ['parcel_id' => $p1->id, 'alert_type' => 'delay']);

        $this->actingAs($this->staff)->post(route('staff.parcels.delay', $p1), ['action' => 'clear'])->assertRedirect();
        $this->assertFalse($p1->fresh()->is_delayed);
        $this->assertNull($p1->fresh()->delay_reason);

        $this->actingAs($this->staff)->post(route('staff.parcels.delay', $p1), ['action' => 'set'])->assertSessionHasErrors('delay_reason');
        $this->actingAs($this->staff)->post(route('staff.parcels.reminder', $p1), ['type' => 'unpaid'])->assertRedirect();
        $this->assertDatabaseHas('notifications', ['parcel_id' => $p1->id, 'alert_type' => 'unpaid']);
        $this->actingAs($this->staff)->post(route('staff.parcels.reminder', $p1), ['type' => 'pickup'])->assertRedirect();
        $this->assertDatabaseHas('notifications', ['parcel_id' => $p1->id, 'alert_type' => 'pickup']);
    }

    public function test_test_payments_create_receipts_and_store_no_card_data(): void
    {
        $p1 = $this->parcel('HB-100001');
        $r = $this->actingAs($this->ama)->post(route('customer.payments.store', $p1), [
            'method' => 'mobile_money',
            'momo_network' => 'MTN MoMo',
            'momo_phone' => '024 000 0000',
        ]);
        $payment = Payment::where('parcel_id', $p1->id)->firstOrFail();
        $receipt = $payment->receipt;
        $r->assertRedirect(route('customer.receipts.show', $receipt));
        $this->assertTrue($payment->is_test);
        $this->assertSame('mobile_money', $payment->method);
        $this->assertSame('350.00', $payment->amount);
        $this->assertStringStartsWith('TEST-', $payment->provider_ref);
        $this->assertSame('paid', $p1->fresh()->payment_status);
        $this->assertSame('0.00', $p1->fresh()->balance_due);
        $this->get(route('customer.receipts.show', $receipt))->assertOk()->assertSee($receipt->receipt_number)->assertSee('TEST / DEMO');

        $p3 = $this->parcel('HB-100003');
        $bad = $this->actingAs($this->ama)->post(route('customer.payments.store', $p3), [
            'method' => 'card', 'card_name' => 'TEST USER', 'card_number' => '4242 4242 4242 123', 'card_expiry' => '12/30', 'card_cvc' => '123',
        ]);
        $bad->assertSessionHasErrors('card_number');
        $this->assertNull(session()->getOldInput('card_number'));
        $this->assertNull(session()->getOldInput('card_cvc'));
        $this->assertDatabaseMissing('payments', ['parcel_id' => $p3->id]);
        $this->assertSame(0, Payment::where('parcel_id', $p3->id)->count());

        $this->actingAs($this->ama)->post(route('customer.payments.store', $p3), [
            'method' => 'card', 'card_name' => 'TEST USER', 'card_number' => '4242 4242 4242 4242', 'card_expiry' => '12/30', 'card_cvc' => '123',
        ])->assertRedirect();
        $this->assertSame('card', Payment::where('parcel_id', $p3->id)->firstOrFail()->method);
        $this->assertSame('paid', $p3->fresh()->payment_status);
        $this->actingAs($this->ama)->post(route('customer.payments.store', $p3), [
            'method' => 'mobile_money', 'momo_network' => 'MTN MoMo', 'momo_phone' => '024 000 0000',
        ])->assertSessionHasErrors('payment');
        $this->assertSame(1, Payment::where('parcel_id', $p3->id)->count());
    }

    public function test_consolidation_preview_request_and_staff_approval(): void
    {
        $p1 = $this->parcel('HB-100001');
        $p3 = $this->parcel('HB-100003');

        $preview = $this->actingAs($this->ama)->post(route('customer.consolidations.preview'), ['parcel_ids' => [$p1->id, $p3->id]]);
        $preview->assertOk()->assertSee('Estimated saving')->assertSee('GHS 350.00')->assertSee('GHS 700.00');

        $other = $this->actingAs($this->ama)->post(route('customer.consolidations.store'), ['parcel_ids' => [$p1->id, $this->parcel('HB-100002')->id]]);
        $other->assertSessionHasErrors('parcel_ids');

        $this->actingAs($this->ama)->post(route('customer.consolidations.store'), ['parcel_ids' => [$p1->id, $p3->id]])
            ->assertRedirect(route('customer.consolidations.index'));
        $cons = Consolidation::where('customer_id', $this->ama->id)->latest('id')->firstOrFail();
        $this->assertSame('requested', $cons->status);
        $this->assertSame('700.00', $cons->separate_total);
        $this->assertSame('350.00', $cons->combined_total);
        $this->assertSame('350.00', $cons->estimated_saving);
        $this->assertCount(2, $cons->items);

        $this->actingAs($this->staff)->get(route('staff.consolidations.index'))->assertOk()->assertSee('Ama Mensah');
        $approve = $this->actingAs($this->staff)->post(route('staff.consolidations.approve', $cons), ['staff_note' => 'Packed in one large box']);
        $master = $cons->fresh()->masterParcel;
        $this->assertNotNull($master);
        $approve->assertRedirect(route('staff.parcels.show', $master));
        $this->assertSame('packed', $cons->fresh()->status);
        $this->assertSame('packed', $master->status);
        $this->assertTrue($master->is_consolidated);
        $this->assertSame('350.00', $master->quoted_amount);
        $this->assertSame('350.00', $master->balance_due);
        $this->assertSame('unpaid', $master->payment_status);
        $this->assertSame(2, $master->children()->count());

        foreach ([$p1, $p3] as $child) {
            $child->refresh();
            $this->assertSame($master->id, $child->parent_parcel_id);
            $this->assertSame('consolidated', $child->payment_status);
            $this->assertSame('0.00', $child->balance_due);
        }
        $this->assertDatabaseHas('notifications', ['parcel_id' => $master->id, 'user_id' => $this->ama->id, 'alert_type' => 'status']);
        $this->actingAs($this->ama)->get(route('customer.consolidations.index'))->assertOk()->assertSee($master->tracking_number);
    }

    public function test_delivery_requires_proof_with_code_or_signature(): void
    {
        $p4 = $this->parcel('HB-100004');
        $staff = $this->staff;

        // Status endpoint must never mark delivered without proof.
        $this->actingAs($staff)->post(route('staff.parcels.status', $p4))->assertSessionHasErrors('status');
        $this->assertSame('out_for_delivery', $p4->fresh()->status);

        // Customer requests a code; only a hash is stored and the code is flashed once.
        $this->actingAs($this->kofi)->post(route('customer.parcels.delivery-code', $p4))->assertRedirect();
        $code = session('delivery_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $fresh = $p4->fresh();
        $this->assertNotSame($code, $fresh->delivery_otp_hash);
        $this->assertTrue(Hash::check($code, $fresh->delivery_otp_hash));

        $wrong = $code === '000000' ? '111111' : '000000';
        $this->actingAs($staff)->post(route('staff.parcels.verify-code', $p4), ['delivery_code' => $wrong, 'recipient_name' => 'Kofi Boateng'])
            ->assertSessionHasErrors('delivery_code');
        $this->assertSame('out_for_delivery', $p4->fresh()->status);
        $this->assertNull(ProofOfDelivery::where('parcel_id', $p4->id)->first());

        $this->actingAs($staff)->post(route('staff.parcels.verify-code', $p4), ['delivery_code' => $code, 'recipient_name' => 'Kofi Boateng'])
            ->assertSessionHasNoErrors();
        $proof = ProofOfDelivery::where('parcel_id', $p4->id)->firstOrFail();
        $this->assertSame('otp', $proof->method);
        $this->assertSame('Kofi Boateng', $proof->recipient_name);
        $this->assertSame('delivered', $p4->fresh()->status);
        $this->assertNotNull($p4->fresh()->delivered_at);
        $this->assertNotNull($p4->fresh()->delivery_otp_used_at);
        $this->assertDatabaseHas('notifications', ['parcel_id' => $p4->id, 'alert_type' => 'status']);

        // Signature fallback on another parcel moved to out_for_delivery.
        $p2 = $this->parcel('HB-100002');
        $service = app(ParcelService::class);
        foreach (['departed', 'arrived', 'customs', 'out_for_delivery'] as $ignored) {
            $service->advanceStatus($p2, $staff);
        }
        $p2->refresh();
        $this->assertSame('out_for_delivery', $p2->status);

        $this->actingAs($staff)->post(route('staff.parcels.signature', $p2), [
            'recipient_name' => 'Ama Mensah', 'signature_text' => 'Ama Mensah', 'signature_data' => '',
        ])->assertSessionHasNoErrors();
        $sigProof = ProofOfDelivery::where('parcel_id', $p2->id)->firstOrFail();
        $this->assertSame('signature', $sigProof->method);
        $this->assertSame('Ama Mensah', $sigProof->signature_text);
        $this->assertNull($sigProof->signature_path);
        $this->assertSame('delivered', $p2->fresh()->status);

        // No proof content and no recipient name is rejected.
        $p3 = $this->parcel('HB-100003');
        foreach (['packed', 'departed', 'arrived', 'customs', 'out_for_delivery'] as $ignored) {
            $service->advanceStatus($p3, $staff);
        }
        $this->actingAs($staff)->post(route('staff.parcels.signature', $p3->fresh()), [
            'recipient_name' => 'Ama Mensah', 'signature_text' => '', 'signature_data' => '',
        ])->assertSessionHasErrors('signature');
        $this->assertSame('out_for_delivery', $p3->fresh()->status);
    }

    public function test_support_chat_answers_tracking_hands_off_and_staff_reply_alerts_customer(): void
    {
        $this->actingAs($this->ama);
        $first = $this->postJson(route('support.message'), ['body' => 'Can you check HB-100005?']);
        $first->assertOk()->assertJsonPath('status', 'bot');
        $text = json_encode($first->json('messages'));
        $this->assertStringContainsString('At customs', $text);
        $this->assertStringContainsString('Customs needs a copy of the invoice', $text);

        $second = $this->postJson(route('support.message'), ['body' => 'person']);
        $second->assertOk()->assertJsonPath('status', 'waiting');
        $this->assertStringContainsString('staff member', json_encode($second->json('messages')));

        $conversation = Conversation::where('customer_id', $this->ama->id)->latest('id')->firstOrFail();
        $this->assertSame('waiting', $conversation->status);
        $this->actingAs($this->staff)->get(route('staff.messages.show', $conversation))->assertOk();
        $this->actingAs($this->staff)->post(route('staff.messages.reply', $conversation), ['body' => 'We sent the invoice request to customs today.'])
            ->assertRedirect();

        $conversation->refresh();
        $this->assertSame('assigned', $conversation->status);
        $this->assertSame($this->staff->id, $conversation->assigned_staff_id);
        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'sender_type' => 'staff', 'body' => 'We sent the invoice request to customs today.']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->ama->id, 'alert_type' => 'support_reply']);

        $this->actingAs($this->ama)->getJson(route('support.messages'))->assertOk()
            ->assertJsonPath('status', 'assigned');
        $this->actingAs($this->ama)->get('/support')->assertOk()->assertSee('We sent the invoice request to customs today.');

        $this->actingAs($this->staff)->post(route('staff.messages.close', $conversation))->assertRedirect();
        $this->assertSame('closed', $conversation->fresh()->status);
        $this->actingAs($this->staff)->post(route('staff.messages.reply', $conversation), ['body' => 'One more thing'])->assertSessionHas('error');
        $this->assertDatabaseMissing('messages', ['body' => 'One more thing']);
    }

    public function test_guest_chat_works_with_json_and_form_posts(): void
    {
        $json = $this->postJson(route('support.message'), ['guest_name' => 'Visitor', 'body' => 'Track HB-100004']);
        $json->assertOk()->assertJsonPath('status', 'bot');
        $this->assertStringContainsString('Out for delivery', json_encode($json->json('messages')));

        $this->getJson(route('support.messages'))->assertOk()->assertJsonStructure(['status', 'status_label', 'messages']);
        $conversation = Conversation::whereNotNull('guest_token')->latest('id')->firstOrFail();
        $this->assertSame('Visitor', $conversation->guest_name);
        $this->assertNull($conversation->customer_id);

        $handoff = $this->post(route('support.message'), ['body' => 'I need a person']);
        $handoff->assertRedirect(route('support.show'));
        $this->assertSame('waiting', $conversation->fresh()->status);
        $this->actingAs($this->staff)->post(route('staff.messages.reply', $conversation), ['body' => 'Hello visitor.'])->assertRedirect();
        $this->assertSame('assigned', $conversation->fresh()->status);
    }

    public function test_prealerts_can_be_created_and_cancelled(): void
    {
        $this->actingAs($this->ama)->post(route('customer.prealerts.store'), [
            'shop' => 'Target', 'order_ref' => 'TGT-77', 'item_description' => 'Bed sheets and towels',
            'quantity' => 2, 'carrier_tracking' => 'UPS 1Z-TEST', 'expected_arrival_date' => now()->addDays(7)->toDateString(),
        ])->assertRedirect(route('customer.prealerts.index'));
        $pre = PreAlert::where('order_ref', 'TGT-77')->firstOrFail();
        $this->assertSame('expected', $pre->status);
        $this->assertSame($this->ama->id, $pre->customer_id);

        $this->actingAs($this->ama)->post(route('customer.prealerts.cancel', $pre))->assertRedirect();
        $this->assertSame('cancelled', $pre->fresh()->status);

        $matched = PreAlert::where('status', 'matched')->where('customer_id', $this->ama->id)->firstOrFail();
        $this->actingAs($this->ama)->post(route('customer.prealerts.cancel', $matched))->assertSessionHas('error');
        $this->assertSame('matched', $matched->fresh()->status);

        $other = PreAlert::where('customer_id', $this->kofi->id)->where('status', 'expected')->firstOrFail();
        $this->actingAs($this->ama)->post(route('customer.prealerts.cancel', $other))->assertForbidden();
    }

    public function test_alert_preferences_control_channels_and_alerts_can_be_read(): void
    {
        $this->actingAs($this->ama);
        $p1 = $this->parcel('HB-100001');
        $this->post(route('customer.alerts.preferences'), [
            'prefs' => [
                'status' => ['in_app' => '1', 'email' => '1'],
                'delay' => [],
                'unpaid' => ['in_app' => '1'],
                'pickup' => ['in_app' => '1'],
                'support_reply' => ['in_app' => '1'],
            ],
        ])->assertRedirect();
        $this->assertDatabaseHas('notification_preferences', ['user_id' => $this->ama->id, 'alert_type' => 'status', 'in_app' => 1, 'sms' => 0, 'email' => 1]);
        $this->assertDatabaseHas('notification_preferences', ['user_id' => $this->ama->id, 'alert_type' => 'delay', 'in_app' => 0, 'sms' => 0, 'whatsapp' => 0, 'email' => 0]);

        $this->actingAs($this->staff)->post(route('staff.parcels.status', $p1), ['note' => 'Packed']);
        $notification = UserNotification::where('parcel_id', $p1->id)->where('alert_type', 'status')->latest('id')->firstOrFail();
        $this->assertTrue($notification->show_in_app);
        $this->assertDatabaseHas('notification_deliveries', ['notification_id' => $notification->id, 'channel' => 'in_app', 'status' => 'delivered']);
        $this->assertDatabaseHas('notification_deliveries', ['notification_id' => $notification->id, 'channel' => 'email', 'status' => 'simulated']);
        $this->assertDatabaseMissing('notification_deliveries', ['notification_id' => $notification->id, 'channel' => 'sms']);
        $this->assertDatabaseMissing('notification_deliveries', ['notification_id' => $notification->id, 'channel' => 'whatsapp']);

        $delayBefore = $this->ama->alerts()->where('parcel_id', $p1->id)->where('alert_type', 'delay')->count();
        $this->actingAs($this->staff)->post(route('staff.parcels.delay', $p1), ['action' => 'set', 'delay_reason' => 'Weather delay'])->assertRedirect();
        $this->assertSame($delayBefore, $this->ama->alerts()->where('parcel_id', $p1->id)->where('alert_type', 'delay')->count());
        $this->assertDatabaseHas('tracking_events', ['parcel_id' => $p1->id, 'event_type' => 'delay']);

        $unread = $this->ama->alerts()->where('show_in_app', true)->whereNull('read_at')->firstOrFail();
        $this->actingAs($this->ama)->get(route('customer.alerts.index'))->assertOk()->assertSee($unread->title);
        $this->actingAs($this->ama)->post(route('customer.alerts.read', $unread))->assertRedirect();
        $this->assertNotNull($unread->fresh()->read_at);
        $this->actingAs($this->ama)->post(route('customer.alerts.read-all'))->assertRedirect();
        $this->assertSame(0, $this->ama->alerts()->where('show_in_app', true)->whereNull('read_at')->count());
    }

    public function test_admin_can_manage_staff_routes_rates_and_export_reports(): void
    {
        $this->actingAs($this->admin);

        $oldAir = $this->air->rates()->firstOrFail();
        $this->post(route('admin.rates.store'), [
            'route_id' => $this->air->id, 'pricing_basis' => 'kg', 'unit_price' => 150, 'minimum_charge' => 200,
            'volumetric_divisor' => 6000, 'effective_from' => now()->toDateString(), 'is_active' => '1',
        ])->assertRedirect();
        $newAir = $this->air->rates()->where('unit_price', '150.00')->firstOrFail();
        $this->assertTrue($newAir->is_active);
        $this->assertFalse($oldAir->fresh()->is_active);

        $oldSea = $this->sea->rates()->firstOrFail();
        $this->post(route('admin.rates.store'), [
            'route_id' => $this->sea->id, 'pricing_basis' => 'cbm', 'unit_price' => 1000, 'minimum_charge' => 400,
            'volumetric_divisor' => 6000, 'effective_from' => now()->addDays(10)->toDateString(), 'is_active' => '1',
        ])->assertRedirect();
        $this->assertTrue($oldSea->fresh()->is_active);

        $wrongBasis = $this->post(route('admin.rates.store'), [
            'route_id' => $this->sea->id, 'pricing_basis' => 'kg', 'unit_price' => 10, 'minimum_charge' => 10,
            'volumetric_divisor' => 6000, 'effective_from' => now()->toDateString(), 'is_active' => '1',
        ]);
        $wrongBasis->assertSessionHasErrors('pricing_basis');

        $this->post(route('admin.schedules.store', $this->sea), [
            'route_id' => $this->sea->id, 'vessel' => 'Test Vessel', 'departure_at' => now()->addDays(20)->format('Y-m-d H:i:s'),
            'booking_cutoff_at' => now()->addDays(15)->format('Y-m-d H:i:s'), 'status' => 'scheduled',
        ])->assertRedirect();
        $this->assertDatabaseHas('sailing_schedules', ['vessel' => 'Test Vessel', 'status' => 'scheduled']);
        $this->post(route('admin.schedules.store', $this->sea), [
            'route_id' => $this->sea->id, 'vessel' => 'Bad Dates', 'departure_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'booking_cutoff_at' => now()->addDays(5)->format('Y-m-d H:i:s'), 'status' => 'scheduled',
        ])->assertSessionHasErrors('booking_cutoff_at');

        $this->post(route('admin.staff.store'), [
            'name' => 'New Staff', 'email' => 'new.staff@demo.hobort.test', 'phone' => '+233 20 999 0000',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect();
        $newStaff = User::where('email', 'new.staff@demo.hobort.test')->firstOrFail();
        $this->assertSame('staff', $newStaff->role);
        $this->post(route('admin.staff.update', $newStaff), [
            'name' => 'New Staff', 'email' => 'new.staff@demo.hobort.test', 'phone' => '+233 20 999 0000',
            'is_active' => '0', 'password' => '', 'password_confirmation' => '',
        ])->assertRedirect();
        $this->assertFalse($newStaff->fresh()->is_active);

        $this->get(route('admin.reports.index'))->assertOk()->assertSee('Test revenue')->assertSee('Alert delivery log');
        $csv = $this->get(route('admin.reports.parcels'));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('content-type'));
        $content = $csv->streamedContent();
        $this->assertStringContainsString('HB-100001', $content);
        $this->assertStringContainsString('Tracking number', $content);

        $this->get(route('admin.routes.index'))->assertOk()->assertSee('MV Gold Star');
        $this->get(route('admin.rates.index'))->assertOk()->assertSee('Rate table');
        $this->get(route('admin.staff.index'))->assertOk()->assertSee('Kwesi Staff');
    }

    public function test_password_reset_link_is_shown_instead_of_email(): void
    {
        $response = $this->post(route('password.email'), ['email' => 'ama@demo.hobort.test']);
        $response->assertSessionHas('demo_reset_link');
        $link = session('demo_reset_link');
        $token = basename(parse_url($link, PHP_URL_PATH));

        $this->get(route('password.reset', ['token' => $token, 'email' => 'ama@demo.hobort.test']))->assertOk()->assertSee('Choose a new password');
        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'ama@demo.hobort.test',
            'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewSecret123', $this->ama->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'ama@demo.hobort.test']);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'ama@demo.hobort.test',
            'password' => 'Another123', 'password_confirmation' => 'Another123',
        ])->assertSessionHasErrors('email');
    }

    public function test_private_photos_and_signatures_need_permission(): void
    {
        $photo = ParcelPhoto::firstOrFail();
        $photo->load('parcel');
        $url = route('files.photo', $photo);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->kofi)->get($url)->assertForbidden();
        $this->actingAs($this->ama)->get($url)->assertOk();
        $this->actingAs($this->staff)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();

        $proof = ProofOfDelivery::firstOrFail();
        $proof->load('parcel');
        $sigUrl = route('files.signature', $proof);
        $this->actingAs($this->kofi)->get($sigUrl)->assertForbidden();
        $this->actingAs($this->ama)->get($sigUrl)->assertOk();
        $this->actingAs($this->staff)->get($sigUrl)->assertOk();
    }
}
