@echo off
setlocal EnableExtensions EnableDelayedExpansion
chcp 65001 >nul 2>&1
cd /d "%~dp0"
title PRUMO - Central de Administracao
color 0A

set "ROOT=%CD%"
set "WEB_URL=http://127.0.0.1:8000"
set "MOBILE_PROD_URL=https://noprumo.megaonline.app.br"
set "MOBILE_LOCAL_URL=http://10.0.2.2:8000"
set "COMMAND=%~1"
set "ARGUMENT=%~2"
set "LAST_RESULT=0"

goto :BOOTSTRAP

:BOOTSTRAP
call :CLEAN_OBSOLETE_LAUNCHERS_SILENT
if errorlevel 1 goto :BOOT_FAIL
call :CLEAN_OBSOLETE_PROJECT_FILES_SILENT
if errorlevel 1 goto :BOOT_FAIL
call :LOAD_LOCAL_VERSION
if errorlevel 1 goto :BOOT_FAIL
set "APP_VERSION=!EXPECTED_VERSION!"

if /I "%COMMAND%"=="iniciar" goto :START_ALL
if /I "%COMMAND%"=="start" goto :START_ALL
if /I "%COMMAND%"=="atualizar" goto :PREP_DB
if /I "%COMMAND%"=="update" goto :PREP_DB
if /I "%COMMAND%"=="web" goto :START_WEB
if /I "%COMMAND%"=="parar" goto :STOP_ALL
if /I "%COMMAND%"=="stop" goto :STOP_ALL
if /I "%COMMAND%"=="quality" goto :QUALITY_RUN
if /I "%COMMAND%"=="homologar" goto :COMMERCIAL_RELEASE
if /I "%COMMAND%"=="commercial" goto :COMMERCIAL_RELEASE
if /I "%COMMAND%"=="mobile" goto :MENU_MOBILE
if /I "%COMMAND%"=="android" goto :MENU_MOBILE
if /I "%COMMAND%"=="backup" goto :BACKUP_DB
if /I "%COMMAND%"=="diagnostico" goto :GENERAL_DIAGNOSTIC
if /I "%COMMAND%"=="diagnostic" goto :GENERAL_DIAGNOSTIC
if /I "%COMMAND%"=="git" goto :MENU_GIT
if /I "%COMMAND%"=="google" goto :MENU_GOOGLE
if not "%COMMAND%"=="" goto :USAGE
goto :MENU_MAIN

:BOOT_FAIL
echo.
echo ============================================================
echo [ERRO] A Central Windows nao conseguiu inicializar.
echo Revise a mensagem acima. Esta janela permanecera aberta.
echo ============================================================
echo.
pause
exit /b 1

:CLEAN_OBSOLETE_LAUNCHERS_SILENT
for %%F in (
  "%ROOT%\PRUMO-Mobile.bat"
  "%ROOT%\PRUMO_Android.bat"
  "%ROOT%\PRUMO-Android.bat"
  "%ROOT%\Instalar_PRUMO.bat"
  "%ROOT%\Atualizar_PRUMO.bat"
  "%ROOT%\mobile\GERAR_APK.bat"
  "%ROOT%\mobile\GERAR_APKS.bat"
) do if exist "%%~F" del /q "%%~F" >nul 2>&1
exit /b 0

:CLEAN_OBSOLETE_PROJECT_FILES_SILENT
for %%F in ("%ROOT%\docs\UPDATE_v*.md") do if exist "%%~F" del /q "%%~F" >nul 2>&1
if exist "%ROOT%\docs\INSTALACAO.md" del /q "%ROOT%\docs\INSTALACAO.md" >nul 2>&1
if exist "%ROOT%\COMMIT.txt" del /q "%ROOT%\COMMIT.txt" >nul 2>&1
if exist "%ROOT%\VALIDACAO.md" del /q "%ROOT%\VALIDACAO.md" >nul 2>&1
for %%F in ("%ROOT%\database\schema\prumo_v*.sql") do if exist "%%~F" del /q "%%~F" >nul 2>&1
exit /b 0

:LOAD_LOCAL_VERSION
set "EXPECTED_VERSION=desconhecida"
if exist "%ROOT%\VERSION" for /f "usebackq delims=" %%V in ("%ROOT%\VERSION") do set "EXPECTED_VERSION=%%V"
set "CURRENT_BRANCH=sem-git"
where git >nul 2>&1
if not errorlevel 1 if exist "%ROOT%\.git" for /f "delims=" %%B in ('git branch --show-current 2^>nul') do set "CURRENT_BRANCH=%%B"
exit /b 0

:HEADER
cls
call :LOAD_LOCAL_VERSION
set "APP_VERSION=!EXPECTED_VERSION!"
echo ======================================================================
echo                      PRUMO - CENTRAL WINDOWS
echo ======================================================================
echo Projeto : %ROOT%
echo Versao  : !APP_VERSION!
echo Branch  : !CURRENT_BRANCH!
echo URL     : %WEB_URL%
echo ======================================================================
echo.
exit /b 0

