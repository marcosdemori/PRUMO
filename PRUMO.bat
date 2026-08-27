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
set "ARGUMENT2=%~3"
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
if /I "%COMMAND%"=="mobile" goto :MOBILE_DIRECT
if /I "%COMMAND%"=="android" goto :MOBILE_DIRECT
if /I "%COMMAND%"=="apk-local" goto :BUILD_APK_LOCAL
if /I "%COMMAND%"=="local-apk" goto :BUILD_APK_LOCAL
if /I "%COMMAND%"=="publicar-apk" goto :PUBLISH_HOSTINGER
if /I "%COMMAND%"=="publish-apk" goto :PUBLISH_HOSTINGER
if /I "%COMMAND%"=="ativar-apk" goto :HOSTINGER_ACTIVATE
if /I "%COMMAND%"=="activate-apk" goto :HOSTINGER_ACTIVATE
if /I "%COMMAND%"=="apk-auto" (set "MOBILE_BUILD_TYPE=publish" & goto :MOBILE_RUN_PROD)
if /I "%COMMAND%"=="apk-release" (set "MOBILE_BUILD_TYPE=release" & goto :MOBILE_RUN_PROD)
if /I "%COMMAND%"=="api-prod" goto :PRODUCTION_API_DIAGNOSTIC
if /I "%COMMAND%"=="api-production" goto :PRODUCTION_API_DIAGNOSTIC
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
for %%F in ("%ROOT%\RELATORIO_*.md") do if exist "%%~F" del /q "%%~F" >nul 2>&1
for %%F in ("%ROOT%\AUDITORIA_V*.md") do if exist "%%~F" del /q "%%~F" >nul 2>&1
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
echo [2] Banco e rotinas automaticas
echo [3] Conferencias e testes
echo [4] Aplicativo Android
echo [5] Producao e assinaturas
echo [6] Copias de seguranca
echo [7] Google e conexoes
echo [8] Projeto e atalhos
echo [9] Conferencia geral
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
echo [1] INICIAR TUDO
echo [2] Iniciar somente Web
echo [3] Preparar ambiente Web
echo [4] Preparar / atualizar Web + banco
echo [5] Parar processos locais do PRUMO
echo [6] Limpar arquivos temporarios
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
echo BANCO E ROTINAS AUTOMATICAS
echo.
echo [1] Preparar / atualizar banco
echo [2] Validar conexao do sistema
echo [3] Reparar acesso ao banco local
echo [4] Ver atualizacoes do banco
echo [5] Executar rotinas automaticas agora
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
echo CONFERENCIAS E TESTES
echo.
echo [1] Conferir estrutura do sistema
echo [2] Executar testes do sistema
echo [3] Conferir telas do sistema
echo [4] Conferir ambiente de producao
echo [5] Conferencia completa antes de liberar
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
echo APLICATIVO ANDROID
echo.
echo ROTINA PRINCIPAL
echo [1] Verificar ambiente do aplicativo
echo [2] Iniciar aplicativo local
echo [3] Gerar aplicativo de teste
echo [4] Preparar projeto Android para desenvolvimento
echo [5] GERAR APLICATIVO OFICIAL + PUBLICAR - AUTOMATICO
echo [6] Gerar aplicativo oficial - sem publicar
echo [7] Conferir servidor do aplicativo
echo [8] Ativar atualizacao pronta na Hostinger
echo [9] Ferramentas avancadas
echo [10] Abrir pasta mobile\dist
echo [11] Abrir registros do aplicativo
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" (set "MOBILE_BUILD_TYPE=check" & goto :MOBILE_RUN)
if "%OPTION%"=="2" goto :RUN_MOBILE_LOCAL
if "%OPTION%"=="3" (set "MOBILE_BUILD_TYPE=debug" & goto :MOBILE_RUN)
if "%OPTION%"=="4" (set "MOBILE_BUILD_TYPE=studio" & goto :MOBILE_RUN)
if "%OPTION%"=="5" (set "MOBILE_BUILD_TYPE=publish" & goto :MOBILE_RUN_PROD)
if "%OPTION%"=="6" (set "MOBILE_BUILD_TYPE=release" & goto :MOBILE_RUN_PROD)
if "%OPTION%"=="7" goto :PRODUCTION_API_DIAGNOSTIC
if "%OPTION%"=="8" goto :HOSTINGER_ACTIVATE
if "%OPTION%"=="9" goto :MENU_MOBILE_ADVANCED
if "%OPTION%"=="10" goto :OPEN_MOBILE_DIST
if "%OPTION%"=="11" goto :OPEN_MOBILE_LOGS
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_MOBILE

