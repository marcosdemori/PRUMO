# Operação e manutenção

## Scheduler

Em produção, mantenha um único cron:

```cron
* * * * * php /CAMINHO/PRUMO/artisan schedule:run >/dev/null 2>&1
```

Localmente, `PRUMO.bat` inicia `php artisan schedule:work` quando usa **SUBIR TUDO**.

## Queue

Localmente a Central Windows inicia:

```bash
php artisan queue:work --sleep=3 --tries=3 --timeout=90
```

## Automação

Execução manual:

```bash
php artisan prumo:automations
```

## Backup

```bash
php artisan prumo:backup --keep=14
```

Backups ficam em `storage/app/private/backups` com manifesto SHA-256.

## Restore

Restore pelo BAT é bloqueado em `APP_ENV=production`. Em produção, restauração deve ser uma operação administrativa deliberada, precedida de backup e validação.

## Health e prontidão

- `/health/ready`
- `php artisan prumo:production-check --strict`
- `php artisan prumo:commercial-check --strict`

## Limpeza de caches

```bash
php artisan optimize:clear
php artisan view:clear
```

Antes de release, compile novamente:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```


## Cobrança SaaS com Mercado Pago

A v1.2.5 suporta Checkout Pro com ativação de assinatura exclusivamente após confirmação server-to-server do pagamento. Configure no ambiente de produção:

```env
MERCADOPAGO_ENABLED=true
MERCADOPAGO_ACCESS_TOKEN=APP_USR-...
MERCADOPAGO_WEBHOOK_SECRET=...
```

Webhook público do PRUMO: `https://noprumo.megaonline.app.br/webhooks/mercadopago`. O endpoint valida a assinatura HMAC, persiste idempotência e consulta o pagamento na API antes de alterar qualquer assinatura. Nunca use apenas o retorno do navegador como prova de pagamento.
