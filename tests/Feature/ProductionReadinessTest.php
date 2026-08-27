<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\UserAppToken;
use App\Models\Company;
use App\Models\ClientAppAccount;
use App\Models\DataPrivacyRequest;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\OneTimeCodeService;
use App\Services\PrivacyService;
use App\Services\SecurityRetentionService;
use App\Services\SessionSecurityService;
use App\Services\ProductionReadinessService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_reception_cannot_access_finance_and_barber_cannot_access_settings(): void
    {
        $this->seed(DemoSeeder::class);
        $owner=User::where('email','admin@prumo.local')->firstOrFail();
        $reception=User::create(['company_id'=>$owner->company_id,'branch_id'=>$owner->branch_id,'name'=>'Recepção QA','email'=>'recepcao.qa@prumo.local','password'=>'SenhaForte@1234','role'=>'reception','active'=>true]);
        $barber=User::create(['company_id'=>$owner->company_id,'branch_id'=>$owner->branch_id,'name'=>'Barbeiro QA','email'=>'barber.qa@prumo.local','password'=>'SenhaForte@1234','role'=>'barber','active'=>true]);

        $this->actingAs($reception)->get(route('finance.index'))->assertForbidden();
        $this->actingAs($barber)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($barber)->get(route('appointments.index'))->assertOk();
    }

    public function test_client_export_and_anonymization_are_auditable(): void
    {
        $this->seed(DemoSeeder::class);
        $owner=User::where('email','admin@prumo.local')->firstOrFail();
        $client=Client::where('company_id',$owner->company_id)->firstOrFail();
        $client->appointments()->where('scheduled_at','>=',now())->update(['status'=>'cancelled']);
        $client->orders()->where('status','open')->update(['status'=>'cancelled']);

        $export=app(PrivacyService::class)->export($client,$owner);
        $this->assertSame($client->id,$export['client']['id']);
        app(PrivacyService::class)->anonymize($client,$owner,'Solicitação de teste do titular.');

        $fresh=$client->fresh();
        $this->assertStringStartsWith('Cliente anonimizado #',$fresh->name);
        $this->assertNull($fresh->email);
        $this->assertFalse($fresh->active);
        $this->assertDatabaseCount('data_privacy_requests',2);
        $this->assertSame(2,DataPrivacyRequest::where('client_id',$client->id)->where('status','completed')->count());
    }

    public function test_failed_login_generates_security_event(): void
    {
        $this->seed(DemoSeeder::class);
        $this->post('/login',['email'=>'admin@prumo.local','password'=>'senha-invalida'])->assertSessionHasErrors('email');
        $this->assertTrue(SecurityEvent::where('email','admin@prumo.local')->where('event','login_failed')->exists());
    }

    public function test_ready_health_endpoint_is_available(): void
    {
        $this->seed(DemoSeeder::class);
        $this->get(route('health.ready'))->assertOk()->assertJsonPath('ok',true);
    }


    public function test_request_context_returns_and_reuses_request_id(): void
    {
        $this->seed(DemoSeeder::class);

        $this->withHeader('X-Request-ID', 'prumo-test-request-123')
            ->get(route('health.ready'))
            ->assertOk()
            ->assertHeader('X-Request-ID', 'prumo-test-request-123');
    }

    public function test_validation_json_includes_request_id_for_support(): void
    {
        $this->seed(DemoSeeder::class);

        $response = $this->withHeader('X-Request-ID', 'mobile-validation-123')
            ->postJson('/api/v1/mobile/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonPath('request_id', 'mobile-validation-123');
    }

    public function test_production_readiness_uses_cached_gateway_configuration(): void
    {
        $this->seed(DemoSeeder::class);
        config()->set('services.mercadopago.enabled', true);
        config()->set('services.mercadopago.access_token', null);

        $check = collect(app(ProductionReadinessService::class)->checks())->firstWhere('key', 'gateway_config');

        $this->assertNotNull($check);
        $this->assertFalse($check['ok']);
    }
    public function test_payment_credentials_require_current_password_before_change(): void
    {
        $this->seed(DemoSeeder::class);
        $owner = User::where('email', 'admin@prumo.local')->firstOrFail();

        $this->actingAs($owner)->put(route('settings.payments.update'), [
            'current_password' => 'senha-incorreta',
            'mercadopago_pix_enabled' => 1,
            'mercadopago_access_token' => 'APP_USR_should_not_be_saved',
        ])->assertSessionHasErrors('current_password');

        $this->assertDatabaseMissing('company_payment_settings', [
            'company_id' => $owner->company_id,
        ]);
    }

    public function test_untrusted_host_is_rejected_before_generating_sensitive_links(): void
    {
        $this->withHeader('Host', 'evil.example.test')
            ->get(route('health.ready'))
            ->assertStatus(400);
    }

    public function test_tenant_cannot_open_model_from_another_company(): void
    {
        $this->seed(DemoSeeder::class);
        $owner = User::where('email', 'admin@prumo.local')->firstOrFail();
        $foreignCompany = Company::create(['name' => 'Tenant estrangeiro', 'slug' => 'tenant-estrangeiro', 'active' => true]);
        $foreignClient = Client::create([
            'company_id' => $foreignCompany->id,
            'name' => 'Cliente externo',
            'phone' => '28999999999',
            'active' => true,
        ]);

        $this->actingAs($owner)->get(route('clients.show', $foreignClient))->assertNotFound();
    }

    public function test_one_time_codes_use_slow_hash_and_accept_legacy_hash_during_migration(): void
    {
        $service = app(OneTimeCodeService::class);
        $code = '123456';
        $hash = $service->hash($code);

        $this->assertNotSame(hash('sha256', $code), $hash);
        $this->assertTrue($service->verify($code, $hash));
        $this->assertFalse($service->verify('654321', $hash));
        $this->assertTrue($service->verify($code, hash('sha256', $code)));
    }

    public function test_session_security_revokes_app_token_and_rotates_remember_token(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $oldRememberToken = 'remember-token-before-revoke';
        $user->forceFill(['remember_token' => $oldRememberToken])->save();
        UserAppToken::create([
            'user_id' => $user->id,
            'name' => 'security-test',
            'token_hash' => hash('sha256', str_repeat('t', 80)),
            'expires_at' => now()->addDay(),
        ]);

        app(SessionSecurityService::class)->revokeUser($user);

        $this->assertDatabaseMissing('user_app_tokens', ['user_id' => $user->id]);
        $this->assertNotSame($oldRememberToken, $user->fresh()->remember_token);
    }

    public function test_privacy_anonymization_removes_mobile_account_and_tokens(): void
    {
        $this->seed(DemoSeeder::class);
        $owner = User::where('email', 'admin@prumo.local')->firstOrFail();
        $client = Client::where('company_id', $owner->company_id)->firstOrFail();
        $client->appointments()->where('scheduled_at', '>=', now())->update(['status' => 'cancelled']);
        $client->orders()->where('status', 'open')->update(['status' => 'cancelled']);
        $account = ClientAppAccount::create([
            'company_id' => $owner->company_id,
            'client_id' => $client->id,
            'email' => 'privacy-mobile@example.test',
            'password' => 'SenhaForte@1234',
            'active' => true,
            'email_verified_at' => now(),
        ]);
        $account->tokens()->create([
            'token_hash' => hash('sha256', str_repeat('p', 80)),
            'expires_at' => now()->addDay(),
        ]);

        app(PrivacyService::class)->anonymize($client, $owner, 'Exclusão do acesso Mobile no teste LGPD.');

        $this->assertDatabaseMissing('client_app_accounts', ['id' => $account->id]);
        $this->assertDatabaseMissing('client_app_tokens', ['client_app_account_id' => $account->id]);
    }

    public function test_security_retention_prunes_only_expired_security_events(): void
    {
        config()->set('prumo.security_event_retention_days', 30);
        SecurityEvent::create(['event' => 'old_event', 'created_at' => now()->subDays(31)]);
        SecurityEvent::create(['event' => 'recent_event', 'created_at' => now()->subDays(2)]);

        app(SecurityRetentionService::class)->prune();

        $this->assertDatabaseMissing('security_events', ['event' => 'old_event']);
        $this->assertDatabaseHas('security_events', ['event' => 'recent_event']);
    }

}
