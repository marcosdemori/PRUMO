<?php

namespace Tests\Feature;

use App\Models\CompanySubscription;
use App\Models\SaasInvoice;
use App\Models\SaasCheckout;
use App\Models\SaasPlan;
use App\Models\User;
use App\Services\MockPaymentGateway;
use App\Services\PaymentGateway;
use App\Services\SaasBillingService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaasRecurringBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.mercadopago.access_token', 'test-access-token');
        config()->set('services.mercadopago.webhook_secret', 'test-webhook-secret');
    }

    public function test_canonical_plan_catalog_uses_single_commercial_rule_set(): void
    {
        $this->seed(DemoSeeder::class);

        $starter = SaasPlan::where('slug', 'starter')->firstOrFail();
        $professional = SaasPlan::where('slug', 'profissional')->firstOrFail();
        $network = SaasPlan::where('slug', 'rede')->firstOrFail();

        $this->assertSame(7, (int) $starter->trial_days);
        $this->assertSame(49.0, (float) $starter->monthly_price);
        $this->assertSame(8, (int) $professional->max_professionals);
        $this->assertSame(10, (int) $network->max_branches);

        // O DemoSeeder não deve reescrever regras comerciais existentes.
        $starter->update(['trial_days' => 9]);
        $this->seed(DemoSeeder::class);
        $this->assertSame(9, (int) $starter->fresh()->trial_days);
    }

    public function test_billing_cycle_creates_invoice_then_applies_grace_and_suspension(): void
    {
        $this->seed(DemoSeeder::class);
        config()->set('prumo.saas_grace_days', 10);

        $subscription = CompanySubscription::with('plan')->firstOrFail();
        $subscription->forceFill([
            'status' => 'active',
            'billing_mode' => 'manual',
            'current_period_end' => now()->subDay(),
            'grace_until' => null,
        ])->save();

        $result = app(SaasBillingService::class)->runCycle();
        $subscription->refresh();

        $this->assertSame('past_due', $subscription->status);
        $this->assertNotNull($subscription->grace_until);
        $this->assertGreaterThanOrEqual(1, $result['invoices_created']);
        $this->assertDatabaseHas('saas_invoices', [
            'company_id' => $subscription->company_id,
            'status' => 'pending',
        ]);

        $subscription->forceFill(['status' => 'past_due', 'grace_until' => now()->subMinute()])->save();
        $result = app(SaasBillingService::class)->runCycle();

        $this->assertSame('suspended', $subscription->fresh()->status);
        $this->assertGreaterThanOrEqual(1, $result['suspended']);
    }

    public function test_recurring_subscription_and_authorized_payment_keep_local_billing_in_sync(): void
    {
        $this->seed(DemoSeeder::class);
        config()->set('services.mercadopago.enabled', true);
        $this->app->instance(PaymentGateway::class, new MockPaymentGateway());

        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $plan = SaasPlan::where('slug', 'starter')->firstOrFail();
        $billing = app(SaasBillingService::class);

        $checkout = $billing->startRecurringSubscription($user->company_id, $plan, $user);
        $subscription = $billing->processSubscriptionUpdate([
            'id' => $checkout->external_id,
            'status' => 'authorized',
            'external_reference' => (string) $checkout->id,
            'next_payment_date' => now()->addMonth()->toIso8601String(),
        ]);

        $this->assertNotNull($subscription);
        $this->assertSame('recurring', $subscription->billing_mode);
        $this->assertSame('authorized', $subscription->gateway_subscription_status);
        $this->assertNotSame($plan->id, $subscription->saas_plan_id, 'A autorização recorrente não deve trocar o plano antes do primeiro pagamento aprovado.');

        $contractedAmount = (float) $checkout->amount;
        $plan->update(['monthly_price' => $contractedAmount + 10]);

        $invoice = $billing->processAuthorizedPayment([
            'id' => '991122',
            'preapproval_id' => $checkout->external_id,
            'external_reference' => (string) $checkout->id,
            'currency_id' => 'BRL',
            'transaction_amount' => $contractedAmount,
            'debit_date' => now()->toIso8601String(),
            'summarized' => 'processed',
            'payment' => ['id' => '551188', 'status' => 'approved', 'status_detail' => 'accredited'],
        ]);

        $this->assertInstanceOf(SaasInvoice::class, $invoice);
        $this->assertSame('paid', $invoice->status);
        $this->assertSame($contractedAmount, (float) $invoice->amount);
        $subscription->refresh();
        $this->assertSame('active', $subscription->status);
        $this->assertSame($plan->id, $subscription->saas_plan_id);
        $this->assertDatabaseHas('saas_invoices', [
            'company_id' => $user->company_id,
            'gateway' => 'mercadopago_subscription',
            'external_id' => '991122',
            'status' => 'paid',
        ]);
    }
    public function test_recurring_checkout_does_not_create_parallel_authorizations(): void
    {
        $this->seed(DemoSeeder::class);
        config()->set('services.mercadopago.enabled', true);
        $this->app->instance(PaymentGateway::class, new MockPaymentGateway());

        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $plan = SaasPlan::where('slug', 'starter')->firstOrFail();
        $billing = app(SaasBillingService::class);

        $billing->startRecurringSubscription($user->company_id, $plan, $user);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $billing->startRecurringSubscription($user->company_id, $plan, $user);
    }

    public function test_pending_recurring_authorization_can_be_cancelled_and_restarted(): void
    {
        $this->seed(DemoSeeder::class);
        config()->set('services.mercadopago.enabled', true);
        $this->app->instance(PaymentGateway::class, new MockPaymentGateway());

        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $plan = SaasPlan::where('slug', 'starter')->firstOrFail();
        $billing = app(SaasBillingService::class);
        $subscription = CompanySubscription::where('company_id', $user->company_id)->firstOrFail();

        $first = $billing->startRecurringSubscription($user->company_id, $plan, $user);
        $billing->cancelRecurringSubscription($subscription);

        $this->assertSame('failed', $first->fresh()->status);
        $second = $billing->startRecurringSubscription($user->company_id, $plan, $user);
        $this->assertNotSame($first->id, $second->id);
    }

    public function test_cancelling_new_pending_authorization_preserves_existing_recurring_subscription(): void
    {
        $this->seed(DemoSeeder::class);
        config()->set('services.mercadopago.enabled', true);
        $this->app->instance(PaymentGateway::class, new MockPaymentGateway());

        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $subscription = CompanySubscription::where('company_id', $user->company_id)->firstOrFail();
        $subscription->forceFill([
            'billing_mode'=>'recurring',
            'billing_gateway'=>'mercadopago',
            'gateway_subscription_id'=>'sub-old',
            'gateway_subscription_status'=>'authorized',
            'next_billing_at'=>$subscription->current_period_end,
        ])->save();
        SaasCheckout::create([
            'company_id'=>$user->company_id,
            'saas_plan_id'=>$subscription->saas_plan_id,
            'status'=>'paid',
            'gateway'=>'mercadopago_subscription',
            'external_id'=>'sub-old',
            'amount'=>$subscription->plan->monthly_price,
            'paid_at'=>now(),
        ]);

        $newPlan = SaasPlan::where('slug', 'starter')->firstOrFail();
        $billing = app(SaasBillingService::class);
        $pending = $billing->startRecurringSubscription($user->company_id, $newPlan, $user);
        $billing->cancelRecurringSubscription($subscription->fresh(), true);

        $subscription->refresh();
        $this->assertSame('recurring', $subscription->billing_mode);
        $this->assertSame('sub-old', $subscription->gateway_subscription_id);
        $this->assertSame('failed', $pending->fresh()->status);
    }

}
