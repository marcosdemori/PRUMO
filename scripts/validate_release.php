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
    'PRUMO.bat','VERSION','README.md','CHANGELOG.md','composer.json','.env.example','.gitignore',
    'config/prumo.php','config/permissions.php','config/cors.php','bootstrap/app.php','routes/web.php','routes/api.php','routes/console.php',
    'lang/pt_BR/validation.php','lang/pt_BR/auth.php','lang/pt_BR/passwords.php','lang/pt_BR/pagination.php','lang/pt_BR.json','app/Support/UiLabel.php',
    'public/css/prumo.css','public/js/prumo.js','public/manifest.webmanifest','public/service-worker.js',
    'mobile/package.json','mobile/package-lock.json','mobile/app.json','mobile/app.config.js','mobile/plugins/with-prumo-update-installer.js','mobile/plugins/PrumoUpdateActivity.java','mobile/eas.json','mobile/.easignore','mobile/tsconfig.json','mobile/.env.example','mobile/README.md','mobile/scripts/Gerar-Apk.ps1','docs/APLICATIVO_ANDROID.md',
    'mobile/assets/icon-source.png','mobile/assets/logo.png','mobile/assets/adaptive-icon.png','mobile/assets/notification-icon.png','mobile/assets/splash.png',
    'mobile/app/_layout.tsx','mobile/app/companies.tsx','mobile/app/barbearia/[slug].tsx','mobile/app/login.tsx','mobile/app/register.tsx','mobile/app/verify.tsx','mobile/app/password.tsx','mobile/app/(tabs)/index.tsx','mobile/app/(tabs)/schedule.tsx','mobile/app/(tabs)/appointments.tsx','mobile/app/(tabs)/benefits.tsx','mobile/app/(tabs)/profile.tsx',
    'mobile/app/(staff)/_layout.tsx','mobile/app/(staff)/index.tsx','mobile/app/(staff)/agenda.tsx','mobile/app/(staff)/service.tsx','mobile/app/(staff)/commissions.tsx','mobile/app/(staff)/account.tsx','mobile/src/api.ts','mobile/src/auth.tsx','mobile/src/catalog.ts','mobile/src/companies.ts','mobile/src/date.ts','mobile/src/labels.ts','mobile/src/notifications.ts','mobile/src/updates.ts','mobile/src/google-auth.ts',
    'docs/README.md','docs/CENTRAL_WINDOWS.md','docs/COMO_FUNCIONA.md','docs/ROTINAS.md','docs/PUBLICACAO.md','docs/ACESSO_GOOGLE.md','docs/SOLUCAO_DE_PROBLEMAS.md','docs/APLICATIVO_ANDROID.md','docs/IDENTIDADE.md','docs/PRUMO_identidade_visual.png','docs/EVOLUCAO.md','docs/NOVIDADES.md','docs/CONFERENCIA.md','database/schema/prumo.sql',
    'scripts/validate_release.php','scripts/create_local_database.php','scripts/check_database_connection.php','scripts/check_production_mobile.ps1','scripts/repair_local_mariadb_auth.ps1','scripts/stop_local_processes.ps1','scripts/prepare_mobile_distribution.mjs','scripts/prepare_android_local_build.mjs','scripts/publish-mobile-hostinger.ps1',
    'app/Services/AutomationService.php','app/Services/AvailabilityService.php','app/Services/BackupService.php','app/Services/CashRegisterService.php','app/Services/ClientInsightService.php',
    'app/Services/FinanceService.php','app/Services/HealthService.php','app/Services/MessageDeliveryService.php','app/Services/OrderService.php','app/Services/SaasBillingService.php','app/Services/SaasBillingSettingsService.php',
    'app/Services/PermissionService.php','app/Services/PlatformAuditService.php','app/Services/PrivacyService.php','app/Services/ProductionReadinessService.php',
    'app/Services/RecurrenceService.php','app/Services/SaasService.php','app/Services/SecurityAuditService.php','app/Services/OneTimeCodeService.php','app/Services/SessionSecurityService.php','app/Services/SecurityRetentionService.php','app/Support/SaasPlanCatalog.php','app/Services/OnboardingService.php','app/Services/CommercialReadinessService.php','app/Services/GoogleOAuthService.php','app/Services/MobileGoogleCodeService.php',
    'app/Http/Middleware/AuditTenantMutation.php','app/Http/Middleware/EnsurePermission.php','app/Http/Middleware/EnsurePlatformAdmin.php',
    'app/Http/Middleware/EnsureTenantAccess.php','app/Http/Middleware/EnsureTrustedHost.php','app/Http/Middleware/SecurityHeaders.php','app/Http/Middleware/AuthenticateClientApp.php',
    'app/Http/Middleware/AuthenticateStaffApp.php','app/Http/Controllers/Api/StaffMobileController.php','app/Http/Controllers/Api/MobileAccessController.php','app/Models/UserAppToken.php','app/Models/MobileAccessCode.php','app/Models/MobileDevice.php','app/Services/MobilePushService.php','database/migrations/2026_08_22_000002_create_user_app_tokens_table.php','database/migrations/2026_08_22_010000_create_mobile_access_support_tables.php',
    'app/Http/Controllers/Api/MobileAuthController.php','app/Http/Controllers/Api/MobileCatalogController.php','app/Http/Controllers/Api/MobileAppointmentController.php','app/Http/Controllers/Api/MobileProfileController.php','app/Services/ClientAppAuthService.php',
    'app/Models/ClientAppAccount.php','app/Models/ClientAppToken.php','app/Models/ClientAppVerification.php','database/migrations/2026_08_22_000001_create_client_mobile_auth_tables.php','database/migrations/2026_08_22_030000_add_google_auth_to_client_app_accounts.php','database/migrations/2026_08_22_040000_harden_google_mobile_auth.php',
    'app/Http/Controllers/AuthController.php','app/Http/Controllers/PasswordResetController.php','app/Http/Controllers/GoogleAuthController.php','app/Http/Controllers/BookingGoogleAuthController.php','app/Http/Controllers/MobileGoogleAuthController.php','app/Http/Controllers/HealthController.php','app/Http/Controllers/PrivacyController.php',
    'app/Http/Controllers/SecurityController.php','app/Http/Controllers/PlatformController.php','app/Http/Controllers/SaasFinanceController.php','app/Http/Controllers/SettingsController.php','app/Http/Controllers/LandingController.php','app/Http/Controllers/OnboardingController.php',
    'app/Http/Controllers/ClientController.php','app/Http/Controllers/AppointmentController.php','app/Http/Controllers/OrderController.php','app/Http/Controllers/DashboardController.php',
    'app/Notifications/ResetPasswordNotification.php','app/Models/TenantAuditLog.php','app/Models/SecurityEvent.php','app/Models/DataPrivacyRequest.php','app/Models/User.php','app/Models/CompanyProfile.php','app/Models/CompanySubscription.php','app/Models/SaasBillingSetting.php',
    'resources/views/auth/google-register.blade.php','resources/views/auth/forgot-password.blade.php','resources/views/auth/reset-password.blade.php','resources/views/partials/service-worker.blade.php','resources/views/privacy/index.blade.php','resources/views/security/index.blade.php','resources/views/errors/database.blade.php','resources/views/layouts/app.blade.php','resources/views/landing/index.blade.php','resources/views/onboarding/index.blade.php','resources/views/components/icon.blade.php',
    'resources/views/clients/show.blade.php','resources/views/appointments/index.blade.php','resources/views/settings/index.blade.php',
    'tests/Feature/GoogleAuthenticationTest.php','tests/Feature/MobileGoogleAuthenticationTest.php','tests/Feature/GoogleOAuthDependencyTest.php','tests/Feature/MobileNavigationTest.php','tests/Feature/AutomationMigrationRecoveryTest.php','tests/Feature/ViewContractsTest.php','tests/Feature/WindowsCentralTest.php','tests/Feature/LocalDatabaseGuardTest.php','tests/Feature/MariaDbRepairTest.php','tests/Feature/MariaDbArgumentsTest.php','tests/Feature/MariaDbAliasTest.php','tests/Feature/CommercialReleaseTest.php','tests/Feature/ProductionReadinessTest.php','tests/Feature/SaasPlatformTest.php','tests/Feature/AutomationTest.php',
    'tests/Feature/RecurrenceTest.php','tests/Feature/CrmTest.php','tests/Feature/FinanceTest.php','tests/Feature/SaasRecurringBillingTest.php','tests/Feature/SaasBillingSettingsTest.php',
    'tests/Feature/EnterpriseSecurityTest.php','tests/Feature/MobileApplicationTest.php','tests/Feature/ProfessionalMobileTest.php','tests/Feature/MobileAccessAndCheckoutTest.php','tests/Feature/MobileHardeningTest.php',
    'tests/Feature/BusinessIntelligenceAndReviewTest.php','tests/Feature/ConversationalBookingTest.php',
    'app/Services/AppointmentBookingService.php','app/Services/BusinessInsightService.php','app/Services/WhatsAppConversationService.php','app/Http/Controllers/AutomationInboundController.php','app/Models/AppointmentReview.php','app/Models/WhatsAppConversation.php',
    'database/migrations/2026_08_22_050000_create_appointment_reviews.php','database/migrations/2026_08_22_060000_add_conversational_booking.php','database/migrations/2026_08_22_070000_create_merchant_payment_tables.php','database/migrations/2026_08_25_000031_harden_one_time_codes.php','database/migrations/2026_08_23_000028_extend_saas_billing_cycle.php','database/migrations/2026_08_23_000029_sync_saas_plan_catalog.php','database/migrations/2026_08_24_000030_create_saas_billing_settings.php',
    'app/Services/MerchantPixService.php','app/Models/CompanyPaymentSetting.php','app/Models/MerchantPaymentRequest.php','app/Http/Controllers/MerchantPixController.php','tests/Feature/MerchantPixTest.php',
];
$coreMigrations=['create_prumo_core_tables','create_schedule_booking_tables','create_service_order_tables','create_finance_cash_tables','create_client_crm_tables','create_recurrence_loyalty_tables','create_automation_tables','create_saas_platform_tables','create_production_readiness_tables','create_commercial_release_tables','add_google_auth_to_users'];
foreach ($coreMigrations as $migration) $assert(count(glob($root.'/database/migrations/*_'.$migration.'.php'))===1,'migration canônica presente: '.$migration);
foreach ($required as $file) $assert(is_file($root.'/'.$file), 'arquivo obrigatório: '.$file);
$versionedTests=array_filter(glob($root.'/tests/Feature/*Test.php')?:[],fn($file)=>preg_match('/(?:V\d+|RC\d+)/i',basename($file)));
$assert($versionedTests===[],'testes usam nomes funcionais sem versões ou codinomes');
foreach (['bootstrap/cache/.gitignore','storage/app/.gitignore','storage/app/public/.gitignore','storage/framework/.gitignore','storage/framework/cache/.gitignore','storage/framework/cache/data/.gitignore','storage/framework/sessions/.gitignore','storage/framework/views/.gitignore','storage/logs/.gitignore'] as $dirMarker) $assert(is_file($root.'/'.$dirMarker),'estrutura gravavel preservada no pacote: '.$dirMarker);
$assert(str_contains($read('routes/web.php'), "Route::get('/enterprise', [SaasEnterpriseController::class, 'index'])->name('enterprise')"), 'Enterprise permanece dentro do grupo administrativo');
$assert(! str_contains($read('routes/web.php'), "Route::get('/plataforma/enterprise'"), 'não existe rota Enterprise pública fora do grupo autenticado');
$assert(str_contains($read('app/Http/Controllers/MercadoPagoWebhookController.php'), 'webhookToleranceSeconds') && str_contains($read('app/Services/SaasBillingSettingsService.php'), 'webhook_tolerance_seconds'), 'webhook Mercado Pago possui proteção antirreplay');
$assert(str_contains($read('app/Http/Controllers/MercadoPagoWebhookController.php'), "currency !== 'BRL'"), 'webhook confere moeda e valor antes de ativar assinatura');

