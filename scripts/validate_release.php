<?php

$root = dirname(__DIR__);
$errors = [];
$checks = 0;
$assert = function (bool $condition, string $label) use (&$errors, &$checks): void {
    $checks++;
    echo ($condition ? '[OK] ' : '[ERRO] ').$label."\n";
    if (! $condition) $errors[] = $label;
};
$read = fn(string $path): string => (string) file_get_contents($root.'/'.$path);
$contains = function (string $path, string $needle, string $label) use ($assert, $read): void {
    $assert(str_contains($read($path), $needle), $label);
};

$required = [
    'PRUMO.bat','VERSION','README.md','CHANGELOG.md','composer.json','.env.example','.env.hostinger.example',
    'config/prumo.php','config/permissions.php','bootstrap/app.php','routes/web.php','routes/console.php',
    'public/css/prumo.css','public/js/prumo.js','public/manifest.webmanifest','public/service-worker.js',
    'mobile/package.json','mobile/capacitor.config.json','mobile/scripts/apply-android-version.ps1','docs/mobile/ANDROID.md',
    'docs/README.md','docs/WINDOWS.md','docs/ARCHITECTURE.md','docs/OPERATIONS.md','docs/DEPLOY_HOSTINGER.md','docs/GOOGLE_LOGIN.md','docs/TROUBLESHOOTING_MARIADB_WINDOWS.md','docs/mobile/ANDROID.md','docs/brand/IDENTIDADE.md','docs/brand/PRUMO_identidade_visual.png','docs/release/HOMOLOGACAO_COMERCIAL.md','database/schema/prumo.sql',
    'scripts/validate_release.php','scripts/create_local_database.php','scripts/check_database_connection.php','scripts/repair_local_mariadb_auth.ps1','scripts/stop_local_processes.ps1',
    'app/Services/AutomationService.php','app/Services/BackupService.php','app/Services/CashRegisterService.php','app/Services/ClientInsightService.php',
    'app/Services/FinanceService.php','app/Services/HealthService.php','app/Services/MessageDeliveryService.php','app/Services/OrderService.php',
    'app/Services/PermissionService.php','app/Services/PlatformAuditService.php','app/Services/PrivacyService.php','app/Services/ProductionReadinessService.php',
    'app/Services/RecurrenceService.php','app/Services/SaasService.php','app/Services/SecurityAuditService.php','app/Services/OnboardingService.php','app/Services/CommercialReadinessService.php','app/Services/GoogleOAuthService.php',
    'app/Http/Middleware/AuditTenantMutation.php','app/Http/Middleware/EnsurePermission.php','app/Http/Middleware/EnsurePlatformAdmin.php',
    'app/Http/Middleware/EnsureTenantAccess.php','app/Http/Middleware/SecurityHeaders.php',
    'app/Http/Controllers/AuthController.php','app/Http/Controllers/GoogleAuthController.php','app/Http/Controllers/HealthController.php','app/Http/Controllers/PrivacyController.php',
    'app/Http/Controllers/SecurityController.php','app/Http/Controllers/PlatformController.php','app/Http/Controllers/SettingsController.php','app/Http/Controllers/LandingController.php','app/Http/Controllers/OnboardingController.php',
    'app/Http/Controllers/ClientController.php','app/Http/Controllers/AppointmentController.php','app/Http/Controllers/OrderController.php',
    'app/Models/TenantAuditLog.php','app/Models/SecurityEvent.php','app/Models/DataPrivacyRequest.php','app/Models/User.php','app/Models/CompanyProfile.php',
    'resources/views/auth/google-register.blade.php','resources/views/partials/service-worker.blade.php','resources/views/privacy/index.blade.php','resources/views/security/index.blade.php','resources/views/errors/database.blade.php','resources/views/layouts/app.blade.php','resources/views/landing/index.blade.php','resources/views/onboarding/index.blade.php','resources/views/components/icon.blade.php',
    'resources/views/clients/show.blade.php','resources/views/appointments/index.blade.php','resources/views/settings/index.blade.php',
    'tests/Feature/GoogleAuthV110Test.php','tests/Feature/ComposerGoogleOAuthV113Test.php','tests/Feature/MobileNavigationV110Test.php','tests/Feature/AutomationMigrationResumeV107Test.php','tests/Feature/ViewContractsV108Test.php','tests/Feature/WindowsCentralV112Test.php','tests/Feature/LocalDatabaseGuardV103Test.php','tests/Feature/MariaDbRepairV104Test.php','tests/Feature/MariaDbNativeArgsV105Test.php','tests/Feature/MariaDbCurrentUserAliasV106Test.php','tests/Feature/CommercialReleaseV100Test.php','tests/Feature/ProductionReadinessV090Test.php','tests/Feature/SaasV080Test.php','tests/Feature/AutomationV070Test.php',
    'tests/Feature/RecurrenceV060Test.php','tests/Feature/CrmV050Test.php','tests/Feature/FinanceV040Test.php',
];
foreach (range(1,12) as $n) {
    $pattern = sprintf('%06d', $n);
    $matches = glob($root.'/database/migrations/*_'.$pattern.'_*');
    $assert(count($matches) === 1, 'migration '.$pattern.' presente exatamente uma vez');
}
foreach ($required as $file) $assert(is_file($root.'/'.$file), 'arquivo obrigatório: '.$file);

