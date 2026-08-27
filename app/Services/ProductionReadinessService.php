<?php

namespace App\Services;

use App\Models\PlatformAdmin;
use App\Models\User;
use App\Support\UiLabel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductionReadinessService
{
    public function __construct(
        private readonly HealthService $health,
        private readonly BackupService $backups,
        private readonly SaasBillingSettingsService $billingSettings,
        private readonly GoogleOAuthService $google,
    ) {}

    public function checks(): array
    {
        $production = app()->environment('production');
        $items = [];
        $add = function (string $key, bool $ok, string $message, bool $critical = true) use (&$items): void {
            $items[] = compact('key','ok','message','critical');
        };

        $add('app_key', filled(config('app.key')), 'APP_KEY configurada.');
        $add('debug', ! $production || config('app.debug') === false, $production ? 'APP_DEBUG precisa estar false em produção.' : 'APP_DEBUG permitido fora de produção.');
        $add('https', ! $production || str_starts_with((string)config('app.url'),'https://'), 'APP_URL deve usar HTTPS em produção.');
        $appHost = mb_strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $add('trusted_host', ! $production || ($appHost !== '' && ! in_array($appHost,['localhost','127.0.0.1','::1'],true)), 'APP_URL define o host canônico usado para bloquear Host Header poisoning.');
        $corsOrigins = array_values(array_filter((array) config('cors.allowed_origins', [])));
        $add('cors', ! $production || ($corsOrigins !== [] && ! in_array('*',$corsOrigins,true)), 'CORS de produção deve listar origens explícitas, sem wildcard.');
        $add('session_secure', ! $production || config('session.secure') === true, 'Cookie de sessão seguro em produção.');
        $add('session_encrypt', ! $production || config('session.encrypt') === true, 'Sessão criptografada em produção.');
        $sessionDriver = (string) config('session.driver');
        $add('session_revocable', ! $production || in_array($sessionDriver,['database','redis'],true), 'Sessões de produção devem usar database/redis para permitir revogação centralizada.');
        $add('queue', ! $production || config('queue.default') !== 'sync', 'Fila não deve usar sync em produção.');
        $add('log_level', ! $production || in_array(strtolower((string)config('logging.channels.single.level','debug')),['warning','error','critical','alert','emergency'],true), 'LOG_LEVEL de produção deve ser warning ou superior.', false);
        $add('proc_open', true, function_exists('proc_open') ? 'proc_open disponível para comandos auxiliares.' : 'proc_open está desativado pelo provedor; o PRUMO segue em modo compatível e alguns comandos auxiliares do framework podem ficar indisponíveis.', false);

        $health = $this->health->check();
        foreach ($health['checks'] as $name=>$ok) $add('health_'.$name,(bool)$ok,UiLabel::healthCheck($name).' disponível.');

        $driver = DB::connection()->getDriverName();
        if ($production && in_array($driver, ['mysql', 'mariadb'], true)) {
            try {
                $tables = ['professionals', 'appointments', 'schedule_blocks'];
                $engines = DB::table('information_schema.TABLES')
                    ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
                    ->whereIn('TABLE_NAME', $tables)
                    ->pluck('ENGINE', 'TABLE_NAME')
                    ->all();
                $notInnoDb = array_values(array_filter($tables, fn ($table) => strcasecmp((string) ($engines[$table] ?? ''), 'InnoDB') !== 0));
                $add('booking_transactions', $notInnoDb === [], $notInnoDb === []
                    ? 'Tabelas críticas da agenda usam InnoDB e suportam bloqueio transacional.'
                    : 'Tabelas críticas sem InnoDB: '.implode(', ', $notInnoDb).'.');
            } catch (\Throwable) {
                $add('booking_transactions', false, 'Não foi possível confirmar o mecanismo transacional das tabelas da agenda.');
            }
        } else {
            $add('booking_transactions', true, 'Mecanismo transacional da agenda será validado no MariaDB/MySQL de produção.', false);
        }

        try {
            $dbMigrations = Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration')->all() : [];
            $files = array_map(fn($file)=>pathinfo($file,PATHINFO_FILENAME), glob(database_path('migrations/*.php')) ?: []);
            $pending = array_values(array_diff($files,$dbMigrations));
            $add('migrations', $pending === [], $pending ? 'Migrações pendentes: '.implode(', ',$pending) : 'Todas as migrações foram aplicadas.');
        } catch (\Throwable $e) {
            $add('migrations', false, 'Não foi possível conferir as migrações.');
        }

        try {
            $add('platform_admin', PlatformAdmin::where('active',true)->exists(), 'Existe administrador ativo da plataforma.');
            $demo = User::whereIn('email',['admin@prumo.local','plataforma@prumo.local'])->exists();
            $add('demo_accounts', ! $production || ! $demo, 'Contas de demonstração não devem existir em produção.');
        } catch (\Throwable $e) {
            $add('platform_admin', false, 'Não foi possível conferir administrador da plataforma.');
        }

        $gatewayEnabled = $this->billingSettings->mercadoPagoEnabled();
        $gatewayToken = $this->billingSettings->accessToken();
        $gatewaySecret = $this->billingSettings->webhookSecret();
        $recurringActive = Schema::hasTable('company_subscriptions')
            ? \App\Models\CompanySubscription::where('billing_mode','recurring')->where('gateway_subscription_status','authorized')->count()
            : 0;
        // Mesmo com novas cobranças desativadas, contratos recorrentes já autorizados
        // ainda precisam da credencial e do webhook para sincronização/cancelamento.
        $gatewayRequired = $gatewayEnabled || $recurringActive > 0;
        $gatewayConfigured = ! $gatewayRequired || ($gatewayToken !== '' && $gatewaySecret !== '');
        $add(
            'gateway_config',
            $gatewayConfigured,
            $gatewayRequired
                ? 'Mercado Pago exige chave de acesso e segredo de webhook para cobrança SaaS segura'.($recurringActive > 0 ? ' e para '.$recurringActive.' recorrência(s) já autorizada(s).' : '.')
                : 'Mercado Pago está desativado e não há recorrências autorizadas dependentes do provedor.',
            $gatewayRequired
        );
        $webhookReady = \Illuminate\Support\Facades\Route::has('payments.mercadopago.webhook');
        $add(
            'webhook_route',
            ! $gatewayRequired || $webhookReady,
            $gatewayRequired
                ? 'Webhook Mercado Pago disponível; habilite no painel os tópicos payment, subscription_preapproval e subscription_authorized_payment.'
                : 'Webhook Mercado Pago não é obrigatório enquanto não houver cobrança online nem recorrências ativas.',
            $gatewayRequired
        );
        $mailer = strtolower((string) config('mail.default'));
        $fromAddress = (string) config('mail.from.address');
        $mailReady = ! $production || (! in_array($mailer,['','log','array'],true) && filter_var($fromAddress,FILTER_VALIDATE_EMAIL));
        $add('mail_config', $mailReady, $production ? 'E-mail transacional real configurado para confirmação e recuperação de acesso.' : 'Configuração de e-mail disponível.', $production);
        $tokenDays = (int) config('prumo.mobile_token_days',30);
        $add('mobile_token_lifetime', $tokenDays >= 1 && $tokenDays <= 90, 'Sessões Mobile expiram em até 90 dias.');
        $add('security_retention', (int)config('prumo.security_event_retention_days',180) >= 30 && (int)config('prumo.webhook_retention_days',90) >= 30, 'Retenção automática de logs de segurança e webhooks configurada.', false);
        $googleRequested = (bool) config('prumo.google_login_enabled', false);
        $googleReady = $this->google->enabled();
        $googleIssues = $this->google->configurationIssues();
        $add(
            'google_login',
            ! $googleRequested || $googleReady,
            $googleReady
                ? 'Acesso com Google configurado para Web, agendamento público e aplicativo.'
                : ($googleRequested ? 'Acesso com Google foi ativado, mas a configuração está incompleta: '.implode(' ', $googleIssues) : 'Acesso com Google está desativado.'),
            $googleRequested
        );
        $add('saas_tables', Schema::hasTable('saas_notifications') || Schema::hasTable('saas_plans'), 'Estruturas SaaS disponíveis.', false);

        $latest = $this->backups->latest();
        $recent = false; $backupIntegrity = false;
        if ($latest && isset($latest['created_at'])) {
            try { $recent = now()->diffInHours(\Carbon\Carbon::parse($latest['created_at'])) <= 48; } catch (\Throwable) {}
            $backupFile = storage_path('app/private/backups/'.basename((string)($latest['file'] ?? '')));
            if (is_file($backupFile) && ! empty($latest['sha256'])) {
                $backupIntegrity = hash_equals((string)$latest['sha256'], (string)hash_file('sha256', $backupFile));
            }
        }
        $add('backup', ! $production || ($recent && $backupIntegrity), $latest ? 'Última cópia de segurança: '.($latest['created_at'] ?? 'desconhecido').($backupIntegrity ? ' (integridade OK)' : ' (integridade não confirmada)') : 'Nenhuma cópia de segurança privada registrada.', false);

        $heartbeat = storage_path('app/private/health/scheduler.json');
        $schedulerFresh = false;
        if (is_file($heartbeat)) {
            $schedulerFresh = (time() - filemtime($heartbeat)) <= 600;
        }
        $add('scheduler', ! $production || $schedulerFresh, $schedulerFresh ? 'Agendador com sinal de atividade recente.' : 'Sinal de atividade do agendador ausente ou antigo.', false);

        return $items;
    }

    public function summary(): array
    {
        $checks=$this->checks();
        return [
            'checks'=>$checks,
            'passed'=>collect($checks)->where('ok',true)->count(),
            'failed'=>collect($checks)->where('ok',false)->count(),
            'critical_failed'=>collect($checks)->where('ok',false)->where('critical',true)->count(),
        ];
    }
}
