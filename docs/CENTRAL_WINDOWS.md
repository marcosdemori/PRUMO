# PRUMO no Windows

## Requisitos

- PHP 8.3 ou superior
- Composer
- MariaDB/MySQL
- Node.js 22+ e npm para Mobile
- PowerShell 5.1+ para scripts auxiliares
- Java/Android Studio quando for gerar ou executar Android

## Arquivo principal

Use somente:

```bat
PRUMO.bat
```

Launchers antigos ou paralelos não fazem parte do projeto. A Central Windows remove nomes legados conhecidos quando encontrados.

## Primeira execução

1. Abra `PRUMO.bat`.
2. Entre em **Ambiente local e Web**.
3. Execute **SUBIR TUDO**.
4. Se o MariaDB solicitar credencial administrativa, informe a conta configurada na instalação. Essa credencial é usada apenas para criar/validar `prumo_app` e não é gravada no `.env`.

O fluxo executa:

- validação de `composer.json` x `composer.lock` quando o lock existe
- Composer / OAuth Google nativo
- `.env` e APP_KEY
- preflight Laravel/PDO
- criação/validação de `prumo_app`
- migrations
- compilação Blade (`view:cache`)
- seed demo somente em `APP_ENV=local`
- dependências do aplicativo nativo Expo
- Web + Queue + Scheduler

## Comandos diretos

```bat
PRUMO.bat iniciar
PRUMO.bat atualizar
PRUMO.bat web
PRUMO.bat parar
PRUMO.bat quality
PRUMO.bat homologar
PRUMO.bat mobile check
PRUMO.bat mobile start
PRUMO.bat mobile debug
PRUMO.bat mobile release
PRUMO.bat mobile publish
PRUMO.bat mobile studio
PRUMO.bat mobile eas
PRUMO.bat mobile aab
PRUMO.bat mobile signing
PRUMO.bat mobile signing-check  # valida; se ainda nao existir, abre o assistente
PRUMO.bat mobile signing-new
PRUMO.bat mobile clean
PRUMO.bat mobile hostinger-config
PRUMO.bat mobile hostinger-test
PRUMO.bat mobile hostinger-publish
PRUMO.bat mobile hostinger-list
PRUMO.bat api-prod
PRUMO.bat backup
PRUMO.bat diagnostico
```

`apk-local` e `publicar-apk` continuam aceitos como aliases de compatibilidade. Use `PRUMO.bat mobile logs` para abrir o histórico das execuções Android.

## Cache local

A opção **Limpar caches Laravel** executa `optimize:clear` e `view:clear`. Em ambiente local, o PRUMO também evita que service workers antigos mantenham CSS/JS defasados durante homologação.


## Composer e lock

O PRUMO não executa `composer update` automaticamente. Se `composer.json` e `composer.lock` estiverem divergentes, a Central interrompe a preparação e mostra o diagnóstico do Composer. A integração Google não depende de Socialite; o fluxo Web/Mobile usa o cliente HTTP já presente no projeto e mantém o segredo somente no servidor.

## Diagnóstico da produção

Antes de distribuir um APK, execute `PRUMO.bat api-prod` ou **Mobile e Android → Diagnosticar API Mobile em produção**. A Central compara a versão local com `/health/ready`, valida `/api/v1/mobile/status`, o catálogo e as rotas de login/cadastro. Se houver 404 nas rotas Mobile, atualize primeiro o Laravel publicado e limpe/recrie os caches de produção.

## Mobile e Android

A Central usa `mobile\scripts\Gerar-Apk.ps1` como única rotina operacional do aplicativo. O gerador prioriza JDK 17, valida Platform 36/Build-Tools 36/NDK 27.1 e captura o erro completo do Gradle em `mobile\logs`. O BAT apenas organiza menus/comandos e recebe o código de retorno, no mesmo padrão do projeto de referência. O PowerShell grava logs em `mobile\logs`, reaproveita dependências quando o lockfile não mudou, valida TypeScript e concentra JDK/SDK/Gradle.

