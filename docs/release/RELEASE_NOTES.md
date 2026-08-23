# PRUMO 2.7.16

Release de compatibilidade do build Android no Windows. O Expo prebuild usa o caminho físico do projeto para preservar o autolinking, e Gradle/CMake/Ninja continuam usando o alias curto via `SUBST` para evitar o limite de 260 caracteres.

## Separação correta entre Expo e toolchain nativo

- `expo prebuild` executa em `D:\...\PRUMO\mobile`, onde o autolinking consegue subir até o `package.json`;
- a unidade `P:` aponta para a raiz do PRUMO e Gradle executa em `P:\mobile\android` (ou outra letra reservada), reduzindo os caminhos usados pelo CMake/Ninja;
- o script de preparação incremental roda pelo caminho físico e altera os mesmos arquivos vistos pelo alias; aliases legados que apontavam direto para `mobile` são migrados automaticamente;
- Android Studio abre o projeto pelo alias curto para manter a mesma proteção.

## Caminho curto para CMake/Ninja

- a Central reserva automaticamente uma letra livre entre `P:` e `Z:` e aponta para `mobile`;
- somente Gradle/CMake/Ninja executam pelo alias curto; `expo prebuild` permanece no caminho físico do projeto para manter o autolinking correto;
- a letra escolhida e persistida em `%USERPROFILE%\.prumo\android\build-drive.txt`;
- unidades existentes nao sao substituidas;
- na primeira migracao, somente caches `.cxx` com caminhos absolutos antigos sao removidos;
- o fingerprint nativo força um unico prebuild de migracao e depois volta a reutilizar `mobile/android`.

Release de robustez do build Android no Windows. Corrige o contrato de retorno do executor Gradle no PowerShell 5.1 e preserva o modo incremental introduzido na release anterior.

## Executor Gradle no PowerShell 5.1

- a saída textual de `gradlew.bat` é exibida e gravada em log sem contaminar o pipeline de retorno da função;
- `Invoke-GradleDetailed` passa a devolver sempre um único objeto de resultado (`Success`, `ExitCode`, `Log`);
- o diagnóstico profundo seleciona explicitamente o objeto de resultado e não tenta acessar `.Success` em uma coleção de linhas do console;
- o fluxo normal continua sem `compileReleaseJavaWithJavac` separado, portanto não paga o custo extra do diagnóstico profundo;
- não há migration nova nesta correção.

## Build Android incremental

- o fingerprint de dependências ignora `name/version` do pacote raiz e considera o grafo npm; um bump de release não executa mais `npm ci` por si só;
- `node_modules` existente e íntegro é reaproveitado e migra automaticamente para o novo fingerprint;
- o projeto `mobile/android` recebe fingerprint da configuração nativa e pode ser reaproveitado entre tentativas;
- `versionName` e `versionCode` são sincronizados diretamente no `build.gradle`, portanto uma troca apenas de versão não exige novo `expo prebuild`;
- `expo export` e `:app:compileReleaseJavaWithJavac` deixaram de rodar na rotina normal e ficam disponíveis somente com `PRUMO_MOBILE_DEEP_PREFLIGHT=1`;
- `assembleRelease` usa daemon, `--build-cache` e `--parallel`;
- caches compilados dos plugins React Native/Expo só são removidos quando Foojay/Gradle realmente mudam;
- release compila apenas `armeabi-v7a` e `arm64-v8a`, evitando trabalho de x86/x86_64 destinado a emuladores;
- falhas do Gradle continuam registradas com `--console=plain --stacktrace` e resumo automático do erro real.

## Toolchain e validação

- JDK 17 continua priorizado para React Native 0.86/Expo 57;
- Platform 36, Build-Tools 36.0.0 e NDK 27.1.12297006 continuam validados antes do build;
- `expo-application ~57.0.2` permanece dependência direta para `expo-notifications`;
- `NODE_ENV=production` é definido automaticamente em `release`/`publish`;
- não há migration nova nesta correção.

## Assinatura Android/EAS

- validação separada de senha do keystore, alias e senha da chave;
- diagnóstico do `keytool` sem erro em branco no Windows PowerShell;
- validação real da senha privada por importação temporária não destrutiva;
- JKS existente é copiada para `%USERPROFILE%\.prumo\android` após validação, para sobreviver à troca do projeto;
- configuração persistente nunca sobrescreve silenciosamente uma chave diferente.

## Toolchain Android/Gradle

- corrigido o erro `Error resolving plugin [id: com.facebook.react.settings]` com exceção `KotlinScriptHost`;
- removido o workaround legado que apagava o bloco Foojay do `@react-native/gradle-plugin`;
- React Native `0.86.2` volta a usar o `foojay-resolver-convention` oficial `1.0.0`;
- Gradle Wrapper é validado/fixado em `9.3.1` para esta combinação homologada;
- o Gradle usa `GRADLE_USER_HOME=%USERPROFILE%\.prumo\gradle`, isolado de caches de outros projetos;
- caches compilados dos included builds do React Native/Expo só são renovados quando o toolchain realmente muda;
- builds locais usam `--no-configuration-cache`;
- instalações antigas com o comentário de workaround são reparadas automaticamente, sem reinstalar `node_modules` apenas para restaurar o plugin.

## Central Windows e Mobile

