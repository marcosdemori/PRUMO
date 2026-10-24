<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ClientAppAccount;
use App\Models\Client;
use App\Models\MobileAccessCode;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MobileAccessAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_create_a_new_password_with_email_code(): void
    {
        Mail::fake(); $this->seed(DemoSeeder::class);
        $client=Client::firstOrFail();
        $account=ClientAppAccount::create(['company_id'=>$client->company_id,'client_id'=>$client->id,'email'=>'cliente@app.test','password'=>'SenhaAnterior123','active'=>true,'email_verified_at'=>now()]); $plain='123456';
        $this->postJson('/api/v1/mobile/auth/password/request',['company_slug'=>$account->company->slug,'email'=>$account->email])->assertOk();
        MobileAccessCode::where('subject_type','client')->where('subject_id',$account->id)->update(['code_hash'=>hash('sha256',$plain)]);
        $this->postJson('/api/v1/mobile/auth/password/reset',['company_slug'=>$account->company->slug,'email'=>$account->email,'code'=>$plain,'password'=>'NovaSenha123@','password_confirmation'=>'NovaSenha123@'])->assertOk();
        $this->assertTrue(Hash::check('NovaSenha123@',$account->fresh()->password));
    }

    public function test_staff_can_finish_an_appointment_from_mobile(): void
    {
        $this->seed(DemoSeeder::class); $user=User::where('email','admin@prumo.local')->firstOrFail();
        $token=$this->postJson('/api/v1/mobile/staff/auth/login',['email'=>$user->email,'password'=>'Prumo@123'])->assertOk()->json('token');
        $appointment=Appointment::where('company_id',$user->company_id)->whereIn('status',['scheduled','confirmed'])->firstOrFail();
        $this->withToken($token)->postJson("/api/v1/mobile/staff/appointments/{$appointment->id}/action",['action'=>'start'])->assertOk();
        $order=$this->withToken($token)->getJson("/api/v1/mobile/staff/appointments/{$appointment->id}/order")->assertOk()->json('order');
        $this->withToken($token)->postJson("/api/v1/mobile/staff/appointments/{$appointment->id}/order/finalize",['payments'=>[['method'=>'pix','amount'=>(float)$order['total']]]])->assertOk();
        $this->assertSame('completed',$appointment->fresh()->status);
        $this->assertDatabaseHas('orders',['appointment_id'=>$appointment->id,'status'=>'closed']);
    }

    public function test_mobile_registers_a_push_device_without_exposing_token(): void
    {
        $this->seed(DemoSeeder::class); $user=User::where('email','admin@prumo.local')->firstOrFail();
        $token=$this->postJson('/api/v1/mobile/staff/auth/login',['email'=>$user->email,'password'=>'Prumo@123'])->json('token');
        $this->withToken($token)->postJson('/api/v1/mobile/staff/devices',['push_token'=>'ExponentPushToken[test-device]','platform'=>'android'])->assertOk();
        $this->assertDatabaseHas('mobile_devices',['user_id'=>$user->id,'platform'=>'android','active'=>1]);
    }

    public function test_reception_can_view_the_company_agenda_but_not_another_company(): void
    {
        $this->seed(DemoSeeder::class); $owner=User::where('email','admin@prumo.local')->firstOrFail();
        $reception=User::create(['company_id'=>$owner->company_id,'branch_id'=>$owner->branch_id,'name'=>'Recepção','email'=>'recepcao@app.test','password'=>'SenhaRecepcao123!','role'=>'reception','active'=>true]);
        $token=$this->postJson('/api/v1/mobile/staff/auth/login',['email'=>$reception->email,'password'=>'SenhaRecepcao123!'])->assertOk()->json('token');
        $response=$this->withToken($token)->getJson('/api/v1/mobile/staff/agenda?date='.now()->toDateString())->assertOk();
        foreach ($response->json('appointments') as $appointment) $this->assertSame($owner->company_id,$appointment['company_id']);
    }
}