:MENU_MAIN
call :HEADER
echo [1] Ambiente local e Web
echo [2] Banco e automacoes
echo [3] Qualidade e homologacao
echo [4] Mobile e Android
echo [5] Producao e SaaS
echo [6] Backup e restauracao
echo [7] Google e integracoes
echo [8] Git e atalhos
echo [9] Diagnostico geral
echo [0] Sair
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :MENU_LOCAL
if "%OPTION%"=="2" goto :MENU_DATABASE
if "%OPTION%"=="3" goto :MENU_QUALITY
if "%OPTION%"=="4" goto :MENU_MOBILE
if "%OPTION%"=="5" goto :MENU_PRODUCTION
if "%OPTION%"=="6" goto :MENU_BACKUP
if "%OPTION%"=="7" goto :MENU_GOOGLE
if "%OPTION%"=="8" goto :MENU_GIT
if "%OPTION%"=="9" goto :GENERAL_DIAGNOSTIC
if "%OPTION%"=="0" exit /b 0
goto :MENU_MAIN

:MENU_LOCAL
call :HEADER
echo AMBIENTE LOCAL E WEB
echo.
echo [1] SUBIR TUDO - Web + Queue + Scheduler + Mobile
echo [2] Iniciar somente Web
echo [3] Preparar ambiente Web
echo [4] Preparar / atualizar Web + banco
echo [5] Parar processos locais do PRUMO
echo [6] Limpar caches Laravel
echo [7] Abrir PRUMO local
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :START_ALL
if "%OPTION%"=="2" goto :START_WEB
if "%OPTION%"=="3" goto :PREP_WEB
if "%OPTION%"=="4" goto :PREP_DB
if "%OPTION%"=="5" goto :STOP_ALL
if "%OPTION%"=="6" goto :CLEAR_CACHES
if "%OPTION%"=="7" goto :OPEN_SITE
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_LOCAL

:MENU_DATABASE
call :HEADER
echo BANCO E AUTOMACOES
echo.
echo [1] Preparar / atualizar banco e migrations
echo [2] Validar conexao Laravel/PDO
echo [3] Reparar autenticacao MariaDB local
echo [4] Status das migrations
echo [5] Executar automacoes agora
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :PREP_DB
if "%OPTION%"=="2" goto :DB_PREFLIGHT_ACTION
if "%OPTION%"=="3" goto :REPAIR_DB_AUTH_ACTION
if "%OPTION%"=="4" goto :MIGRATION_STATUS
if "%OPTION%"=="5" goto :RUN_AUTOMATIONS
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_DATABASE

:MENU_QUALITY
call :HEADER
echo QUALIDADE E HOMOLOGACAO
echo.
echo [1] Quality estrutural
echo [2] Testes Laravel
echo [3] Compilar / validar views Blade
echo [4] Homologacao de producao
echo [5] Homologacao comercial completa
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :QUALITY_RUN
if "%OPTION%"=="2" goto :TEST_RUN
if "%OPTION%"=="3" goto :VIEW_CACHE_CHECK
if "%OPTION%"=="4" goto :PRODUCTION_CHECK
if "%OPTION%"=="5" goto :COMMERCIAL_RELEASE
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_QUALITY

:MENU_MOBILE
call :HEADER
echo MOBILE E ANDROID
echo.
echo [1] Preparar / sincronizar Android
echo [2] Executar no emulador / dispositivo
echo [3] Abrir Android Studio
echo [4] Gerar APK debug
echo [5] Gerar AAB release
echo [6] Restaurar URL Mobile para producao
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :PREP_MOBILE
if "%OPTION%"=="2" goto :RUN_MOBILE_LOCAL
if "%OPTION%"=="3" goto :OPEN_ANDROID
if "%OPTION%"=="4" goto :BUILD_APK
if "%OPTION%"=="5" goto :BUILD_AAB
if "%OPTION%"=="6" goto :MOBILE_PROD
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_MOBILE

:MENU_PRODUCTION
call :HEADER
echo PRODUCAO E SAAS
echo.
echo [1] Abrir administracao SaaS local
echo [2] Criar / atualizar admin da plataforma
echo [3] Abrir PRUMO em producao
echo [4] Abrir guia de deploy Hostinger
echo [5] Homologacao de producao
echo [6] Homologacao comercial completa
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :OPEN_PLATFORM
if "%OPTION%"=="2" goto :PLATFORM_ADMIN
if "%OPTION%"=="3" goto :OPEN_PRODUCTION
if "%OPTION%"=="4" goto :OPEN_HOSTINGER_DOC
if "%OPTION%"=="5" goto :PRODUCTION_CHECK
if "%OPTION%"=="6" goto :COMMERCIAL_RELEASE
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_PRODUCTION

