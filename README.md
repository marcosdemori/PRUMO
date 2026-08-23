<div align="center">
  <img src="public/brand/prumo-logo.svg" alt="PRUMO" width="320" />

  <h1>PRUMO v2.7.16</h1>

  <p><strong>Sua barbearia sob controle.</strong></p>
  <p>Gestão completa para barbearias: agenda, atendimento, clientes, CRM, financeiro, recorrência, automações, SaaS e Android em uma única plataforma.</p>

  <p>
    <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white">
    <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white">
    <img alt="MariaDB" src="https://img.shields.io/badge/MariaDB-10.6%2B-003545?style=flat-square&logo=mariadb&logoColor=white">
    <img alt="PWA" src="https://img.shields.io/badge/PWA-ready-5A0FC8?style=flat-square&logo=pwa&logoColor=white">
    <img alt="Expo" src="https://img.shields.io/badge/Expo-57-000020?style=flat-square&logo=expo&logoColor=white">
  </p>
</div>

---

## Menu

- [Visão geral](#visão-geral)
- [Principais recursos](#principais-recursos)
- [Arquitetura](#arquitetura)
- [Tecnologias utilizadas](#tecnologias-utilizadas)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Requisitos](#requisitos)
- [Início rápido no Windows](#início-rápido-no-windows)
- [Central Windows](#central-windows)
- [Banco de dados](#banco-de-dados)
- [Google OAuth](#google-oauth)
- [Web e PWA](#web-e-pwa)
- [Mobile e Android](#mobile-e-android)
- [Produção](#produção)
- [Qualidade e homologação](#qualidade-e-homologação)
- [Segurança e privacidade](#segurança-e-privacidade)
- [Documentação](#documentação)

## Destaques da 2.7.16

- corrigido o autolinking do Expo: `expo prebuild` roda pelo caminho físico do projeto, enquanto Gradle/CMake/Ninja usam a unidade `SUBST`;
- o alias curto agora aponta para a raiz do PRUMO e o build usa `P:\mobile\android`, evitando que `mobile` seja a raiz lógica do drive e mantendo o caminho nativo curto;
- aliases legados da 2.7.15 (`P:` apontando direto para `mobile`) são migrados automaticamente;
- isso elimina `Couldn't find package.json up from path "P:\\"` sem reintroduzir o erro de caminho maior que 260 caracteres do Ninja;
- Android Studio também é aberto pelo alias curto para que builds iniciados pela IDE mantenham a proteção de caminho;
- build Android usa automaticamente um alias curto via `SUBST` para evitar o limite de 260 caracteres do Ninja/CMake no Windows, sem mover o projeto;
- caches `.cxx` antigos são renovados somente na primeira migração para o caminho curto, preservando `node_modules` e o cache Gradle;
- corrigida a causa real do erro de argumento `name` no Windows PowerShell 5.1: o fingerprint não usa mais `ConvertFrom-Json` no `package-lock.json` v3, que contém a chave raiz vazia `packages[""]` e não pode ser desserializada corretamente pelo PowerShell 5.1;
- build Android incremental: evita `npm ci`, `expo prebuild`, bundle duplicado e preflight Java quando nada relevante mudou;
- Gradle com daemon, paralelismo e build cache preservados entre tentativas;
- release Android limitado aos ABIs ARM usados em aparelhos físicos, reduzindo trabalho nativo;
- diagnóstico profundo continua disponível com `PRUMO_MOBILE_DEEP_PREFLIGHT=1`.

- O build Android agora captura o erro real do Gradle em log dedicado e exibe automaticamente `What went wrong`/`Caused by` quando a compilação falha.
- O diagnóstico profundo de bundle/Java continua disponível sob demanda, sem duplicar trabalho no build normal.
- O gerador prioriza **JDK 17**, recomendado pelo React Native 0.86 e usado pela imagem oficial do Expo SDK 57; JDK superior vira fallback com aviso.
- Android SDK Platform 36, Build-Tools 36.0.0 e NDK 27.1 são verificados antes da compilação, com reparo seguro de estruturas acidentalmente aninhadas.
- A Central alerta quando `Android SDK Command-line Tools (latest)` está ausente, reduzindo o risco do aviso de SDK XML incompatível observado no Windows.
- Corrigido o bundle Android release que falhava com `Unable to resolve module expo-application` dentro de `expo-notifications`.
- `expo-application ~57.0.2` voltou a ser dependência direta e o `package-lock.json` foi sincronizado.
- O gerador Mobile agora valida módulos Expo críticos antes do prebuild/Gradle, evitando descobrir dependência ausente somente na etapa de bundle.
- Builds release/publicação definem `NODE_ENV=production` automaticamente para Expo/Metro.
- Corrigido o build Android que falhava em `com.facebook.react.settings`/`KotlinScriptHost`: o PRUMO não remove mais o plugin Foojay do React Native.
- React Native `0.86.2` usa novamente o Foojay oficial `1.0.0` com Gradle Wrapper `9.3.1`.
- O Gradle do PRUMO agora usa cache persistente e isolado em `%USERPROFILE%\.prumo\gradle`, evitando colisão com caches Kotlin/Gradle de outros projetos.
- Instalações que ainda tenham o workaround antigo em `node_modules` são reparadas automaticamente no próximo build, sem reinstalar os 559 pacotes apenas por isso.
- A importação de JKS/EAS continua validando separadamente senha do keystore, alias e senha da chave e preservando a keystore em `%USERPROFILE%\.prumo\android`.

- Central Windows reorganizada no padrão operacional do MegaMonetis, mantendo `PRUMO.bat` como único launcher;
- rotina Android centralizada em `mobile/scripts/Gerar-Apk.ps1`, com logs, fingerprint das dependências, typecheck, JDK/SDK, APK debug, release local assinado, Android Studio e EAS;
- nova opção **Gerar APK oficial + publicar na Hostinger — automático**, que executa build, empacotamento, upload e validação em uma única rotina;
- assinatura Android persistente fica fora do projeto; no primeiro build oficial a própria Central reutiliza uma chave anterior/EAS ou cria automaticamente a primeira chave oficial, e depois reaproveita sempre a mesma;
- `npm run build:android:local`, `build:android:release` e `publish:android:hostinger` delegam ao mesmo gerador, sem segunda implementação do build;
- artefatos locais ficam em `mobile/dist` e logs em `mobile/logs`, ambos acessíveis pela Central;
- publicação Hostinger unificada em PowerShell com configurar/testar/publicar/listar e suporte a FTP, FTPS e SFTP;
- `latest.json` é publicado por último e senhas de FTP/FTPS e assinatura não entram no projeto;
- diagnóstico remoto da Web/API continua obrigatório antes da distribuição do APK;
- permanecem as melhorias anteriores de responsividade SaaS, BI, agenda centralizada, WhatsApp conversacional, avaliações e PIX integrado.

### Publicação Mobile em duas fases quando necessário

O comando `PRUMO.bat mobile publish` é automático, mas não libera um APK incompatível: se a Web/API de produção estiver atrasada, ele gera e envia o `PRUMO.apk` normalmente e preserva o `latest.json`. Após atualizar o Laravel, `PRUMO.bat mobile hostinger-activate` libera a versão sem recompilar.


## Visão geral

O **PRUMO** é uma plataforma multiempresa desenvolvida especificamente para a operação de barbearias. A mesma base atende a gestão do estabelecimento, o trabalho diário da equipe, o relacionamento com clientes e a administração SaaS da plataforma.

A aplicação combina **Web responsiva, PWA e Android**, mantendo as regras de negócio no Laravel e o MariaDB como fonte central dos dados.

**URL de produção prevista:** `https://noprumo.megaonline.app.br`

## Principais recursos

### Operação da barbearia

- agenda diária por profissional;
- expediente, bloqueios, folgas e encaixes;
- agendamento público com prevenção de conflito;
- check-in, início e finalização de atendimento;
- comandas com serviços e produtos;
- pagamentos únicos ou divididos;
- comissão automática por profissional;
- produtos, estoque mínimo e movimentações auditáveis.

### Clientes e relacionamento

- cadastro e ficha avançada do cliente;
- histórico de atendimentos e comandas;
- preferências de corte, barba, produtos e observações;
- fotos privadas de referência;
- ticket médio, frequência e retorno previsto;
- CRM de recuperação, aniversários e clientes fiéis;
- lista de espera;
- lembretes e confirmações de agendamento;
- mensagens de relacionamento com consentimento.

### Financeiro

- abertura e fechamento de caixa;
- dinheiro esperado, contado e diferença;
- suprimentos, sangrias e despesas;
- contas a pagar e receber;
- repasses de comissão;
- fluxo financeiro e relatórios mensais;
- backup privado do banco com SHA-256.

### Recorrência

- pacotes de serviços;
- clube/assinaturas;
- fidelidade por pontos;
- cupons;
- indicações;
- aplicação transacional dos benefícios na comanda.

### SaaS e administração

- múltiplas barbearias isoladas por empresa;
- planos Starter, Profissional e Rede;
- limites por plano;
- onboarding de novas empresas;
- administração PRUMO separada dos usuários das barbearias;
- auditoria da plataforma;
- suspensão sem exclusão dos dados.

## Arquitetura

```text
┌─────────────────────────────────────────────────────────┐
│                    PRUMO Web / PWA                      │
│ Landing · Painel · Agenda · CRM · Caixa · SaaS          │
└───────────────────────────┬─────────────────────────────┘
                            │
                   Laravel 13 / PHP
                            │
              ┌─────────────▼─────────────┐
              │          MariaDB          │
              │ migrations · transações   │
              │ auditoria · filas · cache │
              └─────────────┬─────────────┘
                            │ HTTPS
              ┌─────────────▼─────────────┐
              │   PRUMO Cliente Nativo    │
              │ React Native · Expo · API │
              └───────────────────────────┘
```

A arquitetura e as responsabilidades de cada camada estão detalhadas em [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md).

## Tecnologias utilizadas

### Backend e aplicação Web

| Tecnologia | Uso no PRUMO |
|---|---|
| **PHP 8.3+** | runtime da aplicação |
| **Laravel 13** | rotas, autenticação, regras de negócio, filas, scheduler e migrations |
| **Blade** | renderização das páginas |
| **Google OAuth 2.0 / OpenID Connect** | login e cadastro Google via integração nativa do Laravel |
| **Composer** | dependências PHP |

### Banco e persistência

| Tecnologia | Uso no PRUMO |
|---|---|
| **MariaDB / MySQL compatível** | banco principal |
| **InnoDB** | transações e integridade referencial |
| **Laravel Migrations** | evolução versionada do schema |
| **Storage privado do Laravel** | fotos de clientes, backups e arquivos sensíveis |

### Interface e PWA

| Tecnologia | Uso no PRUMO |
|---|---|
| **HTML5 + CSS próprio** | identidade visual e responsividade |
| **JavaScript** | navegação, drawers e interações |
| **Service Worker** | recursos PWA e cache público controlado |
| **Web App Manifest** | instalação como aplicativo Web |

### Mobile

| Tecnologia | Uso no PRUMO |
|---|---|
| **Node.js 22+ / npm** | toolchain Mobile |
| **React Native 0.86** | interface nativa Android e iOS |
| **Expo 57 / Expo Router** | runtime, navegação e builds EAS |
| **Expo SecureStore** | armazenamento seguro do token no dispositivo |

### Operação e qualidade

| Tecnologia | Uso no PRUMO |
|---|---|
| **PRUMO.bat** | central única de instalação, atualização, execução e manutenção |
| **PHPUnit / Laravel Test** | testes automatizados |
| **Git** | versionamento |
| **Cron / Laravel Scheduler** | automações e rotinas periódicas |
| **Hostinger / Apache** | cenário de deploy Web documentado |

## Estrutura do projeto

```text
PRUMO/
├── app/                    # controllers, models, services e middleware
├── bootstrap/              # inicialização Laravel
├── config/                 # configuração da aplicação
├── database/
│   ├── migrations/         # fonte oficial do schema
│   ├── seeders/            # dados de demonstração/local
│   └── schema/prumo.sql    # snapshot de referência
├── docs/                   # documentação canônica
├── mobile/                 # aplicativo nativo React Native/Expo
├── public/                 # CSS, JS, PWA, ícones e entrypoint público
├── resources/views/        # views Blade
├── routes/                 # rotas Web e comandos agendados
├── scripts/                # QA e manutenção local
├── tests/                  # testes Feature/Unit
├── PRUMO.bat               # Central Windows única
├── VERSION                 # versão canônica
└── composer.json           # dependências PHP
```

## Requisitos

### Web local

- Windows 10/11 ou Windows Server;
- PHP **8.3+** (PHP 8.4 recomendado);
- Composer;
- MariaDB ou MySQL compatível;
- Git recomendado.

### Mobile Android

- Node.js **22+**;
- npm;
- Java/JDK compatível com o Android Gradle Plugin;
- Android Studio e Android SDK.

## Início rápido no Windows

1. Extraia ou clone o projeto em uma pasta limpa.
2. Execute:

```bat
PRUMO.bat
```

3. Entre em **Ambiente local e Web**.
4. Use **SUBIR TUDO**.

A central prepara dependências, cria/valida o `.env`, verifica o MariaDB, aplica migrations, compila as views Blade, prepara o Mobile quando disponível e inicia Web, Queue e Scheduler.

Antes de instalar dependências, a Central valida `composer.json` contra `composer.lock` quando o lock já existe. Se houver divergência, a instalação é interrompida com uma mensagem clara em vez de executar um `composer update` implícito. Em instalações novas sem `composer.lock`, o próprio `composer install` resolve as dependências e cria o lock local.

O login Google usa OAuth 2.0/OpenID Connect diretamente e **não exige Laravel Socialite**. O Web, o agendamento público e o aplicativo nativo usam o mesmo backend seguro.

O banco local utiliza o usuário dedicado **`prumo_app`**. O `root` do MariaDB é utilizado apenas no bootstrap administrativo quando necessário e não fica configurado como usuário da aplicação.

Consulte [`docs/WINDOWS.md`](docs/WINDOWS.md) para o fluxo completo.

## Central Windows

O projeto possui **um único launcher oficial**:

```bat
PRUMO.bat
```

Menu principal:

```text
[1] Ambiente local e Web
[2] Banco e automacoes
[3] Qualidade e homologacao
[4] Mobile e Android
[5] Producao e SaaS
[6] Backup e restauracao
[7] Google e integracoes
[8] Git e atalhos
[9] Diagnostico geral
[0] Sair
```

Comandos diretos:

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
PRUMO.bat mobile signing-check
PRUMO.bat mobile clean
PRUMO.bat mobile hostinger-config
PRUMO.bat mobile hostinger-test
PRUMO.bat mobile hostinger-publish
PRUMO.bat backup
PRUMO.bat diagnostico
PRUMO.bat git
PRUMO.bat google
```

A Central Windows permanece aberta quando uma operação falha, permitindo ler a mensagem de erro antes de retornar ao menu.

## Banco de dados

As migrations em `database/migrations/` são a **fonte de verdade** do schema. O snapshot `database/schema/prumo.sql` existe apenas como referência.

Para atualizar manualmente:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan view:cache
```

Em ambiente local, prefira o `PRUMO.bat`, que também executa o preflight Laravel/PDO antes de iniciar a Web.

## Google OAuth

O PRUMO suporta **Entrar com Google** e cadastro de uma nova barbearia a partir da conta Google.

Variáveis principais:

```env
GOOGLE_LOGIN_ENABLED=true
GOOGLE_SELF_REGISTRATION=true
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=/auth/google/callback
GOOGLE_BOOKING_REDIRECT_URI=/agendar/google/callback
GOOGLE_MOBILE_REDIRECT_URI=/mobile/google/callback
MOBILE_GOOGLE_DEEP_LINK=prumo://google
```

Redirects previstos:

```text
http://127.0.0.1:8000/auth/google/callback
http://127.0.0.1:8000/agendar/google/callback
http://127.0.0.1:8000/mobile/google/callback
https://noprumo.megaonline.app.br/auth/google/callback
https://noprumo.megaonline.app.br/agendar/google/callback
https://noprumo.megaonline.app.br/mobile/google/callback
```

Configuração completa: [`docs/GOOGLE_LOGIN.md`](docs/GOOGLE_LOGIN.md).

## Conexão WhatsApp

O PRUMO mantém uma fila única de automações e permite escolher por empresa entre envio manual, webhook padrão, API HTTP configurável e API oficial. A integração não depende de fornecedor: URL, autenticação, instância, rotas e nomes dos campos são configurados em **Automação**. Tokens são criptografados e destinos de rede privados são bloqueados.

Guia operacional: [`docs/OPERATIONS.md`](docs/OPERATIONS.md#conexão-whatsapp).

## Web e PWA

- interface responsiva para desktop, tablet e celular;
- PWA instalável;
- manifest e service worker próprios;
- cache desativado/limpo no ambiente local para facilitar homologação;
- navegação mobile com Início, Agenda, Comandas, Clientes e Mais;
- páginas de erro próprias do PRUMO.

## Mobile e Android

- appId: `br.com.megaonline.prumo`
- versão do aplicativo: `2.7.16`
- release: `2.7.16`
- versionCode/buildNumber: `27016`
- API de produção: `https://noprumo.megaonline.app.br/api/v1/mobile`

A Central Windows segue um fluxo semelhante ao MegaMonetis, mas preserva o React Native/Expo nativo do PRUMO. `PRUMO.bat` é apenas a central; `mobile/scripts/Gerar-Apk.ps1` concentra dependências, typecheck, JDK/SDK, Gradle, APK debug, Android Studio e EAS, com logs próprios em `mobile/logs`. Artefatos locais ficam em `mobile/dist`.

A Hostinger também ganhou fluxo assistido de configurar → testar → publicar → listar, com FTP/FTPS/SFTP e sem armazenar senha. O pacote final de atualização continua isolado em `dist/mobile`. Não existe segundo publicador nem outro BAT Mobile.

A release atual entrega um único aplicativo com entrada por perfil. Clientes acessam cadastro, agendamento, repetição rápida, histórico, benefícios e perfil; profissionais acessam resumo do dia, agenda operacional, ações de atendimento e comissão. No primeiro `mobile publish`, a própria Central resolve a assinatura: reutiliza uma chave anterior/EAS ou cria automaticamente a primeira chave oficial. Antes da liberação aos usuários, aplique as migrations e valide os dois perfis em aparelho físico.

Guia: [`docs/mobile/ANDROID.md`](docs/mobile/ANDROID.md).

## Produção

O cenário documentado utiliza Hostinger/Apache + PHP + MariaDB.

Fluxo base:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan prumo:backup --keep=14
php artisan prumo:production-check --strict
php artisan prumo:commercial-check --strict
```

Cron obrigatório para scheduler e automações:

```cron
* * * * * php /CAMINHO/PRUMO/artisan schedule:run >/dev/null 2>&1
```

Guia completo: [`docs/DEPLOY_HOSTINGER.md`](docs/DEPLOY_HOSTINGER.md).

## Qualidade e homologação

Validações principais:

```bash
php scripts/validate_release.php
php artisan test
php artisan prumo:production-check
php artisan prumo:commercial-check
```

A própria Central Windows oferece menus para quality, compilação Blade, homologação de produção e homologação comercial.

## Segurança e privacidade

- isolamento de dados por empresa;
- papéis e permissões por função;
- rate limit de autenticação;
- auditoria de ações do tenant e da plataforma;
- fotos de clientes em storage privado;
- LGPD operacional com exportação e anonimização;
- backup privado com manifesto SHA-256;
- headers HTTP de segurança;
- credenciais Google e administrativas fora do repositório.

O pacote oficial não inclui `.env`, `vendor`, `node_modules`, backups, banco local, credenciais, keystore, APK ou AAB.

## Documentação

A documentação permanente está centralizada em [`docs/README.md`](docs/README.md).

| Guia | Conteúdo |
|---|---|
| [`docs/WINDOWS.md`](docs/WINDOWS.md) | instalação, atualização e Central Windows |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | arquitetura e organização técnica |
| [`docs/OPERATIONS.md`](docs/OPERATIONS.md) | operação, manutenção, backup e automações |
| [`docs/DEPLOY_HOSTINGER.md`](docs/DEPLOY_HOSTINGER.md) | publicação Web em produção |
| [`docs/GOOGLE_LOGIN.md`](docs/GOOGLE_LOGIN.md) | configuração do OAuth Google |
| [`docs/mobile/ANDROID.md`](docs/mobile/ANDROID.md) | preparação e build Android |
| [`docs/TROUBLESHOOTING_MARIADB_WINDOWS.md`](docs/TROUBLESHOOTING_MARIADB_WINDOWS.md) | diagnóstico MariaDB/PDO no Windows |
| [`docs/release/HOMOLOGACAO_COMERCIAL.md`](docs/release/HOMOLOGACAO_COMERCIAL.md) | checklist de release comercial |
| [`CHANGELOG.md`](CHANGELOG.md) | histórico de versões |

---

<div align="center">
  <strong>PRUMO</strong><br>
  Sua barbearia sob controle.
</div>
