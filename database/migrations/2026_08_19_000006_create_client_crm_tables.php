<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('preferred_professional_id')->nullable()->constrained('professionals')->nullOnDelete();
            $table->unsignedSmallInteger('return_cycle_days_override')->nullable();
            $table->string('haircut_style', 180)->nullable();
            $table->string('sides_style', 180)->nullable();
            $table->string('top_style', 180)->nullable();
            $table->string('beard_style', 180)->nullable();
            $table->string('finish_style', 180)->nullable();
            $table->text('product_preferences')->nullable();
            $table->text('service_notes')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'preferred_professional_id']);
        });

        Schema::create('client_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 40)->default('local');
            $table->string('path');
            $table->string('caption', 180)->nullable();
            $table->date('taken_at')->nullable();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'client_id', 'created_at']);
        });

        Schema::create('client_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->enum('note_type', ['general', 'service', 'contact'])->default('general');
            $table->text('content');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'client_id', 'created_at']);
        });

        Schema::create('client_contact_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->enum('channel', ['whatsapp', 'phone', 'email', 'in_person', 'other']);
            $table->enum('direction', ['outbound', 'inbound'])->default('outbound');
            $table->string('subject', 180)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('contacted_at');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'client_id', 'contacted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_contact_logs');
        Schema::dropIfExists('client_notes');
        Schema::dropIfExists('client_photos');
        Schema::dropIfExists('client_preferences');
    }
};