$mobile = json_decode($read('mobile/package.json'), true);
$expo = json_decode($read('mobile/app.json'), true);
$manifest = json_decode($read('public/manifest.webmanifest'), true);
$assert(is_array($mobile), 'mobile/package.json válido');
$assert(is_array($expo), 'mobile/app.json válido');
$assert(is_array($manifest), 'manifest.webmanifest válido');
$mobileLock = json_decode($read('mobile/package-lock.json'), true);
$assert(is_array($mobileLock), 'mobile/package-lock.json válido');
$assert(($mobile['dependencies']['expo-web-browser'] ?? null) === '~57.0.2', 'Mobile usa expo-web-browser compatível com SDK 57');
$assert(($mobile['dependencies']['expo-application'] ?? null) === '~57.0.2', 'Mobile declara expo-application exigido pelo fluxo de notificações no SDK 57');
$assert(! isset($mobile['dependencies']['expo-auth-session']), 'Mobile não mantém expo-auth-session obsoleto após OAuth via backend');
$assert(! isset($mobile['dependencies']['expo-crypto']), 'Mobile não mantém expo-crypto obsoleto após OAuth via backend');
$assert(($mobileLock['packages']['']['dependencies']['expo-web-browser'] ?? null) === '~57.0.2', 'lockfile Mobile sincroniza expo-web-browser na raiz');
$assert(($mobileLock['packages']['']['dependencies']['expo-application'] ?? null) === '~57.0.2', 'lockfile Mobile sincroniza expo-application na raiz');
$assert(($mobileLock['packages']['node_modules/expo-application']['version'] ?? null) === '57.0.2', 'lockfile Mobile contém expo-application 57.0.2');
$assert(($mobileLock['packages']['node_modules/expo-web-browser']['version'] ?? null) === '57.0.2', 'lockfile Mobile contém expo-web-browser 57.0.2');
$assert(! isset($mobileLock['packages']['']['dependencies']['expo-auth-session']), 'lockfile Mobile remove expo-auth-session obsoleto');
$assert(! isset($mobileLock['packages']['']['dependencies']['expo-crypto']), 'lockfile Mobile remove expo-crypto obsoleto');
$canonicalVersion = trim($read('VERSION'));
$assert($canonicalVersion === '2.7.37', 'VERSION canônico em 2.7.37');
$assert(($mobile['version'] ?? null) === $canonicalVersion, 'Mobile sincronizado com VERSION');
$assert(($mobile['main'] ?? null) === 'expo-router/entry', 'Mobile usa entrada nativa Expo Router');
$assert(isset($mobile['dependencies']['react-native'], $mobile['dependencies']['expo'], $mobile['dependencies']['expo-secure-store'], $mobile['dependencies']['expo-notifications']), 'Mobile inclui React Native, Expo, armazenamento seguro e notificações');
$assert(($expo['expo']['android']['package'] ?? null) === 'br.com.megaonline.prumo', 'package Android correto');
$assert(($expo['expo']['android']['softwareKeyboardLayoutMode'] ?? null) === 'resize', 'Android redimensiona tela ao abrir teclado');
$assert(($expo['expo']['ios']['bundleIdentifier'] ?? null) === 'br.com.megaonline.prumo', 'bundle iOS correto');
$assert(($expo['expo']['android']['versionCode'] ?? null) === 27037, 'Android versionCode 27037');
$assert(($expo['expo']['ios']['buildNumber'] ?? null) === '27037', 'iOS buildNumber 27037');
$assert(str_contains($read('public/service-worker.js'),'/css/prumo.css?v=2737') && str_contains($read('public/service-worker.js'),'/js/prumo.js?v=2737'), 'assets PWA sincronizados com build 27037');
$assert(($expo['expo']['android']['adaptiveIcon']['foregroundImage'] ?? null) === './assets/adaptive-icon.png', 'Android usa foreground adaptativo dedicado');
$assert(($expo['expo']['owner'] ?? null) === 'marcosdemori', 'conta EAS oficial configurada');
$assert(($expo['expo']['extra']['eas']['projectId'] ?? null) === '09e9ec23-bcfd-4a61-9456-ce968b5d801c', 'projeto EAS oficial vinculado');
$eas=json_decode($read('mobile/eas.json'),true);
$assert(($eas['cli']['appVersionSource'] ?? null) === 'local', 'EAS usa versão local explicitamente');
$assert(str_contains($mobile['scripts']['build:android:preview'] ?? '','--no-wait'), 'build APK não tenta instalar automaticamente no emulador');
$assert(str_contains($mobile['scripts']['build:android:production'] ?? '','--no-wait'), 'build AAB encerra após o envio ao EAS');
$assert(str_contains($mobile['scripts']['build:android:local'] ?? '','scripts/Gerar-Apk.ps1') && str_contains($mobile['scripts']['build:android:local'] ?? '','-BuildType debug'), 'npm build local delega ao gerador Mobile único');
$assert(str_contains($mobile['scripts']['build:android:release'] ?? '','scripts/Gerar-Apk.ps1') && str_contains($mobile['scripts']['build:android:release'] ?? '','-BuildType release'), 'npm build release delega ao gerador Mobile único');
$assert(str_contains($mobile['scripts']['publish:android:hostinger'] ?? '','scripts/Gerar-Apk.ps1') && str_contains($mobile['scripts']['publish:android:hostinger'] ?? '','-BuildType publish'), 'npm publish Hostinger delega ao gerador Mobile único');
$mobileGenerator=$read('mobile/scripts/Gerar-Apk.ps1');
$assert(str_contains($mobileGenerator,'Initialize-PhysicalAndroidBuildWorkspace') && str_contains($mobileGenerator,"MobileApp\PRUMO"), 'gerador Mobile usa workspace fisico curto em MobileApp\PRUMO');
$assert(str_contains($mobileGenerator,'Sync-MobileProjectToPhysicalBuild') && str_contains($mobileGenerator,"'robocopy.exe'"), 'gerador Mobile sincroniza fontes para workspace fisico com Robocopy');
$assert(str_contains($mobileGenerator,'Remove-LegacyPrumoSubstMappings') && str_contains($mobileGenerator,'Remove-LegacyPrumoBuildJunction'), 'gerador Mobile migra SUBST/junction legados com seguranca');
$assert(str_contains($mobileGenerator,'short-build-path=physical-workspace-v1'), 'fingerprint nativo usa schema physical-workspace-v1');
$assert(! str_contains($mobileGenerator,'New-PrumoDirectoryJunction'), 'gerador Mobile nao cria junction no fluxo atual');
$assert(str_contains($mobileGenerator,'$script:androidBuildMobileRoot'), 'expo prebuild usa workspace fisico controlado pelo gerador');

$availability=$read('app/Services/AvailabilityService.php');
$assert(str_contains($availability,'slotsForProfessionals'), 'disponibilidade Mobile possui cálculo em lote por profissionais');
$assert(str_contains($availability, "where('scheduled_at', '<', \$dayEnd)") && str_contains($availability, "where('end_at', '>', \$dayStart)"), 'disponibilidade usa sobreposição real de intervalos');
$assert(str_contains($availability,'isWithinWorkingHours') && str_contains($availability,'$offsetMinutes % 30'), 'reserva valida expediente e grade sem repetir busca completa de slots');
$bookingService=$read('app/Services/AppointmentBookingService.php');
$assert(str_contains($bookingService,'lockForUpdate()') && str_contains($bookingService,'isWithinWorkingHours'), 'agendamento revalida disponibilidade dentro do lock do profissional');
$scheduleController=$read('app/Http/Controllers/ScheduleController.php');
$assert(substr_count($scheduleController,'lockForUpdate()') >= 4, 'expediente e bloqueios compartilham lock transacional do profissional');
$assert(str_contains($scheduleController,'Já existe um agendamento nesse intervalo') && str_contains($scheduleController,'Já existe um bloqueio nesse intervalo'), 'bloqueio evita sobreposição com agenda e registros duplicados');
$requestContext=$read('app/Http/Middleware/RequestContext.php');
$assert(str_contains($requestContext,'X-Request-ID') && str_contains($requestContext,'Requisição lenta detectada.'), 'middleware centraliza request ID e alerta de requisição lenta');
$assert(str_contains($read('bootstrap/app.php'),'RequestContext::class') && str_contains($read('bootstrap/app.php'),"'request_id' => \$request->attributes->get('request_id')"), 'bootstrap aplica rastreabilidade e devolve request_id em validações JSON');
$healthService=$read('app/Services/HealthService.php');
foreach (['bootstrap_cache','storage_framework','storage_logs','storage_private'] as $needle) $assert(str_contains($healthService,$needle),'health operacional cobre '.$needle);
$releaseCandidate=$read('app/Services/Enterprise/ReleaseCandidateService.php');
$productionHealth=$read('app/Services/Enterprise/ProductionHealthService.php');
$assert(str_contains($releaseCandidate,'HealthService') && ! str_contains($releaseCandidate,'DB::select'), 'release candidate reaproveita HealthService em vez de duplicar health');
$assert(str_contains($productionHealth,'HealthService') && ! str_contains($productionHealth,'is_writable(storage_path())'), 'health enterprise reaproveita HealthService central');
$productionReadiness=$read('app/Services/ProductionReadinessService.php');
$assert(str_contains($productionReadiness,'booking_transactions') && str_contains($productionReadiness,'information_schema.TABLES') && str_contains($productionReadiness,'proc_open'), 'prontidão valida InnoDB da agenda e restrição proc_open');
$catalogController=$read('app/Http/Controllers/Api/MobileCatalogController.php');
$assert(str_contains($catalogController, "whereHas('subscription',fn(\$q)=>\$q->allowsAccess())"), 'descoberta filtra acesso SaaS antes do limite SQL');
$assert(str_contains($catalogController,'slotsForProfessionals'), 'qualquer profissional usa disponibilidade em lote');
$subscriptionModel=$read('app/Models/CompanySubscription.php');
$assert(str_contains($subscriptionModel,'scopeAllowsAccess'), 'assinatura centraliza escopo de acesso público');
$clientMiddleware=$read('app/Http/Middleware/AuthenticateClientApp.php');
$staffMiddleware=$read('app/Http/Middleware/AuthenticateStaffApp.php');
$assert(str_contains($clientMiddleware,'account.company.subscription.plan'), 'sessão cliente eager-load da assinatura SaaS');
$assert(str_contains($staffMiddleware,'user.company.subscription.plan'), 'sessão profissional eager-load da assinatura SaaS');
$mobileUpdates=$read('mobile/src/updates.ts');
$profileScreen=$read('mobile/app/(tabs)/profile.tsx');
$assert(str_contains($mobileUpdates, "import * as Application from 'expo-application'") && str_contains($mobileUpdates,'Application.nativeBuildVersion'), 'atualizacao Mobile compara o build realmente instalado pelo expo-application');
$assert(str_contains($mobileUpdates,'validRelease') && str_contains($mobileUpdates,'interactive'), 'atualizacao Mobile valida manifesto e suporta diagnostico manual');
$assert(str_contains($mobileUpdates,'prumo-update://install') && str_contains($mobileUpdates,'Atualizar agora'), 'atualizacao Android abre instalador interno do PRUMO em vez de navegador');
$assert(! str_contains($mobileUpdates,'Linking.openURL(release.apk_url)'), 'atualizacao Android nao abre mais o APK diretamente no navegador');
$assert(str_contains($mobileUpdates,"/^[a-f0-9]{64}$/"), 'manifesto Mobile exige SHA-256 antes de liberar atualizacao interna');
$updaterPlugin=$read('mobile/plugins/with-prumo-update-installer.js');
$updaterActivity=$read('mobile/plugins/PrumoUpdateActivity.java');
$mobilePluginConfig=json_encode($expo['expo']['plugins'] ?? [], JSON_UNESCAPED_SLASHES);
$assert(str_contains($mobilePluginConfig,'./plugins/with-prumo-update-installer'), 'app.json registra o instalador interno no expo prebuild');
foreach (['android.permission.REQUEST_INSTALL_PACKAGES','PrumoUpdateActivity','androidx.core.content.FileProvider','prumo_update_paths'] as $needle) $assert(str_contains($updaterPlugin,$needle),'plugin Android de atualizacao inclui '.$needle);
foreach (['updates.megaonline.app.br','SHA-256','getPackageArchiveInfo','expectedVersionCode','canRequestPackageInstalls','ACTION_MANAGE_UNKNOWN_APP_SOURCES','FileProvider.getUriForFile','Intent.ACTION_VIEW'] as $needle) $assert(str_contains($updaterActivity,$needle),'instalador Android interno protege fluxo com '.$needle);
$assert(str_contains($updaterActivity,'path.startsWith(TRUSTED_PATH_PREFIX)') && str_contains($updaterActivity,'path.toLowerCase(Locale.ROOT).endsWith(".apk")'), 'instalador interno restringe download ao canal oficial de APK');
$assert(str_contains($mobileGenerator,'$pluginsDir = Join-Path $mobileRoot \'plugins\'') && str_contains($mobileGenerator,'plugins:`n'), 'fingerprint nativo inclui plugins locais para regenerar Android quando o instalador mudar');
$assert(str_contains($read('mobile/src/auth.tsx'),'if(ready)checkForAppUpdate()'), 'checagem automatica de atualizacao ocorre depois da sessao inicial estar pronta');
$assert(str_contains($profileScreen,'Verificar atualização') && str_contains($profileScreen,'Versão instalada:'), 'Perfil oferece verificacao manual e informa versao instalada');
$mobileApi=$read('mobile/src/api.ts');
$assert(str_contains($mobileApi,'API_CANCELLED_STATUS=499') && str_contains($mobileApi,'cancelledByCaller'), 'API Mobile diferencia cancelamento do usuário de timeout');
$assert(str_contains($mobileApi,'validation.required') && str_contains($mobileApi,'readableServerMessage'), 'Mobile traduz validações legadas antes de exibir ao usuário');
$assert(str_contains($read('bootstrap/app.php'),'ValidationException') && str_contains($read('bootstrap/app.php'),"'message' => is_string(\$first)"), 'API JSON retorna primeiro erro de validação traduzido');
$assert(str_contains($read('lang/pt_BR/validation.php'),"'required' => 'O campo :attribute é obrigatório.'"), 'Laravel possui tradução pt_BR para campo obrigatório');
$assert(str_contains($read('lang/pt_BR.json'),'(e mais :count erro)'), 'resumo plural de validação possui tradução pt_BR');
$assert(str_contains($read('app/Support/UiLabel.php'),"'company.created' => 'Barbearia criada'") && str_contains($read('app/Support/UiLabel.php'),"'pending' => 'Pendente'"), 'rótulos administrativos convertem códigos internos para português');
foreach ([
    ['resources/views/appointments/index.blade.php','Check-in','agenda Web sem Check-in em inglês'],
    ['resources/views/orders/show.blade.php','Check-in','comanda sem Check-in em inglês'],
    ['resources/views/account/status.blade.php','Trial até','conta sem Trial em inglês'],
    ['resources/views/account/status.blade.php','Onboarding','conta sem Onboarding em inglês'],
    ['resources/views/booking/action.blade.php','Powered by','agendamento público sem Powered by'],
    ['resources/views/platform/index.blade.php','Slug público','administração sem Slug público'],
    ['resources/views/settings/index.blade.php','Access Token','configurações sem Access Token'],
    ['resources/views/clients/index.blade.php','Ticket médio','clientes sem Ticket médio'],
] as [$path,$english,$label]) $assert(! str_contains($read($path),$english),$label);
$assert(is_file($root.'/mobile/src/catalog.ts') && str_contains($read('mobile/src/catalog.ts'),'CLIENT_BOOTSTRAP_TTL_MS=60000'), 'Mobile reutiliza bootstrap do cliente por 60 segundos');
$assert(str_contains($read('mobile/src/catalog.ts'),'generation') && str_contains($read('mobile/app/(tabs)/index.tsx'),'loadGeneration'), 'Mobile impede resposta antiga de sobrescrever refresh mais novo');
$assert(str_contains($read('mobile/app/companies.tsx'),'controller.abort()'), 'busca de barbearias cancela requisição obsoleta');
$assert(str_contains($read('mobile/app/(tabs)/schedule.tsx'),'slotsRequest.current?.abort()'), 'agenda cliente cancela busca de horários obsoleta');
$assert(str_contains($read('mobile/app/(staff)/agenda.tsx'),'requestRef.current?.abort()'), 'agenda profissional cancela data obsoleta');
$assert(str_contains($read('app/Services/AutomationService.php'),'firstOrCreate(') && str_contains($read('app/Services/AutomationService.php'),"['dedupe_key' => \$dedupeKey]"), 'fila de automações deduplica de forma concorrente');
$assert(str_contains($read('app/Services/BusinessInsightService.php'),'Cache::remember'), 'BI operacional possui cache curto');
$assert(str_contains($read('app/Http/Controllers/DashboardController.php'),'prumo:dashboard-crm:v1:'), 'dashboard Web cacheia resumo CRM curto');