$mobile = json_decode($read('mobile/package.json'), true);
$capacitor = json_decode($read('mobile/capacitor.config.json'), true);
$manifest = json_decode($read('public/manifest.webmanifest'), true);
$assert(is_array($mobile), 'mobile/package.json válido');
$assert(is_array($capacitor), 'capacitor.config.json válido');
$assert(is_array($manifest), 'manifest.webmanifest válido');
$assert(($mobile['version'] ?? null) === '1.2.5', 'Mobile sincronizado em 1.2.5');
$assert(($mobile['dependencies']['@capacitor/core'] ?? null) === '8.5.0', 'Capacitor Core 8.5.0 preservado');
$assert(($capacitor['appId'] ?? null) === 'br.com.megaonline.prumo', 'appId Android correto');
$assert(($capacitor['server']['url'] ?? null) === 'https://noprumo.megaonline.app.br', 'Mobile aponta para HTTPS de produção');
$assert(($capacitor['android']['allowMixedContent'] ?? null) === false && ($capacitor['server']['cleartext'] ?? null) === false, 'Mobile bloqueia mixed content/cleartext');
$assert(($manifest['short_name'] ?? null) === 'PRUMO', 'manifest PWA usa PRUMO');

foreach ([
    ['config/prumo.php',"'version' => '1.2.5'",'versão Web 1.2.5'],
    ['VERSION','1.2.5','VERSION em 1.2.5'],
    ['mobile/scripts/apply-android-version.ps1',"versionName = '1.2.5'",'Android versionName 1.2.5'],
    ['mobile/scripts/apply-android-version.ps1','$versionCode = 25','Android versionCode 25'],
    ['public/service-worker.js','prumo-shell-v125','cache PWA v1.2.5'],
    ['docs/mobile/ANDROID.md','versionCode: `25`','documentação Android versionCode 25'],
] as [$p,$n,$l]) $contains($p,$n,$l);

