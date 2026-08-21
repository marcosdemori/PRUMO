<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('enterprise_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('event');
            $table->string('severity')->default('info');
            $table->json('context')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();
        });

        Schema::create('backup_restore_runs', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('backup');
            $table->string('status')->default('pending');
            $table->string('checksum')->nullable();
            $table->text('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_restore_runs');
        Schema::dropIfExists('enterprise_audit_events');
    }
};
