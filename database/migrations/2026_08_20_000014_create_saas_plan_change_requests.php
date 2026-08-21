<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('saas_plan_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('current_plan_id')->nullable()->constrained('saas_plans')->nullOnDelete();
            $table->foreignId('requested_plan_id')->constrained('saas_plans')->restrictOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 30)->default('pending');
            $table->text('message')->nullable();
            $table->foreignId('reviewed_by_platform_admin_id')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'status']);
            $table->index(['requested_plan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_plan_change_requests');
    }
};