$bat=$read('PRUMO.bat');
foreach (['PRUMO - CENTRAL WINDOWS','Ambiente local e Web','Banco e automacoes','Qualidade e homologacao','Mobile e Android','Producao e SaaS','Backup e restauracao','Google e integracoes','Git e atalhos','Diagnostico geral','SUBIR TUDO','prumo:commercial-check --strict','prumo:production-check --strict','prumo:backup --keep=14','prumo:restore-backup'] as $needle) {
    $assert(str_contains($bat,$needle),'PRUMO.bat contém '.$needle);
}
$assert(str_contains($bat,'if exist "%ROOT%\VERSION"'),'PRUMO.bat lê VERSION canônico');
$assert(str_contains($bat,'CLEAN_OBSOLETE_LAUNCHERS_SILENT'),'PRUMO.bat remove launchers antigos conhecidos');
$assert(str_contains($bat,'CLEAN_OBSOLETE_PROJECT_FILES_SILENT'),'PRUMO.bat remove docs/schemas históricos após atualização incremental');
foreach (['docs\\UPDATE_v*.md','docs\\INSTALACAO.md','database\\schema\\prumo_v*.sql','COMMIT.txt','VALIDACAO.md'] as $needle) $assert(str_contains($bat,$needle),'limpeza incremental cobre '.$needle);
$assert(! str_starts_with($bat, "\xEF\xBB\xBF"), 'PRUMO.bat sem BOM');
$assert(str_contains($bat,"\r\n"), 'PRUMO.bat em CRLF');
$assert(! preg_match('/(?<!\r)\n/', $bat), 'PRUMO.bat sem LF isolado');
$assert(str_contains($bat, 'goto :BOOTSTRAP'), 'PRUMO.bat desvia imediatamente para bootstrap protegido');
$assert(preg_match_all('/^:LOAD_LOCAL_VERSION\r?$/m', $bat) === 1, 'PRUMO.bat possui uma unica label LOAD_LOCAL_VERSION');
$assert(substr_count($bat, ':CLEAN_OBSOLETE_PROJECT_FILES_SILENT') >= 2, 'PRUMO.bat define e chama limpeza canonica');
$assert(! preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $bat), 'PRUMO.bat sem caracteres de controle ocultos');
$assert(! str_contains($bat, "storage\x07pp") && ! str_contains($bat, "scripts\x0balidate") && ! str_contains($bat, "vendor\x07utoload"), 'PRUMO.bat sem escapes corrompidos em caminhos');
$batLabels=[];
preg_match_all('/^:([A-Za-z0-9_]+)\r?$/m', $bat, $labelMatches);
foreach ($labelMatches[1] ?? [] as $label) $batLabels[strtoupper($label)] = ($batLabels[strtoupper($label)] ?? 0) + 1;
$duplicateLabels=array_keys(array_filter($batLabels, fn($count)=>$count!==1));
$assert($duplicateLabels === [], 'PRUMO.bat sem labels duplicadas'.($duplicateLabels ? ': '.implode(', ',$duplicateLabels) : ''));
preg_match_all('/(?:goto|call)\s+:([A-Za-z0-9_]+)/i', $bat, $refMatches);
$missingBatLabels=[];
foreach (array_unique($refMatches[1] ?? []) as $label) if (! isset($batLabels[strtoupper($label)])) $missingBatLabels[]=$label;
$assert($missingBatLabels === [], 'PRUMO.bat sem referencias para labels inexistentes'.($missingBatLabels ? ': '.implode(', ',$missingBatLabels) : ''));
$assert(str_contains($bat, 'DB_CHECK_RC'), 'PRUMO.bat captura retorno da verificacao do banco');
$assert(str_contains($bat, 'repair_local_mariadb_auth.ps1'), 'PRUMO.bat aciona reparo GSSAPI');
$assert(str_contains($bat, 'check_database_connection.php'), 'PRUMO.bat executa preflight Laravel/PDO');
$assert(str_contains($bat, 'DB_PREFLIGHT_ONLY'), 'PRUMO.bat bloqueia start sem preflight');
$assert(str_contains($bat, 'stop_local_processes.ps1'), 'PRUMO.bat encerra processos locais antigos do proprio projeto');
$assert(str_contains($bat, 'php artisan view:cache'), 'PRUMO.bat compila views Blade antes do start');
$createDb=$read('scripts/create_local_database.php');
foreach (['auth_gssapi_client','exit(54)','usuário local dedicado'] as $needle) $assert(str_contains($createDb,$needle),'detector MariaDB cobre '.$needle);
$preflight=$read('scripts/check_database_connection.php');
foreach (['DB_URL está ativo','DB_USERNAME=root','CURRENT_USER()','DB::purge','exit(57)','exit(55)','exit(54)'] as $needle) $assert(str_contains($preflight,$needle),'preflight Laravel/PDO cobre '.$needle);
foreach (['CURRENT_USER() AS authenticated_account','DATABASE() AS selected_database','$row->authenticated_account','$row->selected_database'] as $needle) $assert(str_contains($preflight,$needle),'preflight MariaDB v1.0.6 usa alias neutro: '.$needle);
$assert(! str_contains($preflight, 'AS current_user'), 'preflight não reutiliza current_user como alias');
$assert(! str_contains($preflight, 'AS current_database'), 'preflight não reutiliza current_database como alias');
$stopProcesses=$read('scripts/stop_local_processes.ps1');
foreach (['artisan\s+serve','queue:work','schedule:work','ProjectRoot','Mode'] as $needle) $assert(str_contains($stopProcesses,$needle),'encerramento local cobre '.$needle);
$repair=$read('scripts/repair_local_mariadb_auth.ps1');
foreach (['Read-ProcessTextFile','$null -eq $content','ExitCode = 999'] as $needle) $assert(str_contains($repair,$needle),'reparo PowerShell preserva proteção v1.0.4: '.$needle);
$assert(! str_contains($repair, '(Get-Content -LiteralPath $ErrFile -Raw -ErrorAction SilentlyContinue).Trim()'), 'stderr vazio nao recebe Trim direto');
foreach (['ConvertTo-NativeArgument','System.Diagnostics.ProcessStartInfo','RedirectStandardInput = $true','RedirectStandardOutput = $true','RedirectStandardError = $true','ReadToEndAsync',"'--no-defaults'",'Test-MariaDbUsageOutput'] as $needle) $assert(str_contains($repair,$needle),'reparo PowerShell v1.0.5 protege argumentos: '.$needle);
$assert(! str_contains($repair, 'Start-Process -FilePath $Client -ArgumentList'), 'cliente MariaDB não usa mais Start-Process -ArgumentList');
$assert(str_contains($repair, '--plugin-dir=$pluginDir'), 'plugin-dir continua enviado ao cliente MariaDB');
foreach (['prumo_app','mysql_native_password','auth_gssapi_client.dll','RandomNumberGenerator','DB_URL','DB_USERNAME','DB_PASSWORD','APP_ENV','Read-Host','-AsSecureString','ConvertFrom-SecureStringPlain','MYSQL_PWD','3 tentativas','identidade Windows atual'] as $needle) $assert(str_contains($repair,$needle),'reparo MariaDB cobre '.$needle);
$assert(! str_contains($repair, '--password='), 'senha administrativa não é passada em argumento de processo');
$assert(! str_contains($repair, 'DB_ADMIN_PASSWORD'), 'senha administrativa não é persistida em variável de configuração');
$assert(! str_contains($repair, '??'), 'script PowerShell sem operador exclusivo do PowerShell 7');
$assert(str_contains($read('docs/TROUBLESHOOTING_MARIADB_WINDOWS.md'),'auth_gssapi_client'),'troubleshooting documenta GSSAPI');