:MENU_MOBILE_ADVANCED
call :HEADER
echo APLICATIVO ANDROID - FERRAMENTAS AVANCADAS
echo.
echo Use estas opcoes somente para configuracao, contingencia ou manutencao.
echo A rotina normal de release continua no menu anterior, opcao [5].
echo.
echo [1] APK de homologacao via EAS
echo [2] AAB de producao via EAS
echo [3] Configurar / recuperar assinatura Android
echo [4] Validar assinatura Android ^(abre assistente se ainda nao existir^)
echo [5] Criar NOVA chave Android manualmente - CUIDADO
echo [6] Limpar caches e residuos do Mobile
echo [7] Preparar APK existente para Hostinger
echo [8] Configurar canal Hostinger - FTP/FTPS/SFTP
echo [9] Testar conexao Hostinger
echo [10] Publicar pacote pronto na Hostinger
echo [11] Listar arquivos publicados na Hostinger
echo [0] Voltar
echo.
set "OPTION="
set /p "OPTION=Escolha uma opcao: "
if "%OPTION%"=="1" (set "MOBILE_BUILD_TYPE=eas-apk" & goto :MOBILE_RUN_PROD)
if "%OPTION%"=="2" (set "MOBILE_BUILD_TYPE=aab" & goto :MOBILE_RUN_PROD)
if "%OPTION%"=="3" goto :MOBILE_SIGNING_CONFIGURE
if "%OPTION%"=="4" goto :MOBILE_SIGNING_TEST
if "%OPTION%"=="5" goto :MOBILE_SIGNING_GENERATE
if "%OPTION%"=="6" (set "MOBILE_BUILD_TYPE=clean" & goto :MOBILE_RUN)
if "%OPTION%"=="7" goto :PREPARE_APK_HOSTINGER
if "%OPTION%"=="8" goto :HOSTINGER_CONFIGURE
if "%OPTION%"=="9" goto :HOSTINGER_TEST
if "%OPTION%"=="10" goto :PUBLISH_HOSTINGER
if "%OPTION%"=="11" goto :HOSTINGER_LIST
if "%OPTION%"=="0" goto :MENU_MOBILE
goto :MENU_MOBILE_ADVANCED

:MENU_PRODUCTION
call :HEADER
echo PRODUCAO E ASSINATURAS
echo.
echo [1] Abrir administracao de assinaturas local
echo [2] Criar / atualizar admin da plataforma
echo [3] Abrir PRUMO em producao
echo [4] Abrir guia de publicacao
echo [5] Homologacao de producao
echo [6] Homologacao comercial completa
echo [7] Conferir sistema em producao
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
if "%OPTION%"=="7" goto :PRODUCTION_API_DIAGNOSTIC
if "%OPTION%"=="0" goto :MENU_MAIN
goto :MENU_PRODUCTION

