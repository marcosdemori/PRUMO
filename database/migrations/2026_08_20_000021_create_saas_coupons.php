<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('saas_coupons', function(Blueprint $t){$t->id();$t->string('code')->unique();$t->decimal('discount_percent',5,2)->default(0);$t->boolean('active')->default(true);$t->timestamp('expires_at')->nullable();$t->timestamps();});}
 public function down(): void { Schema::dropIfExists('saas_coupons');}
};
