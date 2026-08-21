<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('saas_referrals', function(Blueprint $t){$t->id();$t->foreignId('company_id')->nullable();$t->string('code')->unique();$t->unsignedInteger('conversions')->default(0);$t->timestamps();});}
 public function down(): void { Schema::dropIfExists('saas_referrals');}
};
