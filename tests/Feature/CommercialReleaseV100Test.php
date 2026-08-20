<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Services\CommercialReadinessService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercialReleaseV100Test extends TestCase
{
    use RefreshDatabase;

    public function test_landing_is_public_and_login_remains_separate(): void
    {
        $this->seed(DemoSeeder::class);
        $this->get(route('landing'))->assertOk()->assertSee('Sua barbearia sob controle.')->assertSee('Conhecer planos');
        $this->get(route('login'))->assertOk()->assertSee('Bem-vindo ao PRUMO');
    }

    public function test_owner_can_open_and_complete_onboarding(): void
    {
        $this->seed(DemoSeeder::class);
        $owner=User::where('email','admin@prumo.local')->firstOrFail();
        $profile=CompanyProfile::where('company_id',$owner->company_id)->firstOrFail();
        $profile->update(['onboarding_completed_at'=>null,'onboarding_completed_by_user_id'=>null]);

        $this->actingAs($owner)->get(route('onboarding.index'))->assertOk()->assertSee('Preparação da barbearia');
        $this->actingAs($owner)->post(route('onboarding.complete'))->assertRedirect(route('dashboard'));
        $this->assertNotNull($profile->fresh()->onboarding_completed_at);
    }

    public function test_public_booking_respects_company_profile_switch(): void
    {
        $this->seed(DemoSeeder::class);
        $company=Company::where('slug','barbearia-modelo')->firstOrFail();
        $company->profile()->update(['booking_enabled'=>false]);
        $this->get(route('booking.show',$company))->assertNotFound();
        $company->profile()->update(['booking_enabled'=>true]);
        $this->get(route('booking.show',$company))->assertOk()->assertSee($company->name);
    }

    public function test_commercial_readiness_has_no_critical_failure_in_demo(): void
    {
        $this->seed(DemoSeeder::class);
        $summary=app(CommercialReadinessService::class)->summary();
        $this->assertSame(0,$summary['critical_failed']);
    }
}
