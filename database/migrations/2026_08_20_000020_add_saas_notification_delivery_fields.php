<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('saas_notifications', function(Blueprint $table){ if(!Schema::hasColumn('saas_notifications','attempts')) $table->unsignedInteger('attempts')->default(0); }); }
 public function down(): void { Schema::table('saas_notifications', function(Blueprint $table){ $table->dropColumn('attempts'); }); }
};
