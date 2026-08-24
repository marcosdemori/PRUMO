<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_billing_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('mercadopago_enabled')->nullable();
            $table->boolean('recurring_enabled')->nullable();
            $table->text('mercadopago_access_token')->nullable();
            $table->text('mercadopago_webhook_secret')->nullable();
            $table->unsignedInteger('webhook_tolerance_seconds')->nullable();
            $table->unsignedSmallInteger('invoice_lead_days')->nullable();
            $table->unsignedSmallInteger('grace_days')->nullable();
            $table->timestamp('last_connection_test_at')->nullable();
            $table->string('last_connection_test_status', 20)->nullable();
            $table->string('last_connection_test_message', 500)->nullable();
            $table->timestamp('last_monitor_run_at')->nullable();
            $table->string('last_monitor_status', 20)->nullable();
            $table->json('last_monitor_summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_billing_settings');
    }
};