$localEnv=$read('.env.example');
$assert(str_contains($localEnv, "DB_URL=\n"), '.env local declara DB_URL vazio');
$hostEnv=$read('.env.hostinger.example');
foreach (['APP_ENV=production','APP_DEBUG=false','APP_URL=https://noprumo.megaonline.app.br','SESSION_SECURE_COOKIE=true','SESSION_ENCRYPT=true','QUEUE_CONNECTION=database','LOG_LEVEL=warning'] as $line) {
    $assert(str_contains($hostEnv,$line),'.env Hostinger contém '.$line);
}

$permissions=$read('config/permissions.php');
foreach (['owner','admin','reception','barber'] as $role) $assert(str_contains($permissions,"'{$role}' =>"),'matriz contém função '.$role);
$assert(str_contains($permissions,"'finance.view'"),'admin possui permissão financeira');
$receptionBlock = strstr($permissions, "'reception' =>");
$barberBlock = strstr($permissions, "'barber' =>");
$assert($receptionBlock !== false && ! str_contains(substr($receptionBlock,0,(int)strpos($receptionBlock,"'barber' =>")), "'finance.view'"), 'recepção sem permissão financeira');
$assert($barberBlock !== false && ! str_contains($barberBlock, "'settings.view'"), 'barbeiro sem configurações');
$assert($barberBlock !== false && str_contains($barberBlock, "'appointments.service'"), 'barbeiro pode operar atendimento');
$assert($barberBlock !== false && str_contains($barberBlock, "'clients.view'"), 'barbeiro pode consultar cliente');

$bootstrap=$read('bootstrap/app.php');
foreach (['SecurityHeaders::class',"'permission' => EnsurePermission::class","'tenant.audit' => AuditTenantMutation::class","'platform.admin' => EnsurePlatformAdmin::class","'tenant.access' => EnsureTenantAccess::class"] as $needle) {
    $assert(str_contains($bootstrap,$needle),'bootstrap registra '.$needle);
}
foreach (['QueryException','auth_gssapi_client','errors.database','503'] as $needle) $assert(str_contains($bootstrap,$needle),'tratamento local de banco cobre '.$needle);

$provider=$read('app/Providers/AppServiceProvider.php');
foreach (["RateLimiter::for('login'",'Str::lower','Limit::perMinute(5)','Limit::perMinute(20)','email','request->ip()',"Blade::if('prumoPermission'"] as $needle) {
    $assert(str_contains($provider,$needle),'AppServiceProvider contém '.$needle);
}

$auth=$read('app/Http/Controllers/AuthController.php');
foreach (['login_failed','login_success','last_login_at','last_login_ip','session()->regenerate()','session()->invalidate()','regenerateToken()'] as $needle) {
    $assert(str_contains($auth,$needle),'autenticação registra/protege '.$needle);
}

$routes=$read('routes/web.php');
foreach (['health.ready','throttle:30,1','throttle:login','tenant.audit','permission:finance.view','permission:settings.view','permission:privacy.manage','permission:security.view'] as $needle) {
    $assert(str_contains($routes,$needle),'rotas contêm '.$needle);
}
foreach (['privacy.index','privacy.clients.export','privacy.clients.anonymize','security.index','health.ready'] as $route) {
    $assert(str_contains($routes,"name('{$route}')"),'rota '.$route.' registrada');
}
$assert(str_contains($routes,"->middleware('permission:appointments.manage')->name('appointments.status')"), 'status da agenda exige gerenciamento');
$assert(str_contains($routes,"->middleware('permission:appointments.service')->name('appointments.checkin')"), 'check-in exige operação de atendimento');

$headers=$read('app/Http/Middleware/SecurityHeaders.php');
foreach (['X-Content-Type-Options','nosniff','X-Frame-Options','SAMEORIGIN','Referrer-Policy','Permissions-Policy','Strict-Transport-Security','no-store'] as $needle) {
    $assert(str_contains($headers,$needle),'headers de segurança incluem '.$needle);
}

$audit=$read('app/Services/SecurityAuditService.php');
foreach (['SecurityEvent::create','TenantAuditLog::create','route_name','ip_address','user_agent'] as $needle) $assert(str_contains($audit,$needle),'auditoria inclui '.$needle);
$assert(! str_contains($audit, '$request->all()'), 'auditoria não persiste corpo completo do request');
$mutation=$read('app/Http/Middleware/AuditTenantMutation.php');
$assert(str_contains($mutation,"['POST','PUT','PATCH','DELETE']") || str_contains($audit,"['POST','PUT','PATCH','DELETE']"),'auditoria cobre somente mutações');
$assert(str_contains($mutation,'getStatusCode() < 400'),'auditoria registra apenas mutação bem-sucedida');

