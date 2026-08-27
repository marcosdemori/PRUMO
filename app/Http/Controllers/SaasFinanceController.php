<?php

namespace App\Http\Controllers;

use App\Models\CompanySubscription;
use App\Models\SaasBillingEvent;
use App\Models\SaasInvoice;
use App\Models\SaasPaymentWebhook;
use App\Models\SaasPlan;
use App\Services\MercadoPagoPaymentGateway;
use App\Services\PlatformAuditService;
use App\Services\SaasBillingSettingsService;
use App\Services\SaasMonitorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Throwable;

class SaasFinanceController extends Controller
{
    public function index(SaasBillingSettingsService $settings): View
    {
        $invoices = SaasInvoice::with(['company','plan'])->latest('due_date')->limit(100)->get();
        $effective = $settings->effective();
        $stored = $effective['stored'];
        $lastWebhook = SaasPaymentWebhook::where('gateway','mercadopago')->latest('created_at')->first();
        $lastBilling = SaasBillingEvent::latest('occurred_at')->first();
        $recentFailures = SaasPaymentWebhook::where('gateway','mercadopago')
            ->whereIn('status',['error','rejected'])
            ->where('created_at','>=',now()->subDays(7))
            ->latest('created_at')->limit(8)->get();
        $plans = SaasPlan::orderBy('sort_order')->orderBy('monthly_price')->get();

        return view('platform.saas-finance', [
            'title' => 'Financeiro SaaS PRUMO',
            'summary' => [
                'pending' => SaasInvoice::where('status', 'pending')
                    ->where(fn ($query) => $query->whereNull('due_date')->orWhereDate('due_date', '>=', today()))->count(),
                'paid' => SaasInvoice::where('status', 'paid')->count(),
                'overdue' => SaasInvoice::whereIn('status', ['pending','failed'])->whereDate('due_date', '<', today())->count(),
                'recurring' => CompanySubscription::where('billing_mode','recurring')->where('gateway_subscription_status','authorized')->count(),
            ],
            'invoices' => $invoices,
            'billingSettings' => $effective,
            'storedSettings' => $stored,
            'lastWebhook' => $lastWebhook,
            'lastBilling' => $lastBilling,
            'recentFailures' => $recentFailures,
            'plans' => $plans,
            'webhookUrl' => route('payments.mercadopago.webhook'),
            'webhookRouteReady' => Route::has('payments.mercadopago.webhook'),
        ]);
    }

    public function updateSettings(Request $request, SaasBillingSettingsService $settings, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required','current_password'],
            'mercadopago_enabled' => ['nullable','boolean'],
            'recurring_enabled' => ['nullable','boolean'],
            'mercadopago_access_token' => ['nullable','string','max:1000'],
            'mercadopago_webhook_secret' => ['nullable','string','max:1000'],
            'clear_access_token' => ['nullable','boolean'],
            'clear_webhook_secret' => ['nullable','boolean'],
            'webhook_tolerance_seconds' => ['required','integer','min:30','max:3600'],
            'invoice_lead_days' => ['required','integer','min:1','max:30'],
            'grace_days' => ['required','integer','min:1','max:60'],
        ]);

        $before = $settings->effective();
        $settings->update([
            ...$data,
            'mercadopago_enabled' => $request->boolean('mercadopago_enabled'),
            'recurring_enabled' => $request->boolean('recurring_enabled'),
            'clear_access_token' => $request->boolean('clear_access_token'),
            'clear_webhook_secret' => $request->boolean('clear_webhook_secret'),
        ]);
        $after = $settings->effective();

        $audit->log($request, 'saas.billing_settings.updated', null, null, null, [
            'mercadopago_enabled' => $after['mercadopago_enabled'],
            'recurring_enabled' => $after['recurring_enabled'],
            'webhook_tolerance_seconds' => $after['webhook_tolerance_seconds'],
            'invoice_lead_days' => $after['invoice_lead_days'],
            'grace_days' => $after['grace_days'],
            'access_token_source_before' => $before['access_token_source'],
            'access_token_source_after' => $after['access_token_source'],
            'webhook_secret_source_before' => $before['webhook_secret_source'],
            'webhook_secret_source_after' => $after['webhook_secret_source'],
        ]);

        return back()->with('success','Configuração das assinaturas atualizada. As chaves informadas foram armazenadas com proteção.');
    }

    public function testMercadoPago(Request $request, MercadoPagoPaymentGateway $gateway, SaasBillingSettingsService $settings, PlatformAuditService $audit): RedirectResponse
    {
        if (! $settings->credentialsConfigured()) {
            $message = 'Configure uma chave de acesso do Mercado Pago antes de testar a conexão.';
            $settings->recordConnectionTest(false, $message);
            return back()->withErrors(['mercadopago'=>$message]);
        }

        try {
            $account = $gateway->testConnection();
            $identity = $account['nickname'] ?: $account['email'] ?: ($account['id'] ? 'conta '.$account['id'] : 'conta autenticada');
            $message = 'Conexão com Mercado Pago validada para '.$identity.'.';
            $settings->recordConnectionTest(true, $message);
            $audit->log($request,'saas.mercadopago.connection_tested',null,null,null,['result'=>'ok','account_id'=>$account['id'] ?? null]);
            return back()->with('success',$message);
        } catch (Throwable $e) {
            report($e);
            $message = 'Falha ao validar Mercado Pago: '.$e->getMessage();
            $settings->recordConnectionTest(false, $message);
            $audit->log($request,'saas.mercadopago.connection_tested',null,null,null,['result'=>'error']);
            return back()->withErrors(['mercadopago'=>$message]);
        }
    }

    public function runMonitor(Request $request, SaasMonitorService $monitor, PlatformAuditService $audit): RedirectResponse
    {
        try {
            $result = $monitor->run();
            $audit->log($request,'saas.monitor.executed',null,null,null,['result'=>$result]);
            return back()->with('success',sprintf(
                'Processamento concluído: %d fatura(s) criada(s), %d vencida(s), %d suspensa(s) e %d aviso(s).',
                $result['invoices_created'] ?? 0,
                $result['past_due'] ?? 0,
                $result['suspended'] ?? 0,
                $result['created'] ?? 0,
            ));
        } catch (Throwable $e) {
            report($e);
            $audit->log($request,'saas.monitor.executed',null,null,null,['result'=>'error']);
            return back()->withErrors(['monitor'=>'O processamento das cobranças falhou: '.$e->getMessage()]);
        }
    }
}
