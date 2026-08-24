<?php

namespace App\Providers;

use App\Services\MercadoPagoPaymentGateway;
use App\Services\MockPaymentGateway;
use App\Services\PaymentGateway;
use App\Services\SaasBillingSettingsService;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function () {
            // O interruptor do painel controla novas cobranças, não o acesso ao provedor.
            // Se há credencial real configurada, mantenha o gateway real disponível para
            // cancelamentos, sincronizações e webhooks de contratos já existentes.
            return app(SaasBillingSettingsService::class)->credentialsConfigured()
                ? app(MercadoPagoPaymentGateway::class)
                : app(MockPaymentGateway::class);
        });
    }
}
