<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::create('saas_notifications', function(Blueprint $table){ $table->id(); $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('type'); $table->string('subject'); $table->text('message'); $table->string('status')->default('pending'); $table->timestamp('sent_at')->nullable(); $table->text('error')->nullable(); $table->json('metadata')->nullable(); $table->timestamps(); }); } public function down(): void { Schema::dropIfExists('saas_notifications'); } };