:MENU_BACKUP
call :HEADER
echo BACKUP E RESTAURACAO
echo.
echo [1] Criar backup privado do banco
echo [2] Restaurar backup local
echo [3] Abrir pasta de backups
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :BACKUP_DB
if "%OPTION%"=="2" goto :RESTORE_DB
if "%OPTION%"=="3" goto :OPEN_BACKUPS
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_BACKUP

:MENU_GOOGLE
call :HEADER
echo GOOGLE E INTEGRACOES
echo.
echo [1] Verificar configuracao Google OAuth
echo [2] Abrir documentacao Google
echo [3] Abrir Google Cloud Credentials
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :GOOGLE_STATUS
if "%OPTION%"=="2" goto :OPEN_GOOGLE_DOC
if "%OPTION%"=="3" goto :OPEN_GOOGLE_CLOUD
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_GOOGLE

:MENU_GIT
call :HEADER
echo GIT E ATALHOS
echo.
echo [1] Status Git
echo [2] Historico recente
echo [3] Pull seguro --ff-only
echo [4] Abrir repositorio remoto
echo [5] Abrir pasta do projeto
echo [6] Abrir documentacao
echo [7] Abrir CHANGELOG
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" goto :GIT_STATUS
if "%OPTION%"=="2" goto :GIT_LOG
if "%OPTION%"=="3" goto :GIT_PULL
if "%OPTION%"=="4" goto :GIT_OPEN_REMOTE
if "%OPTION%"=="5" goto :OPEN_PROJECT
if "%OPTION%"=="6" goto :OPEN_DOCS
if "%OPTION%"=="7" goto :OPEN_CHANGELOG
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_GIT

:USAGE
call :HEADER
echo Uso: PRUMO.bat [comando]
echo.
echo iniciar ^| start      Subir Web + banco + Mobile
echo atualizar ^| update  Preparar Web e aplicar migrations
echo web                  Iniciar somente Web
echo parar ^| stop        Encerrar processos locais
echo quality              Executar gate estrutural
echo homologar            Executar homologacao comercial
echo mobile               Abrir menu Mobile
echo backup               Criar backup
echo diagnostico          Diagnostico geral
echo git                  Abrir menu Git
echo google               Abrir menu Google
echo.
exit /b 1

:CHECK_PHP
where php >nul 2>&1
if errorlevel 1 (
  echo [ERRO] PHP nao encontrado no PATH.
  exit /b 1
)
php -r "exit(version_compare(PHP_VERSION,'8.3.0','>=')?0:1);"
if errorlevel 1 (
  echo [ERRO] O PRUMO exige PHP 8.3 ou superior.
  php -v
  exit /b 1
)
exit /b 0

:CHECK_COMPOSER
where composer >nul 2>&1
if errorlevel 1 (
  echo [ERRO] Composer nao encontrado no PATH.
  exit /b 1
)
exit /b 0

:CHECK_COMPOSER_LOCK
if not exist "composer.lock" (
  echo [INFO] composer.lock ausente; o Composer resolvera as dependencias e criara o lock nesta instalacao.
  exit /b 0
)
if not exist "storage\logs" mkdir "storage\logs" >nul 2>&1
call composer validate --no-check-publish > "storage\logs\composer-validate.log" 2>&1
if errorlevel 1 (
  echo [ERRO] composer.json e composer.lock estao divergentes.
  type "storage\logs\composer-validate.log"
  echo.
  echo [INFO] A Central nao executara composer update automaticamente.
  echo [INFO] Use uma release corrigida ou sincronize o lock de forma controlada antes de continuar.
  exit /b 1
)
del /q "storage\logs\composer-validate.log" >nul 2>&1
echo [OK] composer.json e composer.lock sincronizados.
exit /b 0

:CHECK_NODE
where node >nul 2>&1
if errorlevel 1 (
  echo [ERRO] Node.js nao encontrado no PATH.
  exit /b 1
)
where npm >nul 2>&1
if errorlevel 1 (
  echo [ERRO] npm nao encontrado no PATH.
  exit /b 1
)
node -e "process.exit(Number(process.versions.node.split('.')[0])>=22?0:1)"
if errorlevel 1 (
  echo [ERRO] O PRUMO Mobile exige Node.js 22 ou superior.
  node -v
  exit /b 1
)
exit /b 0

:PREP_WEB_CORE
call :CHECK_PHP || exit /b 1
call :CHECK_COMPOSER || exit /b 1
call :CHECK_COMPOSER_LOCK || exit /b 1
if not exist "vendor\autoload.php" (
  echo [INFO] Instalando/atualizando dependencias PHP...
  call composer install --no-interaction --prefer-dist
  if errorlevel 1 exit /b 1
) else (
  echo [OK] Dependencias PHP ja instaladas.
)
if not exist ".env" (
  echo [INFO] Criando .env local a partir do exemplo...
  copy /Y ".env.example" ".env" >nul
)
php artisan key:generate --show >nul 2>&1
findstr /B /C:"APP_KEY=base64:" .env >nul 2>&1
if errorlevel 1 (
  echo [INFO] Gerando APP_KEY...
  php artisan key:generate --force
  if errorlevel 1 exit /b 1
)
php artisan optimize:clear >nul 2>&1
echo [OK] Ambiente Web preparado.
exit /b 0