$assert(! array_key_exists('userInterfaceStyle',$expo['expo']), 'configuração de tema que exigia dependência ausente foi removida');
$assert(! array_key_exists('splash',$expo['expo']), 'configuração antiga de splash removida');
$plugins=json_encode($expo['expo']['plugins'] ?? [], JSON_UNESCAPED_SLASHES);
$assert(str_contains($plugins,'expo-splash-screen') && str_contains($plugins,'assets/splash.png'), 'splash configurado pelo plugin atual');
$assert(($mobile['devDependencies']['typescript'] ?? null) === '~6.0.3', 'TypeScript alinhado ao Expo SDK');
$tsconfig=json_decode($read('mobile/tsconfig.json'),true);
$assert(! array_key_exists('baseUrl',$tsconfig['compilerOptions'] ?? []), 'tsconfig não usa baseUrl obsoleto');
$assert(($tsconfig['compilerOptions']['paths']['@/*'][0] ?? null) === './src/*', 'alias Mobile usa caminho relativo sem baseUrl');
$assert(hash_file('sha256', $root.'/mobile/assets/icon-source.png') === hash_file('sha256', $root.'/public/icons/prumo-512.png'), 'fonte do ícone Mobile é cópia exata do ícone canônico');
$logoSize = getimagesize($root.'/mobile/assets/logo.png');
$adaptiveSize = getimagesize($root.'/mobile/assets/adaptive-icon.png');
$assert(($logoSize[0] ?? 0) === 1024 && ($logoSize[1] ?? 0) === 1024, 'ícone Mobile possui 1024x1024');
$assert(($adaptiveSize[0] ?? 0) === 1024 && ($adaptiveSize[1] ?? 0) === 1024, 'foreground adaptativo possui 1024x1024');
$assert(str_contains($read('mobile/.easignore'), 'android/'), 'EAS ignora projeto Android local gerado');
$assert(($expo['expo']['version'] ?? null) === '2.7.37', 'versão Mobile 2.7.37');
$mobileMasks=$read('mobile/src/masks.ts');
$mobileProfile=$read('mobile/app/(tabs)/profile.tsx');
$mobileRegister=$read('mobile/app/register.tsx');
$assert(str_contains($mobileMasks,'formatBrazilianPhone') && str_contains($mobileMasks,'birthDateToApi'), 'máscaras Mobile centralizadas para telefone e nascimento');
$assert(str_contains($mobileProfile,'placeholder="(00) 00000-0000"') && str_contains($mobileProfile,'placeholder="DD/MM/AAAA"'), 'Perfil Mobile usa formatos brasileiros legíveis');
$assert(str_contains($mobileProfile,'SuccessText') && str_contains($mobileRegister,'formatBrazilianPhone'), 'feedback de perfil e cadastro reutilizam máscaras sem duplicação');
$assert(($manifest['short_name'] ?? null) === 'PRUMO', 'manifest PWA usa PRUMO');

foreach ([
    ['config/prumo.php',"base_path('VERSION')",'versão Web deriva do VERSION canônico'],
    ['VERSION','2.7.37','VERSION em 2.7.37'],
    ['public/service-worker.js','prumo-shell-v2737','cache PWA v2.7.37'],
    ['public/service-worker.js','/css/prumo.css?v=2737','cache PWA pré-carrega CSS da release atual'],
    ['public/service-worker.js','/js/prumo.js?v=2737','cache PWA pré-carrega JS da release atual'],
    ['docs/APLICATIVO_ANDROID.md','versionCode/buildNumber: `27037`','documentação Android versionCode 27037'],
    ['routes/api.php',"prefix('v1/mobile')",'API Mobile versionada'],
    ['routes/api.php',"Route::get('/status'",'API Mobile publica status de compatibilidade'],
    ['routes/api.php',"prefix('v1/mobile/staff')",'API operacional Mobile versionada'],
    ['bootstrap/app.php',"'client.app' => AuthenticateClientApp::class",'middleware de cliente registrado'],
    ['bootstrap/app.php',"'staff.app' => AuthenticateStaffApp::class",'middleware de profissional registrado'],
] as [$p,$n,$l]) $contains($p,$n,$l);