:MENU_BACKUP
call :HEADER
echo COPIAS DE SEGURANCA
echo.
echo [1] Criar copia de seguranca do banco
echo [2] Restaurar copia de seguranca
echo [3] Abrir copias de seguranca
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
echo GOOGLE E CONEXOES
echo.
echo [1] Verificar acesso com Google
echo [2] Abrir guia do acesso Google
echo [3] Abrir configuracao no Google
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
echo PROJETO E ATALHOS
echo.
echo [1] Ver alteracoes locais
echo [2] Historico recente
echo [3] Atualizar projeto com seguranca
echo [4] Abrir repositorio remoto
echo [5] Abrir pasta do projeto
echo [6] Abrir documentacao
echo [7] Abrir historico de mudancas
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
echo quality              Conferir estrutura do sistema
echo homologar            Conferir antes de liberar
echo mobile               Abrir menu Mobile
echo mobile check         Verificar ambiente Mobile e Android
echo mobile start         Iniciar Expo local
echo mobile debug         Gerar aplicativo de teste
echo mobile release       Gerar aplicativo oficial sem publicar
echo mobile publish       Gerar aplicativo oficial + publicar
echo mobile studio        Preparar projeto Android para desenvolvimento
echo mobile eas           Gerar aplicativo de conferencia na nuvem
echo mobile aab           Gerar AAB de producao via EAS
echo mobile clean         Limpar caches e residuos do Mobile
echo mobile signing       Configurar/recuperar assinatura Android
echo mobile signing-check Validar assinatura; configura se ausente
echo mobile signing-new   Criar NOVA chave Android
echo mobile hostinger-config  Configurar canal Hostinger
echo mobile hostinger-test    Testar canal Hostinger
echo mobile hostinger-publish Publicar pacote pronto
echo mobile hostinger-activate Ativar pacote preparado apos alinhar a API
echo mobile hostinger-list    Listar arquivos publicados
echo mobile logs              Abrir logs do Mobile
echo apk-local            Alias para mobile debug
echo apk-release          Alias para mobile release
echo apk-auto             Alias para mobile publish
echo publicar-apk         Publicar pacote ja preparado
echo ativar-apk           Ativar latest.json de pacote ja enviado
echo api-prod             Conferir servidor do aplicativo
echo backup               Criar backup
echo diagnostico          Conferencia geral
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
  echo [INFO] Consulte docs\SOLUCAO_DE_PROBLEMAS.md.
  exit /b 1
)
php artisan optimize:clear >nul 2>&1
echo [INFO] Revalidando PDO com a credencial gravada no .env...
php scripts\check_database_connection.php
if errorlevel 1 (
  echo.
  echo [ERRO] O reparo terminou, mas o PHP ainda nao consegue autenticar no MariaDB.
  echo [INFO] O servidor Web NAO sera iniciado com uma conexao invalida.
  echo [INFO] Consulte docs\SOLUCAO_DE_PROBLEMAS.md.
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

:MOBILE_SCRIPT
set "MOBILE_SCRIPT_PATH=%ROOT%\mobile\scripts\Gerar-Apk.ps1"
if not exist "!MOBILE_SCRIPT_PATH!" (
  echo [ERRO] mobile\scripts\Gerar-Apk.ps1 nao foi encontrado.
  exit /b 1
)
where powershell.exe >nul 2>&1
if errorlevel 1 (
  echo [ERRO] PowerShell nao foi encontrado no Windows.
  exit /b 1
)
exit /b 0

:MOBILE_RUN_CORE
call :MOBILE_SCRIPT || exit /b 1
if not defined MOBILE_BUILD_TYPE set "MOBILE_BUILD_TYPE=check"
if defined MOBILE_API_URL (
  powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!MOBILE_SCRIPT_PATH!" -BuildType "!MOBILE_BUILD_TYPE!" -ApiUrl "!MOBILE_API_URL!"
) else (
  powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!MOBILE_SCRIPT_PATH!" -BuildType "!MOBILE_BUILD_TYPE!"
)
exit /b !errorlevel!

:MOBILE_RUN
call :HEADER
set "MOBILE_API_URL="
call :MOBILE_RUN_CORE
set "MOBILE_RC=!errorlevel!"
if not "!MOBILE_RC!"=="0" goto :FAIL_PAUSE
if /I "!MOBILE_BUILD_TYPE!"=="debug" start "" "%ROOT%\mobile\dist"
if /I "!MOBILE_BUILD_TYPE!"=="release" start "" "%ROOT%\mobile\dist"
if /I "!MOBILE_BUILD_TYPE!"=="clean" echo [OK] Limpeza Mobile concluida.
if not "%COMMAND%"=="" exit /b 0
echo.
pause
goto :MENU_MOBILE

:MOBILE_RUN_PROD
call :HEADER
set "MOBILE_API_URL=%MOBILE_PROD_URL%/api/v1/mobile"
echo [OK] API de producao Mobile: !MOBILE_API_URL!
call :MOBILE_RUN_CORE
set "MOBILE_RC=!errorlevel!"
if not "!MOBILE_RC!"=="0" goto :FAIL_PAUSE
if not "%COMMAND%"=="" exit /b 0
echo.
pause
goto :MENU_MOBILE

:MOBILE_DIRECT
if not defined ARGUMENT goto :MENU_MOBILE
set "MOBILE_BUILD_TYPE="
if /I "%ARGUMENT%"=="prepare" set "MOBILE_BUILD_TYPE=prepare"
if /I "%ARGUMENT%"=="check" set "MOBILE_BUILD_TYPE=check"
if /I "%ARGUMENT%"=="debug" set "MOBILE_BUILD_TYPE=debug"
if /I "%ARGUMENT%"=="release" set "MOBILE_BUILD_TYPE=release"
if /I "%ARGUMENT%"=="publish" set "MOBILE_BUILD_TYPE=publish"
if /I "%ARGUMENT%"=="studio" set "MOBILE_BUILD_TYPE=studio"
if /I "%ARGUMENT%"=="eas" set "MOBILE_BUILD_TYPE=eas-apk"
if /I "%ARGUMENT%"=="apk" set "MOBILE_BUILD_TYPE=eas-apk"
if /I "%ARGUMENT%"=="aab" set "MOBILE_BUILD_TYPE=aab"
if /I "%ARGUMENT%"=="clean" set "MOBILE_BUILD_TYPE=clean"
if /I "%ARGUMENT%"=="start" goto :RUN_MOBILE_LOCAL
if /I "%ARGUMENT%"=="signing" goto :MOBILE_SIGNING_CONFIGURE
if /I "%ARGUMENT%"=="signing-check" goto :MOBILE_SIGNING_TEST
if /I "%ARGUMENT%"=="signing-new" goto :MOBILE_SIGNING_GENERATE
if /I "%ARGUMENT%"=="hostinger-config" goto :HOSTINGER_CONFIGURE
if /I "%ARGUMENT%"=="hostinger-test" goto :HOSTINGER_TEST
if /I "%ARGUMENT%"=="hostinger-publish" goto :PUBLISH_HOSTINGER
if /I "%ARGUMENT%"=="hostinger-activate" goto :HOSTINGER_ACTIVATE
if /I "%ARGUMENT%"=="hostinger-list" goto :HOSTINGER_LIST
if /I "%ARGUMENT%"=="logs" goto :OPEN_MOBILE_LOGS
if /I "%ARGUMENT%"=="prepare-hostinger" goto :PREPARE_APK_HOSTINGER
if /I "%ARGUMENT%"=="api" goto :PRODUCTION_API_DIAGNOSTIC
if defined MOBILE_BUILD_TYPE (
  if /I "!MOBILE_BUILD_TYPE!"=="release" goto :MOBILE_RUN_PROD
  if /I "!MOBILE_BUILD_TYPE!"=="publish" goto :MOBILE_RUN_PROD
  if /I "!MOBILE_BUILD_TYPE!"=="eas-apk" goto :MOBILE_RUN_PROD
  if /I "!MOBILE_BUILD_TYPE!"=="aab" goto :MOBILE_RUN_PROD
  goto :MOBILE_RUN
)
echo Uso: PRUMO.bat mobile [prepare^|check^|start^|debug^|release^|publish^|studio^|eas^|aab^|signing^|signing-check^|signing-new^|clean^|prepare-hostinger^|hostinger-config^|hostinger-test^|hostinger-publish^|hostinger-activate^|hostinger-list^|logs^|api]
goto :FAIL_PAUSE

:PREP_MOBILE_CORE
set "MOBILE_BUILD_TYPE=prepare"
set "MOBILE_API_URL="
call :MOBILE_RUN_CORE
exit /b !errorlevel!

:PREP_MOBILE
call :HEADER
call :PREP_MOBILE_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Aplicativo nativo preparado e validado.
if not "%COMMAND%"=="" exit /b 0
pause
goto :MENU_MOBILE

:SET_MOBILE_LOCAL
set "EXPO_PUBLIC_API_URL=%MOBILE_LOCAL_URL%/api/v1/mobile"
echo [OK] API local Mobile: %EXPO_PUBLIC_API_URL%
exit /b 0

:MOBILE_PROD_CORE
set "EXPO_PUBLIC_API_URL=%MOBILE_PROD_URL%/api/v1/mobile"
echo [OK] API de producao Mobile: %EXPO_PUBLIC_API_URL%
exit /b 0

:MOBILE_PROD
call :HEADER
set "MOBILE_BUILD_TYPE=prepare"
set "MOBILE_API_URL=%MOBILE_PROD_URL%/api/v1/mobile"
call :MOBILE_RUN_CORE
if errorlevel 1 goto :FAIL_PAUSE
call :PRODUCTION_API_DIAGNOSTIC_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Configuracao Mobile de producao validada.
if not "%COMMAND%"=="" exit /b 0
pause
goto :MENU_MOBILE

:RUN_MOBILE_LOCAL
call :HEADER
call :PREP_WEB_CORE || goto :FAIL_PAUSE
call :SET_MOBILE_LOCAL || goto :FAIL_PAUSE
call :STOP_LOCAL_PROCESSES web
start "PRUMO Web v%APP_VERSION%" cmd /k "cd /d ""%~dp0"" && php artisan serve --host=0.0.0.0 --port=8000"
timeout /t 2 /nobreak >nul
set "MOBILE_BUILD_TYPE=start"
set "MOBILE_API_URL=%MOBILE_LOCAL_URL%/api/v1/mobile"
call :MOBILE_RUN_CORE
if errorlevel 1 goto :FAIL_PAUSE
if not "%COMMAND%"=="" exit /b 0
goto :MENU_MOBILE

:OPEN_ANDROID
set "MOBILE_BUILD_TYPE=studio"
goto :MOBILE_RUN

:BUILD_APK_LOCAL
set "MOBILE_BUILD_TYPE=debug"
goto :MOBILE_RUN

:BUILD_APK
set "MOBILE_BUILD_TYPE=eas-apk"
goto :MOBILE_RUN_PROD

:BUILD_AAB
set "MOBILE_BUILD_TYPE=aab"
goto :MOBILE_RUN_PROD

:OPEN_MOBILE_DIST
if not exist "%ROOT%\mobile\dist" mkdir "%ROOT%\mobile\dist" >nul 2>&1
start "" explorer "%ROOT%\mobile\dist"
if not "%COMMAND%"=="" exit /b 0
goto :MENU_MOBILE

:OPEN_MOBILE_LOGS
if not exist "%ROOT%\mobile\logs" mkdir "%ROOT%\mobile\logs" >nul 2>&1
start "" explorer "%ROOT%\mobile\logs"
if not "%COMMAND%"=="" exit /b 0
goto :MENU_MOBILE

:MOBILE_SIGNING_SCRIPT
set "SIGNING_SCRIPT_PATH=%ROOT%\scripts\configure-android-signing.ps1"
if not exist "!SIGNING_SCRIPT_PATH!" (
  echo [ERRO] scripts\configure-android-signing.ps1 nao foi encontrado.
  exit /b 1
)
where powershell.exe >nul 2>&1
if errorlevel 1 (
  echo [ERRO] PowerShell nao foi encontrado no Windows.
  exit /b 1
)
exit /b 0

:MOBILE_SIGNING_CONFIGURE
call :HEADER
echo CONFIGURAR / RECUPERAR ASSINATURA ANDROID
echo.
call :MOBILE_SIGNING_SCRIPT || goto :FAIL_PAUSE
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!SIGNING_SCRIPT_PATH!" -Action ensure
if errorlevel 1 goto :FAIL_PAUSE
if not "%COMMAND%"=="" exit /b 0
pause
goto :MENU_MOBILE

:MOBILE_SIGNING_TEST
call :HEADER
echo VALIDAR ASSINATURA ANDROID
echo.
call :MOBILE_SIGNING_SCRIPT || goto :FAIL_PAUSE
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!SIGNING_SCRIPT_PATH!" -Action test
if errorlevel 1 goto :FAIL_PAUSE
if not "%COMMAND%"=="" exit /b 0
pause
goto :MENU_MOBILE

:MOBILE_SIGNING_GENERATE
call :HEADER
echo CRIAR NOVA CHAVE DE ASSINATURA ANDROID
echo.
call :MOBILE_SIGNING_SCRIPT || goto :FAIL_PAUSE
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!SIGNING_SCRIPT_PATH!" -Action generate
if errorlevel 1 goto :FAIL_PAUSE
if not "%COMMAND%"=="" exit /b 0
pause
goto :MENU_MOBILE

:HOSTINGER_SCRIPT
set "HOSTINGER_SCRIPT_PATH=%ROOT%\scripts\publish-mobile-hostinger.ps1"
if not exist "!HOSTINGER_SCRIPT_PATH!" (
  echo [ERRO] scripts\publish-mobile-hostinger.ps1 nao foi encontrado.
  exit /b 1
)
where powershell.exe >nul 2>&1
if errorlevel 1 (
  echo [ERRO] PowerShell nao foi encontrado no Windows.
  exit /b 1
)
exit /b 0

:HOSTINGER_CONFIGURE
call :HEADER
echo CONFIGURAR CANAL HOSTINGER
echo.
call :HOSTINGER_SCRIPT || goto :FAIL_PAUSE
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!HOSTINGER_SCRIPT_PATH!" -Action configure
if errorlevel 1 goto :FAIL_PAUSE
if not "%COMMAND%"=="" exit /b 0
echo.
pause
goto :MENU_MOBILE

:HOSTINGER_TEST
call :HEADER
echo TESTAR CONEXAO HOSTINGER
echo.
call :HOSTINGER_SCRIPT || goto :FAIL_PAUSE
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!HOSTINGER_SCRIPT_PATH!" -Action test
if errorlevel 1 goto :FAIL_PAUSE
if not "%COMMAND%"=="" exit /b 0
echo.
pause
goto :MENU_MOBILE

:HOSTINGER_LIST
call :HEADER
echo ARQUIVOS PUBLICADOS NA HOSTINGER
echo.
call :HOSTINGER_SCRIPT || goto :FAIL_PAUSE
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!HOSTINGER_SCRIPT_PATH!" -Action list
if errorlevel 1 goto :FAIL_PAUSE
if not "%COMMAND%"=="" exit /b 0
echo.
pause
goto :MENU_MOBILE

:PREPARE_APK_HOSTINGER
call :HEADER
echo PREPARAR APK PARA HOSTINGER
echo.
echo [INFO] Conferindo se o backend publicado acompanha esta versao...
call :PRODUCTION_API_DIAGNOSTIC_CORE
if errorlevel 1 (
  echo.
  echo [ATENCAO] O APK pode ser preparado, mas nao deve ser publicado antes de atualizar a Web/API.
  set "CONTINUE_STALE_API="
  set /p "CONTINUE_STALE_API=Continuar mesmo assim? (S/N): "
  if /I not "!CONTINUE_STALE_API!"=="S" goto :MENU_MOBILE
  echo.
)
set "APK_SUGGESTION="
if exist "%ROOT%\mobile\dist" for /f "usebackq delims=" %%F in (`powershell -NoProfile -Command "$f=Get-ChildItem -LiteralPath '%ROOT%\mobile\dist' -Filter '*.apk' -File -ErrorAction SilentlyContinue ^| Sort-Object LastWriteTime -Descending ^| Select-Object -First 1; if($f){$f.FullName}"`) do set "APK_SUGGESTION=%%F"
echo Baixe primeiro o APK concluido no painel do EAS ou use um APK existente.
if defined APK_SUGGESTION echo [INFO] APK mais recente encontrado: !APK_SUGGESTION!
echo.
set "APK_PATH="
set /p "APK_PATH=Caminho do APK (Enter usa o sugerido): "
set "APK_PATH=!APK_PATH:"=!"
if not defined APK_PATH set "APK_PATH=!APK_SUGGESTION!"
if not defined APK_PATH (
  echo [ERRO] Nenhum APK foi informado ou encontrado em mobile\dist.
  goto :FAIL_PAUSE
)
if not exist "!APK_PATH!" (
  echo [ERRO] Arquivo APK nao encontrado: !APK_PATH!
  goto :FAIL_PAUSE
)
call node "%ROOT%\scripts\prepare_mobile_distribution.mjs" "!APK_PATH!"
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] Pacote pronto em dist\mobile.
echo [INFO] A URL publica exibida pelo empacotador vem do .env principal.
echo.
set "PUBLISH_NOW="
set /p "PUBLISH_NOW=Publicar agora na Hostinger? (S/N): "
if /I "!PUBLISH_NOW!"=="S" (
  call :PUBLISH_HOSTINGER_CORE
  if errorlevel 1 goto :FAIL_PAUSE
) else (
  start "" "%ROOT%\dist\mobile"
)
if not "%COMMAND%"=="" exit /b 0
echo.
pause
goto :MENU_MOBILE

