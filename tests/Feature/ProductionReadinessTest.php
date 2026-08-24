<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\DataPrivacyRequest;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\PrivacyService;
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
}
