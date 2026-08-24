<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('public_phone', 30)->nullable();
            $table->string('public_whatsapp', 30)->nullable();
            $table->string('public_email', 150)->nullable();
            $table->string('city', 100)->nullable();
            $table->char('state', 2)->nullable();
            $table->string('tagline', 160)->nullable();
            $table->text('booking_intro')->nullable();
            $table->boolean('booking_enabled')->default(true);
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->foreignId('onboarding_completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['booking_enabled', 'onboarding_completed_at']);
        });

        foreach (\App\Support\SaasPlanCatalog::plans() as $slug => $plan) {
            if (! DB::table('saas_plans')->where('slug',$slug)->exists()) {
                DB::table('saas_plans')->insert([...$plan,'slug'=>$slug,'features'=>json_encode($plan['features'] ?? []),'created_at'=>now(),'updated_at'=>now()]);
            }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('company_profiles');
    }
};
