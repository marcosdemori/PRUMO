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

        $plans = [
            ['name'=>'Starter','slug'=>'starter','description'=>'Para profissionais e operações compactas.','monthly_price'=>49,'trial_days'=>7,'max_branches'=>1,'max_users'=>3,'max_professionals'=>2,'max_monthly_appointments'=>300,'sort_order'=>10],
            ['name'=>'Profissional','slug'=>'profissional','description'=>'Para barbearias com equipe e rotina de gestão completa.','monthly_price'=>89,'trial_days'=>7,'max_branches'=>2,'max_users'=>10,'max_professionals'=>8,'max_monthly_appointments'=>1500,'sort_order'=>20],
            ['name'=>'Rede','slug'=>'rede','description'=>'Para operações com mais unidades e equipes maiores.','monthly_price'=>149,'trial_days'=>7,'max_branches'=>10,'max_users'=>50,'max_professionals'=>40,'max_monthly_appointments'=>10000,'sort_order'=>30],
        ];
        foreach ($plans as $plan) {
            if (! DB::table('saas_plans')->where('slug',$plan['slug'])->exists()) {
                DB::table('saas_plans')->insert([...$plan,'features'=>json_encode(['commercial'=>true]),'active'=>true,'created_at'=>now(),'updated_at'=>now()]);
            }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('company_profiles');
    }
};