:PUBLISH_HOSTINGER
call :HEADER
echo PUBLICAR APK NA HOSTINGER
echo.
call :PUBLISH_HOSTINGER_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo.
if "!HOSTINGER_STAGED_ONLY!"=="1" (
  echo [ATENCAO] APK enviado para a Hostinger, mas a atualizacao NAO foi ativada.
  echo [INFO] Depois de atualizar a Web/API, use Mobile [21] ou: PRUMO.bat mobile hostinger-activate
) else (
  echo [OK] Publicacao concluida e validada na Hostinger.
)
if not "%COMMAND%"=="" exit /b 0
pause
goto :MENU_MOBILE

:PUBLISH_HOSTINGER_CORE
set "HOSTINGER_STAGED_ONLY=0"
call :HOSTINGER_SCRIPT || exit /b 1
if not exist "%ROOT%\dist\mobile\PRUMO.apk" (
  echo [ERRO] dist\mobile\PRUMO.apk nao foi encontrado.
  echo [INFO] Use primeiro "Preparar APK baixado para Hostinger".
  exit /b 1
)
if not exist "%ROOT%\dist\mobile\latest.json" (
  echo [ERRO] dist\mobile\latest.json nao foi encontrado.
  exit /b 1
)
echo [INFO] A senha nao e gravada no projeto.
echo [INFO] FTP/FTPS pede a senha de forma oculta; SFTP usa chave ou prompt do OpenSSH.
echo [INFO] Log: storage\logs\hostinger-upload.log
echo.
echo [INFO] Conferindo Web/API antes de ativar a atualizacao...
call :PRODUCTION_API_DIAGNOSTIC_CORE
set "API_PUBLISH_RC=!errorlevel!"
if not "!API_PUBLISH_RC!"=="0" (
  echo.
  echo [ATENCAO] A Web/API ainda esta desatualizada.
  echo [INFO] O APK sera enviado para a Hostinger, mas latest.json sera preservado.
  echo [INFO] Assim nenhum usuario recebe uma versao que depende de rotas ainda ausentes.
  echo.
  powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!HOSTINGER_SCRIPT_PATH!" -Action stage
  set "HOSTINGER_STAGE_RC=!errorlevel!"
  if "!HOSTINGER_STAGE_RC!"=="0" set "HOSTINGER_STAGED_ONLY=1"
  exit /b !HOSTINGER_STAGE_RC!
)
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!HOSTINGER_SCRIPT_PATH!" -Action publish
exit /b !errorlevel!

