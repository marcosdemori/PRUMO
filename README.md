<div align="center">
  <img src="public/brand/prumo-logo.svg" alt="PRUMO" width="320" />

  <h1>PRUMO v2.7.37</h1>

  <p><strong>Sua barbearia sob controle.</strong></p>
  <p>Gestão completa para barbearias: agenda, atendimento, clientes, CRM, financeiro, benefícios, Automações, assinaturas e aplicativo Android em um único sistema.</p>

  <p>
    <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white">
    <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white">
    <img alt="MariaDB" src="https://img.shields.io/badge/MariaDB-10.6%2B-003545?style=flat-square&logo=mariadb&logoColor=white">
    <img alt="PWA" src="https://img.shields.io/badge/PWA-ready-5A0FC8?style=flat-square&logo=pwa&logoColor=white">
    <img alt="Expo" src="https://img.shields.io/badge/Expo-57-000020?style=flat-square&logo=expo&logoColor=white">
    <a href="LICENSE"><img alt="Licença MIT" src="https://img.shields.io/badge/Licen%C3%A7a-MIT-2ea44f?style=flat-square"></a>
  </p>
</div>

---

## Menu

- [Visão geral](#visão-geral)
- [Principais recursos](#principais-recursos)
- [Como funciona](#como-funciona)
- [Base do sistema](#base-do-sistema)
- [Organização dos arquivos](#organização-dos-arquivos)
- [Requisitos](#requisitos)
- [Início rápido no Windows](#início-rápido-no-windows)
- [Central Windows](#central-windows)
- [Banco de dados](#banco-de-dados)
- [Acesso com Google](#acesso-com-google)
- [Sistema Web](#sistema-web)
- [Aplicativo Android](#aplicativo-android)
- [Produção](#produção)
- [Conferência antes de liberar](#conferência-antes-de-liberar)
- [Segurança e privacidade](#segurança-e-privacidade)
- [Documentação](#documentação)
- [Licença](#licença)

## Destaques da 2.7.37

- **Atualização Android dentro do próprio PRUMO:** o cliente não é mais enviado ao navegador; o aplicativo baixa, mostra progresso, confere SHA-256/pacote/versão e chama apenas a confirmação oficial do Android.
- Na primeira atualização interna, Android 8+ pode solicitar uma única autorização para o PRUMO instalar a própria atualização.

- corrige o acesso com Google no aplicativo que podia abrir a página **404** quando a integração do servidor estava desativada ou incompleta;
- o Mobile passa a consultar a disponibilidade real do Google no servidor e só oferece a ação quando a integração está pronta;
- antes de abrir o navegador, o aplicativo reconfirma a disponibilidade para evitar configuração alterada ou servidor desatualizado;
- Web, agendamento público, API e aplicativo reutilizam a mesma regra central de disponibilidade do Google;
- o diagnóstico de produção passa a mostrar se o acesso Google está liberado e a Central lista os três endereços de retorno necessários;
- permanecem a validação ponta a ponta da atualização Android, a detecção resiliente do SDK, o hardening comercial, CRM/Automações e a linguagem simplificada;
- nenhuma migration e nenhuma dependência nova.

## Visão geral

O **PRUMO** é uma plataforma multiempresa desenvolvida especificamente para a operação de barbearias. A mesma base atende a gestão do estabelecimento, o trabalho diário da equipe, o relacionamento com clientes e a administração das assinaturas da plataforma.

A aplicação combina **Web responsiva, PWA e Android**, mantendo as regras de negócio no Laravel e o MariaDB como fonte central dos dados.

**URL de produção prevista:** `https://app.prumo.example.com`

## Principais recursos

### Operação da barbearia

- agenda diária por profissional;
- expediente, bloqueios, folgas e encaixes;
- agendamento público com prevenção de conflito;
- registro de chegada, início e finalização de atendimento;
- comandas com serviços e produtos;
- pagamentos únicos ou divididos;
- comissão automática por profissional;
- produtos, estoque mínimo e movimentações auditáveis.

### Clientes e relacionamento

- cadastro e ficha avançada do cliente;
- histórico de atendimentos e comandas;
- preferências de corte, barba, produtos e observações;
- fotos privadas de referência;
- gasto médio, frequência e retorno previsto;
- relacionamento para recuperação, aniversários e clientes fiéis;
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
- cópia de segurança privada do banco com SHA-256.

### Benefícios e fidelidade

- pacotes de serviços;
- clube/assinaturas;
- fidelidade por pontos;
- cupons;
- indicações;
- aplicação transacional dos benefícios na comanda.

### Assinaturas e administração

- múltiplas barbearias isoladas por empresa;
- planos Starter, Profissional e Rede;
- limites por plano;
- implantação de novas empresas;
- administração PRUMO separada dos usuários das barbearias;
- auditoria da plataforma;
- suspensão sem exclusão dos dados.

## Como funciona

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

A arquitetura e as responsabilidades de cada camada estão detalhadas em [`docs/COMO_FUNCIONA.md`](docs/COMO_FUNCIONA.md).

## Base do sistema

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

## Organização dos arquivos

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
├── .env.example            # modelo de variáveis de ambiente
├── LICENSE                 # licença MIT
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

Consulte [`docs/CENTRAL_WINDOWS.md`](docs/CENTRAL_WINDOWS.md) para o fluxo completo.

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

## Acesso com Google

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
https://app.prumo.example.com/auth/google/callback
https://app.prumo.example.com/agendar/google/callback
https://app.prumo.example.com/mobile/google/callback
```

Configuração completa: [`docs/ACESSO_GOOGLE.md`](docs/ACESSO_GOOGLE.md).

## Conexão WhatsApp

O PRUMO mantém uma fila única de automações e permite escolher por empresa entre envio manual, webhook padrão, API HTTP configurável e API oficial. A integração não depende de fornecedor: URL, autenticação, instância, rotas e nomes dos campos são configurados em **Automação**. Tokens são criptografados e destinos de rede privados são bloqueados.

Guia operacional: [`docs/ROTINAS.md`](docs/ROTINAS.md#conexão-whatsapp).

## Sistema Web

- interface responsiva para desktop, tablet e celular;
- PWA instalável;
- manifest e service worker próprios;
- cache desativado/limpo no ambiente local para facilitar homologação;
- navegação mobile com Início, Agenda, Comandas, Clientes e Mais;
- páginas de erro próprias do PRUMO.

## Aplicativo Android

- appId: `com.example.prumo`
- versão do aplicativo: `2.7.37`
- release: `2.7.37`
- versionCode/buildNumber: `27037`
- API de produção: `https://app.prumo.example.com/api/v1/mobile`

A Central Windows segue um fluxo semelhante ao MegaMonetis, mas preserva o React Native/Expo nativo do PRUMO. `PRUMO.bat` é apenas a central; `mobile/scripts/Gerar-Apk.ps1` concentra dependências, typecheck, JDK/SDK, Gradle, APK debug, Android Studio e EAS, com logs próprios em `mobile/logs`. Artefatos locais ficam em `mobile/dist`.

A Hostinger também ganhou fluxo assistido de configurar → testar → publicar → listar, com FTP/FTPS/SFTP e sem armazenar senha. O pacote final de atualização continua isolado em `dist/mobile`. Não existe segundo publicador nem outro BAT Mobile.

A release atual entrega um único aplicativo com entrada por perfil. Clientes acessam cadastro, agendamento, repetição rápida, histórico, benefícios e perfil; profissionais acessam resumo do dia, agenda operacional, ações de atendimento e comissão. No primeiro `mobile publish`, a própria Central resolve a assinatura: reutiliza uma chave anterior/EAS ou cria automaticamente a primeira chave oficial. Antes da liberação aos usuários, aplique as migrations e valide os dois perfis em aparelho físico.

Guia: [`docs/APLICATIVO_ANDROID.md`](docs/APLICATIVO_ANDROID.md).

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

Guia completo: [`docs/PUBLICACAO.md`](docs/PUBLICACAO.md).

## Conferência antes de liberar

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
- cópia de segurança privada com manifesto SHA-256;
- headers HTTP de segurança;
- credenciais Google e administrativas fora do repositório;
- regras reforçadas no `.gitignore` mantendo apenas `.env.example` versionado e bloqueando `.env*`, logs (`storage/logs/*.log`), chaves/certificados (`*.pem`, `*.key`, `*.p12`, `*.pfx`, `*.keystore`, `*.jks`) e arquivos `CREDENCIAIS*` / `SERVER_CREDENTIALS*`.

O pacote oficial não inclui `.env`, `.env.*`, logs, `vendor`, `node_modules`, backups, banco local, credenciais, keystore, APK ou AAB.

## Documentação

A documentação permanente está centralizada em [`docs/README.md`](docs/README.md).

| Guia | Conteúdo |
|---|---|
| [`docs/CENTRAL_WINDOWS.md`](docs/CENTRAL_WINDOWS.md) | instalação, atualização e Central Windows |
| [`docs/COMO_FUNCIONA.md`](docs/COMO_FUNCIONA.md) | arquitetura e organização técnica |
| [`docs/ROTINAS.md`](docs/ROTINAS.md) | operação, manutenção, backup e automações |
| [`docs/PUBLICACAO.md`](docs/PUBLICACAO.md) | publicação Web em produção |
| [`docs/ACESSO_GOOGLE.md`](docs/ACESSO_GOOGLE.md) | configuração do OAuth Google |
| [`docs/APLICATIVO_ANDROID.md`](docs/APLICATIVO_ANDROID.md) | preparação e build Android |
| [`docs/SOLUCAO_DE_PROBLEMAS.md`](docs/SOLUCAO_DE_PROBLEMAS.md) | diagnóstico MariaDB/PDO no Windows |
| [`docs/CONFERENCIA.md`](docs/CONFERENCIA.md) | checklist de release comercial |
| [`CHANGELOG.md`](CHANGELOG.md) | histórico de versões |
| [`LICENSE`](LICENSE) | licença MIT do projeto |

## Licença

Este projeto está licenciado sob a **Licença MIT**. Consulte o arquivo [`LICENSE`](LICENSE) para mais detalhes.

---

<div align="center">
  <strong>PRUMO</strong><br>
  Sua barbearia sob controle.
</div>
