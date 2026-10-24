# PRUMO Cliente — aplicativo nativo

## Identificação

- appId: `br.com.megaonline.prumo`
- release: `2.7.37`
- versão do aplicativo: `2.7.37`
- versionCode/buildNumber: `27037`
- stack: React Native 0.86, Expo 57 e Expo Router

## Build Windows com caminho curto

O build local usa um **workspace físico curto**, no mesmo padrão operacional atual do FitPulse. Em um projeto instalado no drive `D:`, a Central cria e mantém:

```text
D:\MobileApp\PRUMO\build
D:\MobileApp\PRUMO\cache\gradle
D:\MobileApp\PRUMO\cache\npm
D:\MobileApp\PRUMO\cache\expo
D:\MobileApp\PRUMO\cache\gradle-runtime-temp
D:\MobileApp\PRUMO\cache\temp
D:\MobileApp\PRUMO\tools\ninja
```

A pasta `mobile` do projeto é sincronizada para `D:\MobileApp\PRUMO\build` sem copiar `node_modules`, `android`, `dist`, logs ou caches gerados; esses diretórios são mantidos no workspace para builds consecutivos. `expo prebuild`, React Native Codegen, Gradle, CMake e Ninja executam todos nessa mesma raiz física curta. **Nenhuma junction e nenhuma unidade `SUBST` são usadas.**

Na primeira execução, aliases `SUBST` e o junction legado criados apenas por versões anteriores desta instalação são removidos com segurança. O Gradle/npm/Expo passam a usar caches dedicados em `D:\MobileApp\PRUMO\cache`. O CMake recebe `CMAKE_OBJECT_PATH_MAX=240`; o Ninja 1.13.2 oficial é cacheado com validação SHA-256, aplicado temporariamente ao CMake do Android SDK e restaurado ao final. O ambiente físico mantém limite automático de 8 GB. A medição profunda é tentada no máximo a cada 24 horas, mas possui orçamento de 3 segundos para nunca bloquear o `publish`; quando não termina, o resultado parcial é registrado e a proteção rápida por espaço livre do drive continua ativa. Com menos de 6 GB livres, o workspace dedicado pode ser recriado de forma segura. A árvore npm validada é reutilizada por até 24 horas quando o fingerprint das dependências não mudou, e a sincronização usa Robocopy `/MT:8`. Temporários descartáveis da execução são removidos ao final. Se as dependências forem reinstaladas, resíduos CMake conhecidos são renovados antes da compilação.

## Arquitetura

O aplicativo renderiza componentes nativos e consome APIs Laravel versionadas. Ele não abre a página Web em WebView. Na entrada sem sessão, o cliente pesquisa e escolhe a barbearia por nome, cidade ou UF. O acesso profissional permanece separado. O slug da empresa é interno e não precisa ser conhecido pelo cliente.

- Cliente: `/api/v1/mobile`
- Profissional/equipe: `/api/v1/mobile/staff`

Para um barbeiro visualizar somente sua agenda, crie o acesso em **Configurações → Equipe com login** e vincule-o ao profissional correspondente na coluna **Agenda no app**.

`https://noprumo.megaonline.app.br/api/v1/mobile`

No emulador Android, configure:

`EXPO_PUBLIC_API_URL=http://10.0.2.2:8000/api/v1/mobile`

Em aparelho físico, use o IP da máquina na rede local. O token é mantido no SecureStore, nunca em AsyncStorage.

## Descoberta de barbearias

O cliente entra pela tela **Encontre sua barbearia**. A busca reutiliza `GET /api/v1/mobile/companies?q=` e aceita nome, cidade e UF. A seleção é mantida internamente pelo slug, enquanto a interface mostra apenas nome e localização.

As últimas cinco escolhas são salvas no SecureStore. A rota `barbearia/[slug]` permite abrir diretamente um estabelecimento e prepara deep links como `prumo://barbearia/barbearia-modelo`.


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

O `gradle.properties` gerado mantém heap máximo de 2 GiB e usa `MaxMetaspaceSize=1024m`, evitando o descarte do daemon observado com 512 MiB em compilações Expo/React Native maiores.

