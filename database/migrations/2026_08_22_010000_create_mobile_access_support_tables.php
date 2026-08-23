<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mobile_access_codes', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 30);
            $table->unsignedBigInteger('subject_id');
            $table->string('purpose', 30);
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['subject_type','subject_id','purpose'], 'mobile_access_code_subject_unique');
            $table->index(['expires_at','purpose'], 'mobile_access_code_expiry_idx');
        });

        Schema::create('mobile_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_app_account_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('push_token', 255)->unique();
            $table->string('platform', 20)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->index(['company_id','active'], 'mobile_device_company_active_idx');
        });

        Schema::create('mobile_push_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->string('event', 40);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['appointment_id','event'], 'mobile_push_appointment_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_push_logs');
        Schema::dropIfExists('mobile_devices');
        Schema::dropIfExists('mobile_access_codes');
    }
};
