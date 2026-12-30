<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('freight_mode', 10); // air or sea
            $table->string('origin');
            $table->string('destination');
            $table->unsignedSmallInteger('transit_days')->default(7);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sailing_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('routes')->cascadeOnDelete();
            $table->string('vessel');
            $table->dateTime('departure_at');
            $table->dateTime('booking_cutoff_at');
            $table->string('status', 20)->default('scheduled'); // scheduled, delayed, departed, cancelled
            $table->timestamps();
            $table->index(['departure_at', 'status']);
        });

        Schema::create('rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('routes')->cascadeOnDelete();
            $table->string('pricing_basis', 10)->default('kg'); // kg for air, cbm for sea
            $table->decimal('unit_price', 10, 2);
            $table->decimal('minimum_charge', 10, 2)->default(0);
            $table->unsignedInteger('volumetric_divisor')->default(6000);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['route_id', 'is_active', 'effective_from']);
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('route_id')->constrained('routes')->restrictOnDelete();
            $table->foreignId('rate_id')->nullable()->constrained('rates')->nullOnDelete();
            $table->decimal('weight_kg', 10, 2);
            $table->decimal('length_cm', 8, 2);
            $table->decimal('width_cm', 8, 2);
            $table->decimal('height_cm', 8, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('pricing_basis', 10);
            $table->decimal('chargeable_quantity', 12, 3);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('minimum_charge', 10, 2);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('GHS');
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pre_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->string('shop');
            $table->string('order_ref');
            $table->text('item_description');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('carrier_tracking')->nullable();
            $table->date('expected_arrival_date');
            $table->string('status', 20)->default('expected'); // expected, matched, cancelled
            $table->timestamps();
        });

        Schema::create('parcels', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number', 24)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('route_id')->constrained('routes')->restrictOnDelete();
            $table->foreignId('pre_alert_id')->nullable()->constrained('pre_alerts')->nullOnDelete();
            $table->foreignId('parent_parcel_id')->nullable()->constrained('parcels')->nullOnDelete();
            $table->text('description');
            $table->decimal('actual_weight_kg', 10, 2);
            $table->decimal('length_cm', 8, 2)->nullable();
            $table->decimal('width_cm', 8, 2)->nullable();
            $table->decimal('height_cm', 8, 2)->nullable();
            $table->decimal('volume_cbm', 12, 6)->default(0);
            $table->string('pricing_basis', 10)->default('kg');
            $table->decimal('chargeable_quantity', 12, 3)->default(0);
            $table->decimal('quoted_amount', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2)->default(0);
            $table->string('currency', 3)->default('GHS');
            $table->string('status', 30)->default('received')->index();
            $table->boolean('is_delayed')->default(false);
            $table->text('delay_reason')->nullable();
            $table->string('payment_status', 20)->default('unpaid'); // unpaid, paid, consolidated
            $table->boolean('is_consolidated')->default(false);
            $table->dateTime('received_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->string('delivery_otp_hash')->nullable();
            $table->dateTime('delivery_otp_expires_at')->nullable();
            $table->dateTime('delivery_otp_used_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'status']);
            $table->index('created_at');
        });

        Schema::create('consolidations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('route_id')->constrained('routes')->restrictOnDelete();
            $table->foreignId('master_parcel_id')->nullable()->constrained('parcels')->nullOnDelete();
            $table->string('status', 20)->default('requested'); // requested, packed, cancelled
            $table->decimal('separate_total', 12, 2);
            $table->decimal('combined_total', 12, 2);
            $table->decimal('estimated_saving', 12, 2);
            $table->string('currency', 3)->default('GHS');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('staff_note')->nullable();
            $table->timestamps();
        });

        Schema::table('parcels', function (Blueprint $table) {
            $table->foreignId('consolidation_id')->nullable()->after('parent_parcel_id')
                ->constrained('consolidations')->nullOnDelete();
        });

        Schema::table('pre_alerts', function (Blueprint $table) {
            $table->foreignId('parcel_id')->nullable()->after('customer_id')
                ->constrained('parcels')->nullOnDelete();
        });

        Schema::create('consolidation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consolidation_id')->constrained('consolidations')->cascadeOnDelete();
            $table->foreignId('parcel_id')->constrained('parcels')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained('parcels')->cascadeOnDelete();
            $table->string('event_type', 20)->default('status'); // status, delay, note
            $table->string('status', 30)->nullable();
            $table->text('note')->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_public')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['parcel_id', 'occurred_at']);
        });

        Schema::create('parcel_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained('parcels')->cascadeOnDelete();
            $table->string('kind', 20)->default('arrival');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('proofs_of_delivery', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->unique()->constrained('parcels')->cascadeOnDelete();
            $table->string('method', 16); // signature or otp
            $table->string('recipient_name');
            $table->string('signature_path')->nullable();
            $table->string('signature_text')->nullable();
            $table->string('otp_hash')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('delivered_at');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained('parcels')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('GHS');
            $table->string('method', 20); // mobile_money or card
            $table->string('provider', 30)->default('demo');
            $table->string('provider_ref', 60)->unique();
            $table->string('status', 20)->default('paid');
            $table->boolean('is_test')->default(true);
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->index('paid_at');
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->string('receipt_number', 40)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('GHS');
            $table->dateTime('issued_at');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parcel_id')->nullable()->constrained('parcels')->nullOnDelete();
            $table->string('alert_type', 30);
            $table->string('title');
            $table->text('body');
            $table->boolean('show_in_app')->default(true);
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'show_in_app', 'read_at']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('alert_type', 30);
            $table->boolean('in_app')->default(true);
            $table->boolean('sms')->default(true);
            $table->boolean('whatsapp')->default(true);
            $table->boolean('email')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'alert_type']);
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parcel_id')->nullable()->constrained('parcels')->nullOnDelete();
            $table->string('alert_type', 30);
            $table->string('channel', 20);
            $table->string('destination')->nullable();
            $table->string('status', 20); // delivered or simulated or skipped
            $table->string('provider', 30)->nullable();
            $table->string('provider_ref', 60)->nullable();
            $table->string('error')->nullable();
            $table->dateTime('attempted_at');
            $table->timestamps();
            $table->index(['channel', 'status']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_token', 80)->nullable()->unique();
            $table->string('guest_name')->nullable();
            $table->string('subject')->nullable();
            $table->string('status', 20)->default('bot'); // bot, waiting, assigned, closed
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->string('sender_type', 20); // customer, guest, staff, system
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('entity_type', 80)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->jsonb('meta')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('proofs_of_delivery');
        Schema::dropIfExists('parcel_photos');
        Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('consolidation_items');
        Schema::dropIfExists('parcels');
        Schema::dropIfExists('consolidations');
        Schema::dropIfExists('pre_alerts');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('rates');
        Schema::dropIfExists('sailing_schedules');
        Schema::dropIfExists('routes');
    }
};
