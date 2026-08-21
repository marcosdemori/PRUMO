<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('saas_payment_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 40);
            $table->string('event_id', 120);
            $table->string('event_type', 80)->nullable();
            $table->string('resource_id', 120)->nullable();
            $table->string('status', 40)->default('received');
            $table->json('payload')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['gateway','event_id']);
            $table->index(['gateway','resource_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('saas_payment_webhooks'); }
};
