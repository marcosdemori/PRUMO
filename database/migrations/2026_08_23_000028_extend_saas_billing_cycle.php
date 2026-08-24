<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->string('billing_mode', 20)->default('manual')->after('status');
            $table->string('billing_gateway', 40)->nullable()->after('billing_mode');
            $table->string('gateway_subscription_id', 120)->nullable()->after('billing_gateway');
            $table->string('gateway_subscription_status', 40)->nullable()->after('gateway_subscription_id');
            $table->timestamp('next_billing_at')->nullable()->after('gateway_subscription_status');
            $table->timestamp('last_billing_sync_at')->nullable()->after('next_billing_at');
            $table->index(['billing_gateway', 'gateway_subscription_id'], 'company_subscriptions_gateway_idx');
            $table->unique('gateway_subscription_id', 'company_subscriptions_gateway_subscription_unique');
        });

        Schema::table('saas_invoices', function (Blueprint $table) {
            $table->foreignId('saas_plan_id')->nullable()->after('company_id')->constrained('saas_plans')->nullOnDelete();
            $table->date('period_start')->nullable()->after('amount');
            $table->date('period_end')->nullable()->after('period_start');
            $table->string('gateway', 40)->nullable()->after('paid_at');
            $table->string('external_id', 120)->nullable()->after('gateway');
            $table->json('metadata')->nullable()->after('external_id');
            $table->index(['company_id', 'status', 'due_date'], 'saas_invoices_company_status_due_idx');
            $table->unique(['gateway', 'external_id'], 'saas_invoices_gateway_external_unique');
            $table->unique(['company_id', 'period_start'], 'saas_invoices_company_period_unique');
        });

        Schema::table('saas_checkouts', function (Blueprint $table) {
            $table->foreignId('saas_invoice_id')->nullable()->after('saas_plan_id')->constrained('saas_invoices')->nullOnDelete();
            $table->index(['company_id', 'saas_invoice_id', 'status'], 'saas_checkouts_invoice_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('saas_checkouts', function (Blueprint $table) {
            $table->dropIndex('saas_checkouts_invoice_status_idx');
            $table->dropConstrainedForeignId('saas_invoice_id');
        });

        Schema::table('saas_invoices', function (Blueprint $table) {
            $table->dropUnique('saas_invoices_company_period_unique');
            $table->dropUnique('saas_invoices_gateway_external_unique');
            $table->dropIndex('saas_invoices_company_status_due_idx');
            $table->dropColumn(['period_start', 'period_end', 'gateway', 'external_id', 'metadata']);
            $table->dropConstrainedForeignId('saas_plan_id');
        });

        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->dropUnique('company_subscriptions_gateway_subscription_unique');
            $table->dropIndex('company_subscriptions_gateway_idx');
            $table->dropColumn([
                'billing_mode', 'billing_gateway', 'gateway_subscription_id',
                'gateway_subscription_status', 'next_billing_at', 'last_billing_sync_at',
            ]);
        });
    }
};
