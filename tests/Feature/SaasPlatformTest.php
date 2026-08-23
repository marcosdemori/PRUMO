<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\PlatformAdmin;
use App\Models\Professional;
use App\Models\SaasPlan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaasPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_is_redirected_to_platform_dashboard_after_login(): void
    {
        $this->seed(DemoSeeder::class);
        $response = $this->post('/login', ['email'=>'plataforma@prumo.local','password'=>'Prumo@123']);
        $response->assertRedirect(route('platform.dashboard'));
    }

    public function test_tenant_cannot_open_platform_admin(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email','admin@prumo.local')->firstOrFail();
        $this->actingAs($user)->get(route('platform.dashboard'))->assertForbidden();
    }

    public function test_suspended_subscription_blocks_tenant_and_public_booking(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug','barbearia-modelo')->firstOrFail();
        CompanySubscription::where('company_id',$company->id)->update(['status'=>'suspended','suspended_at'=>now()]);
        $user = User::where('company_id',$company->id)->where('role','owner')->firstOrFail();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('account.status'));
        $this->get(route('booking.show',$company))->assertNotFound();
    }

    public function test_professional_limit_is_enforced_by_plan(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug','barbearia-modelo')->firstOrFail();
        $subscription = CompanySubscription::where('company_id',$company->id)->firstOrFail();
        $plan = SaasPlan::findOrFail($subscription->saas_plan_id);
        $plan->update(['max_professionals'=>Professional::where('company_id',$company->id)->where('active',true)->count()]);
        $user = User::where('company_id',$company->id)->where('role','owner')->firstOrFail();

        $this->actingAs($user)->post(route('professionals.store'), ['name'=>'Novo Profissional','commission_value'=>50])
            ->assertSessionHasErrors('plan');
    }


    public function test_user_and_branch_limits_are_enforced(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug','barbearia-modelo')->firstOrFail();
        $subscription = CompanySubscription::where('company_id',$company->id)->firstOrFail();
        $plan = SaasPlan::findOrFail($subscription->saas_plan_id);
        $plan->update([
            'max_users'=>User::where('company_id',$company->id)->where('active',true)->count(),
            'max_branches'=>\App\Models\Branch::where('company_id',$company->id)->where('active',true)->count(),
        ]);
        $user = User::where('company_id',$company->id)->where('role','owner')->firstOrFail();

        $this->actingAs($user)->post(route('settings.users.store'), [
            'name'=>'Recepção Extra','email'=>'recepcao.extra@example.com','password'=>'SenhaForte@123','branch_id'=>$user->branch_id,'role'=>'reception',
        ])->assertSessionHasErrors('plan');
        $this->actingAs($user)->post(route('settings.branches.store'), ['name'=>'Unidade Extra'])
            ->assertSessionHasErrors('plan');
    }

    public function test_platform_onboarding_creates_company_owner_and_subscription(): void
    {
        $this->seed(DemoSeeder::class);
        $platformUser = User::where('email','plataforma@prumo.local')->firstOrFail();
        $this->assertTrue(PlatformAdmin::where('user_id',$platformUser->id)->where('active',true)->exists());
        $plan = SaasPlan::where('slug','starter')->firstOrFail();

        $response = $this->actingAs($platformUser)->post(route('platform.companies.store'), [
            'name'=>'Barbearia Nova','slug'=>'barbearia-nova','branch_name'=>'Unidade Principal','owner_name'=>'Dono Novo',
            'owner_email'=>'dono.novo@example.com','owner_password'=>'SenhaForte@123','saas_plan_id'=>$plan->id,'start_as'=>'trial',
        ]);

        $company = Company::where('slug','barbearia-nova')->firstOrFail();
        $response->assertRedirect(route('platform.companies.show',$company));
        $this->assertDatabaseHas('users',['company_id'=>$company->id,'email'=>'dono.novo@example.com','role'=>'owner']);
        $this->assertDatabaseHas('company_subscriptions',['company_id'=>$company->id,'saas_plan_id'=>$plan->id,'status'=>'trial']);
    }
}