:PREP_WEB
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Preparacao Web concluida.
pause
goto :MENU_MAIN

:REPAIR_DB_AUTH_CORE
echo.
echo [INFO] Corrigindo credencial local MariaDB para o usuario dedicado prumo_app...
echo [INFO] O root nao sera alterado. Se necessario, a credencial administrativa sera solicitada de forma oculta.
powershell -NoProfile -ExecutionPolicy Bypass -File "scripts\repair_local_mariadb_auth.ps1"
if errorlevel 1 (
  echo.
  echo [ERRO] Nao foi possivel preparar o usuario dedicado do PRUMO.
  echo [INFO] Consulte docs\TROUBLESHOOTING_MARIADB_WINDOWS.md.
  exit /b 1
)
php artisan optimize:clear >nul 2>&1
echo [INFO] Revalidando PDO com a credencial gravada no .env...
php scripts\check_database_connection.php
if errorlevel 1 (
  echo.
  echo [ERRO] O reparo terminou, mas o PHP ainda nao consegue autenticar no MariaDB.
  echo [INFO] O servidor Web NAO sera iniciado com uma conexao invalida.
  echo [INFO] Consulte docs\TROUBLESHOOTING_MARIADB_WINDOWS.md.
  exit /b 1
)
echo [OK] Credencial local MariaDB validada pelo PDO.
exit /b 0

:DB_PREFLIGHT_ONLY
echo [INFO] Validando conexao PDO usada pelo Laravel...
php scripts\check_database_connection.php
set "PDO_CHECK_RC=!errorlevel!"
if "!PDO_CHECK_RC!"=="0" exit /b 0
if "!PDO_CHECK_RC!"=="54" (
  call :REPAIR_DB_AUTH_CORE
  exit /b !errorlevel!
)
if "!PDO_CHECK_RC!"=="55" (
  call :REPAIR_DB_AUTH_CORE
  exit /b !errorlevel!
)
if "!PDO_CHECK_RC!"=="56" (
  call :REPAIR_DB_AUTH_CORE
  exit /b !errorlevel!
)
if "!PDO_CHECK_RC!"=="57" (
  call :REPAIR_DB_AUTH_CORE
  exit /b !errorlevel!
)
echo.
echo [ERRO] O banco nao passou no preflight PDO.
echo [INFO] Corrija o MariaDB antes de iniciar Web, Queue ou Scheduler.
exit /b 1

:STOP_LOCAL_PROCESSES
where powershell >nul 2>&1
if errorlevel 1 exit /b 0
set "STOP_MODE=%~1"
if not defined STOP_MODE set "STOP_MODE=all"
powershell -NoProfile -ExecutionPolicy Bypass -File "scripts\stop_local_processes.ps1" -Mode "%STOP_MODE%"
exit /b 0

:PREP_DB_CORE
call :PREP_WEB_CORE || exit /b 1
echo [INFO] Verificando banco local MariaDB...
php scripts\create_local_database.php
set "DB_CHECK_RC=!errorlevel!"
if not "!DB_CHECK_RC!"=="0" (
  if not "!DB_CHECK_RC!"=="54" echo [INFO] A verificacao inicial falhou; o preflight PDO vai decidir se o reparo e aplicavel.
)
call :DB_PREFLIGHT_ONLY || exit /b 1
echo [INFO] Executando migrations...
php artisan migrate
if errorlevel 1 (
  echo.
  echo [ERRO] Nao foi possivel atualizar o banco.
  echo Confira DB_HOST, DB_DATABASE, DB_USERNAME e DB_PASSWORD no .env.
  exit /b 1
)
echo [INFO] Compilando views Blade...
php artisan view:cache
if errorlevel 1 (
  echo.
  echo [ERRO] Uma ou mais telas Blade nao puderam ser compiladas.
  echo [INFO] A Web nao sera iniciada ate a view ser corrigida.
  exit /b 1
)
findstr /B /C:"APP_ENV=local" .env >nul 2>&1
if not errorlevel 1 (
  echo [INFO] Ambiente local detectado. Aplicando seed demo...
  php artisan db:seed
  if errorlevel 1 exit /b 1
) else (
  echo [INFO] Seed demo ignorado fora de APP_ENV=local.
)
call :DB_PREFLIGHT_ONLY || exit /b 1
echo [OK] Banco atualizado e validado pelo PDO.
exit /b 0

