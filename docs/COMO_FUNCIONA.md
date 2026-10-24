# Como o PRUMO funciona


## Compilação do aplicativo 2.7.37

O workspace físico continua sendo a única raiz de build Android. A inicialização foi tornada limitada por tempo: quota recursiva com orçamento de 3 segundos, proteção adicional por espaço livre, cache de 24 horas da validação completa da árvore npm e Robocopy multithread. Essas otimizações não alteram a fonte de verdade do projeto nem criam um segundo workspace.

## Aplicação

PRUMO é um monólito Laravel multiempresa. Regras de negócio, autenticação, painel, booking público, SaaS e APIs usadas pelo Mobile ficam na mesma aplicação.

## Camadas principais

- `app/Http/Controllers` — entrada HTTP e coordenação de fluxos.
- `app/Services` — regras de agenda, financeiro, CRM, automação, recorrência, SaaS, segurança e prontidão.
- `app/Models` — entidades Eloquent.
- `resources/views` — Blade Web/PWA.
- `database/migrations` — fonte de verdade do banco.
- `routes/web.php` — rotas Web, booking e plataforma.
- `routes/console.php` — scheduler/rotinas Artisan.
- `mobile/` — aplicativo nativo React Native/Expo com experiência de cliente e profissional. Clientes usam `/api/v1/mobile`; equipe usa `/api/v1/mobile/staff` com tokens e escopo próprios.

## Multiempresa

Os dados operacionais são isolados por `company_id` e, quando aplicável, `branch_id`. A administração SaaS usa estruturas próprias (`platform_admins`, `saas_plans`, `company_subscriptions`) e não reutiliza papéis internos da barbearia.

## Módulos

- Agenda e booking
- Atendimento, comandas e pagamentos
- Produtos, estoque e comissões
- Caixa e financeiro
- CRM e ficha do cliente
- Pacotes, clube, fidelidade e cupons
- Automação e lista de espera
- SaaS / administração da plataforma
- Segurança, auditoria, LGPD e backups
- Google OAuth

## Banco

MariaDB/MySQL com migrations Laravel. O snapshot `database/schema/prumo.sql` é apenas referência; atualizações devem ser realizadas por migrations.
## Otimizacoes de leitura Mobile (2.7.19)

- A descoberta de barbearias filtra `active`, `booking_enabled` e acesso SaaS valido antes do `LIMIT`, evitando N+1 e resultados que desapareceriam apos a consulta.
- O middleware Mobile carrega a assinatura junto da empresa para o `SaasService` reutilizar a relacao.
- O modo `Qualquer disponivel` consulta agendas, compromissos e bloqueios em lote e calcula os slots em memoria por profissional.
- O aplicativo compartilha um cache curto do `/bootstrap` e cancela buscas obsoletas de descoberta/horarios, reduzindo trafego e condicoes de corrida em redes lentas.


## Workspace Android local (2.7.22)

O build Android local é isolado em `<drive>:\MobileApp\PRUMO\build`, uma cópia física curta da pasta `mobile`. Não há junction ou SUBST. Expo/Codegen/Gradle/CMake/Ninja trabalham na mesma identidade de caminho, enquanto caches Gradle/npm/Expo permanecem em `<drive>:\MobileApp\PRUMO\cache`. Artefatos e logs são copiados de volta para a árvore original. A raiz gerada possui quota automática de 8 GB, verificada no máximo a cada 24 horas; temporários por execução são descartados no encerramento e caches CMake são renovados quando as dependências mudam.

## Hardening de produção (2.7.27)

- `RequestContext` é middleware global e concentra `X-Request-ID` + detecção de requisições lentas no logger já existente.
- `HealthService` é a fonte única de saúde para banco, cache e diretórios graváveis; serviços Enterprise de health/release passaram a delegar para ele em vez de repetir probes.
- `AppointmentBookingService`, `ScheduleController` e `AvailabilityService` compartilham a mesma regra transacional por profissional: reserva, bloqueio e expediente são serializados pela linha de `professionals` antes de confirmar mudanças concorrentes.
- `ProductionReadinessService` reutiliza o health central e acrescenta checks específicos de produção, como migrations, backup, scheduler e InnoDB nas tabelas críticas da agenda.
- `scripts/deploy-production.sh` é uma camada operacional sobre os mesmos gates/backup do projeto; não contém regras de negócio e não substitui Artisan.

## Cobrança SaaS e repasses (2.7.28)

- `SaasBillingService` é a fonte única do ciclo financeiro SaaS e reutiliza planos, assinatura, checkout, fatura, eventos e notificações existentes.
- `PaymentGateway` abstrai checkout avulso e assinatura recorrente; o adaptador Mercado Pago usa `/preapproval`, `/preapproval/{id}` e `/authorized_payments/{id}`.
- `MercadoPagoWebhookController` apenas valida/deduplica eventos, consulta o provedor e delega a mutação financeira ao `SaasBillingService`; eventos de assinatura e fatura podem chegar fora de ordem e autorização sem pagamento não altera o plano vigente.
- `SaasPlanCatalog` concentra as regras comerciais padrão para fresh install, sincronização e demo, evitando três cópias de preço/trial/limites.
- `FinanceService::payCommissions()` continua sendo o único fluxo de repasse profissional; seleção de IDs e período são filtros do mesmo pagamento transacional, não um segundo mecanismo.
- `CommissionPayment` + `CommissionPaymentItem` permanecem o razão de cada repasse e são reutilizados pela Web e pelo Mobile profissional.



## Configuração do Financeiro SaaS (2.7.29)

- `SaasBillingSettingsService` é a fonte única das configurações efetivas do billing; valores persistidos no painel têm prioridade e `.env` é fallback de compatibilidade.
- `SaasBillingSetting` guarda somente configuração global da plataforma e segredos com cast `encrypted`; não replica dados de plano, assinatura ou fatura.
- `MercadoPagoPaymentGateway`, `SaasBillingService`, `MercadoPagoWebhookController` e `ProductionReadinessService` consomem essa mesma fonte.
- O interruptor de cobrança controla **novas** operações; contratos já autorizados continuam podendo receber webhook, sincronizar e ser cancelados usando a credencial configurada.
- `SaasMonitorService` continua único e agora registra a última execução na configuração para diagnóstico; o botão da UI chama o mesmo serviço.
- Planos continuam editados em **Empresas e planos**; o Financeiro SaaS só os consulta para não duplicar a regra comercial.


## Fronteiras de segurança 2.7.37

A autorização multiempresa permanece em `tenant.access`, que agora valida também todos os models resolvidos por route model binding que possuam `company_id`. Controllers podem manter validações relacionais específicas, mas não precisam recriar a barreira básica de tenant. Sessões/tokens são revogados por `SessionSecurityService`; OTPs de baixa entropia usam `OneTimeCodeService`; retenção usa `SecurityRetentionService`.

A borda HTTP aplica host canônico, CORS explícito, CSP/HSTS e `X-Request-ID`. Integrações configuráveis usam `MessageDeliveryService` com bloqueio SSRF/redirect. O health público reduz a superfície em produção, enquanto `ProductionReadinessService` concentra os gates operacionais.