$client=$read('app/Http/Controllers/ClientController.php');
foreach (['mimes:jpeg,jpg,png,webp','max:4096','dimensions:max_width=4096,max_height=4096','private, no-store, max-age=0','X-Content-Type-Options'] as $needle) {
    $assert(str_contains($client,$needle),'upload/foto protege '.$needle);
}

$privacy=$read('app/Services/PrivacyService.php');
foreach (['DataPrivacyRequest::create',"'type'=>'export'","'type'=>'anonymize'",'agendamento futuro ou comanda aberta','Cliente anonimizado #',"'marketing_opt_in'=>false",'Storage::disk','orders.items','orders.payments'] as $needle) {
    $assert(str_contains($privacy,$needle),'privacidade contém '.$needle);
}
$assert(! str_contains($privacy, '$client->orders()->delete()'), 'anonimização preserva histórico financeiro');
$assert(! str_contains($privacy, '$client->appointments()->delete()'), 'anonimização preserva histórico de agenda');

$backup=$read('app/Services/BackupService.php');
foreach (['mysqldump','--single-transaction','--quick','--routines','--triggers','MYSQL_PWD','storage_path(\'app/private/backups\')','hash_file(\'sha256\'','prune','mysql','--confirm'] as $needle) {
    if ($needle === '--confirm') continue;
    $assert(str_contains($backup,$needle),'backup/restore contém '.$needle);
}
$console=$read('routes/console.php');
foreach (['prumo:heartbeat','prumo:backup','prumo:restore-backup','--confirm=','--force-production','prumo:production-check','--strict','everyMinute()','everyFiveMinutes()','withoutOverlapping'] as $needle) {
    $assert(str_contains($console,$needle),'console/scheduler contém '.$needle);
}
foreach (["preg_match('/[a-z]/'","preg_match('/[A-Z]/'","preg_match('/\\d/'","preg_match('/[^A-Za-z0-9]/'"] as $needle) {
    $assert(str_contains($console,$needle),'admin plataforma exige complexidade: '.$needle);
}

$health=$read('app/Services/HealthService.php');
foreach (['SELECT 1',"storage_path('app/private/.prumo-health')",'Cache::put','Cache::get'] as $needle) $assert(str_contains($health,$needle),'health verifica '.$needle);
$healthController=$read('app/Http/Controllers/HealthController.php');
$assert(str_contains($healthController,'503'),'health retorna 503 quando não pronto');
$assert(str_contains($healthController,'no-store'),'health não fica em cache');

$ready=$read('app/Services/ProductionReadinessService.php');
foreach (['APP_KEY','APP_DEBUG','HTTPS','Sessão criptografada','queue.default','migrations','PlatformAdmin','admin@prumo.local','plataforma@prumo.local','hash_equals','hash_file','scheduler.json','critical_failed'] as $needle) {
    $assert(str_contains($ready,$needle),'production-check cobre '.$needle);
}

$migration8=$read('database/migrations/2026_08_19_000008_create_automation_tables.php');
foreach ([
    "WAITLIST_STATUS_DATES_INDEX = 'waitlist_company_status_dates_idx'",
    "Schema::hasTable('automation_settings')",
    "Schema::hasTable('waitlist_entries')",
    "Schema::hasTable('message_outbox')",
    "Schema::hasColumn('clients', 'marketing_opt_in')",
    'information_schema.statistics',
] as $needle) $assert(str_contains($migration8,$needle),'migration 008 retomável contém '.$needle);
$assert(! str_contains($migration8, "\$table->index(['company_id', 'status', 'desired_from', 'desired_until']);"), 'migration 008 não usa mais nome automático longo da lista de espera');
$assert(strlen('waitlist_company_status_dates_idx') <= 64, 'índice da lista de espera respeita limite de 64 caracteres do MariaDB');

// Proteção geral contra nomes automáticos de índices acima do limite do MariaDB/MySQL.
foreach (glob($root.'/database/migrations/*.php') as $migrationFile) {
    $migrationSource=(string)file_get_contents($migrationFile);
    $currentTable=null;
    foreach (preg_split('/\R/', $migrationSource) as $line) {
        if (preg_match("/Schema::(?:create|table)\('([^']+)'/", $line, $tableMatch)) $currentTable=$tableMatch[1];
        if ($currentTable && preg_match('/\$table->(index|unique)\(\[([^\]]+)\]\);/', $line, $indexMatch)) {
            preg_match_all("/'([^']+)'/", $indexMatch[2], $columnMatches);
            $columns=$columnMatches[1] ?? [];
            if ($columns !== []) {
                $generated=$currentTable.'_'.implode('_',$columns).'_'.$indexMatch[1];
                $assert(strlen($generated) <= 64, basename($migrationFile).' não gera índice automático acima de 64 caracteres: '.$generated);
            }
        }
    }
}

