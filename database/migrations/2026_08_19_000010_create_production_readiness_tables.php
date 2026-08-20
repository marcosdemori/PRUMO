<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_login_at')->nullable()->after('active');
            $table->string('last_login_ip',45)->nullable()->after('last_login_at');
            $table->index(['company_id','role','active'],'users_company_role_active_idx');
        });

        Schema::create('tenant_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('route_name',150)->nullable();
            $table->string('method',10);
            $table->string('path',500);
            $table->string('ip_address',45)->nullable();
            $table->string('user_agent',500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['company_id','created_at'],'tenant_audit_company_created_idx');
            $table->index(['user_id','created_at'],'tenant_audit_user_created_idx');
        });

        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email',190)->nullable();
            $table->string('event',80);
            $table->string('ip_address',45)->nullable();
            $table->string('user_agent',500)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['company_id','created_at'],'security_events_company_created_idx');
            $table->index(['event','created_at'],'security_events_event_created_idx');
            $table->index(['email','created_at'],'security_events_email_created_idx');
        });

        Schema::create('data_privacy_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type',['export','anonymize']);
            $table->enum('status',['completed','blocked','cancelled'])->default('completed');
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['company_id','type','created_at'],'privacy_company_type_created_idx');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->index(['company_id','active','created_at'],'clients_company_active_created_idx');
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['company_id','status','scheduled_at'],'appointments_company_status_scheduled_idx');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['company_id','closed_at'],'orders_company_closed_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex('orders_company_closed_idx'));
        Schema::table('appointments', fn (Blueprint $table) => $table->dropIndex('appointments_company_status_scheduled_idx'));
        Schema::table('clients', fn (Blueprint $table) => $table->dropIndex('clients_company_active_created_idx'));
        Schema::dropIfExists('data_privacy_requests');
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('tenant_audit_logs');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_company_role_active_idx');
            $table->dropColumn(['last_login_at','last_login_ip']);
        });
    }
};
