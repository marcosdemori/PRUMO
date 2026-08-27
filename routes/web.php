<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CommissionPaymentController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FinancialEntryController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MercadoPagoWebhookController;
use App\Http\Controllers\MerchantPixController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\SaasOperationsController;
use App\Http\Controllers\SaasEnterpriseController;
use App\Http\Controllers\SaasDashboardController;
use App\Http\Controllers\SaasFinanceController;
use App\Http\Controllers\SaasPortalController;
use App\Http\Controllers\SaasSupportController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfessionalController;
use App\Http\Controllers\PublicAppointmentActionController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\BookingGoogleAuthController;
use App\Http\Controllers\MobileGoogleAuthController;
use App\Http\Controllers\RecurrenceController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::post('/webhooks/mercadopago', MercadoPagoWebhookController::class)->middleware('throttle:120,1')->name('payments.mercadopago.webhook');

Route::get('/health/ready', [HealthController::class, 'ready'])->middleware('throttle:30,1')->name('health.ready');

Route::get('/agendar/{company:slug}', [PublicBookingController::class, 'show'])->name('booking.show');
Route::post('/agendar/{company:slug}', [PublicBookingController::class, 'store'])->middleware('throttle:12,1')->name('booking.store');
Route::post('/agendar/{company:slug}/espera', [PublicBookingController::class, 'storeWaitlist'])->middleware('throttle:8,1')->name('booking.waitlist.store');
Route::get('/agendar/{company:slug}/google', [BookingGoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('booking.google.redirect');
Route::get('/agendar/google/callback', [BookingGoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('booking.google.callback');
Route::get('/mobile/google', [MobileGoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('mobile.google.redirect');
Route::get('/mobile/google/callback', [MobileGoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('mobile.google.callback');
Route::match(['get', 'post'], '/agendamento/{appointment}/confirmar', [PublicAppointmentActionController::class, 'confirm'])->middleware('throttle:12,1')->name('booking.appointment.confirm');
Route::match(['get', 'post'], '/agendamento/{appointment}/cancelar', [PublicAppointmentActionController::class, 'cancel'])->middleware('throttle:12,1')->name('booking.appointment.cancel');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/esqueci-senha', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/esqueci-senha', [PasswordResetController::class, 'sendLink'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/redefinir-senha/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/redefinir-senha', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('password.update');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('google.callback');
    Route::get('/cadastro/google', [GoogleAuthController::class, 'showRegistration'])->name('google.register');
    Route::post('/cadastro/google', [GoogleAuthController::class, 'register'])->middleware('throttle:8,1')->name('google.register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/conta', [AccountController::class, 'status'])->name('account.status');
    Route::get('/conta/plano', [AccountController::class, 'plan'])->name('account.plan');
    Route::get('/conta/assinatura', [SaasPortalController::class, 'index'])->name('account.subscription');
    Route::post('/conta/plano/solicitar-alteracao', [AccountController::class, 'requestPlanChange'])->name('account.plan.change-request');
    Route::post('/conta/plano/checkout/{plan}', [AccountController::class, 'checkout'])->name('account.plan.checkout');
    Route::post('/conta/plano/fatura/{invoice}/pagar', [AccountController::class, 'payInvoice'])->name('account.invoice.pay');
    Route::post('/conta/plano/renovacao/cancelar', [AccountController::class, 'cancelRecurring'])->name('account.recurring.cancel');

    Route::prefix('plataforma')->name('platform.')->middleware('platform.admin')->group(function () {
        Route::get('/', [PlatformController::class, 'index'])->name('dashboard');
        Route::post('/empresas', [PlatformController::class, 'storeCompany'])->name('companies.store');
        Route::get('/empresas/{company}', [PlatformController::class, 'show'])->name('companies.show');
        Route::get('/cobrancas', [PlatformController::class, 'billing'])->name('billing.index');
        Route::get('/operacao-saas', [SaasOperationsController::class, 'index'])->name('operations.index');
        Route::get('/dashboard-saas', [SaasDashboardController::class, 'index'])->name('saas.dashboard');
        Route::get('/comunicacoes-saas', [\App\Http\Controllers\SaasNotificationsController::class, 'index'])->name('notifications.index');
        Route::get('/financeiro-saas', [SaasFinanceController::class, 'index'])->name('finance.index');
        Route::put('/financeiro-saas/configuracao', [SaasFinanceController::class, 'updateSettings'])->name('finance.settings.update');
        Route::post('/financeiro-saas/testar-mercadopago', [SaasFinanceController::class, 'testMercadoPago'])->middleware('throttle:10,1')->name('finance.mercadopago.test');
        Route::post('/financeiro-saas/executar-monitor', [SaasFinanceController::class, 'runMonitor'])->middleware('throttle:5,1')->name('finance.monitor.run');
        Route::get('/suporte-saas', [SaasSupportController::class, 'index'])->name('support.index');
        Route::get('/enterprise', [SaasEnterpriseController::class, 'index'])->name('enterprise');
        Route::put('/empresas/{company}/assinatura', [PlatformController::class, 'updateSubscription'])->name('companies.subscription.update');
        Route::patch('/empresas/{company}/situacao', [PlatformController::class, 'toggleCompany'])->name('companies.toggle');
        Route::post('/planos', [PlatformController::class, 'storePlan'])->name('plans.store');
        Route::put('/planos/{plan}', [PlatformController::class, 'updatePlan'])->name('plans.update');
    });

    Route::middleware(['tenant.access','tenant.audit'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

        Route::get('/implantacao', [OnboardingController::class, 'index'])->middleware('permission:settings.view')->name('onboarding.index');
        Route::put('/implantacao/perfil', [OnboardingController::class, 'updateProfile'])->middleware('permission:settings.manage')->name('onboarding.profile.update');
        Route::post('/implantacao/concluir', [OnboardingController::class, 'complete'])->middleware('permission:settings.manage')->name('onboarding.complete');

        Route::get('/agenda', [AppointmentController::class, 'index'])->middleware('permission:appointments.view')->name('appointments.index');
        Route::post('/agenda', [AppointmentController::class, 'store'])->middleware('permission:appointments.manage')->name('appointments.store');
        Route::patch('/agenda/{appointment}/status', [AppointmentController::class, 'status'])->middleware('permission:appointments.manage')->name('appointments.status');
        Route::post('/agenda/{appointment}/check-in', [AppointmentController::class, 'checkIn'])->middleware('permission:appointments.service')->name('appointments.checkin');
        Route::post('/agenda/{appointment}/iniciar', [AppointmentController::class, 'startService'])->middleware('permission:appointments.service')->name('appointments.start');
        Route::post('/agenda/bloqueios', [ScheduleController::class, 'storeBlock'])->middleware('permission:schedule.manage')->name('schedule.blocks.store');
        Route::delete('/agenda/bloqueios/{block}', [ScheduleController::class, 'destroyBlock'])->middleware('permission:schedule.manage')->name('schedule.blocks.destroy');
        Route::put('/profissionais/{professional}/horarios', [ScheduleController::class, 'updateHours'])->middleware('permission:schedule.manage')->name('schedule.hours.update');

        Route::get('/comandas', [OrderController::class, 'index'])->middleware('permission:orders.view')->name('orders.index');
        Route::post('/comandas/agendamento/{appointment}', [OrderController::class, 'open'])->middleware('permission:orders.manage')->name('orders.open');
        Route::get('/comandas/{order}', [OrderController::class, 'show'])->middleware('permission:orders.view')->name('orders.show');
        Route::post('/comandas/{order}/itens', [OrderController::class, 'addItem'])->middleware('permission:orders.manage')->name('orders.items.store');
        Route::delete('/comandas/{order}/itens/{item}', [OrderController::class, 'removeItem'])->middleware('permission:orders.manage')->name('orders.items.destroy');
        Route::post('/comandas/{order}/finalizar', [OrderController::class, 'checkout'])->middleware('permission:orders.manage')->name('orders.checkout');
        Route::post('/comandas/{order}/pix', [MerchantPixController::class, 'create'])->middleware('permission:orders.manage')->name('orders.pix.create');
        Route::post('/comandas/{order}/pix/{paymentRequest}/confirmar', [MerchantPixController::class, 'confirm'])->middleware('permission:orders.manage')->name('orders.pix.confirm');

        Route::get('/produtos', [ProductController::class, 'index'])->middleware('permission:products.view')->name('products.index');
        Route::post('/produtos', [ProductController::class, 'store'])->middleware('permission:products.manage')->name('products.store');
        Route::post('/produtos/{product}/estoque', [ProductController::class, 'adjustStock'])->middleware('permission:products.manage')->name('products.stock.adjust');

        Route::get('/financeiro', [FinanceController::class, 'index'])->middleware('permission:finance.view')->name('finance.index');
        Route::post('/financeiro/caixa/abrir', [CashRegisterController::class, 'open'])->middleware('permission:finance.manage')->name('finance.cash.open');
        Route::post('/financeiro/caixa/{cashRegister}/fechar', [CashRegisterController::class, 'close'])->middleware('permission:finance.manage')->name('finance.cash.close');
        Route::post('/financeiro/caixa/movimentos', [CashRegisterController::class, 'movement'])->middleware('permission:finance.manage')->name('finance.cash.movement');
        Route::post('/financeiro/contas', [FinancialEntryController::class, 'store'])->middleware('permission:finance.manage')->name('finance.entries.store');
        Route::post('/financeiro/contas/{entry}/baixar', [FinancialEntryController::class, 'settle'])->middleware('permission:finance.manage')->name('finance.entries.settle');
        Route::patch('/financeiro/contas/{entry}/cancelar', [FinancialEntryController::class, 'cancel'])->middleware('permission:finance.manage')->name('finance.entries.cancel');
        Route::get('/financeiro/comissoes', [FinanceController::class, 'commissions'])->middleware('permission:finance.view')->name('finance.commissions');
        Route::post('/financeiro/comissoes/{professional}/pagar', [CommissionPaymentController::class, 'store'])->middleware('permission:finance.manage')->name('finance.commissions.pay');
        Route::get('/financeiro/relatorio', [FinanceController::class, 'report'])->middleware('permission:finance.view')->name('finance.report');

        Route::get('/crm', [CrmController::class, 'index'])->middleware('permission:crm.view')->name('crm.index');

        Route::get('/automacao', [AutomationController::class, 'index'])->middleware('permission:automation.view')->name('automation.index');
        Route::put('/automacao/configuracoes', [AutomationController::class, 'updateSettings'])->middleware('permission:automation.manage')->name('automation.settings.update');
        Route::post('/automacao/conexao/testar', [AutomationController::class, 'testConnection'])->middleware('permission:automation.manage')->name('automation.connection.test');
        Route::post('/automacao/executar', [AutomationController::class, 'runNow'])->middleware('permission:automation.manage')->name('automation.run');
        Route::get('/automacao/mensagens/{message}/whatsapp', [AutomationController::class, 'openWhatsapp'])->middleware('permission:automation.manage')->name('automation.messages.whatsapp');
        Route::post('/automacao/mensagens/{message}/enviada', [AutomationController::class, 'markSent'])->middleware('permission:automation.manage')->name('automation.messages.sent');
        Route::post('/automacao/mensagens/{message}/repetir', [AutomationController::class, 'retry'])->middleware('permission:automation.manage')->name('automation.messages.retry');
        Route::patch('/automacao/mensagens/{message}/cancelar', [AutomationController::class, 'cancel'])->middleware('permission:automation.manage')->name('automation.messages.cancel');
        Route::post('/automacao/lista-espera', [AutomationController::class, 'storeWaitlist'])->middleware('permission:automation.manage')->name('automation.waitlist.store');
        Route::patch('/automacao/lista-espera/{entry}', [AutomationController::class, 'updateWaitlist'])->middleware('permission:automation.manage')->name('automation.waitlist.update');

        Route::get('/recorrencia', [RecurrenceController::class, 'index'])->middleware('permission:recurrence.view')->name('recurrence.index');
        Route::put('/recorrencia/fidelidade', [RecurrenceController::class, 'updateSettings'])->middleware('permission:recurrence.manage')->name('recurrence.settings.update');
        Route::post('/recorrencia/pacotes', [RecurrenceController::class, 'storePackage'])->middleware('permission:recurrence.manage')->name('recurrence.packages.store');
        Route::post('/recorrencia/clube', [RecurrenceController::class, 'storePlan'])->middleware('permission:recurrence.manage')->name('recurrence.plans.store');
        Route::post('/recorrencia/cupons', [RecurrenceController::class, 'storeCoupon'])->middleware('permission:recurrence.manage')->name('recurrence.coupons.store');
        Route::post('/recorrencia/vender-pacote', [RecurrenceController::class, 'sellPackage'])->middleware('permission:recurrence.manage')->name('recurrence.packages.sell');
        Route::post('/recorrencia/ativar-clube', [RecurrenceController::class, 'sellMembership'])->middleware('permission:recurrence.manage')->name('recurrence.memberships.sell');
        Route::post('/recorrencia/indicacoes', [RecurrenceController::class, 'storeReferral'])->middleware('permission:recurrence.manage')->name('recurrence.referrals.store');

        Route::get('/clientes', [ClientController::class, 'index'])->middleware('permission:clients.view')->name('clients.index');
        Route::post('/clientes', [ClientController::class, 'store'])->middleware('permission:clients.manage')->name('clients.store');
        Route::get('/clientes/{client}', [ClientController::class, 'show'])->middleware('permission:clients.view')->name('clients.show');
        Route::put('/clientes/{client}', [ClientController::class, 'update'])->middleware('permission:clients.manage')->name('clients.update');
        Route::put('/clientes/{client}/preferencias', [ClientController::class, 'updatePreferences'])->middleware('permission:clients.manage')->name('clients.preferences.update');
        Route::post('/clientes/{client}/observacoes', [ClientController::class, 'storeNote'])->middleware('permission:clients.manage')->name('clients.notes.store');
        Route::delete('/clientes/{client}/observacoes/{note}', [ClientController::class, 'destroyNote'])->middleware('permission:clients.manage')->name('clients.notes.destroy');
        Route::post('/clientes/{client}/contatos', [ClientController::class, 'storeContact'])->middleware('permission:clients.manage')->name('clients.contacts.store');
        Route::post('/clientes/{client}/fotos', [ClientController::class, 'storePhoto'])->middleware('permission:clients.manage')->name('clients.photos.store');
        Route::get('/clientes/{client}/fotos/{photo}/arquivo', [ClientController::class, 'photoFile'])->middleware('permission:clients.view')->name('clients.photos.file');
        Route::delete('/clientes/{client}/fotos/{photo}', [ClientController::class, 'destroyPhoto'])->middleware('permission:clients.manage')->name('clients.photos.destroy');

        Route::get('/profissionais', [ProfessionalController::class, 'index'])->middleware('permission:professionals.view')->name('professionals.index');
        Route::post('/profissionais', [ProfessionalController::class, 'store'])->middleware('permission:professionals.manage')->name('professionals.store');
        Route::get('/servicos', [ServiceController::class, 'index'])->middleware('permission:services.view')->name('services.index');
        Route::post('/servicos', [ServiceController::class, 'store'])->middleware('permission:services.manage')->name('services.store');

        Route::get('/configuracoes', [SettingsController::class, 'index'])->middleware('permission:settings.view')->name('settings.index');
        Route::post('/configuracoes/unidades', [SettingsController::class, 'storeBranch'])->middleware('permission:settings.manage')->name('settings.branches.store');
        Route::post('/configuracoes/usuarios', [SettingsController::class, 'storeUser'])->middleware('permission:settings.manage')->name('settings.users.store');
        Route::patch('/configuracoes/usuarios/{user}', [SettingsController::class, 'toggleUser'])->middleware('permission:settings.manage')->name('settings.users.toggle');
        Route::patch('/configuracoes/usuarios/{user}/profissional', [SettingsController::class, 'linkProfessional'])->middleware('permission:settings.manage')->name('settings.users.professional');
        Route::put('/configuracoes/pagamentos', [SettingsController::class, 'updatePayments'])->middleware('permission:settings.manage')->name('settings.payments.update');

        Route::get('/privacidade', [PrivacyController::class, 'index'])->middleware('permission:privacy.view')->name('privacy.index');
        Route::get('/privacidade/clientes/{client}/exportar', [PrivacyController::class, 'export'])->middleware('permission:privacy.manage')->name('privacy.clients.export');
        Route::post('/privacidade/clientes/{client}/anonimizar', [PrivacyController::class, 'anonymize'])->middleware('permission:privacy.manage')->name('privacy.clients.anonymize');
        Route::get('/seguranca', [SecurityController::class, 'index'])->middleware('permission:security.view')->name('security.index');
    });
});
