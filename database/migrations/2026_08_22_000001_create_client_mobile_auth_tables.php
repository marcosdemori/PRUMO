<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_app_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('email', 190);
            $table->string('password');
            $table->boolean('active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'email'], 'client_app_company_email_unique');
            $table->index(['company_id', 'active']);
        });

        Schema::create('client_app_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_app_account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100)->default('mobile');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['client_app_account_id', 'expires_at'], 'client_app_token_expiry_idx');
        });

        Schema::create('client_app_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_app_account_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_app_verifications');
        Schema::dropIfExists('client_app_tokens');
        Schema::dropIfExists('client_app_accounts');
    }
};