$bat=$read('PRUMO.bat');
foreach (['PRUMO - CENTRAL WINDOWS','Ambiente local e Web','Banco e rotinas automaticas','Conferencias e testes','Aplicativo Android','Producao e assinaturas','Copias de seguranca','Google e conexoes','Projeto e atalhos','Conferencia geral','INICIAR TUDO','prumo:commercial-check --strict','prumo:production-check --strict','prumo:backup --keep=14','prumo:restore-backup'] as $needle) {
    $assert(str_contains($bat,$needle),'PRUMO.bat contém '.$needle);
}
$assert(str_contains($bat,'if exist "%ROOT%\VERSION"'),'PRUMO.bat lê VERSION canônico');
$assert(str_contains($bat,':BUILD_APK_LOCAL'),'PRUMO.bat mantém alias de build APK local');
$assert(str_contains($bat,'mobile\scripts\Gerar-Apk.ps1'),'PRUMO.bat delega Mobile ao gerador PowerShell único');
foreach (['MOBILE_BUILD_TYPE=check','MOBILE_BUILD_TYPE=debug','MOBILE_BUILD_TYPE=release','MOBILE_BUILD_TYPE=publish','MOBILE_BUILD_TYPE=studio','MOBILE_BUILD_TYPE=eas-apk','MOBILE_BUILD_TYPE=aab','MOBILE_BUILD_TYPE=clean'] as $needle) $assert(str_contains($bat,$needle),'PRUMO.bat expõe modo Mobile '.$needle);
$assert(str_contains($bat,'mobile\dist'),'PRUMO.bat organiza artefatos locais em mobile\dist');
$assert(str_contains($bat,'Abrir logs do Mobile') && str_contains($bat,':OPEN_MOBILE_LOGS'),'PRUMO.bat oferece acesso direto aos logs Mobile');
$assert(str_contains($bat,':PUBLISH_HOSTINGER_CORE'),'PRUMO.bat possui publicador Hostinger reutilizável');
$assert(str_contains($bat,'scripts\publish-mobile-hostinger.ps1'),'PRUMO.bat delega publicação Hostinger ao PowerShell dedicado');
$assert(! str_contains($bat,'publish_mobile_hostinger.mjs'),'PRUMO.bat não mantém publicador Hostinger Node duplicado');
$assert(str_contains($bat,'Publicar pacote pronto na Hostinger'),'PRUMO.bat permite republicar sem preparar outro APK');
$assert(str_contains($bat,'GERAR APLICATIVO OFICIAL + PUBLICAR - AUTOMATICO'),'PRUMO.bat oferece build e publicação oficial em uma etapa');
$assert(str_contains($bat,':MOBILE_SIGNING_CONFIGURE') && str_contains($bat,':MOBILE_SIGNING_TEST') && str_contains($bat,':MOBILE_SIGNING_GENERATE'),'PRUMO.bat oferece gestão de assinatura Android');
$assert(str_contains($bat,':MENU_MOBILE_ADVANCED') && str_contains($bat,'ROTINA PRINCIPAL'),'PRUMO.bat separa rotina Mobile de ferramentas avançadas');
$assert(str_contains($bat,'Validar assinatura Android ^(abre assistente se ainda nao existir^)'),'menu explica validacao de assinatura sem falso erro');
$assert(str_contains($bat,'scripts\configure-android-signing.ps1'),'PRUMO.bat delega assinatura Android a script único');
foreach (['Configurar canal Hostinger - FTP/FTPS/SFTP','Testar conexao Hostinger','Listar arquivos publicados na Hostinger','Ativar atualizacao pronta na Hostinger'] as $needle) $assert(str_contains($bat,$needle),'PRUMO.bat oferece operação Hostinger: '.$needle);
$assert(str_contains($bat,'Conferir servidor do aplicativo'),'PRUMO.bat expõe diagnóstico remoto da API Mobile');
$assert(str_contains($bat,'check_production_mobile.ps1'),'PRUMO.bat reutiliza script dedicado de diagnóstico de produção');
$assert(str_contains($bat,'scripts\deploy-production.sh') && str_contains($bat,'[LARAVEL]') && str_contains($bat,'[PRODUCAO]'), 'diagnóstico geral integra deploy protegido, prontidão Laravel e produção');
$deployScript=$read('scripts/deploy-production.sh');
foreach (['PRUMO_DEPLOY_CONFIRM','prumo:backup --keep=14','prumo:production-check','prumo:commercial-check','rollback','health/ready'] as $needle) $assert(str_contains($deployScript,$needle),'deploy protegido cobre '.$needle);
$productionDiag=$read('scripts/check_production_mobile.ps1');
foreach (['/health/ready','/api/v1/mobile/status','/api/v1/mobile/auth/register','/api/v1/mobile/auth/login','/api/v1/mobile/staff/auth/login'] as $needle) $assert(str_contains($productionDiag,$needle),'diagnóstico de produção cobre '.$needle);
$assert(str_contains($productionDiag,'latest.json') && str_contains($productionDiag,'Canal Android ativo'), 'diagnóstico de produção informa manifesto Android ativo');
$assert(str_contains($productionDiag,'ExpectedBuild') && str_contains($productionDiag,"'Cache-Control' = 'no-cache, no-store, max-age=0'"), 'diagnóstico Android compara build e evita cache do manifesto');
$mobileGenerator=$read('mobile/scripts/Gerar-Apk.ps1');
foreach (['npm ci','package-lock-only','Get-DependencyFingerprint','typecheck','Resolve-JavaHome','Resolve-AndroidSdk','assembleDebug','assembleRelease','Read-SigningEnv','prepare_mobile_distribution.mjs','publish-mobile-hostinger.ps1','Start-Transcript','SHA256SUMS-DEBUG.txt','SHA256SUMS-RELEASE.txt'] as $needle) $assert(str_contains($mobileGenerator,$needle),'gerador Mobile cobre '.$needle);
$assert(str_contains($mobileGenerator,'android-sdk.path') && str_contains($mobileGenerator,'Get-AndroidSdkFromLocalProperties'), 'gerador Mobile memoriza SDK aprovado e recupera sdk.dir existente');
$assert(str_contains($mobileGenerator,"GetEnvironmentVariable('ANDROID_HOME', 'User')") && str_contains($mobileGenerator,"GetEnvironmentVariable('ANDROID_HOME', 'Machine')"), 'gerador Mobile consulta variaveis persistentes mesmo sem reiniciar a janela');
$assert(str_contains($mobileGenerator,"Get-Command 'adb.exe'") && str_contains($mobileGenerator,'DriveInfo]::GetDrives'), 'gerador Mobile possui descobertas rapidas alternativas do Android SDK');
$assert(str_contains($mobileGenerator,"@('platforms','build-tools','platform-tools','cmdline-tools','ndk')"), 'raiz do Android SDK nao depende exclusivamente de platform-tools');
$assert(str_contains($read('scripts/prepare_android_local_build.mjs'), "MaxMetaspaceSize=1024m"), 'Gradle reserva Metaspace suficiente para preservar o daemon');
$assert(str_contains($mobileGenerator,'Assert-MobileRuntimeDependencies') && str_contains($mobileGenerator,"'expo-application'"), 'gerador Mobile valida expo-application antes do Gradle');
$assert(str_contains($mobileGenerator, '$env:NODE_ENV = \'production\''), 'build release define NODE_ENV=production antes do Expo/Metro');
$assert(str_contains($mobileGenerator,'Get-DependencyFingerprint') && str_contains($mobileGenerator,'Get-NativeConfigurationFingerprint'), 'gerador Mobile usa fingerprints incrementais de dependencias e projeto Android');
$assert(str_contains($mobileGenerator,'Find-PSObjectProperty') && str_contains($mobileGenerator,'package-lock-v3-normalized'), 'fingerprint Mobile trata propriedades opcionais e package-lock v3 de forma compativel com PowerShell 5.1');
$assert(! str_contains($mobileGenerator, '$package.PSObject.Properties[$sectionName]') && ! str_contains($mobileGenerator, '$entry.PSObject.Properties[\'version\']') && ! str_contains($mobileGenerator, '$compileResults | Where-Object { $_ -and $_.PSObject.Properties[\'Success\']'), 'gerador Mobile nao usa indexador PSObject incompatível com propriedades opcionais ausentes');
$assert(! str_contains($mobileGenerator, "package-lock.json') -Raw | ConvertFrom-Json") && str_contains($mobileGenerator, 'package-lock-v3-normalized'), 'fingerprint Mobile nao desserializa package-lock v3 com ConvertFrom-Json no PowerShell 5.1');
$assert(str_contains($mobileGenerator,'PRUMO_MOBILE_DEEP_PREFLIGHT') && str_contains($mobileGenerator,'Bundle Expo separado dispensado'), 'preflights pesados ficam opcionais no modo rapido');
$assert(str_contains($mobileGenerator,"'--build-cache','--parallel'") && ! str_contains($mobileGenerator,"'assembleRelease','--no-daemon'"), 'assembleRelease reutiliza daemon/build cache e paralelismo');
$assert(str_contains($mobileGenerator,'expo prebuild foi dispensado'), 'gerador reaproveita projeto Android quando configuracao nativa nao mudou');
$assert(str_contains($mobileGenerator,'Initialize-PhysicalAndroidBuildWorkspace') && str_contains($mobileGenerator,'Sync-MobileProjectToPhysicalBuild'), 'gerador Mobile prepara copia fisica curta antes do Android local');
$assert(str_contains($mobileGenerator,'Remove-LegacyPrumoSubstMappings') && str_contains($mobileGenerator,'Get-SubstMappings'), 'gerador remove somente aliases SUBST legados ligados ao PRUMO');
$assert(str_contains($mobileGenerator,'Reset-NativeCxxCachesForPhysicalWorkspace') && str_contains($mobileGenerator,'short-build-path=physical-workspace-v1'), 'migracao para workspace fisico renova caches CMake e invalida fingerprint nativo uma vez');
$assert(str_contains($mobileGenerator, "@('expo', 'prebuild', '--clean', '--platform', 'android', '--no-install') \$script:androidBuildMobileRoot") && str_contains($mobileGenerator, '$script:androidBuildDir'), 'Expo prebuild limpo e Gradle usam a mesma copia fisica curta quando a configuracao nativa muda');
$assert(str_contains($mobileGenerator,'Ensure-ModernNinja') && str_contains($mobileGenerator,'1.13.2') && str_contains($mobileGenerator,'Restore-AndroidSdkNinja'), 'gerador prepara Ninja moderno com restauracao do SDK');
$assert(str_contains($mobileGenerator,'07fc8261b42b20e71d1720b39068c2e14ffcee6396b76fb7a795fb460b78dc65'), 'download do Ninja 1.13.2 possui SHA-256 fixado');
$assert(str_contains($mobileGenerator,'Enforce-PhysicalWorkspaceQuota') && str_contains($mobileGenerator,'physicalWorkspaceMaxBytes = [int64](8GB)') && str_contains($mobileGenerator,'physicalWorkspaceQuotaHours = 24'), 'workspace Mobile controla quota de 8 GB com ciclo de 24 horas');
$assert(str_contains($mobileGenerator,'physicalWorkspaceQuotaBudgetSeconds = 3') && str_contains($mobileGenerator,'Get-DirectorySizeBytesBudgeted') && str_contains($mobileGenerator,'Medicao profunda interrompida'), 'medicao de quota possui limite de tempo e nao bloqueia o publish');
$assert(str_contains($mobileGenerator,'physicalWorkspaceMinFreeBytes = [int64](6GB)') && str_contains($mobileGenerator,'AvailableFreeSpace') && str_contains($mobileGenerator,'Reset-PhysicalWorkspaceSafely'), 'workspace protege espaco livre sem depender de varredura recursiva completa');
$assert(str_contains($mobileGenerator,'dependencyTreeValidationHours = 24') && str_contains($mobileGenerator,'Test-DependencyTreeValidationFresh') && str_contains($mobileGenerator,'.prumo-npm-tree-check.txt'), 'npm ls completo e reaproveitado por 24 horas quando dependencias nao mudam');
$assert(str_contains($mobileGenerator,"'/MT:8'") && str_contains($mobileGenerator,'Preparando workspace Android curto; verificacoes pesadas possuem limite de tempo'), 'sincronizacao Mobile usa Robocopy multithread e feedback FAST');
$assert(str_contains($mobileGenerator,'Remove-PhysicalRunTemp') && str_contains($mobileGenerator,'Falha ao limpar temporarios descartaveis'), 'temporarios descartaveis do workspace sao limpos no finally');
$assert(str_contains($mobileGenerator,'$script:dependenciesChanged') && str_contains($mobileGenerator,"Clear-NativeCxxCaches 'atualizar dependencias'"), 'mudanca real de dependencias renova residuos CMake');
foreach (['Assert-AndroidSdkIntegrity','Repair-NestedSdkDirectory','android-36','build-tools\\36.0.0','27.1.12297006','cmdline-tools\\latest'] as $needle) $assert(str_contains($mobileGenerator,$needle),'preflight Android valida SDK com '.$needle);
foreach (['Test-ReleaseBundle',"'expo','export'",'compileReleaseJavaWithJavac','Invoke-GradleDetailed','Show-GradleFailureSummary','--console=plain','--stacktrace'] as $needle) $assert(str_contains($mobileGenerator,$needle),'diagnostico Gradle antecipado cobre '.$needle);
$assert(str_contains($mobileGenerator,'$info.Major -eq 17') && str_contains($mobileGenerator,'React Native 0.86 recomenda JDK 17'), 'gerador Mobile prioriza JDK 17 e avisa sobre fallback superior');
$signingScript=$read('scripts/configure-android-signing.ps1');
foreach (['.prumo\android','PRUMO_MOBILE_KEYSTORE_FILE','PRUMO_MOBILE_KEYSTORE_PASSWORD','PRUMO_MOBILE_KEY_ALIAS','PRUMO_MOBILE_KEY_PASSWORD','keytool.exe','CRIAR CHAVE NOVA'] as $needle) $assert(str_contains($signingScript,$needle),'assinatura Android persistente cobre '.$needle);
foreach (['ensure','PRIMEIRA CONFIGURACAO DA ASSINATURA ANDROID','New-AutomaticOfficialKey','New-RandomPassword','nao vai substitui-la automaticamente'] as $needle) $assert(str_contains($signingScript,$needle),'assinatura Android automatica cobre '.$needle);
$assert(str_contains($signingScript,'if (-not (Test-Path -LiteralPath $persistentEnv))') && str_contains($signingScript,'Abrindo o assistente de primeira configuracao'), 'validacao de assinatura ausente abre assistente em vez de falhar');
$assert(str_contains($signingScript,"Falha desconhecida ao validar a assinatura Android") && str_contains($signingScript,'$message.Trim()'), 'erros de assinatura sempre exibem mensagem util sem stack trace bruto');
$assert(str_contains($signingScript,'Invoke-KeytoolCaptured') && str_contains($signingScript,'SENHA DO KEYSTORE') && str_contains($signingScript,'SENHA DA CHAVE/ALIAS'), 'assinatura diagnostica separadamente keystore, alias e senha privada');
$assert(str_contains($signingScript,'Copy-KeystoreToPersistentStorage') && str_contains($signingScript,'Keystore preservada fora do projeto'), 'JKS importada e preservada fora do projeto');
$assert(str_contains($mobileGenerator,'-Action ensure'),'gerador Mobile resolve assinatura automaticamente no primeiro release/publish');
$androidPrepare=$read('scripts/prepare_android_local_build.mjs');
$assert(str_contains($androidPrepare,'--mobile-root') && str_contains($androidPrepare,'resolve(rawArgs[mobileRootArgIndex + 1])'), 'preparo Android aceita workspace Mobile explicito');
$assert(str_contains($androidPrepare,'cmakeObjectLimit = 240') && str_contains($androidPrepare,'PRUMO Windows short-path CMake') && str_contains($androidPrepare,'CMAKE_OBJECT_PATH_MAX=${cmakeObjectLimit}'), 'preparo Android limita caminho de objetos CMake no Windows');
foreach (['--release-signing','PRUMO local release signing','signingConfigs.prumoRelease','PRUMO_MOBILE_KEYSTORE_FILE'] as $needle) $assert(str_contains($androidPrepare,$needle),'preparo Android release cobre '.$needle);
foreach (['foojay-resolver-convention','1.0.0','9.3.1','legacyMarker','officialDeclaration'] as $needle) $assert(str_contains($androidPrepare,$needle),'toolchain Android homologado cobre '.$needle);
foreach (['includedBuildCaches','@react-native', 'expo-gradle-plugin'] as $needle) $assert(str_contains($androidPrepare,$needle),'reparador Android limpa cache compilado de included build: '.$needle);
$assert(str_contains($androidPrepare,'contents.replace(legacyMarker, officialDeclaration)'),'reparador Android restaura workaround legado em vez de remover plugin React Native');
$assert(! str_contains($androidPrepare,'contents.replace(pluginDeclaration, marker)'),'reparador Android nao remove mais o plugin Foojay do React Native');
$assert(str_contains($androidPrepare,'org.gradle.daemon') && str_contains($androidPrepare,'org.gradle.parallel') && str_contains($androidPrepare,'org.gradle.caching'), 'preparo Android ativa Gradle incremental');
$assert(str_contains($androidPrepare,"armeabi-v7a,arm64-v8a") && str_contains($androidPrepare,'versionCodePattern'), 'release Android limita ABIs a ARM e sincroniza versao sem novo prebuild');
$assert(str_contains($androidPrepare,'settingsChanged || wrapperChanged'), 'cache de plugins Gradle so e limpo quando toolchain muda');
foreach (['MobileApp\\PRUMO','cache\\gradle','GRADLE_USER_HOME','prumo-toolchain.txt','--no-configuration-cache','react-native=0.86.2;gradle=9.3.1;foojay=1.0.0;jdk=17-preferred;schema=7'] as $needle) $assert(str_contains($mobileGenerator,$needle),'gerador Mobile isola Gradle no workspace fisico com '.$needle);
$assert(str_contains($mobileGenerator,"Require-Command 'npx.cmd'"),'gerador Mobile valida npx antes do prebuild');
$assert(str_contains($read('mobile/.easignore'),'dist/') && str_contains($read('mobile/.easignore'),'logs/'),'EAS ignora artefatos e logs locais do Mobile');
foreach (['/mobile/dist/','/mobile/logs/','/dist/mobile/','*.apk','*.aab'] as $needle) $assert(str_contains($read('.gitignore'),$needle),'gitignore protege artefato local '.$needle);
$whatsappMigration=$read('database/migrations/2026_08_22_020000_add_whatsapp_connectors_to_automation_settings.php');
foreach (['connector_type','api_auth_type','api_instance_id','official_phone_number_id','official_templates'] as $needle) {
    $assert(str_contains($whatsappMigration,$needle),'migration de conexão WhatsApp inclui '.$needle);
}
$delivery=$read('app/Services/MessageDeliveryService.php');
foreach (['standard_webhook','http_api','official_api','isSafeHttpsUrl','prumo-'] as $needle) {
    $assert(str_contains($delivery,$needle),'entrega WhatsApp universal inclui '.$needle);
}
$bookingCore=$read('app/Services/AppointmentBookingService.php');
foreach (['AvailabilityService','assertCanCreateAppointment','queueAppointmentConfirmation','lockForUpdate'] as $needle) $assert(str_contains($bookingCore,$needle),'agendamento central reutiliza '.$needle);
$businessInsights=$read('app/Services/BusinessInsightService.php');
foreach (['occupancy','retention_90d','revenue_series','top_professional'] as $needle) $assert(str_contains($businessInsights,$needle),'BI operacional inclui '.$needle);
$bookingService=$read('app/Services/AppointmentBookingService.php');
$assert(str_contains($bookingService, "Professional::where('company_id', \$company->id)") && str_contains($bookingService, 'lockForUpdate()'), 'reserva central serializa profissional contra corrida');
$mobileAppointment=$read('app/Http/Controllers/Api/MobileAppointmentController.php');
$assert(str_contains($mobileAppointment, 'use App\\Models\\AppointmentStatusHistory;'), 'Mobile importa histórico de status usado no cancelamento');
$orderServiceV27=$read('app/Services/OrderService.php');
$assert(str_contains($orderServiceV27, 'Existe uma cobrança PIX ativa para esta comanda'), 'comanda bloqueia alteração com PIX pendente');
$merchantPixV27=$read('app/Services/MerchantPixService.php');
$assert(str_contains($merchantPixV27, 'Abra o caixa antes de gerar uma cobrança PIX'), 'PIX integrado exige caixa aberto antes da cobrança');
$conversation=$read('app/Services/WhatsAppConversationService.php');
foreach (['AppointmentBookingService','AvailabilityService','await_service','await_professional','await_date','await_slot'] as $needle) $assert(str_contains($conversation,$needle),'WhatsApp conversacional reutiliza fluxo '.$needle);
$mobileAppointments=$read('mobile/app/(tabs)/appointments.tsx');
$assert(str_contains($mobileAppointments,'Agendar novamente'),'Mobile preserva reagendamento existente');
$assert(str_contains($mobileAppointments,'Enviar avaliação'),'Mobile inclui avaliação pós-atendimento');
$assert(str_contains($read('routes/api.php'),"appointments/{appointment}/review"),'API Mobile expõe avaliação do atendimento');
$assert(str_contains($read('routes/api.php'),"automation/inbound/{company:slug}"),'API expõe entrada conversacional WhatsApp protegida');
$merchantPix=$read('app/Services/MerchantPixService.php');
foreach (['MercadoPagoPaymentGateway','OrderService','external_reference','idempotency_key','provider_payment_id'] as $needle) $assert(str_contains($merchantPix,$needle),'PIX integrado reutiliza '.$needle);
$assert(str_contains($read('app/Services/MercadoPagoPaymentGateway.php'),'X-Idempotency-Key'),'Mercado Pago PIX usa idempotência obrigatória');
$assert(str_contains($read('resources/views/settings/index.blade.php'),'PIX integrado'),'Configurações expõem PIX por barbearia');
$assert(str_contains($read('resources/views/orders/show.blade.php'),'Verificar pagamento e finalizar'),'Comanda confirma PIX antes do fechamento');
$assert(str_contains($read('routes/web.php'),"name('orders.pix.create')"),'rota de criação PIX registrada');
$assert(str_contains($read('routes/web.php'),"name('orders.pix.confirm')"),'rota de confirmação PIX registrada');

