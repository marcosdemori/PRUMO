<?php

namespace App\Providers;

use App\Services\MercadoPagoPaymentGateway;
use App\Services\MockPaymentGateway;
use App\Services\PaymentGateway;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function () {
            return config('services.mercadopago.enabled')
                ? app(MercadoPagoPaymentGateway::class)
                : app(MockPaymentGateway::class);
        });
    }
}