:HOSTINGER_ACTIVATE
call :HEADER
echo ATIVAR ATUALIZACAO PRONTA NA HOSTINGER
echo.
call :HOSTINGER_ACTIVATE_CORE
if errorlevel 1 goto :FAIL_PAUSE
echo.
echo [OK] latest.json publicado. A atualizacao esta liberada para os usuarios.
if not "%COMMAND%"=="" exit /b 0
pause
goto :MENU_MOBILE

:HOSTINGER_ACTIVATE_CORE
call :HOSTINGER_SCRIPT || exit /b 1
if not exist "%ROOT%\dist\mobile\PRUMO.apk" (
  echo [ERRO] dist\mobile\PRUMO.apk nao foi encontrado.
  exit /b 1
)
if not exist "%ROOT%\dist\mobile\latest.json" (
  echo [ERRO] dist\mobile\latest.json nao foi encontrado.
  exit /b 1
)
echo [INFO] Validando a Web/API antes de liberar latest.json...
call :PRODUCTION_API_DIAGNOSTIC_CORE
if errorlevel 1 (
  echo.
  echo [ERRO] A atualizacao continua bloqueada porque a Web/API nao esta alinhada.
  echo [INFO] O APK pode permanecer hospedado; apenas latest.json nao sera alterado.
  exit /b 1
)
echo.
echo [INFO] API alinhada. Conferindo APK remoto e ativando latest.json...
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "!HOSTINGER_SCRIPT_PATH!" -Action activate
exit /b !errorlevel!

