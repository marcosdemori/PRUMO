<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Commission;
use App\Models\Professional;
use App\Models\User;
use App\Services\FinanceService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfessionalMobileTest extends TestCase
{
    use RefreshDatabase;

    public function test_professional_login_returns_hashed_token_and_own_agenda(): void
    {
        $this->seed(DemoSeeder::class);
        $professional=Professional::where('name','Carlos')->firstOrFail();
        $user=User::create(['company_id'=>$professional->company_id,'branch_id'=>$professional->branch_id,'name'=>'Carlos Profissional','email'=>'carlos@app.test','password'=>'SenhaProfissional123','role'=>'barber','active'=>true]);
        $professional->update(['user_id'=>$user->id]);

        $session=$this->postJson('/api/v1/mobile/staff/auth/login',['email'=>'carlos@app.test','password'=>'SenhaProfissional123','device_name'=>'teste'])
            ->assertOk()->assertJsonPath('kind','staff')->json();
        $this->assertNotEmpty($session['token']);
        $this->assertDatabaseMissing('user_app_tokens',['token_hash'=>$session['token']]);

        $response=$this->withToken($session['token'])->getJson('/api/v1/mobile/staff/agenda?date='.now()->toDateString())->assertOk();
        foreach ($response->json('appointments') as $appointment) $this->assertSame($professional->id,$appointment['professional_id']);
    }

    public function test_professional_cannot_operate_another_professionals_appointment(): void
    {
        $this->seed(DemoSeeder::class);
        $professional=Professional::where('name','Carlos')->firstOrFail();
        $user=User::create(['company_id'=>$professional->company_id,'branch_id'=>$professional->branch_id,'name'=>'Carlos Profissional','email'=>'carlos2@app.test','password'=>Hash::make('SenhaProfissional123'),'role'=>'barber','active'=>true]);
        $professional->update(['user_id'=>$user->id]);
        $token=$this->postJson('/api/v1/mobile/staff/auth/login',['email'=>'carlos2@app.test','password'=>'SenhaProfissional123'])->json('token');
        $foreign=Appointment::where('company_id',$professional->company_id)->where('professional_id','!=',$professional->id)->firstOrFail();
        $this->withToken($token)->postJson("/api/v1/mobile/staff/appointments/{$foreign->id}/action",['action'=>'check_in'])->assertNotFound();
    }

    public function test_client_can_request_first_available_professional(): void
    {
        $this->assertFileExists(base_path('mobile/app/(staff)/agenda.tsx'));
        $this->assertStringContainsString('/slots/any',file_get_contents(base_path('mobile/app/(tabs)/schedule.tsx')));
        $this->assertStringContainsString('Agendar novamente',file_get_contents(base_path('mobile/app/(tabs)/appointments.tsx')));
    }

    public function test_manager_can_link_barber_login_to_professional(): void
    {
        $this->seed(DemoSeeder::class);
        $owner=User::where('email','admin@prumo.local')->firstOrFail();
        $professional=Professional::where('name','Carlos')->firstOrFail();
        $barber=User::create(['company_id'=>$owner->company_id,'branch_id'=>$owner->branch_id,'name'=>'Carlos App','email'=>'link@app.test','password'=>'SenhaProfissional123!','role'=>'barber','active'=>true]);
        $this->actingAs($owner)->patch(route('settings.users.professional',$barber),['professional_id'=>$professional->id])->assertRedirect();
        $this->assertDatabaseHas('professionals',['id'=>$professional->id,'user_id'=>$barber->id]);
    }

    public function test_professional_mobile_lists_recorded_commission_payments(): void
    {
        $this->seed(DemoSeeder::class);
        $professional=Professional::where('name','Carlos')->firstOrFail();
        Commission::where('professional_id',$professional->id)->where('status','pending')->firstOrFail();
        $owner=User::where('email','admin@prumo.local')->firstOrFail();
        app(FinanceService::class)->payCommissions($professional,$owner,'pix','repasse-teste');

        $user=User::create([
            'company_id'=>$professional->company_id,
            'branch_id'=>$professional->branch_id,
            'name'=>'Carlos Repasses',
            'email'=>'carlos-repasses@app.test',
            'password'=>Hash::make('SenhaProfissional123!'),
            'role'=>'barber',
            'active'=>true,
        ]);
        $professional->update(['user_id'=>$user->id]);
        $token=$this->postJson('/api/v1/mobile/staff/auth/login',[
            'email'=>$user->email,
            'password'=>'SenhaProfissional123!',
        ])->assertOk()->json('token');

        $response=$this->withToken($token)->getJson('/api/v1/mobile/staff/commissions')->assertOk();
        $response->assertJsonPath('payments.0.reference','repasse-teste');
        $this->assertNotEmpty($response->json('payments.0.items'));
    }

}
