<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('timezone')->default('Asia/Colombo')->after('address');
            $table->text('cancellation_policy')->nullable()->after('tax_percent');
            $table->unsignedSmallInteger('pending_hold_hours')->default(24)->after('cancellation_policy');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('external_reference')->nullable()->after('source');
            $table->decimal('commission_amount', 12, 2)->default(0)->after('extras_total');
            $table->decimal('expected_payout', 12, 2)->nullable()->after('commission_amount');
            $table->boolean('is_manual_external')->default(false)->after('expected_payout');
        });

        Schema::create('room_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->string('reason');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 8)->default('LKR');
            $table->string('method')->default('cash'); // cash, bank_transfer, card, online, ota_virtual_card, other
            $table->string('type')->default('full'); // deposit, partial, full, refund, additional_charge
            $table->string('transaction_ref')->nullable();
            $table->boolean('is_ota_collected')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('room_blocks');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['external_reference', 'commission_amount', 'expected_payout', 'is_manual_external']);
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['timezone', 'cancellation_policy', 'pending_hold_hours']);
        });
    }
};
