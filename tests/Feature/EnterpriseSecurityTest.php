<?php

namespace Tests\Feature;

use App\Models\CompanySubscription;
use App\Models\SaasCheckout;
use App\Models\SaasPlan;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EnterpriseSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_enterprise_routes_are_bootable_and_restricted_to_platform_admins(): void
    {
        $this->seed(DemoSeeder::class);
        $tenant = User::where('email', 'admin@prumo.local')->firstOrFail();
        $platform = User::where('email', 'plataforma@prumo.local')->firstOrFail();

        $this->get(route('platform.enterprise'))->assertRedirect(route('login'));
        $this->actingAs($tenant)->get(route('platform.enterprise'))->assertForbidden();
        $this->actingAs($platform)->get(route('platform.enterprise'))->assertOk()->assertSee('Resumo corporativo');
        $this->actingAs($platform)->get(route('platform.finance.index'))->assertOk()->assertSee('Financeiro de assinaturas');
        $this->actingAs($platform)->get(route('platform.support.index'))->assertOk()->assertSee('Suporte PRUMO');
    }

    public function test_webhook_rejects_approved_payment_with_wrong_amount(): void
    {
        $this->seed(DemoSeeder::class);
        config()->set('services.mercadopago.webhook_secret', 'webhook-test-secret');
        config()->set('services.mercadopago.access_token', 'access-test-token');

        $subscription = CompanySubscription::firstOrFail();
        $originalPlanId = $subscription->saas_plan_id;
        $targetPlan = SaasPlan::whereKeyNot($originalPlanId)->firstOrFail();
        $checkout = SaasCheckout::create([
            'company_id' => $subscription->company_id,
            'saas_plan_id' => $targetPlan->id,
            'status' => 'pending',
            'gateway' => 'mercadopago',
            'amount' => 99.90,
        ]);

        Http::fake([
            'https://api.mercadopago.com/v1/payments/12345' => Http::response([
                'id' => 12345,
                'status' => 'approved',
                'external_reference' => (string) $checkout->id,
                'transaction_amount' => 1.00,
                'currency_id' => 'BRL',
            ]),
        ]);

        $timestamp = (string) time();
        $requestId = 'request-amount-mismatch';
        $manifest = "id:12345;request-id:{$requestId};ts:{$timestamp};";
        $signature = hash_hmac('sha256', $manifest, 'webhook-test-secret');

        $this->withHeaders([
            'x-request-id' => $requestId,
            'x-signature' => "ts={$timestamp},v1={$signature}",
        ])->postJson(route('payments.mercadopago.webhook', ['data.id' => '12345']), [
            'id' => 'event-amount-mismatch',
            'type' => 'payment',
            'data' => ['id' => '12345'],
        ])->assertOk();

        $this->assertDatabaseHas('saas_payment_webhooks', [
            'event_id' => 'event-amount-mismatch',
            'status' => 'rejected',
        ]);
        $this->assertSame($originalPlanId, $subscription->fresh()->saas_plan_id);
        $this->assertSame('pending', $checkout->fresh()->status);
    }

    public function test_webhook_rejects_expired_signature_before_processing(): void
    {
        config()->set('services.mercadopago.webhook_secret', 'webhook-test-secret');
        $timestamp = (string) (time() - 3600);
        $manifest = "id:12345;request-id:expired-request;ts:{$timestamp};";
        $signature = hash_hmac('sha256', $manifest, 'webhook-test-secret');

        $this->withHeaders([
            'x-request-id' => 'expired-request',
            'x-signature' => "ts={$timestamp},v1={$signature}",
        ])->postJson(route('payments.mercadopago.webhook', ['data.id' => '12345']), [
            'id' => 'expired-event',
            'type' => 'payment',
            'data' => ['id' => '12345'],
        ])->assertUnauthorized();

        $this->assertDatabaseMissing('saas_payment_webhooks', ['event_id' => 'expired-event']);
    }

    public function test_approved_checkout_payment_applies_plan_and_period_after_server_confirmation(): void
    {
        $this->seed(DemoSeeder::class);
        config()->set('services.mercadopago.webhook_secret', 'webhook-test-secret');
        config()->set('services.mercadopago.access_token', 'access-test-token');

        $subscription = CompanySubscription::firstOrFail();
        $targetPlan = SaasPlan::whereKeyNot($subscription->saas_plan_id)->firstOrFail();
        $checkout = SaasCheckout::create([
            'company_id' => $subscription->company_id,
            'saas_plan_id' => $targetPlan->id,
            'status' => 'pending',
            'gateway' => 'mercadopago',
            'amount' => $targetPlan->monthly_price,
        ]);

        Http::fake([
            'https://api.mercadopago.com/v1/payments/88881' => Http::response([
                'id' => 88881,
                'status' => 'approved',
                'external_reference' => (string) $checkout->id,
                'transaction_amount' => (float) $targetPlan->monthly_price,
                'currency_id' => 'BRL',
                'payment_method_id' => 'pix',
            ]),
        ]);

        $timestamp = (string) time();
        $requestId = 'request-approved-checkout';
        $manifest = "id:88881;request-id:{$requestId};ts:{$timestamp};";
        $signature = hash_hmac('sha256', $manifest, 'webhook-test-secret');

        $this->withHeaders([
            'x-request-id' => $requestId,
            'x-signature' => "ts={$timestamp},v1={$signature}",
        ])->postJson(route('payments.mercadopago.webhook', ['data.id' => '88881']), [
            'id' => 'event-approved-checkout',
            'type' => 'payment',
            'data' => ['id' => '88881'],
        ])->assertOk();

        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame($targetPlan->id, $subscription->fresh()->saas_plan_id);
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertNotNull($subscription->fresh()->current_period_end);
    }

    public function test_password_reset_request_is_generic_and_sends_portuguese_notification_for_existing_user(): void
    {
        Notification::fake();
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', 'Se este e-mail estiver cadastrado, enviaremos um link para criar uma nova senha.');
        Notification::assertSentTo($user, ResetPasswordNotification::class);

        $this->post(route('password.email'), ['email' => 'nao-existe@example.test'])
            ->assertSessionHas('status', 'Se este e-mail estiver cadastrado, enviaremos um link para criar uma nova senha.');
    }

}
