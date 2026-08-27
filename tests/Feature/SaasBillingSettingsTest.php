<?php

namespace Tests\Feature;

use App\Models\SaasBillingSetting;
use App\Models\User;
use App\Services\SaasBillingSettingsService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SaasBillingSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_configure_billing_without_exposing_plaintext_secrets(): void
    {
        $this->seed(DemoSeeder::class);
        $platform = User::where('email','plataforma@prumo.local')->firstOrFail();

        $this->actingAs($platform)->put(route('platform.finance.settings.update'), [
            'current_password' => 'Prumo@123',
            'mercadopago_enabled' => 1,
            'recurring_enabled' => 1,
            'mercadopago_access_token' => 'APP_USR_secret_token_123456',
            'mercadopago_webhook_secret' => 'webhook_secret_123456',
            'webhook_tolerance_seconds' => 300,
            'invoice_lead_days' => 7,
            'grace_days' => 10,
        ])->assertRedirect();

        $setting = SaasBillingSetting::findOrFail(1);
        $this->assertTrue($setting->mercadopago_enabled);
        $this->assertTrue($setting->recurring_enabled);
        $this->assertSame('APP_USR_secret_token_123456', $setting->mercadopago_access_token);
        $this->assertSame('webhook_secret_123456', $setting->mercadopago_webhook_secret);

        $raw = DB::table('saas_billing_settings')->where('id',1)->first();
        $this->assertNotSame('APP_USR_secret_token_123456', $raw->mercadopago_access_token);
        $this->assertNotSame('webhook_secret_123456', $raw->mercadopago_webhook_secret);

        $this->actingAs($platform)->get(route('platform.finance.index'))
            ->assertOk()
            ->assertSee('Integração de cobrança')
            ->assertSee('Painel PRUMO')
            ->assertDontSee('APP_USR_secret_token_123456');
    }

    public function test_platform_billing_settings_require_current_password(): void
    {
        $this->seed(DemoSeeder::class);
        $platform = User::where('email','plataforma@prumo.local')->firstOrFail();

        $this->actingAs($platform)->put(route('platform.finance.settings.update'), [
            'current_password' => 'senha-incorreta',
            'mercadopago_enabled' => 1,
            'recurring_enabled' => 1,
            'webhook_tolerance_seconds' => 300,
            'invoice_lead_days' => 7,
            'grace_days' => 10,
        ])->assertSessionHasErrors('current_password');

        $this->assertDatabaseCount('saas_billing_settings', 0);
    }

    public function test_database_settings_override_env_and_can_fallback_to_env_again(): void
    {
        config()->set('services.mercadopago.enabled', false);
        config()->set('services.mercadopago.access_token', 'ENV_TOKEN');
        config()->set('services.mercadopago.webhook_secret', 'ENV_SECRET');
        $service = app(SaasBillingSettingsService::class);

        $this->assertFalse($service->mercadoPagoEnabled());
        $this->assertSame('ENV_TOKEN', $service->accessToken());

        $service->update([
            'mercadopago_enabled'=>true,
            'recurring_enabled'=>false,
            'mercadopago_access_token'=>'DB_TOKEN',
            'mercadopago_webhook_secret'=>'DB_SECRET',
            'webhook_tolerance_seconds'=>450,
            'invoice_lead_days'=>5,
            'grace_days'=>12,
        ]);

        $this->assertTrue($service->mercadoPagoEnabled());
        $this->assertFalse($service->recurringEnabled());
        $this->assertSame('DB_TOKEN', $service->accessToken());
        $this->assertSame(5, $service->invoiceLeadDays());
        $this->assertSame(12, $service->graceDays());

        $service->update([
            'mercadopago_enabled'=>true,
            'recurring_enabled'=>true,
            'clear_access_token'=>true,
            'clear_webhook_secret'=>true,
            'webhook_tolerance_seconds'=>300,
            'invoice_lead_days'=>7,
            'grace_days'=>10,
        ]);

        $this->assertSame('ENV_TOKEN', $service->accessToken());
        $this->assertSame('ENV_SECRET', $service->webhookSecret());
    }

    public function test_platform_can_validate_mercado_pago_connection_from_the_same_finance_screen(): void
    {
        $this->seed(DemoSeeder::class);
        $platform = User::where('email','plataforma@prumo.local')->firstOrFail();
        app(SaasBillingSettingsService::class)->update([
            'mercadopago_enabled'=>true,
            'recurring_enabled'=>true,
            'mercadopago_access_token'=>'DB_TOKEN',
            'mercadopago_webhook_secret'=>'DB_SECRET',
            'webhook_tolerance_seconds'=>300,
            'invoice_lead_days'=>7,
            'grace_days'=>10,
        ]);

        Http::fake([
            'https://api.mercadopago.com/users/me' => Http::response(['id'=>123,'nickname'=>'PRUMO'], 200),
        ]);

        $this->actingAs($platform)->post(route('platform.finance.mercadopago.test'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $setting = SaasBillingSetting::findOrFail(1);
        $this->assertSame('ok', $setting->last_connection_test_status);
        $this->assertNotNull($setting->last_connection_test_at);
    }
}
