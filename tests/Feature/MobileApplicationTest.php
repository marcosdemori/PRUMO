<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientAppAccount;
use App\Models\ClientAppToken;
use App\Models\Company;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MobileApplicationTest extends TestCase
{
    use RefreshDatabase;


    public function test_public_mobile_status_exposes_current_backend_version(): void
    {
        $this->getJson('/api/v1/mobile/status')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('version', '2.7.16')
            ->assertJsonPath('api', 'v1/mobile')
            ->assertJsonPath('api_revision', 1);
    }

    public function test_register_returns_friendly_message_for_unknown_company_code(): void
    {
        $this->postJson('/api/v1/mobile/auth/register', [
            'company_slug'=>'nao-existe','name'=>'Cliente Mobile','phone'=>'28999998877',
            'email'=>'mobile@example.test','password'=>'SenhaMobile123','terms'=>true,
        ])->assertNotFound()->assertJsonPath('message','Barbearia não encontrada ou indisponível. Confira o código informado.');
    }

    public function test_client_can_register_and_must_verify_email(): void
    {
        Mail::fake(); $this->seed(DemoSeeder::class);
        $this->postJson('/api/v1/mobile/auth/register', [
            'company_slug'=>'barbearia-modelo','name'=>'Cliente Mobile','phone'=>'(28) 99999-8877',
            'email'=>'mobile@example.test','password'=>'SenhaMobile123','terms'=>true,
        ])->assertCreated()->assertJsonPath('verification_required',true);
        $this->assertDatabaseHas('client_app_accounts',['email'=>'mobile@example.test']);
        $this->assertDatabaseCount('client_app_verifications',1);
        $this->postJson('/api/v1/mobile/auth/login',['company_slug'=>'barbearia-modelo','email'=>'mobile@example.test','password'=>'SenhaMobile123'])
            ->assertForbidden()->assertJsonPath('verification_required',true);
    }

    public function test_mobile_token_is_hashed_and_unlocks_only_its_company(): void
    {
        $this->seed(DemoSeeder::class); [$plain,$client]=$this->mobileSession();
        $this->assertDatabaseMissing('client_app_tokens',['token_hash'=>$plain]);
        $this->withToken($plain)->getJson('/api/v1/mobile/bootstrap')->assertOk()
            ->assertJsonPath('company.slug','barbearia-modelo')->assertJsonPath('client.id',$client->id);
    }

    public function test_client_cannot_cancel_another_clients_appointment(): void
    {
        $this->seed(DemoSeeder::class); [$plain,$client]=$this->mobileSession();
        $foreign=Appointment::where('company_id',$client->company_id)->where('client_id','!=',$client->id)->firstOrFail();
        $this->withToken($plain)->postJson("/api/v1/mobile/appointments/{$foreign->id}/cancel")->assertNotFound();
    }

    public function test_mobile_is_react_native_and_version_is_synchronized(): void
    {
        $package=json_decode(file_get_contents(base_path('mobile/package.json')),true);
        $app=json_decode(file_get_contents(base_path('mobile/app.json')),true);
        $this->assertSame('expo-router/entry',$package['main']);
        $this->assertSame('2.7.16',$package['version']);
        $this->assertSame('2.7.16',$app['expo']['version']);
        $this->assertSame(27016,$app['expo']['android']['versionCode']);
        $this->assertSame('resize',$app['expo']['android']['softwareKeyboardLayoutMode']);
        $this->assertSame('27016',$app['expo']['ios']['buildNumber']);
        $this->assertStringContainsString('npx --yes eas-cli@latest build',$package['scripts']['build:android:preview']);
        $this->assertStringContainsString('--no-wait',$package['scripts']['build:android:preview']);
        $this->assertSame('marcosdemori',$app['expo']['owner']);
        $this->assertSame('09e9ec23-bcfd-4a61-9456-ce968b5d801c',$app['expo']['extra']['eas']['projectId']);
        $eas=json_decode(file_get_contents(base_path('mobile/eas.json')),true);
        $this->assertSame('local',$eas['cli']['appVersionSource']);
        $this->assertArrayNotHasKey('splash',$app['expo']);
        $this->assertStringContainsString('expo-splash-screen',json_encode($app['expo']['plugins']));
        $this->assertSame('~6.0.3',$package['devDependencies']['typescript']);
        $this->assertFileExists(base_path('mobile/src/updates.ts'));
        $this->assertFileExists(base_path('mobile/src/date.ts'));
        $this->assertStringContainsString('API_TIMEOUT_MS=20000',file_get_contents(base_path('mobile/src/api.ts')));
        $this->assertStringContainsString('AbortController',file_get_contents(base_path('mobile/src/updates.ts')));
        $this->assertStringContainsString('localDateKey',file_get_contents(base_path('mobile/app/(tabs)/schedule.tsx')));
        $this->assertStringContainsString('localDateKey',file_get_contents(base_path('mobile/app/(staff)/agenda.tsx')));
        $this->assertFileExists(base_path('scripts/prepare_mobile_distribution.mjs'));
        $this->assertFileDoesNotExist(base_path('mobile/capacitor.config.json'));
        $this->assertFileExists(base_path('routes/api.php'));
    }

    private function mobileSession(): array
    {
        $company=Company::where('slug','barbearia-modelo')->firstOrFail();
        $client=Client::where('company_id',$company->id)->firstOrFail();
        $account=ClientAppAccount::create(['company_id'=>$company->id,'client_id'=>$client->id,'email'=>'session@example.test','password'=>'SenhaMobile123','active'=>true,'email_verified_at'=>now()]);
        $plain=str_repeat('a',80);
        ClientAppToken::create(['client_app_account_id'=>$account->id,'token_hash'=>hash('sha256',$plain),'expires_at'=>now()->addDay()]);
        return [$plain,$client];
    }
}