:PREP_DB
call :HEADER
call :PREP_DB_CORE
if errorlevel 1 goto :FAIL_PAUSE
pause
goto :MENU_MAIN

:START_WEB
call :HEADER
call :PREP_DB_CORE
if errorlevel 1 goto :FAIL_PAUSE
call :STOP_LOCAL_PROCESSES web
echo [INFO] Abrindo PRUMO em %WEB_URL%...
start "PRUMO Web v%APP_VERSION%" cmd /k "cd /d ""%~dp0"" && php artisan serve --host=127.0.0.1 --port=8000"
timeout /t 2 /nobreak >nul
php scripts\check_database_connection.php >nul 2>&1
if errorlevel 1 (
  echo [ERRO] O PDO deixou de responder depois da inicializacao. O navegador nao sera aberto.
  goto :FAIL_PAUSE
)
start "" "%WEB_URL%"
goto :MENU_MAIN

:PREP_MOBILE_CORE
call :CHECK_NODE || exit /b 1
if not exist "mobile\package.json" (
  echo [ERRO] Pasta mobile incompleta.
  exit /b 1
)
pushd mobile
if not exist "node_modules\@capacitor\core\package.json" (
  echo [INFO] Instalando dependencias Mobile...
  call npm install
  if errorlevel 1 (popd & exit /b 1)
) else (
  echo [OK] Dependencias Mobile ja instaladas.
)
if not exist "android\gradlew.bat" (
  echo [INFO] Criando projeto Android Capacitor...
  call npx cap add android
  if errorlevel 1 (popd & exit /b 1)
)
echo [INFO] Aplicando identidade visual Android...
call npx @capacitor/assets generate --android --iconBackgroundColor "#111315" --iconBackgroundColorDark "#111315" --splashBackgroundColor "#111315" --splashBackgroundColorDark "#111315" >nul 2>&1
if errorlevel 1 echo [AVISO] Assets Android serao mantidos como gerados pelo Capacitor.
echo [INFO] Aplicando versao Android...
powershell -NoProfile -ExecutionPolicy Bypass -File "scripts\apply-android-version.ps1"
if errorlevel 1 (popd & exit /b 1)
echo [INFO] Sincronizando Android...
call npx cap sync android
if errorlevel 1 (popd & exit /b 1)
popd
echo [OK] Mobile Android preparado.
exit /b 0

:PREP_MOBILE
call :HEADER
call :PREP_MOBILE_CORE
if errorlevel 1 goto :FAIL_PAUSE
pause
goto :MENU_MAIN

:SET_MOBILE_LOCAL
where powershell >nul 2>&1
if errorlevel 1 (
  echo [ERRO] PowerShell nao encontrado.
  exit /b 1
)
powershell -NoProfile -ExecutionPolicy Bypass -File "mobile\scripts\set-mobile-url.ps1" -Url "%MOBILE_LOCAL_URL%" -Cleartext
exit /b %errorlevel%

:MOBILE_PROD_CORE
where powershell >nul 2>&1
if errorlevel 1 exit /b 1
powershell -NoProfile -ExecutionPolicy Bypass -File "mobile\scripts\restore-production-url.ps1"
if errorlevel 1 exit /b 1
if exist "mobile\node_modules\@capacitor\core\package.json" (
  pushd mobile
  call npx cap sync android
  set "SYNC_RC=!errorlevel!"
  popd
  if not "!SYNC_RC!"=="0" exit /b !SYNC_RC!
)
echo [OK] Mobile configurado para producao: %MOBILE_PROD_URL%
exit /b 0

:MOBILE_PROD
call :HEADER
call :MOBILE_PROD_CORE
if errorlevel 1 goto :FAIL_PAUSE
pause
goto :MENU_MAIN

:RUN_MOBILE_LOCAL
call :HEADER
call :PREP_WEB_CORE || goto :FAIL_PAUSE
call :PREP_MOBILE_CORE || goto :FAIL_PAUSE
call :SET_MOBILE_LOCAL || goto :FAIL_PAUSE
start "PRUMO Web v%APP_VERSION%" cmd /k "cd /d ""%~dp0"" && php artisan serve --host=0.0.0.0 --port=8000"
timeout /t 2 /nobreak >nul
pushd mobile
call npx cap sync android
if errorlevel 1 (popd & goto :FAIL_PAUSE)
echo [INFO] Iniciando app Android. Tenha um emulador/dispositivo ativo.
call npx cap run android
set "RUN_RC=!errorlevel!"
popd
if not "!RUN_RC!"=="0" goto :FAIL_PAUSE
goto :MENU_MAIN

:OPEN_ANDROID
call :HEADER
call :PREP_MOBILE_CORE || goto :FAIL_PAUSE
pushd mobile
call npx cap open android
set "OPEN_RC=!errorlevel!"
popd
if not "!OPEN_RC!"=="0" goto :FAIL_PAUSE
goto :MENU_MAIN

