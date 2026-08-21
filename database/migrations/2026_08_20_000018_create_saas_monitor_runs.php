<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('saas_monitor_runs', function(Blueprint $table){$table->id();$table->unsignedInteger('alerts_created')->default(0);$table->json('metadata')->nullable();$table->timestamps();}); }
 public function down(): void { Schema::dropIfExists('saas_monitor_runs'); }
};
