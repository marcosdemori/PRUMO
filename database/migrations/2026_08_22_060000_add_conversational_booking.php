<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automation_settings', function (Blueprint $table) {
            $table->boolean('conversation_enabled')->default(false)->after('waitlist_enabled');
            $table->text('conversation_token')->nullable()->after('webhook_token');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE message_outbox MODIFY type ENUM('confirmation','reminder_24h','reminder_2h','recovery','birthday','waitlist','conversation') NOT NULL");
        }

        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->string('state', 40)->default('idle');
            $table->json('context')->nullable();
            $table->string('last_inbound_id', 190)->nullable();
            $table->text('last_response')->nullable();
            $table->timestamp('last_inbound_at')->nullable();
            $table->timestamp('last_outbound_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'phone']);
            $table->index(['company_id', 'expires_at']);
        });

        Schema::create('whatsapp_inbound_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('message_id', 190);
            $table->string('phone', 20);
            $table->text('response')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();
            $table->unique(['company_id', 'message_id']);
            $table->index(['company_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_inbound_events');
        Schema::dropIfExists('whatsapp_conversations');
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE message_outbox MODIFY type ENUM('confirmation','reminder_24h','reminder_2h','recovery','birthday','waitlist') NOT NULL");
        }
        Schema::table('automation_settings', function (Blueprint $table) {
            $table->dropColumn(['conversation_enabled', 'conversation_token']);
        });
    }
};
