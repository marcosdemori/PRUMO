<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('saas_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type',80);
            $table->string('version',40);
            $table->timestamp('accepted_at');
            $table->timestamps();
            $table->index(['company_id','type']);
        });

        Schema::create('saas_subscription_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('event',80);
            $table->string('status',40)->default('created');
            $table->json('payload')->nullable();
            $table->timestamps();
            $table->index(['company_id','event']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('saas_subscription_events');
        Schema::dropIfExists('saas_consents');
    }
};
