<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('saas_checkouts', function(Blueprint $t){$t->id();$t->foreignId('company_id')->constrained()->cascadeOnDelete();$t->foreignId('saas_plan_id')->constrained()->cascadeOnDelete();$t->string('status')->default('pending');$t->string('gateway')->default('manual');$t->string('external_id')->nullable();$t->decimal('amount',10,2)->default(0);$t->timestamp('paid_at')->nullable();$t->json('metadata')->nullable();$t->timestamps();}); } public function down(): void { Schema::dropIfExists('saas_checkouts'); }};
