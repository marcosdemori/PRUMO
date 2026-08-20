<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->decimal('monthly_price', 12, 2)->default(0);
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->unsignedSmallInteger('max_branches')->nullable();
            $table->unsignedSmallInteger('max_users')->nullable();
            $table->unsignedSmallInteger('max_professionals')->nullable();
            $table->unsignedInteger('max_monthly_appointments')->nullable();
            $table->json('features')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('platform_admins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('super_admin')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('company_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('saas_plan_id')->nullable()->constrained('saas_plans')->nullOnDelete();
            $table->enum('status', ['trial', 'active', 'past_due', 'suspended', 'cancelled'])->default('trial');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('grace_until')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('manual_notes')->nullable();
            $table->foreignId('updated_by_platform_admin_id')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'current_period_end']);
        });

        Schema::create('platform_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_admin_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100);
            $table->string('entity_type', 100)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['company_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });

        $legacyPlanId = DB::table('saas_plans')->insertGetId([
            'name' => 'Legado',
            'slug' => 'legacy',
            'description' => 'Plano de compatibilidade para empresas existentes antes da v0.8.0.',
            'monthly_price' => 0,
            'trial_days' => 0,
            'features' => json_encode(['legacy' => true]),
            'active' => false,
            'sort_order' => 999,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (DB::table('companies')->select('id')->get() as $company) {
            DB::table('company_subscriptions')->insert([
                'company_id' => $company->id,
                'saas_plan_id' => $legacyPlanId,
                'status' => 'active',
                'started_at' => now(),
                'current_period_start' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_audit_logs');
        Schema::dropIfExists('company_subscriptions');
        Schema::dropIfExists('platform_admins');
        Schema::dropIfExists('saas_plans');
    }
};
