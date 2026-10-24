<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CompanyPaymentSetting;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderService;
use App\Services\CashRegisterService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MerchantPixTest extends TestCase
{
    use RefreshDatabase;

    public function test_integrated_pix_reuses_order_checkout_after_provider_approval(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $appointment = Appointment::where('company_id', $user->company_id)
            ->whereIn('status', ['scheduled','confirmed'])->whereHas('client', fn ($q) => $q->whereNotNull('email'))->firstOrFail();
        $order = app(OrderService::class)->openFromAppointment($appointment);
        if (! app(CashRegisterService::class)->current($user)) {
            app(CashRegisterService::class)->open($user, 0);
        }
        CompanyPaymentSetting::create([
            'company_id' => $user->company_id,
            'mercadopago_pix_enabled' => true,
            'mercadopago_access_token' => 'APP_USR_TEST_SECRET',
        ]);

        Http::fake([
            'https://api.mercadopago.com/v1/payments' => Http::response([
                'id' => 987654321,
                'status' => 'pending',
                'date_of_expiration' => now()->addMinutes(30)->toIso8601String(),
                'point_of_interaction' => ['transaction_data' => ['qr_code' => '000201PIXTEST', 'qr_code_base64' => base64_encode('png')]],
            ], 201),
        ]);

        $this->actingAs($user)->post(route('orders.pix.create', $order))->assertRedirect();
        $paymentRequest = $order->merchantPaymentRequests()->firstOrFail();
        $this->assertSame('pending', $paymentRequest->status);
        $this->assertSame('000201PIXTEST', $paymentRequest->qr_code);

        try {
            app(OrderService::class)->recalculate($order);
            $this->fail('Comanda com PIX pendente deveria permanecer protegida contra alteração.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        Http::assertSent(fn ($request) => $request->url() === 'https://api.mercadopago.com/v1/payments'
            && $request->hasHeader('X-Idempotency-Key')
            && $request['payment_method_id'] === 'pix');

        Http::fake([
            'https://api.mercadopago.com/v1/payments/*' => Http::response([
                'id' => 987654321,
                'status' => 'approved',
                'transaction_amount' => (float) $paymentRequest->amount,
                'currency_id' => 'BRL',
                'external_reference' => $paymentRequest->external_reference,
            ], 200),
        ]);

        $this->actingAs($user)->post(route('orders.pix.confirm', [$order, $paymentRequest]))->assertRedirect(route('orders.show', $order));
        $this->assertSame('closed', $order->fresh()->status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'pix', 'reference' => 'MP 987654321']);
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
    }
}