- `PRUMO.bat` continua sendo o único launcher customizado do projeto;
- a rotina Android pesada foi centralizada em `mobile/scripts/Gerar-Apk.ps1` em vez de permanecer espalhada pelo BAT;
- o mesmo gerador atende verificação, Expo local, APK debug, APK release local assinado, publicação automática, Android Studio, EAS APK, EAS AAB e limpeza;
- cada execução Mobile grava log próprio em `mobile/logs`;
- dependências são reaproveitadas por fingerprint do grafo npm (ignorando apenas a versão da release) e validadas com `npm ls`;
- quando `npm ci` encontra lockfile fora de sincronia, a rotina sincroniza somente o lock e repete a instalação limpa;
- JDK, Android SDK, `local.properties`, Expo prebuild e Gradle ficam em uma única implementação;
- `npm run build:android:local` também delega ao mesmo `Gerar-Apk.ps1`, evitando uma segunda rotina de build local;
- APK debug e checksum ficam em `mobile/dist`, separados do pacote oficial de atualização em `dist/mobile`.

## Assinatura Android e publicação automática

- a assinatura de release local usa uma keystore persistente fora do projeto em `%USERPROFILE%\.prumo\android\signing.env`;
- `mobile publish`/`mobile release` usam um assistente de primeiro uso: reutilizam a chave existente/EAS ou criam automaticamente a primeira chave oficial quando ainda não houver assinatura;
- se o APK já instalado foi assinado pelo EAS, é obrigatório exportar e configurar a mesma keystore antes de usar o build local;
- `PRUMO.bat mobile release` gera um APK release local assinado em `mobile\dist`;
- `PRUMO.bat mobile publish` executa em uma única rotina: validação, build release, empacotamento `PRUMO.apk` + `latest.json`, publicação Hostinger e validação do canal;
- a chave, senhas e arquivo de configuração de assinatura não entram no ZIP nem no Git.

## Hostinger

- a publicação própria foi centralizada em `scripts/publish-mobile-hostinger.ps1`;
- foram removidos o publicador Node/`basic-ftp` e o `scripts/package.json` que existiam apenas para esse fluxo;
- a Central oferece configurar, testar, publicar e listar o canal Hostinger;
- suporte a FTP, FTPS e SFTP, com FTPS como padrão recomendado;
- configuração não secreta usa somente o `.env` principal;
- senha FTP/FTPS é solicitada com `Read-Host -AsSecureString` e nunca é gravada;
- SFTP reutiliza o OpenSSH do Windows e pode usar chave configurada;
- o teste envia um arquivo temporário e confirma a publicação pela URL HTTPS antes de persistir o diretório remoto correto;
- a publicação envia `PRUMO.apk`, `index.html` e `.htaccess` antes de `latest.json`, evitando anunciar a versão antes do APK terminar de subir;
- o diretório remoto é validado e a raiz `/` é recusada;
- o publicador não remove arquivos alheios do servidor;
- falhas ficam registradas em `storage/logs/hostinger-upload.log` e retornam para a Central sem fechar o menu.

## Diagnóstico e compatibilidade

- permanece disponível `GET /api/v1/mobile/status` para confirmar rapidamente versão e disponibilidade da API usada pelo aplicativo;
- `PRUMO.bat api-prod` compara a versão publicada com a base local antes da distribuição Android;
- o preparo do APK alerta quando o backend publicado está atrasado;
- mensagens de rota Mobile ausente no app orientam atualização da Web/API em vez de expor o texto técnico do Laravel;
- o cache PWA e os assets CSS/JS pré-carregados estão sincronizados em `v2711`.

## Administração e experiência Mobile

- Administração da plataforma preserva o mesmo dataset e componentes, com drawer e cards responsivos em telas pequenas;
- filtros, onboarding e planos foram ajustados para evitar overflow no celular;
- o código usado pelo cliente no aplicativo aparece explicitamente na Administração;
- formulários Mobile usam redimensionamento do teclado Android;
- busca pública de barbearias aceita nome ou slug.

## Identificação

- versão do aplicativo: `2.7.16`;
- Android `versionCode`: `27016`;
- iOS `buildNumber`: `27016`;
- cache PWA: `prumo-shell-v2716`;
- APK oficial de distribuição: `PRUMO.apk`;
- endereço oficial: `https://updates.megaonline.app.br/android/prumo-app`.

## Banco de dados

Esta release operacional não cria novas migrations. Mesmo assim, no servidor execute o fluxo padrão para garantir que nenhuma migration anterior ficou pendente:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Antes de publicar o APK

Execute `PRUMO.bat mobile check` e depois `PRUMO.bat api-prod`. O diagnóstico de produção deve reconhecer `/health/ready`, `/api/v1/mobile/status` e as rotas de autenticação. Se a API estiver atrasada, publique primeiro a base Laravel; o APK não cria rotas no servidor.

Na primeira vez, configure apenas o canal Hostinger:

```bat
PRUMO.bat mobile hostinger-config
PRUMO.bat mobile hostinger-test
```

Depois execute `PRUMO.bat mobile publish`. Se a assinatura ainda não existir, o próprio fluxo abre o assistente único para reutilizar a chave anterior/EAS ou criar a primeira chave oficial do PRUMO.

Depois disso, para cada nova versão basta executar:

```bat
PRUMO.bat mobile publish
```

Esse comando gera o APK release assinado e publica a atualização automaticamente.