## APK debug local

Use **Mobile e Android → APK debug local** ou:

```bat
PRUMO.bat mobile debug
```

A Central valida o ambiente, reaproveita o projeto Android quando possivel (executando `expo prebuild` somente quando necessario), aplica a configuracao Gradle incremental e compila com o Gradle Wrapper. A saida passa a seguir o mesmo padrao operacional do projeto de referencia:

```text
mobile\dist\PRUMO-2.7.37-debug.apk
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
mobile\dist\PRUMO-2.7.37-release.apk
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

### Atualização dentro do próprio aplicativo

A partir da `2.7.37`, o cliente não é mais enviado para navegador/site quando existe uma versão nova. O mesmo `latest.json` informa a versão disponível e o aplicativo abre o instalador interno do PRUMO:

```text
Atualização disponível
        ↓
Atualizar agora
        ↓
PRUMO baixa o APK e mostra o progresso
        ↓
PRUMO confere SHA-256 + pacote + versão
        ↓
Android confirma a instalação
        ↓
PRUMO atualizado
```

Na primeira atualização interna, Android 8 ou superior pede autorização para **Permitir desta fonte** ao PRUMO. Essa é uma regra do Android para APK distribuído fora da Play Store e ocorre somente na primeira vez, salvo se o usuário revogar a permissão. Não há navegador nesse fluxo.

O instalador interno aceita somente `https://updates.megaonline.app.br/android/prumo-app/*.apk`, não segue redirecionamentos e descarta o arquivo se o SHA-256, identificador `br.com.megaonline.prumo` ou `versionCode` não corresponderem ao manifesto.

Aparelhos em versões anteriores a `2.7.37` ainda executam o código antigo do atualizador. Portanto, a atualização que leva esses aparelhos até a `2.7.37` pode usar o fluxo antigo uma última vez. Depois de instalada a `2.7.37`, as versões seguintes permanecem dentro do PRUMO.

`scripts/publish-mobile-hostinger.ps1` suporta FTP, FTPS ou SFTP. Na Hostinger Web/Cloud, use por padrao o IP FTP do hPanel na porta 21; SFTP usa a porta 65002 quando o acesso remoto estiver habilitado. A senha nao e gravada no projeto. O teste envia somente um arquivo temporario, tenta os layouts remotos usuais e confirma o mesmo arquivo pela URL HTTPS publica antes de registrar o diretorio correto no `.env`.
Alguns servidores FTP aceitam upload/download, mas respondem `550` ao comando `SIZE`. Nessa situação o PRUMO usa automaticamente SHA-256 por download FTP em streaming para validar `PRUMO.apk` e `latest.json`, sem liberar atualização com arquivo divergente.

A publicacao envia `PRUMO.apk`, `index.html` e `.htaccess` antes do `latest.json`; o manifesto e enviado por ultimo para evitar anunciar uma nova versao antes de o APK terminar de subir. O script valida o destino remoto e a URL HTTPS e registra falhas em `storage/logs/hostinger-upload.log`.

Variaveis canonicas no `.env` principal:

```env
PRUMO_MOBILE_RELEASE_BASE_URL=https://updates.megaonline.app.br/android/prumo-app
PRUMO_HOSTINGER_PROTOCOL=ftp
PRUMO_HOSTINGER_FTP_HOST=
PRUMO_HOSTINGER_FTP_PORT=21
PRUMO_HOSTINGER_FTP_USER=
PRUMO_HOSTINGER_FTP_REMOTE_DIR=/android/prumo-app
```

Para SFTP, use as variaveis `PRUMO_HOSTINGER_SSH_*` documentadas no `.env.example`.

## Login com Google

O Mobile não armazena Client Secret nem precisa de Client ID Google próprio. Ele abre o OAuth no backend Web do PRUMO e recebe de volta em `prumo://google` somente um código temporário de uso único. Configure `EXPO_PUBLIC_WEB_URL` e `EXPO_PUBLIC_GOOGLE_ENABLED=true`; os redirects e segredos ficam no servidor conforme `docs/ACESSO_GOOGLE.md`.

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