O APK debug local fica em `mobile\dist`. O pacote final de atualização continua separado em `dist\mobile`, evitando misturar artefato de desenvolvimento com o que será publicado.

O APK oficial local assinado também fica em `mobile\dist`. `PRUMO.bat mobile publish` gera o release, prepara `dist\mobile` e publica na Hostinger em uma unica execucao. Se a assinatura ainda não existir, a própria opção abre o assistente de primeiro uso: reutiliza uma chave anterior/EAS ou cria automaticamente a primeira chave oficial. Depois disso, a assinatura persistente em `%USERPROFILE%\.prumo\android` é reutilizada sem perguntas.

## Publicação Android na Hostinger

No menu **Mobile e Android**, configure e teste o canal antes da primeira publicação. `scripts\publish-mobile-hostinger.ps1` suporta FTP, FTPS e SFTP, usa FTP/21 como padrão do hPanel (SFTP/65002 quando habilitado), usa exclusivamente o `.env` principal para configuração não secreta e nunca grava a senha. O teste valida o caminho remoto contra `https://updates.megaonline.app.br/android/prumo-app`; a publicação envia `latest.json` por último e registra diagnóstico em `storage\logs\hostinger-upload.log`.


## Publicação segura quando a API está atrasada

`PRUMO.bat mobile publish` continua gerando o APK mesmo se o diagnóstico detectar que o Laravel de produção está em versão anterior. Nesse caso o arquivo `PRUMO.apk` é enviado e validado na Hostinger, porém `latest.json` não é alterado. Isso permite concluir o build e o upload sem anunciar aos usuários uma versão incompatível com a API.
Se a Hostinger devolver `550` apenas ao consultar o tamanho remoto (`SIZE`) depois de um upload aceito, o publicador usa SHA-256 por download FTP em streaming como fallback de integridade. O pacote em `dist\mobile` continua preservado para nova tentativa sem recompilar.

Depois de publicar a mesma base Laravel no servidor e executar as migrations/caches, use:

```bat
PRUMO.bat mobile hostinger-activate
```

A ativação repete o diagnóstico da API, confirma que o APK remoto corresponde ao pacote local e só então envia `latest.json`. Não é necessário recompilar o APK.

## Build Android e cache Gradle do PRUMO

Para evitar o limite legado de caminhos do Ninja/CMake sem quebrar o React Native Codegen, a Central segue o mesmo padrão atual do FitPulse e cria um **ambiente físico curto**, sem junction e sem unidade virtual. No drive `D:`, a estrutura é `D:\MobileApp\PRUMO\build` para o projeto de compilação e `D:\MobileApp\PRUMO\cache` para Gradle, npm, Expo e temporários. A fonte continua em `D:\Projetos\...\PRUMO\mobile`; antes do build ela é sincronizada por Robocopy para o workspace físico, preservando `node_modules` e Android gerado do workspace entre execuções.

Aliases `SUBST` das 2.7.15/2.7.16 e o junction da 2.7.17-2.7.19 são removidos somente quando os marcadores confirmam que pertencem a esta instalação do PRUMO. Para React Native 0.86.2, a Central valida Gradle 9.3.1 e Foojay 1.0.0, aplica `CMAKE_OBJECT_PATH_MAX=240` e mantém Ninja 1.13.2 em `D:\MobileApp\PRUMO\tools`; quando o Ninja do SDK é antigo, ele é substituído apenas durante o build e restaurado no `finally`. O ambiente dedicado tem limite automático de 8 GB, com medição completa reaproveitada por até 24 horas; temporários descartáveis de cada execução são removidos no `finally`, e mudanças reais de dependências invalidam resíduos CMake conhecidos antes da próxima compilação. O build normal preserva daemon, build cache e caches dos plugins e não executa bundle/compilação Java duplicados. Use `set PRUMO_MOBILE_DEEP_PREFLIGHT=1` apenas quando precisar do diagnóstico profundo.