$migration=$read('database/migrations/2026_08_19_000010_create_production_readiness_tables.php');
$schema=$read('database/schema/prumo.sql');
foreach (['tenant_audit_logs','security_events','data_privacy_requests'] as $table) {
    $assert(str_contains($migration,"Schema::create('{$table}'"),'migration 010 cria '.$table);
    $assert(str_contains($schema,"CREATE TABLE IF NOT EXISTS {$table}"),'schema v1.0 inclui '.$table);
}
foreach (['last_login_at','last_login_ip','users_company_role_active_idx','clients_company_active_created_idx','appointments_company_status_scheduled_idx','orders_company_closed_idx'] as $needle) {
    $assert(str_contains($migration,$needle),'migration 010 inclui '.$needle);
    $assert(str_contains($schema,$needle),'schema v1.0 inclui '.$needle);
}

foreach ([
    ['README.md','PRUMO v1.2.5'],['CHANGELOG.md','## 1.1.3 - 2026-08-20'],['docs/README.md','documentação canônica'],
    ['docs/WINDOWS.md','PRUMO.bat'],['docs/OPERATIONS.md','prumo:backup --keep=14'],
    ['docs/DEPLOY_HOSTINGER.md','SESSION_ENCRYPT=true'],['docs/DEPLOY_HOSTINGER.md','prumo:production-check --strict'],
    ['docs/DEPLOY_HOSTINGER.md','/health/ready'],['docs/DEPLOY_HOSTINGER.md','schedule:run'],
] as [$p,$n]) $assert(str_contains($read($p),$n),$p.' documenta '.$n);

$test=$read('tests/Feature/ProductionReadinessV090Test.php');
foreach (['reception','barber','finance.index','settings.index','anonymize','SecurityEvent','health.ready'] as $needle) $assert(str_contains($test,$needle),'teste v0.9 cobre '.$needle);

$migration11=$read('database/migrations/2026_08_19_000011_create_commercial_release_tables.php');
foreach (['company_profiles','onboarding_completed_at','booking_enabled','starter','profissional','rede'] as $needle) $assert(str_contains($migration11,$needle),'migration 011 inclui '.$needle);
foreach (['landing','onboarding.index','onboarding.profile.update','onboarding.complete'] as $route) $assert(str_contains($routes,"name('{$route}')"),'rota comercial '.$route.' registrada');
$commercial=$read('app/Services/CommercialReadinessService.php');
foreach (['ProductionReadinessService','public_plans','onboarding','critical_failed'] as $needle) $assert(str_contains($commercial,$needle),'gate comercial cobre '.$needle);
$onboarding=$read('app/Services/OnboardingService.php');
foreach (['Perfil público','Profissional','Serviço','Horários','Agendamento online'] as $needle) $assert(str_contains($onboarding,$needle),'onboarding cobre '.$needle);
$landing=$read('resources/views/landing/index.blade.php');
foreach (['Sua barbearia sob controle.','Conhecer planos','Agenda inteligente','Caixa e financeiro','CRM que usa o histórico'] as $needle) $assert(str_contains($landing,$needle),'landing comercial contém '.$needle);
foreach (['403.blade.php','404.blade.php','419.blade.php','429.blade.php','500.blade.php','database.blade.php'] as $errorView) $assert(is_file($root.'/resources/views/errors/'.$errorView),'página de erro comercial '.$errorView);

// Regressões fundamentais das fases anteriores continuam presentes.
$historical = [
    '2026_08_18_000001_create_prumo_core_tables.php'=>['companies','clients','appointments'],
    '2026_08_18_000003_create_schedule_booking_tables.php'=>['professional_schedules','schedule_blocks','appointment_status_history'],
    '2026_08_18_000004_create_service_order_tables.php'=>['orders','payments','commissions'],
    '2026_08_18_000005_create_finance_cash_tables.php'=>['cash_registers','financial_entries','commission_payments'],
    '2026_08_19_000006_create_client_crm_tables.php'=>['client_preferences','client_photos','client_notes'],
    '2026_08_19_000007_create_recurrence_loyalty_tables.php'=>['loyalty_settings','coupons','recurrence_sales'],
    '2026_08_19_000008_create_automation_tables.php'=>['automation_settings','waitlist_entries','message_outbox'],
    '2026_08_19_000009_create_saas_platform_tables.php'=>['saas_plans','platform_admins','company_subscriptions','platform_audit_logs'],
];
foreach ($historical as $file=>$needles) {
    $data=$read('database/migrations/'.$file);
    foreach ($needles as $needle) $assert(str_contains($data,$needle),'regressão histórica preserva '.$needle);
}
foreach (['SaasService.php','AutomationService.php','RecurrenceService.php','OrderService.php','FinanceService.php'] as $service) {
    $assert(filesize($root.'/app/Services/'.$service)>200,'serviço histórico preservado: '.$service);
}