$automationView=$read('resources/views/automation/index.blade.php');
foreach (['Integração personalizada','WhatsApp oficial','Testar envio','official_templates'] as $needle) {
    $assert(str_contains($automationView,$needle),'painel WhatsApp inclui '.$needle);
}
$assert(str_contains($bat,'CLEAN_OBSOLETE_LAUNCHERS_SILENT'),'PRUMO.bat remove launchers antigos conhecidos');
$assert(str_contains($bat,'CLEAN_OBSOLETE_PROJECT_FILES_SILENT'),'PRUMO.bat remove docs/schemas históricos após atualização incremental');
foreach (['docs\\UPDATE_v*.md','docs\\INSTALACAO.md','database\\schema\\prumo_v*.sql','COMMIT.txt','VALIDACAO.md','RELATORIO_*.md','AUDITORIA_V*.md'] as $needle) $assert(str_contains($bat,$needle),'limpeza incremental cobre '.$needle);
$assert(str_contains($bat,'PREPARE_APK_HOSTINGER'),'Central prepara APK para publicação própria');
$assert(str_contains($bat,'prepare_mobile_distribution.mjs'),'Central usa o empacotador de distribuição Mobile');
$assert(str_contains($read('mobile/scripts/Gerar-Apk.ps1'),'node_modules\\.prumo-dependencies-v2.sha256'),'gerador Mobile reinstala dependências quando package/lock mudam');
$assert(str_contains($read('mobile/src/updates.ts'),'latest.json'),'Mobile consulta manifesto próprio de atualização');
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
$assert(str_contains($read('docs/SOLUCAO_DE_PROBLEMAS.md'),'auth_gssapi_client'),'troubleshooting documenta GSSAPI');

$localEnv=$read('.env.example');
$assert(str_contains($localEnv, "DB_URL=\n"), '.env local declara DB_URL vazio');
$deployHostinger=$read('docs/PUBLICACAO.md');
foreach (['APP_ENV=production','APP_DEBUG=false','APP_URL=https://noprumo.megaonline.app.br','SESSION_SECURE_COOKIE=true','SESSION_ENCRYPT=true','QUEUE_CONNECTION=database'] as $line) {
    $assert(str_contains($deployHostinger,$line),'deploy Hostinger documenta '.$line);
}
$assert(! is_file($root.'/.env.hostinger.example'), 'example Hostinger paralelo removido');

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
foreach (['SELECT 1','bootstrap_cache','storage_framework','storage_private','Cache::put','Cache::get'] as $needle) $assert(str_contains($health,$needle),'health verifica '.$needle);
$healthController=$read('app/Http/Controllers/HealthController.php');
$assert(str_contains($healthController,'503'),'health retorna 503 quando não pronto');
$assert(str_contains($healthController,'no-store'),'health não fica em cache');

$ready=$read('app/Services/ProductionReadinessService.php');
foreach (['APP_KEY','APP_DEBUG','HTTPS','Sessão criptografada','session_revocable','trusted_host','cors','mail_config','queue.default','migrations','PlatformAdmin','admin@prumo.local','plataforma@prumo.local','hash_equals','hash_file','scheduler.json','critical_failed'] as $needle) {
    $assert(str_contains($ready,$needle),'production-check cobre '.$needle);
}