:START_ALL
call :HEADER
echo [INFO] Preparando Web, banco e Mobile...
call :PREP_DB_CORE || goto :FAIL_PAUSE
call :PREP_MOBILE_CORE || goto :FAIL_PAUSE
call :SET_MOBILE_LOCAL || goto :FAIL_PAUSE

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
echo [OK] App nativo validado para usar %MOBILE_LOCAL_URL%.
echo [INFO] Use Mobile e Android [2] para iniciar o Expo.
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
echo [4/5] Gate comercial PRUMO...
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

:PRODUCTION_API_DIAGNOSTIC_CORE
where powershell >nul 2>&1
if errorlevel 1 (
  echo [ERRO] PowerShell nao encontrado; nao foi possivel diagnosticar a API de producao.
  exit /b 1
)
powershell -NoProfile -ExecutionPolicy Bypass -File "%ROOT%\scripts\check_production_mobile.ps1" -BaseUrl "%MOBILE_PROD_URL%" -ExpectedVersion "%APP_VERSION%"
exit /b !errorlevel!

:PRODUCTION_API_DIAGNOSTIC
call :HEADER
call :PRODUCTION_API_DIAGNOSTIC_CORE
set "API_DIAG_RC=!errorlevel!"
echo.
if "!API_DIAG_RC!"=="0" (
  echo [OK] Producao alinhada com a versao local.
) else (
  echo [ERRO] Producao nao esta alinhada com esta base.
  echo [INFO] O APK nao corrige rotas ausentes no Laravel; publique primeiro a Web/API.
)
echo.
pause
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
start "" "%ROOT%\docs\PUBLICACAO.md"
goto :MENU_MAIN