// Regressões de views observadas na homologação v1.0.8.
$financeView=$read('resources/views/finance/index.blade.php');
$accountView=$read('resources/views/account/status.blade.php');
$clientsView=$read('resources/views/clients/index.blade.php');
$accountController=$read('app/Http/Controllers/AccountController.php');
$viewContractTest=$read('tests/Feature/ViewContractsV108Test.php','tests/Feature/WindowsCentralV112Test.php');
$assert(! str_contains($financeView,'@elsecontrole'), 'Financeiro não concatena @else com conteúdo textual');
$assert(substr_count($financeView,'@if') === substr_count($financeView,'@endif'), 'Financeiro possui blocos @if/@endif balanceados estaticamente');
$assert(str_contains($accountController,'OnboardingService $onboardingService'), 'Minha conta injeta OnboardingService atual');
$assert(str_contains($accountController,'$onboardingService->status($user->company_id)'), 'Minha conta usa status atual do onboarding');
$assert(str_contains($accountView,"@foreach(\$onboarding['items'] as \$item)"), 'Minha conta percorre etapas atuais dinamicamente');
$assert(! str_contains($accountView,"'appointment'=>'Primeiro agendamento'"), 'Minha conta não depende mais da chave antiga appointment');
$assert(! str_contains($clientsView,'@endprumoPermission@endsection'), 'Clientes separa diretivas de permissão e seção');
$assert(! preg_match('/@endprumoPermission@[A-Za-z_]/', $clientsView), 'Clientes não concatena diretiva customizada com outra diretiva Blade');
foreach (['finance.index','account.status','clients.index','assertDontSee'] as $needle) $assert(str_contains($viewContractTest,$needle),'teste de views v1.0.8 cobre '.$needle);
$bat=$read('PRUMO.bat');
$assert(str_contains($bat,'php artisan view:cache'), 'PRUMO.bat compila views Blade antes do start');
$assert(str_contains($bat,'Uma ou mais telas Blade nao puderam ser compiladas'), 'PRUMO.bat bloqueia start em erro Blade');


// Google OAuth nativo, Composer lock e correção de interação Mobile.
$googleController=$read('app/Http/Controllers/GoogleAuthController.php');
$googleService=$read('app/Services/GoogleOAuthService.php');
$loginView=$read('resources/views/auth/login.blade.php');
$mobileCss=$read('public/css/prumo.css');
$mobileJs=$read('public/js/prumo.js');
$swPartial=$read('resources/views/partials/service-worker.blade.php');
$composer=json_decode($read('composer.json'),true);
$assert(! isset($composer['require']['laravel/socialite']), 'Google OAuth não depende de laravel/socialite');
$assert(! str_contains($googleController,'Laravel\\Socialite'), 'GoogleAuthController sem import do Socialite');
foreach (['GoogleOAuthService $google','google_registration','google_self_registration','google_login_success','google_registration_success'] as $needle) $assert(str_contains($googleController,$needle),'GoogleAuthController cobre '.$needle);
foreach (['authorizationUrl','userFromCallback','hash_equals','oauth2.googleapis.com','openidconnect.googleapis.com'] as $needle) {
    $source = in_array($needle,['oauth2.googleapis.com','openidconnect.googleapis.com'],true) ? $read('config/services.php') : $googleService;
    $assert(str_contains($source,$needle),'OAuth Google nativo cobre '.$needle);
}
foreach (['Continuar com Google','google.redirect','google_self_registration'] as $needle) $assert(str_contains($loginView,$needle),'login exibe fluxo Google: '.$needle);
foreach (['GOOGLE_LOGIN_ENABLED','GOOGLE_SELF_REGISTRATION','GOOGLE_CLIENT_ID','GOOGLE_CLIENT_SECRET','GOOGLE_REDIRECT_URI'] as $needle) $assert(str_contains($read('.env.example'),$needle),'env local documenta '.$needle);
$googleMigration=$read('database/migrations/2026_08_20_000012_add_google_auth_to_users.php');
foreach (['google_id','google_avatar_url','google_linked_at','users_google_id_unique'] as $needle) $assert(str_contains($googleMigration,$needle),'migration Google contém '.$needle);
foreach (['google_id','google_avatar_url','google_linked_at','users_google_id_unique'] as $needle) $assert(str_contains($schema,$needle),'schema atual contém '.$needle);
foreach (['.mobile-drawer-backdrop[hidden]{display:none!important}','pointer-events:none;visibility:hidden','pointer-events:auto;visibility:visible'] as $needle) $assert(str_contains($mobileCss,$needle),'CSS mobile protege clique: '.$needle);
foreach (["backdrop.hidden=true","drawer.setAttribute('inert','')","window.addEventListener('pageshow'" ] as $needle) $assert(str_contains($mobileJs,$needle),'JS mobile protege estado: '.$needle);
foreach (["app()->environment('local')",'registration.unregister()',"key.startsWith('prumo-shell-')"] as $needle) $assert(str_contains($swPartial,$needle),'service worker local protege homologação: '.$needle);
$assert(str_contains($bat,'composer validate --no-check-publish'),'PRUMO.bat valida composer.json x composer.lock');
$assert(str_contains($bat,'composer.lock ausente'),'PRUMO.bat trata instalação nova sem composer.lock');
$assert(! str_contains(strtolower($bat),'vendor\\laravel\\socialite'),'PRUMO.bat não exige Socialite');
$assert(str_contains($bat,'mobile\\node_modules\\@capacitor\\core\\package.json'),'diagnóstico Mobile usa caminho node_modules correto');
$assert(str_contains($read('public/service-worker.js'),"fetch(event.request).then(response=>"),'service worker produção usa rede para assets dinâmicos');
$googleTest=$read('tests/Feature/GoogleAuthV110Test.php');
foreach (['Http::fake','google_oauth','state-1','assertAuthenticatedAs'] as $needle) $assert(str_contains($googleTest,$needle),'teste Google OAuth nativo cobre '.$needle);
$composerTest=$read('tests/Feature/ComposerGoogleOAuthV113Test.php');
foreach (['assertArrayNotHasKey','composer validate --no-check-publish','GoogleOAuthService.php'] as $needle) $assert(str_contains($composerTest,$needle),'teste Composer/OAuth v1.1.3 cobre '.$needle);
if (is_file($root.'/composer.lock')) {
    $lock=json_decode($read('composer.lock'),true);
    $lockedNames=array_column(array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []),'name');
    $assert(! in_array('laravel/socialite',$lockedNames,true),'composer.lock não contém Socialite obsoleto');
}