// Hardening comercial de segurança.
$tenantAccess=$read('app/Http/Middleware/EnsureTenantAccess.php');
foreach (['route()?->parameters()','instanceof Model',"getAttribute('company_id')",'404'] as $needle) $assert(str_contains($tenantAccess,$needle),'isolamento multiempresa central cobre '.$needle);
$trustedHost=$read('app/Http/Middleware/EnsureTrustedHost.php');
foreach (['getHost()','config(\'app.url\')','PRUMO_TRUSTED_HOSTS','Host inválido'] as $needle) {
    $probe = $needle === 'PRUMO_TRUSTED_HOSTS' ? $read('.env.example') : $trustedHost;
    $assert(str_contains($probe,$needle),'proteção de host canônico cobre '.$needle);
}
$securityHeaders=$read('app/Http/Middleware/SecurityHeaders.php');
foreach (['Content-Security-Policy',"default-src 'self'","object-src 'none'","frame-ancestors 'self'",'Strict-Transport-Security'] as $needle) $assert(str_contains($securityHeaders,$needle),'headers de segurança incluem '.$needle);
$cors=$read('config/cors.php');
$assert(str_contains($cors,'PRUMO_CORS_ALLOWED_ORIGINS') && ! str_contains($cors,"'allowed_origins' => ['*']"),'CORS usa allowlist configurável sem wildcard fixo');
$otp=$read('app/Services/OneTimeCodeService.php');
foreach (['Hash::make','Hash::check',"strlen(\$storedHash) === 64", "hash('sha256', \$code)"] as $needle) $assert(str_contains($otp,$needle),'OTP seguro cobre '.$needle);
$otpMigration=$read('database/migrations/2026_08_25_000031_harden_one_time_codes.php');
$assert(substr_count($otpMigration,"string('code_hash', 191)") === 2,'migration 031 amplia hashes OTP sem exceder índice utf8mb4 legado');
$sessionSecurity=$read('app/Services/SessionSecurityService.php');
foreach (['appTokens()->delete()','remember_token',"DB::table('sessions')",'ClientAppAccount'] as $needle) $assert(str_contains($sessionSecurity,$needle),'revogação central de sessão cobre '.$needle);
$privacy=$read('app/Services/PrivacyService.php');
$assert(str_contains($privacy,'appAccount?->delete()'),'anonimização LGPD remove conta e tokens Mobile vinculados');
$passwordReset=$read('app/Http/Controllers/PasswordResetController.php');
foreach (['Password::sendResetLink','PasswordRule::min(12)','Se este e-mail estiver cadastrado','revokeUser','catch (Throwable','report($e)'] as $needle) $assert(str_contains($passwordReset,$needle),'recuperação Web segura cobre '.$needle);
$passwordNotification=$read('app/Notifications/ResetPasswordNotification.php');
foreach (['Redefinição de senha — PRUMO','Este link expira em','password.reset'] as $needle) $assert(str_contains($passwordNotification,$needle),'notificação de recuperação pt-BR cobre '.$needle);
foreach (['password.request','password.email','password.reset','password.update'] as $route) $assert(str_contains($routes,"name('{$route}')"),'rota de recuperação Web registrada: '.$route);
$delivery=$read('app/Services/MessageDeliveryService.php');
$assert(substr_count($delivery,'withoutRedirecting()') >= 4,'webhooks configuráveis não seguem redirecionamentos externos');
foreach (['.localhost','.internal','FILTER_FLAG_NO_PRIV_RANGE','DNS_AAAA'] as $needle) $assert(str_contains($delivery,$needle),'proteção SSRF cobre '.$needle);
$healthController=$read('app/Http/Controllers/HealthController.php');
$assert(str_contains($healthController,"environment('production')") && str_contains($healthController,"'checked_at'"),'health público de produção reduz detalhes internos');
$webhookController=$read('app/Http/Controllers/MercadoPagoWebhookController.php');
$assert(str_contains($webhookController,'auditPayload(') && ! str_contains($webhookController,"'payload' => \$request->all()"),'webhook Mercado Pago persiste apenas payload mínimo de auditoria');
$saasFinanceControllerSecurity=$read('app/Http/Controllers/SaasFinanceController.php');
$settingsControllerSecurity=$read('app/Http/Controllers/SettingsController.php');
$assert(str_contains($saasFinanceControllerSecurity, "'current_password' => ['required','current_password']"),'credenciais financeiras SaaS exigem reautenticação');
$assert(str_contains($settingsControllerSecurity, "'current_password' => ['required','current_password']"),'credenciais PIX da barbearia exigem reautenticação');
$saasSettingModel=$read('app/Models/SaasBillingSetting.php');
$assert(str_contains($saasSettingModel,"protected \$hidden = ['mercadopago_access_token', 'mercadopago_webhook_secret']"),'segredos SaaS não são serializados pelo model');
$gateway=$read('app/Services/MercadoPagoPaymentGateway.php');
foreach (['trustedCheckoutUrl','mercadopago.com.br','mercadopago.com'] as $needle) $assert(str_contains($gateway,$needle),'redirect Mercado Pago validado por '.$needle);
$retention=$read('app/Services/SecurityRetentionService.php');
foreach (['SecurityEvent','TenantAuditLog','PlatformAuditLog','SaasPaymentWebhook','ClientAppVerification'] as $needle) $assert(str_contains($retention,$needle),'retenção automática cobre '.$needle);
$console=$read('routes/console.php');
$assert(str_contains($console,'prumo:security-prune') && str_contains($console,"dailyAt('03:20')"),'limpeza de segurança agenda retenção diária');
$mobileRegister=$read('app/Http/Controllers/Api/MobileAuthController.php');
$mobileAccess=$read('app/Http/Controllers/Api/MobileAccessController.php');
$assert(str_contains($mobileRegister,'Password::min(12)->mixedCase()->numbers()->symbols()'),'cadastro Mobile exige senha comercial forte');
$assert(substr_count($mobileAccess,'Password::min(12)->mixedCase()->numbers()->symbols()') >= 2,'recuperação Mobile exige senha comercial forte');
$assert(substr_count($mobileAccess,'catch (Throwable') >= 2 && str_contains($mobileAccess,'report($e)'),'recuperação Mobile mantém resposta genérica mesmo se o provedor de e-mail falhar');

$migration8=$read('database/migrations/2026_08_19_000008_create_automation_tables.php');
$assert(str_contains($migration8, "'conversation'"), 'migration inicial da automação aceita conversation');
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
    ['README.md','PRUMO v2.7.37'],['CHANGELOG.md','## 2.7.37'],['docs/README.md','Guias do PRUMO'],
    ['docs/EVOLUCAO.md','Ações externas antes da publicação'],['docs/NOVIDADES.md','2.7.37'],
    ['docs/CENTRAL_WINDOWS.md','PRUMO.bat'],['docs/ROTINAS.md','prumo:backup --keep=14'],
    ['docs/PUBLICACAO.md','SESSION_ENCRYPT=true'],['docs/PUBLICACAO.md','prumo:production-check --strict'],
    ['docs/PUBLICACAO.md','/health/ready'],['docs/PUBLICACAO.md','schedule:run'],['docs/PUBLICACAO.md','deploy-production.sh'],['docs/ROTINAS.md','X-Request-ID'],
] as [$p,$n]) $assert(str_contains($read($p),$n),$p.' documenta '.$n);

$mobileApplicationTest=$read('tests/Feature/MobileApplicationTest.php');
$assert(str_contains($mobileApplicationTest,"file_get_contents(base_path('VERSION'))") && ! str_contains($mobileApplicationTest,"'2.7.27'"), 'teste Mobile deriva versao do VERSION canonico em vez de fixar release antiga');
$assert(str_contains($mobileApplicationTest,'prumo-update://install') && str_contains($mobileApplicationTest,'assertStringNotContainsString'), 'teste Mobile protege atualizacao interna sem navegador');
$test=$read('tests/Feature/ProductionReadinessTest.php');
foreach (['reception','barber','finance.index','settings.index','anonymize','SecurityEvent','health.ready'] as $needle) $assert(str_contains($test,$needle),'teste v0.9 cobre '.$needle);
foreach (['test_tenant_cannot_open_model_from_another_company','test_one_time_codes_use_slow_hash','test_session_security_revokes_app_token','test_privacy_anonymization_removes_mobile_account','test_security_retention_prunes','test_payment_credentials_require_current_password','test_untrusted_host_is_rejected'] as $needle) $assert(str_contains($test,$needle),'regressão de hardening comercial cobre '.$needle);
foreach (['request_context_returns_and_reuses_request_id','validation_json_includes_request_id_for_support'] as $needle) $assert(str_contains($test,$needle),'regressão de observabilidade cobre '.$needle);
$enterpriseTest=$read('tests/Feature/EnterpriseSecurityTest.php');
$assert(str_contains($enterpriseTest,'test_password_reset_request_is_generic_and_sends_portuguese_notification'),'recuperação Web possui teste contra enumeração e notificação');
$publicBooking=$read('app/Http/Controllers/PublicBookingController.php');
$assert(str_contains($publicBooking,'$verifiedIdentity') && str_contains($publicBooking,'Um formulário público não comprova a identidade'),'agendamento público não sobrescreve PII de cliente existente sem identidade verificada');
$agendaTest=$read('tests/Feature/AgendaTest.php');
foreach (['test_public_booking_rejects_time_outside_the_schedule_grid','test_schedule_block_cannot_overlap_an_active_appointment','test_anonymous_public_booking_does_not_overwrite_existing_client_identity'] as $needle) $assert(str_contains($agendaTest,$needle),'regressão de segurança/concorrência da agenda cobre '.$needle);

$saasBilling=$read('app/Services/SaasBillingService.php');
foreach (['startRecurringSubscription','pendingRecurringCheckout','processSubscriptionUpdate','processAuthorizedPayment','createInvoiceCheckout','cancelRecurringSubscription','runCycle'] as $needle) $assert(str_contains($saasBilling,$needle),'cobrança SaaS centralizada cobre '.$needle);
$assert(str_contains($saasBilling,'A autorização do débito recorrente não equivale a pagamento.'),'autorização recorrente não libera plano antes da confirmação financeira');
$assert(str_contains($saasBilling,'Alterar o preço do catálogo não deve invalidar cobranças recorrentes já autorizadas.'),'cobrança recorrente preserva o valor contratado no checkout');
$assert(str_contains($saasBilling,'replacement_completed_at'),'troca recorrente não repete cancelamento da assinatura anterior');
$assert(str_contains($saasBilling,'pendingOnly'),'cancelamento de autorização pendente preserva recorrência vigente');
$paymentGateway=$read('app/Services/MercadoPagoPaymentGateway.php');
foreach (["/preapproval","/authorized_payments/"] as $needle) $assert(str_contains($paymentGateway,$needle),'gateway Mercado Pago recorrente usa '.$needle);
$webhook=$read('app/Http/Controllers/MercadoPagoWebhookController.php');
foreach (['subscription_preapproval','subscription_authorized_payment','processAuthorizedPayment'] as $needle) $assert(str_contains($webhook,$needle),'webhook SaaS recorrente cobre '.$needle);
$financeService=$read('app/Services/FinanceService.php');
foreach (['$commissionIds','$periodStart','$periodEnd','lockForUpdate'] as $needle) $assert(str_contains($financeService,$needle),'repasse profissional reutiliza FinanceService com '.$needle);
$commissionView=$read('resources/views/finance/commissions.blade.php');
$assert(str_contains($commissionView,'data-commission-selection-form'),'Financeiro permite seleção explícita de comissões para repasse');
$staffCommissions=$read('mobile/app/(staff)/commissions.tsx');
$assert(str_contains($staffCommissions,'Meus repasses'),'Mobile profissional exibe histórico de repasses');
$billingMigration=$read('database/migrations/2026_08_23_000028_extend_saas_billing_cycle.php');
foreach (['gateway_subscription_id','saas_plan_id','period_start','saas_invoice_id'] as $needle) $assert(str_contains($billingMigration,$needle),'migration 028 persiste ciclo SaaS: '.$needle);
$catalogMigration=$read('database/migrations/2026_08_23_000029_sync_saas_plan_catalog.php');
$assert(str_contains($catalogMigration,'SaasPlanCatalog::plans()'),'migration 029 sincroniza catálogo SaaS canônico');
$billingSettingsService=$read('app/Services/SaasBillingSettingsService.php');
foreach (['mercadoPagoEnabled','recurringEnabled','accessToken','webhookSecret','invoiceLeadDays','graceDays','recordMonitorRun'] as $needle) $assert(str_contains($billingSettingsService,$needle),'configuração SaaS centralizada cobre '.$needle);
$billingSettingsModel=$read('app/Models/SaasBillingSetting.php');
foreach (['mercadopago_access_token' => 'encrypted','mercadopago_webhook_secret' => 'encrypted'] as $needle=>$cast) $assert(str_contains($billingSettingsModel,"'{$needle}' => '{$cast}'"),'segredo SaaS usa cast criptografado: '.$needle);
$billingSettingsMigration=$read('database/migrations/2026_08_24_000030_create_saas_billing_settings.php');
foreach (['saas_billing_settings','last_connection_test_at','last_monitor_run_at','invoice_lead_days','grace_days'] as $needle) $assert(str_contains($billingSettingsMigration,$needle),'migration 030 configura Financeiro SaaS: '.$needle);
$saasFinanceController=$read('app/Http/Controllers/SaasFinanceController.php');
foreach (['updateSettings','testMercadoPago','runMonitor','recentFailures','webhookUrl'] as $needle) $assert(str_contains($saasFinanceController,$needle),'Financeiro SaaS operacional cobre '.$needle);
$saasFinanceView=$read('resources/views/platform/saas-finance.blade.php');
foreach (['Integração de cobrança','Ciclo de cobrança','Situação da cobrança','Testar Mercado Pago','Processar cobranças agora','Gerenciar planos'] as $needle) $assert(str_contains($saasFinanceView,$needle),'tela Financeiro SaaS contém '.$needle);
foreach (['finance.settings.update','finance.mercadopago.test','finance.monitor.run'] as $route) $assert(str_contains($routes,"name('{$route}')"),'rota operacional SaaS registrada: '.$route);
$assert(str_contains($read('resources/views/platform/index.blade.php'),'id="planos-saas"'),'edição de planos permanece centralizada em Empresas e planos');
$settingsTest=$read('tests/Feature/SaasBillingSettingsTest.php');
foreach (['plaintext_secrets','require_current_password','override_env','validate_mercado_pago_connection'] as $needle) $assert(str_contains($settingsTest,$needle),'regressão de configuração SaaS cobre '.$needle);


