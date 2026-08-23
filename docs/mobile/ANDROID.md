# PRUMO Cliente — aplicativo nativo

## Identificação

- appId: `br.com.megaonline.prumo`
- release: `2.7.16`
- versão do aplicativo: `2.7.16`
- versionCode/buildNumber: `27016`
- stack: React Native 0.86, Expo 57 e Expo Router

## Build Windows com caminho curto

O `expo prebuild` deve executar pelo caminho físico da pasta `mobile`; o autolinking do Expo não é executado a partir da raiz de uma unidade `SUBST`. Depois do prebuild, a unidade curta aponta para a raiz do PRUMO e Gradle/CMake/Ninja usam `P:\mobile\android` (ou equivalente) para evitar o limite de 260 caracteres do Ninja sem transformar `mobile` na raiz lógica do drive.

## Arquitetura

O aplicativo renderiza componentes nativos e consome APIs Laravel versionadas. Ele não abre a página Web em WebView. Na entrada, o usuário escolhe **Sou cliente** ou **Sou profissional**; a sessão direciona para uma navegação própria.

- Cliente: `/api/v1/mobile`
- Profissional/equipe: `/api/v1/mobile/staff`

Para um barbeiro visualizar somente sua agenda, crie o acesso em **Configurações → Equipe com login** e vincule-o ao profissional correspondente na coluna **Agenda no app**.

`https://noprumo.megaonline.app.br/api/v1/mobile`

No emulador Android, configure:

`EXPO_PUBLIC_API_URL=http://10.0.2.2:8000/api/v1/mobile`

Em aparelho físico, use o IP da máquina na rede local. O token é mantido no SecureStore, nunca em AsyncStorage.

## Central Windows

O PRUMO segue o mesmo principio operacional usado no MegaMonetis: existe **um unico launcher customizado**, `PRUMO.bat`, e a rotina Android pesada fica em `mobile/scripts/Gerar-Apk.ps1`. O app continua sendo React Native/Expo nativo; apenas a administracao/build foi centralizada.

Use `PRUMO.bat` → **Mobile e Android** para:

- verificar Node/npm, lockfile, TypeScript, JDK e Android SDK;
- iniciar Expo local;
- gerar APK debug local;
- gerar o projeto Android e abrir Android Studio;
- gerar APK release local assinado;
- gerar e publicar automaticamente o APK oficial na Hostinger;
- solicitar APK de homologacao ao EAS;
- solicitar AAB de producao ao EAS;
- configurar/validar a assinatura Android persistente;
- limpar apenas caches/residuos gerados;
- preparar APK existente para o canal proprio;
- configurar/testar/publicar/listar o canal Hostinger;
- diagnosticar a API Mobile publicada;
- abrir rapidamente `mobile/dist` e `mobile/logs`.

Comandos diretos:

```bat
PRUMO.bat mobile prepare
PRUMO.bat mobile check
PRUMO.bat mobile start
PRUMO.bat mobile debug
PRUMO.bat mobile release
PRUMO.bat mobile publish
PRUMO.bat mobile studio
PRUMO.bat mobile eas
PRUMO.bat mobile aab
PRUMO.bat mobile signing
PRUMO.bat mobile signing-check
PRUMO.bat mobile signing-new
PRUMO.bat mobile clean
PRUMO.bat mobile hostinger-config
PRUMO.bat mobile hostinger-test
PRUMO.bat mobile hostinger-publish
PRUMO.bat mobile hostinger-list
PRUMO.bat mobile logs
PRUMO.bat mobile api
```

O gerador grava uma transcricao por execucao em `mobile/logs`. Dependencias existentes sao reaproveitadas pelo fingerprint do grafo npm, que ignora apenas `name/version` do pacote raiz. Assim um bump de release nao executa `npm ci` sem necessidade. Quando o grafo realmente muda, a rotina usa `npm ci`; lockfile fora de sincronia continua sendo reparado de forma controlada.

### Toolchain Gradle isolado

Para evitar que caches Kotlin/Gradle de outros projetos contaminem o build do PRUMO, o gerador define automaticamente:

```text
GRADLE_USER_HOME=%USERPROFILE%\.prumo\gradle
```

A combinação homologada nesta versão é React Native `0.86.2` + Gradle `9.3.1` + `foojay-resolver-convention` `1.0.0`. A Central valida também Android SDK Platform 36, Build-Tools 36.0.0, NDK 27.1.12297006 e as Command-line Tools. No modo normal, Metro e compilação Java rodam uma única vez dentro de `assembleRelease`; para diagnóstico profundo, defina `PRUMO_MOBILE_DEEP_PREFLIGHT=1` e a Central executará também `expo export` e `:app:compileReleaseJavaWithJavac` separados. O projeto Android gerado é reaproveitado quando a configuração nativa não mudou, e o cache isolado só é invalidado quando a combinação homologada realmente muda.

## APK debug local

Use **Mobile e Android → APK debug local** ou:

```bat
PRUMO.bat mobile debug
```

A Central valida o ambiente, reaproveita o projeto Android quando possivel (executando `expo prebuild` somente quando necessario), aplica a configuracao Gradle incremental e compila com o Gradle Wrapper. A saida passa a seguir o mesmo padrao operacional do projeto de referencia:

```text
mobile\dist\PRUMO-2.7.16-debug.apk
mobile\dist\SHA256SUMS-DEBUG.txt
mobile\logs\prumo-mobile-debug-<data-hora>.log
```

Requisitos no Windows:

- Node.js 22 ou superior;
- PowerShell 5.1+;
- **JDK 17 recomendado e priorizado** para React Native 0.86/Expo 57; JDK superior é apenas fallback com aviso;
- Android Studio e Android SDK instalados;
- `ANDROID_HOME` configurado ou SDK no caminho padrao `%LOCALAPPDATA%\Android\Sdk`.

O APK debug usa a chave de desenvolvimento e serve para homologacao local. Ele **nao deve substituir** o APK oficial ja distribuido se a assinatura for diferente. Para atualizacao publica, continue usando o APK assinado pelo mesmo projeto/chave do EAS.

## APK oficial local e assinatura persistente

O PRUMO agora pode gerar o APK distribuível localmente, seguindo o mesmo padrão operacional do projeto de referência, sem depender de baixar o APK do painel EAS a cada versão.

A configuração fica fora do projeto em:

```text
%USERPROFILE%\.prumo\android\signing.env
```

Ao importar uma JKS existente (inclusive do EAS), o PRUMO primeiro valida senha do keystore, alias e senha da chave separadamente. Só depois copia a keystore validada para o mesmo diretório persistente `%USERPROFILE%\.prumo\android`; o `signing.env` nunca fica dependente de um arquivo dentro da pasta do projeto.

Na primeira execução de `PRUMO.bat mobile publish` ou `PRUMO.bat mobile release`, a própria Central resolve a assinatura. Se ainda não houver configuração persistente, ela pergunta uma única vez se você quer usar uma chave anterior/EAS ou criar automaticamente a primeira chave oficial do PRUMO. Depois disso, as próximas versões reutilizam a mesma chave sem nova configuração.

**Importante:** se já existe um APK instalado assinado pelo EAS ou por outra chave e ele precisa receber atualização sem desinstalar, escolha **usar chave existente** e configure exatamente a mesma keystore. Se este ainda é o primeiro APK oficial, escolha **criar automaticamente**. Uma chave diferente exige desinstalar o APK antigo uma única vez.

Os comandos `mobile signing`, `mobile signing-check` e `mobile signing-new` ficam em **Ferramentas avançadas**. `mobile signing-check` não falha apenas porque a chave ainda não existe: ele abre o assistente seguro e valida a configuração ao final.

Se a chave está gerenciada pelo EAS, abra a pasta `mobile` e use:

```bat
npx --yes eas-cli@latest credentials -p android
```

No menu do EAS, baixe a keystore Android existente e anote o alias/senhas exibidos. Depois informe esses mesmos dados em `PRUMO.bat mobile signing`.

Depois de configurado:

```bat
PRUMO.bat mobile release
```

gera:

```text
mobile\dist\PRUMO-2.7.16-release.apk
mobile\dist\SHA256SUMS-RELEASE.txt
```

E:

```bat
PRUMO.bat mobile publish
```

executa automaticamente: dependências → typecheck → JDK/SDK → prebuild → assinatura → `assembleRelease` → `PRUMO.apk`/`latest.json` → Hostinger → validação pública.

## Builds EAS

Os comandos `mobile eas` e `mobile aab` continuam disponíveis como alternativa. O AAB de produção para Play Store pode continuar sendo gerado pelo EAS. Para que APK local e APK EAS atualizem a mesma instalação, ambos precisam usar a mesma chave de assinatura.

## “App nao instalado”

O primeiro APK assinado pelo EAS nao substitui uma instalacao anterior assinada por outra chave, mesmo usando o mesmo identificador. Nesse caso, desinstale uma unica vez o PRUMO antigo e instale o APK do EAS. Os dados comerciais permanecem no servidor; apenas sera necessario entrar novamente no aplicativo.

Depois da primeira instalacao EAS, mantenha a mesma conta/projeto/chave e sempre aumente o `versionCode`. Assim os proximos APKs publicados no Hostinger serao aceitos como atualizacao. Hospedar o mesmo APK em outro local nao corrige conflito de assinatura.

## Atualizacao pela Hostinger

O canal proprio continua em:

```text
https://updates.megaonline.app.br/android/prumo-app/PRUMO.apk
https://updates.megaonline.app.br/android/prumo-app/latest.json
```

Fluxo recomendado:

1. uma única vez, configure/teste a Hostinger com `mobile hostinger-config` e `mobile hostinger-test`;
2. execute **Gerar APK oficial + publicar na Hostinger — automático** ou `PRUMO.bat mobile publish`;
3. se ainda não houver assinatura, o próprio fluxo configura a chave anterior/EAS ou cria a primeira chave oficial; nas versões seguintes ela é reutilizada automaticamente.

O fluxo manual com APK existente continua disponível como contingência.

`scripts/publish-mobile-hostinger.ps1` suporta FTP, FTPS ou SFTP. A senha nao e gravada no projeto. O teste envia somente um arquivo temporario, tenta os layouts remotos usuais e confirma o mesmo arquivo pela URL HTTPS publica antes de registrar o diretorio correto no `.env`.

A publicacao envia `PRUMO.apk`, `index.html` e `.htaccess` antes do `latest.json`; o manifesto e enviado por ultimo para evitar anunciar uma nova versao antes de o APK terminar de subir. O script valida o destino remoto e a URL HTTPS e registra falhas em `storage/logs/hostinger-upload.log`.

Variaveis canonicas no `.env` principal:

```env
PRUMO_MOBILE_RELEASE_BASE_URL=https://updates.megaonline.app.br/android/prumo-app
PRUMO_HOSTINGER_PROTOCOL=ftps
PRUMO_HOSTINGER_FTP_HOST=
PRUMO_HOSTINGER_FTP_PORT=21
PRUMO_HOSTINGER_FTP_USER=
PRUMO_HOSTINGER_FTP_REMOTE_DIR=/android/prumo-app
```

Para SFTP, use as variaveis `PRUMO_HOSTINGER_SSH_*` documentadas no `.env.example`.

## Login com Google

O Mobile não armazena Client Secret nem precisa de Client ID Google próprio. Ele abre o OAuth no backend Web do PRUMO e recebe de volta em `prumo://google` somente um código temporário de uso único. Configure `EXPO_PUBLIC_WEB_URL` e `EXPO_PUBLIC_GOOGLE_ENABLED=true`; os redirects e segredos ficam no servidor conforme `docs/GOOGLE_LOGIN.md`.

Clientes podem criar/vincular a conta Google no app. Proprietários e equipe usam o Google para entrar em acessos já autorizados; o cadastro inicial de uma nova empresa/proprietário continua disponível no Web.

## Identidade visual

`mobile/assets/icon-source.png` é uma cópia exata do ícone canônico `public/icons/prumo-512.png`. O `logo.png` de 1024 px, o foreground adaptativo transparente e o splash são derivados dessa fonte. Não reutilize `logo.png` como foreground adaptativo: fundos e máscaras do Android podem recortar a marca e fazê-la parecer outro ícone.

O ícone pequeno das notificações é monocromático e transparente, conforme a exigência do Android.

O arquivo `.easignore` exclui projetos `android/` e `ios/` gerados localmente do upload. Assim, o EAS recria os recursos nativos usando o `app.json` atual, sem reaproveitar ícones antigos em cache.

## Publicação

Antes de publicar:

1. execute `php artisan migrate --force` para criar as contas e tokens do app;
2. confirme `EXPO_PUBLIC_API_URL`; o projeto EAS oficial já está vinculado no aplicativo;
3. mantenha o scheduler ativo para disparar lembretes (`php artisan schedule:run` a cada minuto);
4. confirme que a assinatura permanente está válida; para APK local a Central resolve isso no primeiro uso e, para Play Store, gere o AAB com a mesma chave;
5. valide cadastro, recuperação de senha, login, agenda, comanda, pagamento, notificações, cancelamento, benefícios e perfil em aparelho físico;
6. confirme HTTPS e execute a homologação comercial.

Não inclua keystore, senhas de assinatura, APK/AAB, `.expo`, `node_modules` ou `mobile/android` gerado no ZIP fonte oficial.

## Recursos atuais

- diagnóstico de compatibilidade Web/API disponível pela Central antes da publicação;
- erro técnico de rota ausente convertido em orientação de atualização do backend;
- endpoint `/api/v1/mobile/status` identifica versão e revisão da API publicada;
- avaliação pós-atendimento no histórico do cliente;
- nota média no seletor de profissional;
- indicadores de ocupação, projeção, ticket e faltas para proprietário/administrador no app operacional;
- o fluxo existente de **Agendar novamente** foi preservado e reaproveitado.


## Publicação segura quando a API está atrasada

`PRUMO.bat mobile publish` continua gerando o APK mesmo se o diagnóstico detectar que o Laravel de produção está em versão anterior. Nesse caso o arquivo `PRUMO.apk` é enviado e validado na Hostinger, porém `latest.json` não é alterado. Isso permite concluir o build e o upload sem anunciar aos usuários uma versão incompatível com a API.

Depois de publicar a mesma base Laravel no servidor e executar as migrations/caches, use:

```bat
PRUMO.bat mobile hostinger-activate
```

A ativação repete o diagnóstico da API, confirma que o APK remoto corresponde ao pacote local e só então envia `latest.json`. Não é necessário recompilar o APK.