:OPEN_GOOGLE_DOC
start "" "%ROOT%\docs\ACESSO_GOOGLE.md"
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
echo ACESSO COM GOOGLE
set "GOOGLE_ID_VALUE="
set "GOOGLE_SECRET_VALUE="
echo [OK] Acesso Google integrado ao PRUMO; nenhuma dependencia adicional e necessaria.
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
echo.
echo Enderecos que devem estar autorizados no Google Cloud:
echo   Web local     : http://127.0.0.1:8000/auth/google/callback
echo   Web producao  : https://noprumo.megaonline.app.br/auth/google/callback
echo   Agendamento   : https://noprumo.megaonline.app.br/agendar/google/callback
echo   Aplicativo    : https://noprumo.megaonline.app.br/mobile/google/callback
echo   Retorno ao app: prumo://google
echo.
echo [INFO] A disponibilidade real do Google no aplicativo vem de /api/v1/mobile/status.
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
where powershell.exe >nul 2>&1 && echo [OK] PowerShell disponivel. || echo [PENDENTE] PowerShell nao encontrado.
where java >nul 2>&1 && java -version || echo [INFO] Java nao encontrado no PATH.
echo.
if exist "vendor\autoload.php" (echo [OK] vendor PHP instalado.) else (echo [PENDENTE] vendor PHP nao instalado.)
echo [OK] OAuth Google nativo; sem dependencia Socialite.
if exist "mobile\node_modules\expo\package.json" (echo [OK] dependencias Mobile nativas instaladas.) else (echo [PENDENTE] dependencias Mobile nao instaladas.)
if exist "mobile\android\gradlew.bat" (echo [OK] projeto Android gerado.) else (echo [INFO] projeto Android ainda nao gerado.)
if exist "mobile\scripts\Gerar-Apk.ps1" (echo [OK] gerador Mobile unificado encontrado.) else (echo [PENDENTE] gerador Mobile unificado ausente.)
if exist "scripts\configure-android-signing.ps1" (echo [OK] gerenciador de assinatura Android encontrado.) else (echo [PENDENTE] gerenciador de assinatura Android ausente.)
if exist "%USERPROFILE%\.prumo\android\signing.env" (echo [OK] assinatura Android persistente configurada.) else (echo [INFO] assinatura Android local ainda nao configurada.)
if exist "scripts\publish-mobile-hostinger.ps1" (echo [OK] publicador Hostinger unificado encontrado.) else (echo [PENDENTE] publicador Hostinger ausente.)
if exist "scripts\deploy-production.sh" (echo [OK] deploy protegido Linux/Hostinger encontrado.) else (echo [PENDENTE] deploy protegido Linux/Hostinger ausente.)
echo.
if exist ".env" (
  echo [BANCO]
  php scripts\check_database_connection.php
) else (
  echo [PENDENTE] .env nao existe; banco nao testado.
)
echo.
echo [LARAVEL]
if exist "vendor\autoload.php" (
  if exist ".env" (
    php artisan prumo:about
    php artisan prumo:production-check
    if errorlevel 1 echo [AVISO] O ambiente Laravel possui pendencias criticas.
  ) else (
    echo [INFO] Conferencia do sistema dispensada: configuracao local ausente.
  )
) else (
  echo [INFO] Conferencia do sistema dispensada: dependencias do servidor ausentes.
)
echo.
echo [RELEASE]
php scripts\validate_release.php
set "QUALITY_RC=!errorlevel!"
if "!QUALITY_RC!"=="0" (echo [OK] Gate estrutural aprovado.) else (echo [AVISO] Gate estrutural encontrou pendencias.)
echo.
echo [PRODUCAO]
where powershell.exe >nul 2>&1
if not errorlevel 1 (
  powershell -NoProfile -ExecutionPolicy Bypass -File "%ROOT%\scripts\check_production_mobile.ps1" -BaseUrl "%MOBILE_PROD_URL%" -ExpectedVersion "%APP_VERSION%"
  if errorlevel 1 echo [AVISO] Producao ainda nao esta totalmente alinhada com esta base.
) else (
  echo [INFO] Conferencia remota dispensada sem PowerShell.
)
pause
goto :MENU_MAIN

:FAIL_PAUSE
echo.
echo ============================================================
echo [ERRO] A operacao nao foi concluida.
echo Revise a mensagem acima; esta janela permanecera aberta no modo menu.
echo ============================================================
echo.
if not "%COMMAND%"=="" exit /b 1
pause
goto :MENU_MAIN
