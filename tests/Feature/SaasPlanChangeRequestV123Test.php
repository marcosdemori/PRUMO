<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\SaasPlan;
use App\Models\SaasPlanChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaasPlanChangeRequestV123Test extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_request_a_different_plan_without_changing_subscription(): void
    {
        $company = Company::create(['name'=>'Teste','slug'=>'teste','active'=>true]);
        $current = SaasPlan::create(['name'=>'Base','slug'=>'base','monthly_price'=>49,'trial_days'=>0,'active'=>true,'sort_order'=>1]);
        $target = SaasPlan::create(['name'=>'Pro','slug'=>'pro','monthly_price'=>99,'trial_days'=>0,'active'=>true,'sort_order'=>2]);
        $subscription = CompanySubscription::create(['company_id'=>$company->id,'saas_plan_id'=>$current->id,'status'=>'active','started_at'=>now()]);
        $user = User::create(['company_id'=>$company->id,'name'=>'Owner','email'=>'owner@example.test','password'=>'secret','role'=>'owner','active'=>true]);

        $this->actingAs($user)->post(route('account.plan.change-request'), ['saas_plan_id'=>$target->id])->assertRedirect();

        $this->assertDatabaseHas('saas_plan_change_requests', ['company_id'=>$company->id,'current_plan_id'=>$current->id,'requested_plan_id'=>$target->id,'status'=>'pending']);
        $this->assertSame($current->id, $subscription->fresh()->saas_plan_id);
    }

    public function test_same_plan_is_rejected(): void
    {
        $company = Company::create(['name'=>'Teste','slug'=>'teste','active'=>true]);
        $plan = SaasPlan::create(['name'=>'Base','slug'=>'base','monthly_price'=>49,'trial_days'=>0,'active'=>true,'sort_order'=>1]);
        CompanySubscription::create(['company_id'=>$company->id,'saas_plan_id'=>$plan->id,'status'=>'active','started_at'=>now()]);
        $user = User::create(['company_id'=>$company->id,'name'=>'Owner','email'=>'owner@example.test','password'=>'secret','role'=>'owner','active'=>true]);

        $this->actingAs($user)->from(route('account.plan'))->post(route('account.plan.change-request'), ['saas_plan_id'=>$plan->id])->assertSessionHasErrors('saas_plan_id');
        $this->assertSame(0, SaasPlanChangeRequest::count());
    }
}
