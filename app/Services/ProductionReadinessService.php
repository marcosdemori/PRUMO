<?php

namespace App\Services;

use App\Models\PlatformAdmin;
use App\Models\User;
use App\Support\UiLabel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductionReadinessService
{
    public function __construct(private readonly HealthService $health, private readonly BackupService $backups) {}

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
        $add('session_secure', ! $production || config('session.secure') === true, 'Cookie de sessão seguro em produção.');
        $add('session_encrypt', ! $production || config('session.encrypt') === true, 'Sessão criptografada em produção.');
        $add('queue', ! $production || config('queue.default') !== 'sync', 'Fila não deve usar sync em produção.');
        $add('log_level', ! $production || in_array(strtolower((string)config('logging.channels.single.level','debug')),['warning','error','critical','alert','emergency'],true), 'LOG_LEVEL de produção deve ser warning ou superior.', false);

        $health = $this->health->check();
        foreach ($health['checks'] as $name=>$ok) $add('health_'.$name,(bool)$ok,UiLabel::healthCheck($name).' disponível.');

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

        $gatewayEnabled = (bool) config('services.mercadopago.enabled', false);
        $gatewayToken = trim((string) config('services.mercadopago.access_token', ''));
        $add('gateway_config', ! $gatewayEnabled || $gatewayToken !== '', 'Provedor de pagamento configurado ou desativado explicitamente.', false);
        $add('webhook_route', \Illuminate\Support\Facades\Route::has('webhooks.mercadopago'), 'Notificação automática de pagamento disponível.', false);
        $add('mail_config', !empty(config('mail.default')), 'Configuração de e-mail disponível.', false);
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
