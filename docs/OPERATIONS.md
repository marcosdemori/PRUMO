# Operação e manutenção

## Scheduler

Em produção, mantenha um único cron:

```cron
* * * * * php /CAMINHO/PRUMO/artisan schedule:run >/dev/null 2>&1
```

## Conexão WhatsApp

Em **Automação → Modo de envio**, escolha entre envio manual, webhook padrão, API HTTP configurável ou API oficial. Cada empresa mantém sua própria URL, token criptografado, instância e mapeamento.

- **Webhook padrão:** recebe o evento canônico completo do PRUMO.
- **API HTTP:** permite Bearer Token, cabeçalho personalizado, rotas e nomes de campos configuráveis.
- **API oficial:** usa o identificador do número e modelos aprovados por tipo de automação. Sem modelo, texto livre depende da janela de atendimento.

Use **Testar conexão salva** após gravar. O servidor aceita somente HTTPS público; endereços locais, privados e reservados são bloqueados. O scheduler continua responsável por processar a fila.

### Atendimento conversacional

A opção **Atendimento automático pelo WhatsApp** usa a mesma fila de mensagens, o mesmo `AvailabilityService` e a mesma regra de criação de agendamento da Web/Mobile. Configure uma chave de entrada em Automação e envie ao endpoint exibido na tela um JSON com `message_id`, `phone` e `text`, usando `X-Prumo-Token` ou Bearer. O `message_id` é idempotente; retries não duplicam respostas/agendamentos.

O fluxo entende menu, serviço, profissional, data e horário. Clientes já reconhecidos também podem consultar próximos horários. Não habilite a entrada pública antes de configurar HTTPS e uma chave longa exclusiva.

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


## PIX da barbearia

A cobrança PIX da operação é independente da cobrança SaaS. Em **Configurações → Pagamentos**, cada empresa pode ativar Mercado Pago e informar o próprio Access Token, armazenado de forma criptografada. Na comanda, **Gerar cobrança PIX** cria a cobrança com idempotência e mostra o QR Code; **Verificar pagamento e finalizar** consulta o Mercado Pago e somente após `approved` reutiliza `OrderService` para registrar pagamento, caixa, estoque, comissão e conclusão do atendimento.

Se a comanda mudar após gerar o PIX, gere uma nova cobrança. Benefícios/pacotes continuam no fechamento normal nesta etapa.

## Cobrança SaaS com Mercado Pago

A v2.4.2 suporta Checkout Pro com ativação de assinatura exclusivamente após confirmação server-to-server do pagamento. Configure no ambiente de produção:

```env
MERCADOPAGO_ENABLED=true
MERCADOPAGO_ACCESS_TOKEN=APP_USR-...
MERCADOPAGO_WEBHOOK_SECRET=...
```

Webhook público do PRUMO: `https://noprumo.megaonline.app.br/webhooks/mercadopago`. O endpoint valida a assinatura HMAC, persiste idempotência e consulta o pagamento na API antes de alterar qualquer assinatura. Nunca use apenas o retorno do navegador como prova de pagamento.