$migration11=$read('database/migrations/2026_08_19_000011_create_commercial_release_tables.php');
foreach (['company_profiles','onboarding_completed_at','booking_enabled'] as $needle) $assert(str_contains($migration11,$needle),'migration 011 inclui '.$needle);
$assert(str_contains($migration11,'SaasPlanCatalog::plans()'),'migration 011 reutiliza o catálogo SaaS canônico em vez de duplicar planos');
$planCatalog=$read('app/Support/SaasPlanCatalog.php');
foreach (['starter','profissional','rede'] as $needle) $assert(str_contains($planCatalog,"'{$needle}'"),'catálogo SaaS canônico inclui '.$needle);
foreach (['landing','onboarding.index','onboarding.profile.update','onboarding.complete'] as $route) $assert(str_contains($routes,"name('{$route}')"),'rota comercial '.$route.' registrada');
$commercial=$read('app/Services/CommercialReadinessService.php');
foreach (['ProductionReadinessService','public_plans','onboarding','critical_failed'] as $needle) $assert(str_contains($commercial,$needle),'gate comercial cobre '.$needle);
$onboarding=$read('app/Services/OnboardingService.php');
foreach (['Perfil público','Profissional','Serviço','Horários','Agendamento online'] as $needle) $assert(str_contains($onboarding,$needle),'onboarding cobre '.$needle);
$friendlyApp=$read('resources/views/layouts/app.blade.php');
foreach (['CRM','Automações','Benefícios e fidelidade'] as $needle) $assert(str_contains($friendlyApp,$needle),'menu principal usa nomenclatura aprovada: '.$needle);
$assert(! str_contains($friendlyApp,'Mensagens automáticas'),'menu principal não usa o nome substituído Mensagens automáticas');
$assert(! str_contains($friendlyApp,'>Relacionamento<'),'menu principal não usa o nome substituído Relacionamento');
$assert(! str_contains($friendlyApp,'>Recorrência<'),'menu principal manté Benefícios e fidelidade');
$friendlyPlatform=$read('resources/views/layouts/platform.blade.php');
foreach (['Administração PRUMO','Financeiro de assinaturas','Acompanhamento'] as $needle) $assert(str_contains($friendlyPlatform,$needle),'administração usa linguagem de negócio: '.$needle);
$assert(! str_contains($friendlyPlatform,'Financeiro SaaS'),'administração não expõe Financeiro SaaS');
$friendlyBilling=$read('resources/views/platform/saas-finance.blade.php');
foreach (['Chave de acesso','Chave de confirmação','Endereço de confirmação automática','Situação da cobrança','Processar cobranças agora'] as $needle) $assert(str_contains($friendlyBilling,$needle),'financeiro de assinaturas usa nome amigável: '.$needle);
foreach (['Access Token','Webhook Secret','Saúde da cobrança SaaS','Executar monitor agora'] as $needle) $assert(! str_contains($friendlyBilling,$needle),'financeiro de assinaturas não expõe termo técnico '.$needle);
$assert(str_contains($read('resources/views/landing/index.blade.php'),'CRM'),'landing volta a usar a nomenclatura CRM aprovada');
$assert(! str_contains($read('resources/views/landing/index.blade.php'),'ERP complicado'),'landing continua sem expor ERP complicado');
foreach (['docs/ARCHITECTURE.md','docs/DEPLOY_HOSTINGER.md','docs/GOOGLE_LOGIN.md','docs/OPERATIONS.md','docs/TROUBLESHOOTING_MARIADB_WINDOWS.md','docs/HOMOLOGACAO.md'] as $oldDoc) $assert(! is_file($root.'/'.$oldDoc),'documentação remove nome técnico antigo '.basename($oldDoc));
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
$viewContractTest=$read('tests/Feature/ViewContractsTest.php');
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
foreach (['GOOGLE_LOGIN_ENABLED','GOOGLE_SELF_REGISTRATION','GOOGLE_CLIENT_ID','GOOGLE_CLIENT_SECRET','GOOGLE_REDIRECT_URI','GOOGLE_BOOKING_REDIRECT_URI','GOOGLE_MOBILE_REDIRECT_URI','MOBILE_GOOGLE_DEEP_LINK'] as $needle) $assert(str_contains($read('.env.example'),$needle),'env local documenta '.$needle);
$googleMigration=$read('database/migrations/2026_08_20_000012_add_google_auth_to_users.php');
foreach (['google_id','google_avatar_url','google_linked_at','users_google_id_unique'] as $needle) $assert(str_contains($googleMigration,$needle),'migration Google contém '.$needle);
foreach (['google_id','google_avatar_url','google_linked_at','users_google_id_unique'] as $needle) $assert(str_contains($schema,$needle),'schema atual contém '.$needle);
foreach (['.mobile-drawer-backdrop[hidden]{display:none!important}','pointer-events:none;visibility:hidden','pointer-events:auto;visibility:visible'] as $needle) $assert(str_contains($mobileCss,$needle),'CSS mobile protege clique: '.$needle);
foreach (["backdrop.hidden=true","drawer.setAttribute('inert','')","window.addEventListener('pageshow'" ] as $needle) $assert(str_contains($mobileJs,$needle),'JS mobile protege estado: '.$needle);
foreach (["app()->environment('local')",'registration.unregister()',"key.startsWith('prumo-shell-')"] as $needle) $assert(str_contains($swPartial,$needle),'service worker local protege homologação: '.$needle);
$assert(str_contains($bat,'composer validate --no-check-publish'),'PRUMO.bat valida composer.json x composer.lock');
$assert(str_contains($bat,'composer.lock ausente'),'PRUMO.bat trata instalação nova sem composer.lock');
$assert(! str_contains(strtolower($bat),'vendor\\laravel\\socialite'),'PRUMO.bat não exige Socialite');
$assert(str_contains($bat,'mobile\\node_modules\\expo\\package.json'),'diagnóstico Mobile usa caminho Expo correto');
$assert(! str_contains(strtolower($bat),'npx cap '),'Central Windows não depende mais do Capacitor');
$assert(str_contains($read('mobile/package.json'),'npx --yes eas-cli@latest build'),'build Mobile executa EAS CLI sem instalação global');
$assert(str_contains($read('public/service-worker.js'),"fetch(event.request).then(response=>"),'service worker produção usa rede para assets dinâmicos');
foreach (['settings.users.professional','professional_id','Agenda no aplicativo'] as $needle) {
    $source=$needle==='settings.users.professional'?$read('routes/web.php'):($needle==='professional_id'?$read('app/Http/Controllers/SettingsController.php'):$read('resources/views/settings/index.blade.php'));
    $assert(str_contains($source,$needle),'vínculo profissional no app contém '.$needle);
}
foreach (['@media(max-width:1480px)','grid-template-columns:minmax(0,1.2fr) repeat(2,minmax(250px,1fr))','@container (max-width:360px)','overscroll-behavior-inline:contain'] as $needle) $assert(str_contains($mobileCss,$needle),'Agenda responsiva contém '.$needle);
foreach (['platform-mobile-topbar','data-mobile-menu-open','data-mobile-drawer'] as $needle) $assert(str_contains($read('resources/views/layouts/platform.blade.php'),$needle),'layout da plataforma reaproveita navegação Mobile: '.$needle);
foreach (['platform-company-table','data-label="Empresa"'] as $needle) $assert(str_contains($read('resources/views/platform/index.blade.php'),$needle),'lista SaaS responsiva contém '.$needle);
foreach (['.platform-company-table td:before','.platform-sidebar{display:none}','.platform-mobile-topbar{display:flex;'] as $needle) $assert(str_contains($mobileCss,$needle),'CSS da plataforma Mobile contém '.$needle);
$assert(str_contains($read('mobile/src/api.ts'),'servidor do PRUMO está desatualizado'),'Mobile converte 404 de rota ausente em mensagem de atualização do backend');
$assert(str_contains($read('app/Http/Controllers/Api/MobileCatalogController.php'),"'api_revision'=>2"),'status Mobile informa revisão da API');
$assert(str_contains($read('app/Http/Controllers/Api/MobileCatalogController.php'),"orWhereHas('profile'"),'descoberta Mobile pesquisa cidade e UF no perfil da empresa');
$assert(str_contains($read('mobile/app/companies.tsx'),'Encontre sua barbearia'),'Mobile cliente inicia pela descoberta de barbearias');
$assert(str_contains($read('mobile/src/companies.ts'),'prumo.client.recent-companies'),'Mobile guarda barbearias recentes no SecureStore');
$assert(str_contains($read('mobile/app/barbearia/[slug].tsx'),'Continuar com Google'),'perfil Mobile da barbearia oferece entrada Google');
foreach (['mobile/app/login.tsx','mobile/app/register.tsx','mobile/app/password.tsx'] as $companyUiFile) $assert(! str_contains($read($companyUiFile),'Código da barbearia'),'cliente não digita código técnico em '.$companyUiFile);
$assert(str_contains($read('app/Http/Controllers/Api/MobileAuthController.php'),'Barbearia não encontrada ou indisponível'),'cadastro Mobile trata empresa indisponível de forma amigável');
$assert(! str_contains($read('app/Services/GoogleOAuthService.php'),'54321'),'OAuth Google do PRUMO não aponta para Supabase local');
$mobileGoogleController=$read('app/Http/Controllers/MobileGoogleAuthController.php');
$mobileGoogleCode=$read('app/Services/MobileGoogleCodeService.php');
$mobileGoogleHook=$read('mobile/src/google-auth.ts');
foreach (['mobileRedirectUri','backToApp','prumo://google','$google->enabled()','$google->unavailableMessage()'] as $needle) $assert(str_contains($mobileGoogleController,$needle),'OAuth Google Mobile cobre '.$needle);
foreach (['Str::random(96)',"hash('sha256'",'lockForUpdate','delete()'] as $needle) $assert(str_contains($mobileGoogleCode,$needle),'código Google Mobile protege '.$needle);
foreach (['openAuthSessionAsync','/mobile/google','prumo://google','/status','features?.google_login'] as $needle) $assert(str_contains($mobileGoogleHook,$needle),'app Mobile usa ponte Google segura: '.$needle);
$assert(str_contains($mobileGoogleController,'$google->enabled()') && str_contains($mobileGoogleController,'$google->unavailableMessage()') && ! str_contains($mobileGoogleController,'abort_unless($this->enabled()'), 'Google Mobile não transforma configuração incompleta em página 404');
$assert(str_contains($googleService,'public function enabled()') && str_contains($googleService,'publicStatus()') && str_contains($googleService,'configurationIssues()'), 'GoogleOAuthService centraliza disponibilidade e diagnóstico');
$assert(str_contains($read('app/Http/Controllers/Api/MobileCatalogController.php'), "'google_login'=>") && str_contains($read('app/Http/Controllers/Api/MobileCatalogController.php'), '$google->publicStatus()'), 'status Mobile publica disponibilidade Google autoritativa');
$assert(! str_contains($mobileGoogleHook,'GOOGLE_CLIENT_SECRET'),'APK não referencia segredo Google');
$assert(str_contains($read('scripts/prepare_mobile_distribution.mjs'),"const filename='PRUMO.apk'"),'distribuição Android usa nome estável PRUMO.apk');
$assert(str_contains($read('scripts/prepare_mobile_distribution.mjs'),'expectedVersion') && str_contains($read('scripts/prepare_mobile_distribution.mjs'),'artifactVersion'), 'distribuicao Android trava versao no snapshot do build');
$assert(str_contains($mobileGenerator,'Versoes inconsistentes antes do build') && str_contains($mobileGenerator, '$artifact, $version, [string]$versionCode'), 'gerador Mobile valida consistencia e passa versao atomica ao empacotador');
$publisher=$read('scripts/publish-mobile-hostinger.ps1');
$assert(! preg_match('/\$host\b/i', $publisher), 'publicador Hostinger nao colide com a variavel automatica $Host do PowerShell');
$assert(str_contains($publisher, '$serverHost'), 'publicador Hostinger usa nome seguro para host remoto');
$assert(str_contains($publisher, 'Assert-FtpAuthentication') && str_contains($publisher, 'Hostinger recusou o login FTP (530)'), 'publicador Hostinger diagnostica autenticacao 530 antes do upload');
$assert(str_contains($publisher, 'Assert-FtpRemoteFileMatches') && str_contains($publisher, 'Get-FtpFileSha256') && str_contains($publisher, 'Servidor FTP nao disponibilizou SIZE'), 'publicador Hostinger faz fallback SHA-256 quando FTP SIZE retorna 550');
$assert(str_contains($publisher, "PRUMO_HOSTINGER_SSH_PORT' '65002"), 'publicador Hostinger usa SFTP 65002 por padrao');
foreach (["[ValidateSet('configure', 'test', 'stage', 'activate', 'publish', 'list')]",'PRUMO_HOSTINGER_PROTOCOL','PRUMO_MOBILE_RELEASE_BASE_URL','Read-Host', '-AsSecureString', 'Assert-DistributionPackage'] as $needle) $assert(str_contains($publisher,$needle),'publicador Hostinger PowerShell cobre '.$needle);
foreach (['ftp','ftps','sftp'] as $needle) $assert(str_contains($publisher,"'$needle'"),'publicador Hostinger suporta '.$needle);
$assert(str_contains($publisher,"\$remote -eq '/'"),'publicador Hostinger bloqueia raiz remota');
$assert(str_contains($publisher,'function Stage-Package') && str_contains($publisher,'function Activate-Package'),'publicador Hostinger separa preparo e ativacao da atualizacao');
$assert(str_contains($publisher,"@('PRUMO.apk', 'index.html', '.htaccess')"),'stage Hostinger nao publica latest.json');
$assert(str_contains($publisher,'Assert-RemoteApkMatches'),'ativacao Hostinger confirma APK remoto antes de liberar latest.json');
$assert(str_contains($publisher,'Assert-PublicManifestMatches') && str_contains($publisher,'Canal publico confirmado') && str_contains($publisher,'Tentativa {4}/{5}'), 'ativacao Hostinger confirma versao/build/hash publicos com repeticao contra cache');
$assert(str_contains($publisher,'pacote preparado esta desatualizado') && str_contains($publisher,'Get-FileHash') && str_contains($publisher,'manifest.sha256'), 'publicador bloqueia dist/mobile antigo ou APK divergente do manifesto');
$assert(str_contains($bat,'hostinger-activate') && str_contains($bat,':HOSTINGER_ACTIVATE'),'Central permite ativar pacote pronto sem recompilar');
$assert(str_contains($mobileGenerator,"\$publishAction = if (\$apiAligned) { 'publish' } else { 'stage' }"),'build automatico faz stage quando backend esta atrasado');

