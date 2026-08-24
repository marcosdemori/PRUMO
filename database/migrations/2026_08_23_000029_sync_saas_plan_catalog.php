<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (\App\Support\SaasPlanCatalog::plans() as $slug => $plan) {
            DB::table('saas_plans')->where('slug',$slug)->update([
                'name'=>$plan['name'],
                'description'=>$plan['description'],
                'monthly_price'=>$plan['monthly_price'],
                'trial_days'=>$plan['trial_days'],
                'max_branches'=>$plan['max_branches'],
                'max_users'=>$plan['max_users'],
                'max_professionals'=>$plan['max_professionals'],
                'max_monthly_appointments'=>$plan['max_monthly_appointments'],
                'features'=>json_encode($plan['features'] ?? []),
                'active'=>$plan['active'],
                'sort_order'=>$plan['sort_order'],
                'updated_at'=>now(),
            ]);
        }
    }

    public function down(): void
    {
        // O catálogo comercial anterior já era inconsistente entre migration e DemoSeeder.
        // Não restauramos regras divergentes em rollback.
    }
};
