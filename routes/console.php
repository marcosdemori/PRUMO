<?php

use App\Models\PlatformAdmin;
use App\Models\User;
use App\Services\AutomationService;
use App\Services\BackupService;
use App\Services\CommercialReadinessService;
use App\Services\MessageDeliveryService;
use App\Services\MobilePushService;
use App\Services\ProductionReadinessService;
use App\Services\SaasMonitorService;
use App\Services\SecurityRetentionService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

Artisan::command('prumo:about', function () {
    $this->info('PRUMO '.config('prumo.version').' - Sua barbearia sob controle.');
})->purpose('Exibe informações do PRUMO');

Artisan::command('prumo:automations', function (AutomationService $automations, MessageDeliveryService $delivery) {
    $generated = $automations->runScheduled();
    $sent = $delivery->dispatchPending();
    $this->info("Automações: {$generated['created']} criada(s), {$generated['waitlist_expired']} espera(s) expirada(s), {$sent['sent']} enviada(s), {$sent['failed']} falha(s).");
})->purpose('Gera e envia automações de relacionamento do PRUMO');

Artisan::command('prumo:heartbeat', function () {
    $dir=storage_path('app/private/health');
    if (! is_dir($dir)) @mkdir($dir,0750,true);
    file_put_contents($dir.'/scheduler.json', json_encode(['at'=>now()->toIso8601String(),'version'=>config('prumo.version')], JSON_PRETTY_PRINT));
})->purpose('Registra heartbeat do scheduler para homologação');

Artisan::command('prumo:backup {--keep=14}', function (BackupService $backups) {
    try {
        $result=$backups->create(max(1,(int)$this->option('keep')));
        $this->info('Backup criado: '.$result['file']);
        $this->line('SHA-256: '.$result['sha256']);
        return 0;
    } catch (Throwable $e) {
        $this->error($e->getMessage());
        return 1;
    }
})->purpose('Cria backup privado do MariaDB/MySQL com manifesto SHA-256');

Artisan::command('prumo:restore-backup {file} {--confirm=} {--force-production}', function (BackupService $backups) {
    if ((string)$this->option('confirm') !== 'RESTORE') {
        $this->error('Restore bloqueado. Use --confirm=RESTORE explicitamente.');
        return 1;
    }
    if (app()->environment('production') && ! $this->option('force-production')) {
        $this->error('Restore em produção exige também --force-production. Faça backup antes.');
        return 1;
    }
    if (! $this->confirm('Esta operação substitui dados do banco atual. Continuar?', false)) return 1;
    try {
        $backups->restore((string)$this->argument('file'));
        $this->info('Backup restaurado. Execute php artisan optimize:clear e valide o sistema.');
        return 0;
    } catch (Throwable $e) {
        $this->error($e->getMessage());
        return 1;
    }
})->purpose('Restaura um SQL da pasta privada com confirmação explícita');

Artisan::command('prumo:commercial-check {--strict}', function (CommercialReadinessService $readiness) {
    $summary=$readiness->summary();
    foreach ($summary['checks'] as $check) {
        $prefix=$check['ok']?'[OK]':($check['critical']?'[ERRO]':'[AVISO]');
        $this->line($prefix.' '.$check['message']);
    }
    $this->newLine();
    $this->info("Release comercial: {$summary['passed']} OK, {$summary['failed']} pendência(s), {$summary['critical_failed']} crítica(s).");
    if ($summary['critical_failed']>0) return 1;
    if ($this->option('strict') && $summary['failed']>0) return 1;
    return 0;
})->purpose('Executa o gate comercial final do PRUMO');

Artisan::command('prumo:production-check {--strict}', function (ProductionReadinessService $readiness) {
    $summary=$readiness->summary();
    foreach ($summary['checks'] as $check) {
        $prefix=$check['ok']?'[OK]':($check['critical']?'[ERRO]':'[AVISO]');
        $this->line($prefix.' '.$check['message']);
    }
    $this->newLine();
    $this->info("Homologação: {$summary['passed']} OK, {$summary['failed']} pendência(s), {$summary['critical_failed']} crítica(s).");
    if ($summary['critical_failed']>0) return 1;
    if ($this->option('strict') && $summary['failed']>0) return 1;
    return 0;
})->purpose('Executa o gate único de prontidão para produção');

Artisan::command('prumo:platform-admin {email} {--name=Administrador PRUMO}', function (string $email) {
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Informe um e-mail válido.');
        return 1;
    }
    $existing = User::where('email', $email)->first();
    if ($existing && $existing->company_id) {
        $this->error('Esse e-mail já pertence a um usuário de barbearia. Use outro endereço para a plataforma.');
        return 1;
    }
    $password = $this->secret('Senha do administrador da plataforma (mínimo 12 caracteres)');
    if (! is_string($password) || mb_strlen($password) < 12
        || ! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password)
        || ! preg_match('/\d/', $password) || ! preg_match('/[^A-Za-z0-9]/', $password)) {
        $this->error('A senha precisa ter pelo menos 12 caracteres, maiúscula, minúscula, número e símbolo.');
        return 1;
    }
    $confirmation = $this->secret('Repita a senha');
    if ($password !== $confirmation) {
        $this->error('As senhas não conferem.');
        return 1;
    }
    $user = User::updateOrCreate(['email' => $email], [
        'company_id' => null, 'branch_id' => null, 'name' => (string) $this->option('name'),
        'password' => Hash::make($password), 'role' => 'admin', 'active' => true,
    ]);
    PlatformAdmin::updateOrCreate(['user_id' => $user->id], ['super_admin' => true, 'active' => true]);
    $this->info('Administrador da plataforma criado/atualizado com sucesso.');
    return 0;
})->purpose('Cria ou atualiza o administrador seguro da plataforma PRUMO');

Schedule::command('prumo:heartbeat')->everyMinute()->withoutOverlapping(5);
Artisan::command('prumo:saas-monitor', function (SaasMonitorService $monitor) {
    $result = $monitor->run();
    $this->info('SaaS: '.$result['invoices_created'].' fatura(s) criada(s), '.$result['past_due'].' cobrança(s) vencida(s), '.$result['suspended'].' assinatura(s) suspensa(s), '.$result['created'].' alerta(s) operacional(is).');
})->purpose('Monitora vencimentos e pendencias SaaS');

Schedule::command('prumo:automations')->everyFiveMinutes()->withoutOverlapping(10);
Artisan::command('prumo:mobile-reminders', function (MobilePushService $push) { $this->info('Lembretes enviados: '.$push->sendAppointmentReminders()); })->purpose('Envia lembretes do aplicativo');
Schedule::command('prumo:mobile-reminders')->everyTenMinutes()->withoutOverlapping(10);
Schedule::command('prumo:saas-monitor')->dailyAt('07:00')->withoutOverlapping(30);


Artisan::command('prumo:security-prune', function (SecurityRetentionService $retention) {
    $result = $retention->prune();
    $this->info('Retenção de segurança concluída: '.collect($result)->sum().' registro(s) removido(s).');
    foreach ($result as $table=>$count) $this->line(' - '.$table.': '.$count);
    return 0;
})->purpose('Remove tokens expirados e logs de segurança além da retenção configurada');

Schedule::command('prumo:security-prune')->dailyAt('03:20')->withoutOverlapping(30);