$assert(! is_file($root.'/scripts/publish_mobile_hostinger.mjs'),'publicador Hostinger Node antigo foi removido');
$assert(! is_file($root.'/scripts/package.json'),'scripts não possui package.json apenas para basic-ftp');
foreach (['PRUMO_MOBILE_RELEASE_BASE_URL','PRUMO_HOSTINGER_PROTOCOL','PRUMO_HOSTINGER_FTP_HOST','PRUMO_HOSTINGER_FTP_PORT','PRUMO_HOSTINGER_FTP_USER','PRUMO_HOSTINGER_FTP_REMOTE_DIR','PRUMO_HOSTINGER_SSH_HOST','PRUMO_HOSTINGER_SSH_PORT','PRUMO_HOSTINGER_SSH_USER','PRUMO_HOSTINGER_SSH_REMOTE_DIR','PRUMO_HOSTINGER_SSH_KEY'] as $needle) $assert(str_contains($read('.env.example'),$needle),'env principal documenta '.$needle);
$assert(str_contains($read('.env.example'),'PRUMO_HOSTINGER_PROTOCOL=ftp'),'env principal usa FTP/21 como padrao Hostinger');
$assert(str_contains($read('.env.example'),'PRUMO_HOSTINGER_SSH_PORT=65002'),'env principal usa porta SFTP Hostinger 65002');
$assert(str_contains($read('scripts/prepare_mobile_distribution.mjs'),'PRUMO_MOBILE_RELEASE_BASE_URL'),'preparo de distribuição reaproveita URL canônica do .env');
$assert(str_contains($read('scripts/prepare_mobile_distribution.mjs'),'Header always set Cache-Control "no-store, no-cache, must-revalidate, max-age=0"') && str_contains($read('scripts/prepare_mobile_distribution.mjs'),'FileETag None'), 'canal Android publica manifesto sem cache persistente');
$assert(str_contains($read('mobile/src/updates.ts'),'TRUSTED_APK_PREFIX'),'atualizador restringe APK ao domínio oficial');
$assert(str_contains($read('mobile/src/updates.ts'),'Versão instalada:') && str_contains($read('mobile/src/updates.ts'),'Versão disponível:') && ! str_contains($read('mobile/src/updates.ts'),'Canal: ${release.version}'), 'atualizador manual usa linguagem simples sem expor canal/build');
$assert(str_contains($read('mobile/src/updates.ts'),'UPDATE_TIMEOUT_MS=10000'),'atualizador Android possui timeout');
$assert(str_contains($read('mobile/src/api.ts'),'API_TIMEOUT_MS=20000') && str_contains($read('mobile/src/api.ts'),'AbortController'),'API Mobile possui timeout e cancelamento');
$assert(str_contains($read('mobile/src/date.ts'),'getFullYear') && str_contains($read('mobile/src/date.ts'),'getMonth()+1'),'data Mobile deriva do calendário local');
$assert(str_contains($read('mobile/app/(tabs)/schedule.tsx'),'localDateKey') && ! str_contains($read('mobile/app/(tabs)/schedule.tsx'),'toISOString().slice(0,10)'),'agendamento Mobile não converte dia local por UTC');
$assert(str_contains($read('mobile/app/(staff)/agenda.tsx'),'localDateKey') && ! str_contains($read('mobile/app/(staff)/agenda.tsx'),'toISOString().slice(0,10)'),'agenda da equipe não converte dia local por UTC');
$assert(str_contains($read('mobile/src/auth.tsx'),'getStoredPushToken') && str_contains($read('mobile/src/auth.tsx'),"'/auth/logout'") && str_contains($read('mobile/src/auth.tsx'),"'/staff/auth/logout'"),'logout central revoga sessão e push no servidor');
$assert(! str_contains($read('mobile/app/(tabs)/profile.tsx'),"post('/auth/logout'") && ! str_contains($read('mobile/app/(staff)/account.tsx'),"post('/staff/auth/logout'"),'telas Mobile não duplicam chamada de logout');
$assert(str_contains($read('app/Http/Middleware/AuthenticateClientApp.php'),'subscription_blocked') && str_contains($read('app/Http/Middleware/AuthenticateStaffApp.php'),'subscription_blocked'),'sessões Mobile respeitam bloqueio SaaS');
$assert(str_contains($read('app/Http/Controllers/Api/MobileCatalogController.php'),'booking_enabled') && str_contains($read('app/Http/Controllers/Api/MobileAppointmentController.php'),'booking_enabled'),'agendamento Mobile respeita booking_enabled');
$assert(str_contains($read('app/Http/Controllers/Api/MobileAccessController.php'),"whereNotNull('company_id')"),'reset Mobile da equipe exclui administrador global');
$assert(str_contains($read('app/Services/MobilePushService.php'),'DeviceNotRegistered'),'push Mobile desativa dispositivo rejeitado pelo Expo');
$readiness=$read('app/Services/ProductionReadinessService.php');
$assert(! str_contains($readiness,'env(') && str_contains($readiness,'billingSettings->mercadoPagoEnabled()'),'readiness reutiliza a configuração centralizada do Financeiro SaaS');
$assert(str_contains($read('app/Services/ClientAppAuthService.php'),'allowRegistration') && str_contains($mobileGoogleController,'booking_enabled'),'Google Mobile separa login existente de novo cadastro');
$assert(str_contains($read('app/Http/Controllers/PublicBookingController.php'),"session()->forget('booking_google_client_"),'booking público limpa identidade Google temporária');
$googleTest=$read('tests/Feature/GoogleAuthenticationTest.php');
foreach (['Http::fake','google_oauth','state-1','assertAuthenticatedAs'] as $needle) $assert(str_contains($googleTest,$needle),'teste Google OAuth nativo cobre '.$needle);
$composerTest=$read('tests/Feature/GoogleOAuthDependencyTest.php');
foreach (['assertArrayNotHasKey','composer validate --no-check-publish','GoogleOAuthService.php'] as $needle) $assert(str_contains($composerTest,$needle),'teste Composer/OAuth v1.1.3 cobre '.$needle);
if (is_file($root.'/composer.lock')) {
    $lock=json_decode($read('composer.lock'),true);
    $lockedNames=array_column(array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []),'name');
    $assert(! in_array('laravel/socialite',$lockedNames,true),'composer.lock não contém Socialite obsoleto');
}

// Todas as rotas usadas pelas views devem existir.
preg_match_all("/->name\\(['\"]([^'\"]+)['\"]\\)/", $routes, $routeMatches);
$namedRoutes = array_flip($routeMatches[1] ?? []);
foreach (array_keys($namedRoutes) as $name) { if (in_array($name,['dashboard','companies.store','companies.show','billing.index','companies.subscription.update','companies.toggle','plans.store','plans.update','operations.index','saas.dashboard','finance.index','finance.settings.update','finance.mercadopago.test','finance.monitor.run','support.index'],true)) $namedRoutes['platform.'.$name]=true; }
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
$isGitRepo = is_dir($root.'/.git');
if (! $isGitRepo) {
    $assert(! is_file($root.'/.env'), '.env real ausente');
    $assert(! is_dir($root.'/vendor'), 'vendor não empacotado');
    $assert(! is_dir($root.'/mobile/node_modules'), 'node_modules Mobile não empacotado');
    $assert(! is_dir($root.'/mobile/android'), 'Android gerado não empacotado');
} else {
    $assert(is_file($root.'/.env.example'), '.env.example presente');
    $assert(is_file($root.'/.gitignore'), '.gitignore presente');
}
$assert(! is_file($root.'/.env.hostinger-mobile'), 'arquivo FTP paralelo ausente');
$assert(! is_file($root.'/.env.hostinger-mobile.example'), 'example FTP paralelo removido');
$assert(! is_link($root.'/public/storage'), 'symlink public/storage não empacotado');

$sensitiveExts = ['.sql.gz','.bak','.fbk','.sqlite','.sqlite3','.pem','.key','.p12','.jks','.keystore','.apk','.aab'];
$sensitiveFound = array_fill_keys($sensitiveExts, []);
$batFiles = [];

$dirFilter = function ($current, $key, $iterator) {
    if ($iterator->hasChildren()) {
        $name = $current->getFilename();
        if (in_array($name, ['.git', 'vendor', 'node_modules', 'dist', 'storage', 'android', 'logs'], true)) {
            return false;
        }
    }
    return true;
};

$dirIterator = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
$filterIterator = new RecursiveCallbackFilterIterator($dirIterator, $dirFilter);
$it = new RecursiveIteratorIterator($filterIterator);

foreach ($it as $f) {
    if (! $f->isFile()) continue;
    $filename = strtolower($f->getFilename());
    foreach ($sensitiveExts as $ext) {
        if (str_ends_with($filename, $ext)) {
            $sensitiveFound[$ext][] = $f->getPathname();
        }
    }
    if (str_ends_with($filename, '.bat')) {
        $batFiles[] = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    }
}

foreach ($sensitiveExts as $ext) {
    $assert($sensitiveFound[$ext] === [], 'pacote sem arquivo sensível/binário '.$ext);
}

// Organização canônica v1.1.3: um BAT, docs sem histórico versionado e um snapshot de schema.
sort($batFiles);
$assert($batFiles === ['PRUMO.bat'], 'apenas PRUMO.bat existe como launcher Windows');
$updateDocs=glob($root.'/docs/UPDATE_v*.md') ?: [];
$assert($updateDocs === [], 'docs sem arquivos UPDATE_v*.md defasados');
$assert(! is_file($root.'/COMMIT.txt') && ! is_file($root.'/VALIDACAO.md'), 'artefatos de entrega não ficam dentro do projeto');
$schemaFiles=glob($root.'/database/schema/*.sql') ?: [];
$schemaNames=array_map('basename',$schemaFiles); sort($schemaNames);
$assert($schemaNames === ['prumo.sql'], 'apenas snapshot canônico database/schema/prumo.sql');
$docsIndex=$read('docs/README.md');
foreach (['CENTRAL_WINDOWS.md','COMO_FUNCIONA.md','ROTINAS.md','PUBLICACAO.md','ACESSO_GOOGLE.md','APLICATIVO_ANDROID.md'] as $doc) $assert(str_contains($docsIndex,$doc),'índice docs referencia '.$doc);

if ($errors) {
    fwrite(STDERR, "\nFalharam ".count($errors)." de {$checks} verificações.\n");
    exit(1);
}
echo "\nRelease PRUMO {$canonicalVersion} aprovada em {$checks} verificações estáticas.\n";