// Todas as rotas usadas pelas views devem existir.
preg_match_all("/->name\\(['\"]([^'\"]+)['\"]\\)/", $routes, $routeMatches);
$namedRoutes = array_flip($routeMatches[1] ?? []);
foreach (array_keys($namedRoutes) as $name) { if (in_array($name,['dashboard','companies.store','companies.show','billing.index','companies.subscription.update','companies.toggle','plans.store','plans.update'],true)) $namedRoutes['platform.'.$name]=true; }
$viewRoutes = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/views', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $view) {
    if (! str_ends_with($view->getFilename(), '.blade.php')) continue;
    preg_match_all("/route\\(['\"]([^'\"]+)['\"]\\)/", (string)file_get_contents($view->getPathname()), $matches);
    foreach ($matches[1] ?? [] as $name) $viewRoutes[$name] = true;
}
$missingRoutes = array_values(array_diff(array_keys($viewRoutes), array_keys($namedRoutes)));
$assert($missingRoutes === [], 'todas as rotas referenciadas nas views existem'.($missingRoutes ? ': '.implode(', ',$missingRoutes) : ''));

// Higiene do pacote.
$assert(! is_file($root.'/.env'), '.env real ausente');
$assert(! is_dir($root.'/vendor'), 'vendor não empacotado');
$assert(! is_dir($root.'/mobile/node_modules'), 'node_modules Mobile não empacotado');
$assert(! is_dir($root.'/mobile/android'), 'Android gerado não empacotado');
$assert(! is_link($root.'/public/storage'), 'symlink public/storage não empacotado');
foreach (['.sql.gz','.bak','.fbk','.sqlite','.sqlite3','.pem','.key','.p12','.jks','.keystore','.apk','.aab'] as $ext) {
    $found=[];
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) if ($f->isFile() && str_ends_with(strtolower($f->getFilename()),$ext)) $found[]=$f->getPathname();
    $assert($found===[], 'pacote sem arquivo sensível/binário '.$ext);
}


// Organização canônica v1.1.3: um BAT, docs sem histórico versionado e um snapshot de schema.
$batFiles=[];
$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) if ($f->isFile() && str_ends_with(strtolower($f->getFilename()),'.bat')) $batFiles[]=str_replace('\\','/',substr($f->getPathname(),strlen($root)+1));
sort($batFiles);
$assert($batFiles === ['PRUMO.bat'], 'apenas PRUMO.bat existe como launcher Windows');
$updateDocs=glob($root.'/docs/UPDATE_v*.md') ?: [];
$assert($updateDocs === [], 'docs sem arquivos UPDATE_v*.md defasados');
$assert(! is_file($root.'/COMMIT.txt') && ! is_file($root.'/VALIDACAO.md'), 'artefatos de entrega não ficam dentro do projeto');
$schemaFiles=glob($root.'/database/schema/*.sql') ?: [];
$schemaNames=array_map('basename',$schemaFiles); sort($schemaNames);
$assert($schemaNames === ['prumo.sql'], 'apenas snapshot canônico database/schema/prumo.sql');
$docsIndex=$read('docs/README.md');
foreach (['WINDOWS.md','ARCHITECTURE.md','OPERATIONS.md','DEPLOY_HOSTINGER.md','GOOGLE_LOGIN.md','mobile/ANDROID.md'] as $doc) $assert(str_contains($docsIndex,$doc),'índice docs referencia '.$doc);

if ($errors) {
    fwrite(STDERR, "\nFalharam ".count($errors)." de {$checks} verificações.\n");
    exit(1);
}
echo "\nRelease PRUMO v1.2.5 aprovada em {$checks} verificações estáticas.\n";
