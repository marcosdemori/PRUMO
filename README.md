<div align="center">
  <img src="public/brand/prumo-logo.svg" alt="PRUMO" width="320" />

  <h1>PRUMO v2.4.0-RC1</h1>

  <p><strong>Sua barbearia sob controle.</strong></p>
  <p>Gestão completa para barbearias: agenda, atendimento, clientes, CRM, financeiro, recorrência, automações, SaaS e Android em uma única plataforma.</p>

  <p>
    <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white">
    <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white">
    <img alt="MariaDB" src="https://img.shields.io/badge/MariaDB-10.6%2B-003545?style=flat-square&logo=mariadb&logoColor=white">
    <img alt="PWA" src="https://img.shields.io/badge/PWA-ready-5A0FC8?style=flat-square&logo=pwa&logoColor=white">
    <img alt="Capacitor" src="https://img.shields.io/badge/Capacitor-8.5-119EFF?style=flat-square&logo=capacitor&logoColor=white">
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
              │       PRUMO Android       │
              │     Capacitor 8.5.0       │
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
| **Capacitor 8.5.0** | integração Web/Android |
| **Android Studio / Gradle** | build APK e AAB |
| **PowerShell** | automação da preparação Android no Windows |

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
├── mobile/                 # configuração e automação Capacitor/Android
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

O login Google da v1.1.3 usa OAuth 2.0/OpenID Connect diretamente e **não exige Laravel Socialite**, mantendo compatibilidade com o lock Composer existente das versões anteriores.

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
PRUMO.bat mobile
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
```

Redirects previstos:

```text
http://127.0.0.1:8000/auth/google/callback
https://noprumo.megaonline.app.br/auth/google/callback
```

Configuração completa: [`docs/GOOGLE_LOGIN.md`](docs/GOOGLE_LOGIN.md).

## Web e PWA

- interface responsiva para desktop, tablet e celular;
- PWA instalável;
- manifest e service worker próprios;
- cache desativado/limpo no ambiente local para facilitar homologação;
- navegação mobile com Início, Agenda, Comandas, Clientes e Mais;
- páginas de erro próprias do PRUMO.

## Mobile e Android

- appId: `br.com.megaonline.prumo`
- versionName: `1.2.5`
- versionCode: `25`
- Capacitor: `8.5.0`
- produção: `https://noprumo.megaonline.app.br`

A Central Windows prepara e sincroniza o Android, abre o Android Studio e pode gerar APK debug ou AAB release.

A release atual utiliza a aplicação Web HTTPS pelo Capacitor. Antes de publicação definitiva na Play Store, valide assinatura permanente, AAB release e testes em aparelho físico.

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
