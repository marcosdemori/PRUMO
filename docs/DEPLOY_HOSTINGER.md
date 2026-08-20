# Deploy do PRUMO na Hostinger

Destino previsto: `https://noprumo.megaonline.app.br`.

## Requisitos

- PHP 8.3+
- MariaDB/MySQL
- Composer disponível no deploy ou `vendor` gerado de forma controlada
- Document root apontando para `public/`
- SSL ativo
- Cron disponível

## Variáveis

Use `.env.hostinger.example` como referência. Nunca publique `.env` no repositório ou em ZIP de distribuição.

Pontos importantes:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://noprumo.megaonline.app.br
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
QUEUE_CONNECTION=database
```

Preencha também as credenciais reais do banco e, se usar Google OAuth, as variáveis descritas em `docs/GOOGLE_LOGIN.md`.

## Publicação / atualização

Na raiz do projeto:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Não execute `db:seed` em produção.

## Cron

```cron
* * * * * php /CAMINHO/PRUMO/artisan schedule:run >/dev/null 2>&1
```

## Primeiro administrador da plataforma

```bash
php artisan prumo:platform-admin administrador@seudominio.com --name="Administrador PRUMO"
```

A senha é solicitada de forma oculta.

## Backup e homologação

Antes de liberar uma atualização:

```bash
php artisan prumo:backup --keep=14
php artisan prumo:production-check --strict
php artisan prumo:commercial-check --strict
```

Valide também:

- `/health/ready`
- login e permissões
- agenda e booking público
- caixa/financeiro
- scheduler/automação
- Google OAuth, quando habilitado
- Mobile apontando para HTTPS de produção

## Mobile

O Android atual consome `https://noprumo.megaonline.app.br` via Capacitor. Alterações Web ficam disponíveis sem duplicar regras de negócio; uma nova numeração de APK/AAB só é necessária para distribuir nova versão nativa/configuração do container.
