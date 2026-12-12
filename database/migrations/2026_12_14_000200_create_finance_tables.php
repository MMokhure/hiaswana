<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_payments', function (Blueprint $table) {
            $table->string('receipt_number', 30)->nullable()->unique()->after('reference');
            $table->string('source', 20)->default('manual')->after('payment_method'); // manual, website, online
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('donor_name');
            $table->string('donor_email')->nullable();
            $table->string('donor_phone', 40)->nullable();
            $table->string('organisation')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 8)->default('BWP');
            $table->string('payment_method')->nullable();
            $table->string('source', 20)->default('manual');
            $table->string('reference')->nullable();
            $table->string('purpose')->nullable();
            $table->date('received_on');
            $table->string('receipt_number', 30)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('received_on');
        });

        // One row per attempt to pay through the PayGate gateway.
        Schema::create('online_payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();      // our REFERENCE sent to PayGate
            $table->string('pay_request_id', 64)->nullable()->index();
            $table->string('purpose', 20);                  // membership, donation
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payer_name');
            $table->string('payer_email');
            $table->string('membership_number', 30)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 8)->default('BWP');
            $table->string('status', 20)->default('initiated'); // initiated, paid, declined, cancelled, failed
            $table->string('transaction_id', 64)->nullable();
            $table->string('result_desc')->nullable();
            $table->json('gateway_data')->nullable();
            $table->foreignId('membership_payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('donation_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_payments');
        Schema::dropIfExists('donations');
        Schema::table('membership_payments', function (Blueprint $table) {
            $table->dropUnique(['receipt_number']);
            $table->dropColumn(['receipt_number', 'source']);
        });
    }
};