:BUILD_APK
call :HEADER
call :MOBILE_PROD_CORE || goto :FAIL_PAUSE
call :PREP_MOBILE_CORE || goto :FAIL_PAUSE
pushd mobile
call npm run build:debug
set "BUILD_RC=!errorlevel!"
popd
if not "!BUILD_RC!"=="0" goto :FAIL_PAUSE
echo.
echo [OK] APK esperado em mobile\android\app\build\outputs\apk\debug\app-debug.apk
pause
goto :MENU_MAIN

:BUILD_AAB
call :HEADER
call :MOBILE_PROD_CORE || goto :FAIL_PAUSE
call :PREP_MOBILE_CORE || goto :FAIL_PAUSE
pushd mobile
call npm run build:release
set "BUILD_RC=!errorlevel!"
popd
if not "!BUILD_RC!"=="0" goto :FAIL_PAUSE
echo.
echo [OK] AAB esperado em mobile\android\app\build\outputs\bundle\release\app-release.aab
echo [ATENCAO] Configure a assinatura de release antes de publicar na Play Store.
pause
goto :MENU_MAIN

:START_ALL
call :HEADER
echo [INFO] Preparando Web, banco e Mobile...
call :PREP_DB_CORE || goto :FAIL_PAUSE
call :PREP_MOBILE_CORE || goto :FAIL_PAUSE
call :SET_MOBILE_LOCAL || goto :FAIL_PAUSE
pushd mobile
call npx cap sync android
set "SYNC_RC=!errorlevel!"
popd
if not "!SYNC_RC!"=="0" goto :FAIL_PAUSE

call :STOP_LOCAL_PROCESSES
echo [INFO] Iniciando servidor Web...
start "PRUMO Web v%APP_VERSION%" cmd /k "cd /d ""%~dp0"" && php artisan serve --host=0.0.0.0 --port=8000"
echo [INFO] Iniciando worker de filas...
start "PRUMO Queue v%APP_VERSION%" cmd /k "cd /d ""%~dp0"" && php artisan queue:work --sleep=3 --tries=3 --timeout=90"
echo [INFO] Iniciando scheduler...
start "PRUMO Scheduler v%APP_VERSION%" cmd /k "cd /d ""%~dp0"" && php artisan schedule:work"
timeout /t 3 /nobreak >nul
start "" "%WEB_URL%"
echo.
echo [OK] PRUMO Web + Queue + Scheduler estao subindo.
echo [OK] Android sincronizado para o emulador em %MOBILE_LOCAL_URL%.
echo [INFO] Use a opcao [5] para instalar/executar no emulador.
echo.
pause
goto :MENU_MAIN

:RUN_AUTOMATIONS
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo [INFO] Executando confirmacoes, lembretes, CRM e fila de mensagens...
php artisan prumo:automations
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Rotina de automacoes concluida.
pause
goto :MENU_MAIN

:OPEN_PLATFORM
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo [INFO] Abrindo administracao da plataforma...
start "" "%WEB_URL%/plataforma"
goto :MENU_MAIN

:PLATFORM_ADMIN
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
set "PLATFORM_EMAIL="
set "PLATFORM_NAME="
set /p "PLATFORM_EMAIL=E-mail do administrador da plataforma: "
if not defined PLATFORM_EMAIL goto :FAIL_PAUSE
set /p "PLATFORM_NAME=Nome [Administrador PRUMO]: "
if not defined PLATFORM_NAME set "PLATFORM_NAME=Administrador PRUMO"
echo.
echo [INFO] A senha sera solicitada de forma oculta pelo Laravel.
php artisan prumo:platform-admin "%PLATFORM_EMAIL%" --name="%PLATFORM_NAME%"
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Administrador da plataforma pronto.
pause
goto :MENU_MAIN

:PRODUCTION_CHECK
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo [1/3] Validacao estrutural da release...
php scripts\validate_release.php
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [2/3] Testes automatizados...
php artisan test
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [3/3] Prontidao do ambiente...
findstr /B /C:"APP_ENV=production" .env >nul 2>&1
if not errorlevel 1 (
  php artisan prumo:production-check --strict
) else (
  php artisan prumo:production-check
  echo [AVISO] APP_ENV nao esta em production. O gate estrito deve ser repetido no servidor.
)
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Gate de homologacao concluido.
pause
goto :MENU_MAIN

:BACKUP_DB
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo [INFO] Criando backup privado com manifesto SHA-256...
php artisan prumo:backup --keep=14
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Backup concluido em storage\app\private\backups.
pause
goto :MENU_MAIN

