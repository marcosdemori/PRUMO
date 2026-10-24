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
        $version=trim((string) file_get_contents(base_path('VERSION')));
        $this->getJson('/api/v1/mobile/status')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('version', $version)
            ->assertJsonPath('api', 'v1/mobile')
            ->assertJsonPath('api_revision', 2);
    }

    public function test_public_company_discovery_searches_name_city_and_state_without_exposing_technical_input(): void
    {
        $this->seed(DemoSeeder::class);

        $this->getJson('/api/v1/mobile/companies?q=Modelo')
            ->assertOk()->assertJsonPath('companies.0.slug','barbearia-modelo');
        $this->getJson('/api/v1/mobile/companies?q=Cachoeiro')
            ->assertOk()->assertJsonPath('companies.0.name','Barbearia Modelo');
        $this->getJson('/api/v1/mobile/companies?q=ES')
            ->assertOk()->assertJsonPath('companies.0.city','Cachoeiro de Itapemirim');
        $this->getJson('/api/v1/mobile/companies?q=Cachoeiro%20ES')
            ->assertOk()->assertJsonPath('companies.0.slug','barbearia-modelo');
    }


    public function test_public_company_discovery_hides_barbershops_without_saas_access(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $company->subscription()->update(['status' => 'suspended', 'suspended_at' => now()]);

        $this->getJson('/api/v1/mobile/companies?q=Modelo')
            ->assertOk()
            ->assertJsonCount(0, 'companies');
    }

    public function test_mobile_validation_errors_are_returned_in_portuguese_without_framework_keys(): void
    {
        $response = $this->postJson('/api/v1/mobile/auth/login', []);

        $response->assertUnprocessable();
        $message = (string) $response->json('message');
        $this->assertStringContainsString('obrigatório', $message);
        $this->assertStringNotContainsString('validation.', $message);
        $this->assertStringNotContainsString('(and ', $message);
        $this->assertStringNotContainsString('field is required', $message);
    }

    public function test_register_returns_friendly_message_for_unknown_company_code(): void
    {
        $this->postJson('/api/v1/mobile/auth/register', [
            'company_slug'=>'nao-existe','name'=>'Cliente Mobile','phone'=>'28999998877',
            'email'=>'mobile@example.test','password'=>'SenhaMobile123@','terms'=>true,
        ])->assertNotFound()->assertJsonPath('message','Barbearia não encontrada ou indisponível. Escolha outra barbearia e tente novamente.');
    }

    public function test_client_can_register_and_must_verify_email(): void
    {
        Mail::fake(); $this->seed(DemoSeeder::class);
        $this->postJson('/api/v1/mobile/auth/register', [
            'company_slug'=>'barbearia-modelo','name'=>'Cliente Mobile','phone'=>'(28) 99999-8877',
            'email'=>'mobile@example.test','password'=>'SenhaMobile123@','terms'=>true,
        ])->assertCreated()->assertJsonPath('verification_required',true);
        $this->assertDatabaseHas('client_app_accounts',['email'=>'mobile@example.test']);
        $this->assertDatabaseCount('client_app_verifications',1);
        $this->postJson('/api/v1/mobile/auth/login',['company_slug'=>'barbearia-modelo','email'=>'mobile@example.test','password'=>'SenhaMobile123@'])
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
        $version=trim((string) file_get_contents(base_path('VERSION')));
        [$major,$minor,$patch]=array_map('intval',explode('.',$version));
        $build=($major*10000)+($minor*1000)+$patch;
        $this->assertSame($version,$package['version']);
        $this->assertSame($version,$app['expo']['version']);
        $this->assertSame($build,$app['expo']['android']['versionCode']);
        $this->assertSame('resize',$app['expo']['android']['softwareKeyboardLayoutMode']);
        $this->assertSame((string) $build,$app['expo']['ios']['buildNumber']);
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
        $this->assertFileExists(base_path('mobile/src/companies.ts'));
        $this->assertFileExists(base_path('mobile/app/companies.tsx'));
        $this->assertFileExists(base_path('mobile/app/barbearia/[slug].tsx'));
        $discovery=file_get_contents(base_path('mobile/app/companies.tsx'));
        $this->assertStringContainsString('Encontre sua barbearia',$discovery);
        $this->assertStringContainsString('Nome da barbearia ou cidade',$discovery);
        $this->assertStringNotContainsString('Código da barbearia',file_get_contents(base_path('mobile/app/login.tsx')));
        $this->assertStringNotContainsString('Código da barbearia',file_get_contents(base_path('mobile/app/register.tsx')));
        $this->assertStringNotContainsString('Código da barbearia',file_get_contents(base_path('mobile/app/password.tsx')));
        $this->assertStringContainsString('API_TIMEOUT_MS=20000',file_get_contents(base_path('mobile/src/api.ts')));
        $updates=file_get_contents(base_path('mobile/src/updates.ts'));
        $this->assertStringContainsString('AbortController',$updates);
        $this->assertStringContainsString('prumo-update://install',$updates);
        $this->assertStringContainsString('Atualizar agora',$updates);
        $this->assertStringNotContainsString('Linking.openURL(release.apk_url)',$updates);
        $this->assertFileExists(base_path('mobile/plugins/with-prumo-update-installer.js'));
        $this->assertFileExists(base_path('mobile/plugins/PrumoUpdateActivity.java'));
        $this->assertStringContainsString('./plugins/with-prumo-update-installer',json_encode($app['expo']['plugins'], JSON_UNESCAPED_SLASHES));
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
