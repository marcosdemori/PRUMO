<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_payment_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('mercadopago_pix_enabled')->default(false);
            $table->text('mercadopago_access_token')->nullable();
            $table->timestamps();
        });

        Schema::create('merchant_payment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30)->default('mercadopago');
            $table->string('provider_payment_id', 100)->nullable()->unique();
            $table->uuid('idempotency_key')->unique();
            $table->string('external_reference', 190)->unique();
            $table->decimal('amount', 10, 2);
            $table->string('status', 30)->default('pending');
            $table->string('provider_status', 50)->nullable();
            $table->text('qr_code')->nullable();
            $table->longText('qr_code_base64')->nullable();
            $table->text('ticket_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'status', 'created_at'], 'merchant_pay_company_status_idx');
            $table->index(['order_id', 'status'], 'merchant_pay_order_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_payment_requests');
        Schema::dropIfExists('company_payment_settings');
    }
};