:RESTORE_DB
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
findstr /B /C:"APP_ENV=production" .env >nul 2>&1
if not errorlevel 1 (
  echo [BLOQUEADO] Restore pelo BAT nao e permitido em APP_ENV=production.
  echo Use o comando Artisan manual com --confirm=RESTORE --force-production somente apos backup.
  pause
  goto :MENU_MAIN
)
set "RESTORE_FILE="
set /p "RESTORE_FILE=Arquivo .sql dentro de storage\app\private\backups: "
if not defined RESTORE_FILE goto :FAIL_PAUSE
php artisan prumo:restore-backup "%RESTORE_FILE%" --confirm=RESTORE
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Restore concluido. Revise migrations e execute a homologacao.
pause
goto :MENU_MAIN


:COMMERCIAL_RELEASE
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo [1/5] Validacao estrutural da release comercial...
php scripts\validate_release.php
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [2/5] Testes automatizados Laravel...
php artisan test
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [3/5] Prontidao de producao...
findstr /B /C:"APP_ENV=production" .env >nul 2>&1
if not errorlevel 1 (
  php artisan prumo:production-check --strict
) else (
  php artisan prumo:production-check
)
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [4/5] Gate comercial PRUMO 1.0...
findstr /B /C:"APP_ENV=production" .env >nul 2>&1
if not errorlevel 1 (
  php artisan prumo:commercial-check --strict
) else (
  php artisan prumo:commercial-check
)
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [5/5] Preparacao e sincronizacao Mobile Android...
call :PREP_MOBILE_CORE
if errorlevel 1 goto :FAIL_PAUSE
call :MOBILE_PROD_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo ============================================================
echo [OK] PRUMO v%APP_VERSION% aprovado no gate comercial deste ambiente.
echo [INFO] Antes da publicacao definitiva, gere e assine o AAB release.
echo ============================================================
echo.
if /I "%~1"=="commercial" exit /b 0
if /I "%~1"=="homologar" exit /b 0
pause
goto :MENU_MAIN



:STOP_ALL
call :HEADER
call :STOP_LOCAL_PROCESSES all
echo [OK] Processos locais do PRUMO encerrados.
pause
goto :MENU_MAIN

:CLEAR_CACHES
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
php artisan optimize:clear
if errorlevel 1 goto :FAIL_PAUSE
php artisan view:clear >nul 2>&1
echo [OK] Caches Laravel limpos.
pause
goto :MENU_MAIN

:OPEN_SITE
start "" "%WEB_URL%"
goto :MENU_MAIN

:OPEN_PRODUCTION
start "" "%MOBILE_PROD_URL%"
goto :MENU_MAIN

:OPEN_PROJECT
start "" "%ROOT%"
goto :MENU_MAIN

:OPEN_DOCS
start "" "%ROOT%\docs"
goto :MENU_MAIN

:OPEN_CHANGELOG
start "" "%ROOT%\CHANGELOG.md"
goto :MENU_MAIN

:OPEN_HOSTINGER_DOC
start "" "%ROOT%\docs\DEPLOY_HOSTINGER.md"
goto :MENU_MAIN

:OPEN_GOOGLE_DOC
start "" "%ROOT%\docs\GOOGLE_LOGIN.md"
goto :MENU_MAIN

:OPEN_GOOGLE_CLOUD
start "" "https://console.cloud.google.com/apis/credentials"
goto :MENU_MAIN

:OPEN_BACKUPS
if not exist "storage\app\private\backups" mkdir "storage\app\private\backups" >nul 2>&1
start "" "%ROOT%\storage\app\private\backups"
goto :MENU_MAIN

:DB_PREFLIGHT_ACTION
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
call :DB_PREFLIGHT_ONLY
if errorlevel 1 goto :FAIL_PAUSE
echo [OK] Preflight Laravel/PDO aprovado.
pause
goto :MENU_MAIN

:REPAIR_DB_AUTH_ACTION
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
call :REPAIR_DB_AUTH_CORE
if errorlevel 1 goto :FAIL_PAUSE
pause
goto :MENU_MAIN

:MIGRATION_STATUS
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
php artisan migrate:status
if errorlevel 1 goto :FAIL_PAUSE
pause
goto :MENU_MAIN

:QUALITY_RUN
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
php scripts\validate_release.php
if errorlevel 1 goto :FAIL_PAUSE
echo [OK] Quality estrutural aprovado.
pause
goto :MENU_MAIN

:TEST_RUN
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
php artisan test
if errorlevel 1 goto :FAIL_PAUSE
echo [OK] Testes Laravel aprovados.
pause
goto :MENU_MAIN

:VIEW_CACHE_CHECK
call :HEADER
call :PREP_WEB_CORE
if errorlevel 1 goto :FAIL_PAUSE
php artisan view:clear >nul 2>&1
php artisan view:cache
if errorlevel 1 goto :FAIL_PAUSE
echo [OK] Views Blade compiladas.
pause
goto :MENU_MAIN

