<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(true);
            $table->decimal('points_per_currency', 8, 2)->default(1);
            $table->decimal('currency_per_point', 10, 4)->default(0.10);
            $table->unsignedInteger('minimum_redeem_points')->default(50);
            $table->unsignedInteger('referrer_reward_points')->default(50);
            $table->unsignedInteger('referred_reward_points')->default(25);
            $table->timestamps();
        });

        Schema::create('loyalty_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $table->integer('points_balance')->default(0);
            $table->unsignedBigInteger('lifetime_earned')->default(0);
            $table->timestamps();
            $table->index(['company_id', 'points_balance']);
        });

        Schema::create('service_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->unsignedSmallInteger('validity_days')->default(90);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['company_id', 'active']);
        });

        Schema::create('service_package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('service_packages')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
            $table->unique(['package_id', 'service_id']);
        });

        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->unsignedSmallInteger('cycle_days')->default(30);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['company_id', 'active']);
        });

        Schema::create('membership_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity_per_cycle');
            $table->timestamps();
            $table->unique(['membership_plan_id', 'service_id']);
        });

        Schema::create('recurrence_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->enum('sale_type', ['package', 'membership']);
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'pix', 'debit_card', 'credit_card', 'bank_transfer', 'other']);
            $table->foreignId('cash_register_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('paid_at');
            $table->foreignId('sold_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'paid_at']);
        });

        Schema::create('client_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('service_packages')->restrictOnDelete();
            $table->foreignId('recurrence_sale_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['active', 'exhausted', 'expired', 'cancelled'])->default('active');
            $table->timestamp('purchased_at');
            $table->date('expires_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'client_id', 'status']);
        });

        Schema::create('client_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('recurrence_sale_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['active', 'paused', 'cancelled', 'expired'])->default('active');
            $table->date('started_at');
            $table->date('current_period_start');
            $table->date('current_period_end');
            $table->boolean('auto_renew')->default(false);
            $table->timestamps();
            $table->index(['company_id', 'client_id', 'status']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->enum('discount_type', ['percentage', 'fixed']);
            $table->decimal('discount_value', 12, 2);
            $table->decimal('minimum_order_value', 12, 2)->default(0);
            $table->decimal('maximum_discount', 12, 2)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->unsignedInteger('max_per_client')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'code']);
        });

        Schema::create('order_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['coupon', 'package', 'membership', 'loyalty']);
            $table->decimal('amount', 12, 2);
            $table->string('description', 180);
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_membership_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('loyalty_points')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'type']);
        });

        Schema::create('benefit_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_membership_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
            $table->index(['company_id', 'service_id']);
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coupon_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('discount_amount', 12, 2);
            $table->timestamp('redeemed_at');
            $table->timestamps();
            $table->index(['coupon_id', 'client_id']);
        });

        Schema::create('loyalty_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('points');
            $table->integer('balance_after');
            $table->enum('type', ['earn', 'redeem', 'referral', 'adjustment']);
            $table->string('reason', 180);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'client_id', 'created_at']);
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referrer_client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('referred_client_id')->unique()->constrained('clients')->cascadeOnDelete();
            $table->string('code', 24);
            $table->enum('status', ['pending', 'rewarded', 'cancelled'])->default('pending');
            $table->foreignId('rewarded_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('rewarded_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'code']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('discount_amount'));
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('loyalty_movements');
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('benefit_usages');
        Schema::dropIfExists('order_adjustments');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('client_memberships');
        Schema::dropIfExists('client_packages');
        Schema::dropIfExists('recurrence_sales');
        Schema::dropIfExists('membership_plan_items');
        Schema::dropIfExists('membership_plans');
        Schema::dropIfExists('service_package_items');
        Schema::dropIfExists('service_packages');
        Schema::dropIfExists('loyalty_accounts');
        Schema::dropIfExists('loyalty_settings');
    }
};
