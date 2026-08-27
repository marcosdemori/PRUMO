# Operação e manutenção

## Compilação do aplicativo 2.7.32 — caminho rápido

O `mobile publish` evita operações recursivas sem limite logo após validar Node/npm. A quota de `MobileApp\PRUMO` continua em 8 GB, mas a medição profunda tem orçamento de 3 segundos e resultado reaproveitado por 24 horas. A Central também consulta espaço livre do drive, reutiliza por 24 horas a validação `npm ls` quando o fingerprint não mudou e usa Robocopy `/MT:8`. Mensagens `[FAST]` aparecem antes dessas etapas para que a janela nunca pareça congelada.


## Tarefas automáticas

Em produção, mantenha uma única tarefa agendada:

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

A 2.7.29 mantém o Checkout Pro e a renovação automática da 2.7.28, mas a configuração principal passa a ser feita em **Plataforma → Financeiro SaaS**. A interface permite ativar cobrança, autorizar novas recorrências, gravar credenciais criptografadas, ajustar antecedência/tolerância e testar a conexão.

O `.env` continua como fallback para instalações existentes e para recuperação operacional:

```env
MERCADOPAGO_ENABLED=true
MERCADOPAGO_ACCESS_TOKEN=APP_USR-...
MERCADOPAGO_WEBHOOK_SECRET=...
MERCADOPAGO_WEBHOOK_TOLERANCE_SECONDS=300
PRUMO_SAAS_INVOICE_LEAD_DAYS=7
PRUMO_SAAS_GRACE_DAYS=10
PRUMO_SAAS_RECURRING_ENABLED=true
```

Quando uma credencial é salva no painel, ela tem prioridade sobre o `.env`. Para retornar ao fallback, marque a opção de remover a credencial salva. Nunca copie o valor descriptografado para logs ou documentação.

Webhook público do PRUMO: `https://noprumo.megaonline.app.br/webhooks/mercadopago`.

No painel **Suas integrações → Webhooks** do Mercado Pago, a mesma URL precisa receber estes tópicos:

- `payment` — pagamentos do Checkout Pro e pagamentos vinculados às assinaturas;
- `subscription_preapproval` — criação/alteração da assinatura;
- `subscription_authorized_payment` — cada fatura/cobrança recorrente.

O endpoint valida HMAC e janela temporal, persiste idempotência, consulta a entidade diretamente no Mercado Pago e só então altera o banco. Uma cobrança recorrente confere `BRL` e o valor do plano antes de renovar o período. Eventos podem chegar fora de ordem; ao receber uma fatura recorrente, o PRUMO sincroniza primeiro a assinatura remota correspondente.

O scheduler já existente executa `prumo:saas-monitor` diariamente. Ele reaproveita `SaasBillingService` para criar a fatura local antes do vencimento, registrar inadimplência, manter tolerância e suspender o acesso somente ao final do prazo. O padrão de 10 dias acompanha a janela de retentativas da cobrança recorrente do Mercado Pago; ajuste por ambiente apenas se a política comercial exigir.

Na troca online de plano, a recorrência anterior é cancelada antes de a nova ser vinculada localmente. A simples autorização da recorrência não troca o plano nem reativa acesso: o plano/período somente é confirmado quando a fatura recorrente chega com pagamento aprovado. Se o cancelamento remoto falhar, a nova autorização também é cancelada quando possível e o webhook retorna erro temporário para nova tentativa, evitando duas assinaturas cobrando simultaneamente. Tentativas repetidas de autorização enquanto outra está pendente são bloqueadas ou reutilizadas, sem criar uma segunda `preapproval`.

Quando existe trial ou período já pago, a nova `preapproval` é programada para o próximo vencimento. O valor contratado fica registrado no `SaasCheckout` e é essa referência imutável que valida as cobranças futuras, portanto uma alteração posterior no preço público do plano não quebra assinaturas já autorizadas. Se uma nova autorização ainda estiver pendente durante uma recorrência antiga, ela pode ser cancelada isoladamente sem cancelar a renovação vigente.

O proprietário pode pagar uma fatura em aberto manualmente pelo portal. Esse pagamento continua usando Checkout Pro e o mesmo webhook; nunca use o retorno do navegador como prova de pagamento.

### Repasse de comissão

**Financeiro → Comissões** continua usando `FinanceService::payCommissions()`. O administrador pode marcar comissões específicas, informar um período ou deixar os dois filtros vazios para pagar todo o saldo pendente. IDs selecionados têm prioridade sobre o período. O serviço bloqueia as comissões pendentes dentro da transação, cria um único `CommissionPayment`, vincula cada linha em `CommissionPaymentItem` e registra a saída de caixa quando a forma for dinheiro.

O Mobile profissional consulta o mesmo razão e exibe **Meus repasses**, sem criar tabela ou cálculo paralelo.

## Rastreabilidade de requisições

Toda requisição Web/API recebe um `X-Request-ID`. Se o cliente já enviar um identificador válido, ele é preservado; caso contrário o PRUMO gera um UUID. O mesmo identificador entra no contexto dos logs e nas respostas JSON de validação, facilitando localizar uma ocorrência sem expor dados sensíveis.

Requisições acima de `PRUMO_SLOW_REQUEST_MS` (padrão: `1200`) geram aviso no log com duração, rota, empresa e usuário quando disponíveis. Ajuste o limite no `.env` conforme a capacidade do servidor, sem criar um segundo logger ou arquivo paralelo.

O `PRUMO.bat diagnostico` reaproveita o diagnóstico existente e agora inclui prontidão Laravel, versão/API de produção e situação do `latest.json` Android. No servidor, `php artisan prumo:production-check` também valida diretórios graváveis e, em MariaDB/MySQL, confirma InnoDB nas tabelas críticas da agenda.


## Segurança operacional 2.7.32

- `php artisan prumo:security-prune` executa a retenção manualmente; o scheduler roda a mesma rotina diariamente às 03:20.
- desativar usuário/empresa ou redefinir senha revoga tokens e sessões persistidas pelo `SessionSecurityService`; em produção use `SESSION_DRIVER=database` ou `redis`.
- `GET /health/ready` não revela o inventário de componentes em produção; diagnóstico detalhado permanece nos comandos autenticados/SSH.
- códigos de 6 dígitos usam hash lento e no máximo cinco tentativas; reenvios possuem cooldown.
- agendamento público por telefone não autoriza alteração de nome/e-mail/consentimento de cadastro existente; somente identidade validada pode atualizar esses dados.
- recuperação de senha devolve resposta genérica para conta inexistente e também quando o SMTP estiver temporariamente indisponível; o erro técnico vai para o log com `X-Request-ID`.
- integrações HTTP configuráveis são HTTPS-only, não seguem redirects e bloqueiam destinos privados/reservados.
- o host aceito é derivado de `APP_URL`; `PRUMO_TRUSTED_HOSTS` serve apenas para aliases adicionais intencionais.
- origens browser para `/api/*` são controladas por `PRUMO_CORS_ALLOWED_ORIGINS`; não configure wildcard em produção.