:GOOGLE_STATUS
call :HEADER
echo GOOGLE OAUTH
set "GOOGLE_ID_VALUE="
set "GOOGLE_SECRET_VALUE="
echo [OK] OAuth Google nativo do PRUMO; nenhuma dependencia Composer adicional e necessaria.
if not exist ".env" (
  echo [PENDENTE] .env local nao existe.
) else (
  findstr /B /C:"GOOGLE_LOGIN_ENABLED=true" .env >nul 2>&1 && (echo [OK] GOOGLE_LOGIN_ENABLED=true) || (echo [INFO] GOOGLE_LOGIN_ENABLED nao esta true.)
  for /f "tokens=1,* delims==" %%A in ('findstr /B /C:"GOOGLE_CLIENT_ID=" .env 2^>nul') do set "GOOGLE_ID_VALUE=%%B"
  for /f "tokens=1,* delims==" %%A in ('findstr /B /C:"GOOGLE_CLIENT_SECRET=" .env 2^>nul') do set "GOOGLE_SECRET_VALUE=%%B"
  if defined GOOGLE_ID_VALUE (echo [OK] GOOGLE_CLIENT_ID preenchido.) else (echo [PENDENTE] GOOGLE_CLIENT_ID vazio.)
  if defined GOOGLE_SECRET_VALUE (echo [OK] GOOGLE_CLIENT_SECRET preenchido.) else (echo [PENDENTE] GOOGLE_CLIENT_SECRET vazio.)
)
echo.
echo Redirect local: http://127.0.0.1:8000/auth/google/callback
echo Redirect prod : https://noprumo.megaonline.app.br/auth/google/callback
pause
goto :MENU_GOOGLE

:GIT_STATUS
call :HEADER
where git >nul 2>&1 || (echo [ERRO] Git nao encontrado. & pause & goto :MENU_GIT)
git status --short --branch
pause
goto :MENU_GIT

:GIT_LOG
call :HEADER
where git >nul 2>&1 || (echo [ERRO] Git nao encontrado. & pause & goto :MENU_GIT)
git log -10 --oneline --decorate
pause
goto :MENU_GIT

:GIT_PULL
call :HEADER
where git >nul 2>&1 || (echo [ERRO] Git nao encontrado. & pause & goto :MENU_GIT)
git pull --ff-only
if errorlevel 1 goto :FAIL_PAUSE
pause
goto :MENU_GIT

:GIT_OPEN_REMOTE
set "REMOTE_URL="
where git >nul 2>&1 || goto :MENU_GIT
for /f "delims=" %%R in ('git remote get-url origin 2^>nul') do set "REMOTE_URL=%%R"
if not defined REMOTE_URL (
  echo [INFO] Repositorio remoto nao configurado.
  pause
  goto :MENU_GIT
)
echo %REMOTE_URL% | findstr /B /I "http:// https://" >nul 2>&1
if errorlevel 1 (
  echo [INFO] Remote atual: %REMOTE_URL%
  echo [INFO] O remote nao e uma URL HTTP; abra manualmente no navegador.
  pause
  goto :MENU_GIT
)
start "" "%REMOTE_URL%"
goto :MENU_GIT

:GENERAL_DIAGNOSTIC
call :HEADER
echo AMBIENTE
echo.
where php >nul 2>&1 && php -v | findstr /R /C:"PHP [0-9]" || echo [PENDENTE] PHP nao encontrado.
where composer >nul 2>&1 && composer --version || echo [PENDENTE] Composer nao encontrado.
where node >nul 2>&1 && node -v || echo [PENDENTE] Node.js nao encontrado.
where npm >nul 2>&1 && npm -v || echo [PENDENTE] npm nao encontrado.
where java >nul 2>&1 && java -version || echo [INFO] Java nao encontrado no PATH.
echo.
if exist "vendor\autoload.php" (echo [OK] vendor PHP instalado.) else (echo [PENDENTE] vendor PHP nao instalado.)
echo [OK] OAuth Google nativo; sem dependencia Socialite.
if exist "mobile\node_modules\@capacitor\core\package.json" (echo [OK] dependencias Mobile instaladas.) else (echo [PENDENTE] dependencias Mobile nao instaladas.)
if exist "mobile\android\gradlew.bat" (echo [OK] projeto Android gerado.) else (echo [INFO] projeto Android ainda nao gerado.)
echo.
if exist ".env" (
  echo [BANCO]
  php scripts\check_database_connection.php
) else (
  echo [PENDENTE] .env nao existe; banco nao testado.
)
echo.
echo [RELEASE]
php scripts\validate_release.php
set "QUALITY_RC=!errorlevel!"
if "!QUALITY_RC!"=="0" (echo [OK] Gate estrutural aprovado.) else (echo [AVISO] Gate estrutural encontrou pendencias.)
pause
goto :MENU_MAIN

:FAIL_PAUSE
echo.
echo ============================================================
echo [ERRO] A operacao nao foi concluida.
echo Revise a mensagem acima; esta janela permanecera aberta.
echo ============================================================
echo.
pause
goto :MENU_MAIN
