# Changelog

## 2.7.37 — atualização Android dentro do próprio PRUMO

- O botão de atualização deixa de abrir o navegador/site para baixar o APK.
- O Mobile abre um instalador interno do PRUMO, baixa o APK com progresso e entrega diretamente ao instalador do Android.
- A primeira atualização interna solicita apenas uma vez a autorização do Android para o PRUMO instalar a própria atualização; nas próximas, a autorização permanece no aparelho.
- O instalador interno aceita somente HTTPS no canal oficial `updates.megaonline.app.br/android/prumo-app/`, bloqueia redirecionamentos e exige SHA-256 válido do `latest.json`.
- Antes de abrir a instalação, o APK baixado é conferido por SHA-256, pacote Android `br.com.megaonline.prumo`, `versionCode` anunciado e versão maior que a instalada.
- Arquivo divergente é descartado e nunca chega ao instalador do Android.
- O plugin nativo é gerado pelo próprio `expo prebuild`; não foi criado um segundo aplicativo nem um segundo canal de atualização.
- O fingerprint do projeto Android passa a incluir os plugins nativos locais, forçando `expo prebuild` quando o instalador mudar.
- Testes Mobile deixam de fixar uma versão antiga e passam a derivar versão/build do `VERSION` canônico.
- PWA sincronizado em `v2737`; Android/iOS build `27037`.
- Sem migration e sem dependência nova.

## 2.7.36 — acesso Google Mobile sem 404 e disponibilidade sincronizada

- Corrige o caso em que o botão Google aparecia no aplicativo mesmo quando a integração estava desativada ou incompleta no servidor, levando à página 404.
- `GoogleOAuthService` passa a ser a fonte única de disponibilidade do acesso Google para Web, agendamento público, API e aplicativo.
- `/api/v1/mobile/status` sobe para revisão 2 e informa ao APK se o acesso Google está realmente disponível; o aplicativo só oferece a ação quando o servidor confirma.
- Antes de abrir o navegador, o Mobile reconfirma a disponibilidade para evitar configuração alterada ou cache antigo.
- `/mobile/google` e o retorno Mobile deixam de responder 404 por configuração incompleta e devolvem uma mensagem amigável ao aplicativo.
- Troca do código Google pela sessão também retorna indisponibilidade explícita em vez de rota inexistente.
- Acesso Google Web e do agendamento público reutilizam a mesma verificação central e deixam de duplicar a regra de configuração.
- O diagnóstico de produção passa a mostrar se o Google está liberado no servidor e a Central lista os três endereços de retorno que precisam estar cadastrados no Google Cloud.
- O gate de produção acusa configuração Google incompleta quando o recurso foi explicitamente ativado.
- PWA sincronizado em `v2736`; Android/iOS build `27036`.
- Sem migration e sem dependência nova.

## 2.7.35 — canal Android confirma a versão realmente publicada

- Corrige o caso em que a publicação podia ser marcada como concluída mesmo quando o `latest.json` público ainda entregava uma versão antiga aos aparelhos.
- A ativação agora compara exatamente versão, build e SHA-256 do manifesto público com o pacote local antes de informar sucesso.
- A confirmação pública usa endereço sem cache e faz até 6 tentativas curtas para absorver atraso de cache/CDN da hospedagem.
- Se o canal continuar antigo, a Central falha com mensagem explícita mostrando versão esperada e recebida, em vez de gerar falso `[OK]`.
- `hostinger-activate` e `hostinger-publish` bloqueiam pacote antigo em `dist/mobile`: versão/build precisam corresponder ao projeto atual e o SHA-256 precisa corresponder ao `PRUMO.apk`.
- O arquivo `.htaccess` do canal reforça `no-store`, `no-cache`, `max-age=0`, `Pragma`, `Expires` e remove ETag para `apk/json`.
- O diagnóstico Mobile consulta o canal com cache-busting e passa a comparar também o build esperado durante o publish.
- No aplicativo, a confirmação manual usa apenas “Versão instalada” e “Versão disponível”, sem expor build/canal ao usuário final.
- PWA sincronizado em `v2735`; Android/iOS build `27035`.
- Sem migration e sem dependência nova.

## 2.7.34 — localização resiliente do Android SDK

- Corrige falha do `mobile publish` que podia informar Android SDK ausente mesmo após builds anteriores bem-sucedidos.
- O gerador passa a consultar `ANDROID_HOME`/`ANDROID_SDK_ROOT` da sessão, do usuário e do Windows, além do caminho padrão do Android Studio.
- Reaproveita o último SDK aprovado pelo PRUMO em `%USERPROFILE%\.prumo\android\android-sdk.path`.
- Recupera `sdk.dir` dos `local.properties` existentes e o caminho do SDK a partir do `adb.exe` disponível no PATH.
- Procura caminhos comuns em discos fixos sem varredura recursiva pesada.
- A detecção não exige mais `platform-tools` para reconhecer a raiz do SDK; Platform 36, Build-Tools 36.0.0 e NDK 27.1 continuam validados separadamente antes do Gradle.
- Mensagem de erro passa a listar caminhos efetivamente verificados e orientar a correção.
- PWA sincronizado em `v2734`; Android/iOS build `27034`.
- Sem migration e sem dependência nova.

## 2.7.33 — restaura CRM e Automações

- **CRM** volta a ser o nome visível do módulo que havia sido renomeado para Relacionamento.
- **Automações** volta a ser o nome visível do módulo que havia sido renomeado para Mensagens automáticas.
- Menu lateral, menu Mobile, tela de CRM, atalhos de clientes e comunicação comercial foram alinhados aos nomes restaurados.
- Os demais nomes simplificados da 2.7.32 foram mantidos, incluindo Benefícios e fidelidade e Financeiro de assinaturas.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2733`; Android/iOS build `27033`.

## 2.7.32 — linguagem simples e nomes de negócio

- Revisados menus, títulos, campos, mensagens e textos de ajuda para remover nomes técnicos da experiência de clientes, equipes e administração PRUMO.
- **CRM** passa a ser apresentado como **Relacionamento**; **Automações** como **Mensagens automáticas**; **Recorrência** como **Benefícios e fidelidade**; e **Financeiro SaaS** como **Financeiro de assinaturas**.
- Configuração de cobrança deixa de expor termos como Access Token, webhook, monitor e `.env` ao usuário; a interface passa a usar Chave de acesso, Chave de confirmação, Endereço de confirmação automática e Processar cobranças agora.
- Segurança e acompanhamento passam a usar Histórico, Conferência, Acompanhamento e Situação geral em linguagem de negócio.
- Landing page, ficha de cliente e privacidade deixam de exibir siglas como CRM, ERP e PII em textos voltados ao usuário.
- Central Windows recebe nomes mais claros para aplicativo, assinaturas, cópias de segurança, projeto e conferência geral, mantendo comandos internos compatíveis.
- Documentação é achatada e renomeada com títulos diretos: COMO_FUNCIONA, PUBLICACAO, ROTINAS, ACESSO_GOOGLE, APLICATIVO_ANDROID, SOLUCAO_DE_PROBLEMAS, EVOLUCAO, NOVIDADES, CONFERENCIA e IDENTIDADE.
- Classes, rotas, tabelas, chaves, enums, variáveis de ambiente e protocolos internos não foram renomeados para preservar compatibilidade.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2732`; Android/iOS build `27032`.

## 2.7.31 — hardening comercial de segurança e isolamento multiempresa

- `EnsureTenantAccess` passa a validar centralmente qualquer model com `company_id` resolvido pelo route model binding, bloqueando IDOR entre empresas com HTTP 404.
- Adicionado fluxo Web completo de recuperação de senha com resposta genérica contra enumeração, rate limit, link com expiração, e-mail em português e política de senha de 12+ caracteres com maiúscula, minúscula, número e símbolo.
- Senhas novas e redefinidas do Mobile passam a seguir a mesma política forte; senhas existentes continuam válidas para login.
- Códigos OTP de 6 dígitos deixam de usar SHA-256 rápido e passam a usar o hash lento do Laravel; `OneTimeCodeService` mantém leitura de hashes legados durante a transição.
- `SessionSecurityService` centraliza revogação de tokens Mobile, sessões Web persistidas e remember token; desativação de usuário/empresa e redefinição de senha passam a reutilizá-lo.
- A desativação do último proprietário ativo de uma empresa é bloqueada para evitar lockout administrativo.
- Anonimização LGPD remove a conta Mobile do cliente e, por cascata, tokens/dispositivos vinculados.
- Adicionado allowlist de Host baseada em `APP_URL` + `PRUMO_TRUSTED_HOSTS`, protegendo links sensíveis contra Host Header poisoning.
- CORS publicado com allowlist explícita por `PRUMO_CORS_ALLOWED_ORIGINS`; produção não aceita wildcard no gate de prontidão.
- `SecurityHeaders` aplica CSP, HSTS, COOP, política de permissões e proteções de conteúdo/frame; páginas autenticadas seguem `no-store`.
- Integrações HTTP configuráveis usam `withoutRedirecting()` e bloqueiam destinos localhost, redes privadas/reservadas e DNS A/AAAA privados.
- URLs de checkout retornadas pelo Mercado Pago só são aceitas quando HTTPS e pertencem a domínios oficiais Mercado Pago.
- Health público em produção expõe somente situação geral, versão e horário, sem inventário de componentes internos.
- Webhook Mercado Pago deixa de persistir payload bruto e mantém somente campos mínimos de auditoria; segredos do Financeiro SaaS entram em `$hidden`.
- Financeiro SaaS e PIX da barbearia exigem a senha atual antes de alterar credenciais financeiras, reduzindo impacto de sessão Web sequestrada.
- Agendamento público não sobrescreve mais nome, e-mail ou consentimento de marketing de um cliente já cadastrado apenas porque alguém informou o mesmo telefone; atualização de PII existente exige identidade previamente validada pelo fluxo Google.
- Recuperação de senha Web/Mobile mantém resposta genérica mesmo quando o provedor SMTP falha, evitando transformar indisponibilidade de e-mail em mecanismo de enumeração de contas.
- `SecurityRetentionService` remove diariamente eventos/auditorias/webhooks antigos e tokens/códigos expirados conforme política configurável.
- `ProductionReadinessService` reforça sessão revogável (`database`/`redis`), SMTP transacional real, host canônico, CORS explícito e validade máxima de token Mobile.
- O padrão de novos tokens Mobile passa de 90 para 30 dias; tokens existentes mantêm sua expiração original e continuam revogáveis.
- Nova migration `2026_08_25_000031_harden_one_time_codes.php`; nenhuma dependência nova.
- PWA sincronizado em `v2731`; Android/iOS build `27031`.

## 2.7.30 — publish Mobile mais rápido e sem travar na quota

- Corrigido o ponto em que `mobile publish` podia parecer travado logo após exibir Node.js/npm: a medição recursiva de `D:\MobileApp\PRUMO` não fica mais sem limite de tempo.
- A proteção de 8 GB foi preservada, mas a medição profunda agora possui orçamento de 3 segundos; se não terminar, o publish continua e o resultado parcial é reutilizado pelo ciclo de quota de 24 horas.
- Adicionada verificação rápida de espaço livre do drive em toda execução; quando o espaço operacional cai abaixo de 6 GB, o workspace dedicado é recriado pela mesma proteção segura de caminho já existente.
- A medição de quota deixa de seguir reparse points, reduzindo risco de loops e enumerações desnecessárias.
- `npm ls --depth=0` deixa de rodar em todo publish quando fingerprint e módulos obrigatórios continuam válidos; a validação completa da árvore npm é reaproveitada por 24 horas.
- Instalação nova, mudança real de dependências ou árvore inválida continuam executando `npm ci` e a validação completa normalmente.
- Sincronização do código para o workspace curto passa a usar Robocopy multithread (`/MT:8`) mantendo os mesmos excludes e o comportamento incremental.
- A Central passa a imprimir mensagens `[FAST]` antes das verificações potencialmente demoradas, evitando períodos sem feedback visual.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2730`; Android/iOS build `27030`.

## 2.7.29 — Financeiro SaaS configurável e diagnóstico operacional

- A própria tela **Financeiro SaaS** passa a concentrar configuração e diagnóstico do motor de cobrança, sem criar outro módulo ou menu paralelo.
- Adicionada configuração persistente para ativar pagamentos online, permitir novas renovações automáticas, definir antecedência de fatura, tolerância de inadimplência e janela de assinatura do webhook.
- Chave de acesso e segredo do webhook do Mercado Pago podem ser cadastrados pela interface e usam cast `encrypted` do Laravel; campos vazios preservam o valor atual e é possível remover o override para voltar ao `.env`.
- `.env` continua sendo fallback compatível para instalações existentes; `SaasBillingSettingsService` passa a ser a fonte única das configurações efetivas de cobrança.
- `MercadoPagoPaymentGateway`, `SaasBillingService`, webhook e `ProductionReadinessService` deixam de ler regras SaaS espalhadas e reutilizam a configuração central.
- Desativar novas cobranças/renovações não invalida contratos já autorizados: credenciais reais continuam disponíveis para webhooks, sincronização e cancelamentos necessários.
- A tela ganhou **Testar Mercado Pago**, usando a própria chave ativa sem exibi-la, e registra data/resultado do último teste.
- O diagnóstico mostra credencial, webhook, último webhook, última cobrança, último monitor, recorrências ativas e falhas recentes.
- **Executar monitor agora** reutiliza `SaasMonitorService`; a execução agendada também grava data, situação e resumo da última rodada.
- Planos aparecem no Financeiro apenas como resumo; edição continua centralizada em **Empresas e planos**, evitando duas fontes para preço/trial/limites.
- Corrigido o valor inicial de período de teste do formulário de novo plano para 7 dias, alinhado ao `SaasPlanCatalog`.
- Nova migration: `2026_08_24_000030_create_saas_billing_settings`; nenhuma dependência nova.
- PWA sincronizado em `v2730`; Android/iOS build `27030`.

## 2.7.28 — cobrança SaaS recorrente e repasses profissionais seletivos

- `SaasBillingService` passa a concentrar o ciclo financeiro da assinatura: fatura antecipada, pagamento pendente, tolerância, suspensão, recuperação manual e confirmação de pagamento, reaproveitando `CompanySubscription`, `SaasInvoice`, `SaasCheckout`, `SaasBillingEvent` e `SaasNotification`.
- Checkout de plano na conta passa a criar assinatura recorrente do Mercado Pago (`/preapproval`); cancelamento de renovação mantém o período já pago e altera somente o ciclo futuro.
- Webhook Mercado Pago passa a processar `payment`, `subscription_preapproval` e `subscription_authorized_payment`; antes de processar uma cobrança autorizada, sincroniza a assinatura correspondente para suportar entrega fora de ordem.
- Cancelamento remoto usa o status oficial `canceled`; troca de assinatura recorrente cancela a anterior antes de vincular a nova cobrança e desfaz a nova autorização se a substituição não puder ser concluída com segurança.
- A autorização recorrente, sozinha, não troca plano nem reativa acesso: somente o pagamento aprovado confirma o plano/período. Faturas recorrentes conferem moeda e valor; cobranças recusadas entram em tolerância. O padrão `PRUMO_SAAS_GRACE_DAYS` passa a 10 dias para acompanhar as retentativas do provedor.
- Faturas e IDs remotos ganham restrições únicas para reforçar idempotência sob webhooks/scheduler concorrentes; tentativas paralelas de autorização recorrente também são bloqueadas/reutilizadas em vez de criar uma segunda assinatura.
- O valor recorrente contratado fica congelado no checkout/preapproval que originou a assinatura; mudanças posteriores no preço do catálogo não invalidam cobranças já autorizadas.
- Trocas de plano respeitam o período já pago ou o trial vigente: a nova cobrança é programada para o próximo vencimento e o plano só muda após pagamento aprovado; uma autorização pendente pode ser cancelada sem derrubar a recorrência atual.
- `SaasPlanCatalog` unifica preços, trial e limites comerciais; DemoSeeder deixa de sobrescrever regras existentes e uma migration sincroniza Starter, Profissional e Rede no banco já instalado.
- Administração manual cancela primeiro uma recorrência ativa quando altera plano ou situação incompatível, evitando deixar cobrança automática órfã.
- Financeiro SaaS passa a mostrar plano, período, origem da cobrança e quantidade de renovações automáticas autorizadas.
- `FinanceService::payCommissions()` passa a aceitar IDs selecionados ou período, mantendo lock transacional e o comportamento legado de pagar todo o saldo quando nenhum filtro é enviado.
- Tela Web de comissões permite selecionar lançamentos, selecionar todos e acompanhar quantidade/valor selecionado em tempo real; histórico continua consolidado por repasse.
- API/Mobile profissional passam a retornar e exibir os últimos repasses com forma, referência e itens vinculados.
- Prontidão de produção valida Access Token + segredo do webhook quando Mercado Pago estiver habilitado e corrige a conferência da rota real `payments.mercadopago.webhook`.
- Adicionados testes de catálogo, ciclo SaaS, confirmação server-to-server, repasse parcial e histórico Mobile.
- Migrations novas: `2026_08_23_000028_extend_saas_billing_cycle` e `2026_08_23_000029_sync_saas_plan_catalog`; nenhuma dependência nova.
- PWA sincronizado em `v2728`; Android/iOS build `27028`.

## 2.7.27 — hardening de produção, diagnóstico e concorrência da agenda

- Toda requisição Web/API passa a receber `X-Request-ID`, reutilizando um identificador válido enviado pelo cliente ou gerando UUID; o mesmo ID entra no contexto dos logs e nas respostas JSON de validação.
- Requisições acima de `PRUMO_SLOW_REQUEST_MS` (padrão `1200 ms`) geram aviso estruturado com duração, rota e contexto de empresa/usuário quando disponível, sem criar logger paralelo.
- `HealthService` passa a validar `bootstrap/cache`, diretórios `storage/framework`, `storage/logs` e armazenamento privado com prova real de escrita, cobrindo a falha observada no deploy Hostinger.
- `prumo:production-check` informa quando `proc_open` está bloqueado pelo provedor e, em MariaDB/MySQL de produção, confirma InnoDB nas tabelas críticas usadas pelos bloqueios transacionais da agenda.
- A Central `PRUMO.bat diagnostico` foi ampliada reaproveitando os gates existentes: valida Laravel, release, API de produção e também informa a versão anunciada pelo `latest.json` Android.
- Agendamento deixa de repetir uma consulta completa de disponibilidade antes da transação; a validação definitiva de expediente, grade, bloqueios e conflitos ocorre após `lockForUpdate()` do profissional.
- Criação/remoção de bloqueios e alteração de expediente passam a usar o mesmo lock do profissional, impedindo corrida entre um novo agendamento e uma mudança simultânea na agenda.
- A criação de bloqueio recusa sobreposição com atendimento ativo ou com outro bloqueio, orientando ajustar o registro existente em vez de duplicar intervalos.
- Adicionado `scripts/deploy-production.sh`, integrado aos mesmos backups/gates do PRUMO, com staging de release, `.env`/`storage` compartilhados, troca de código por symlink, health pós-ativação e rollback de código. O layout é opt-in e não altera o deploy atual sem confirmação explícita.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2727`; Android/iOS build `27027`.

## 2.7.26 — interface em português do Brasil e validações amigáveis

- O verificador de atualização Android passa a usar a versão/build realmente instalados informados pelo `expo-application`, com fallback para a configuração Expo embutida; isso evita comparação incorreta do `latest.json` em builds nativos.
- O Perfil ganhou a ação **Verificar atualização**, exibindo também versão e build instalados e permitindo diagnosticar manualmente o canal Hostinger sem reiniciar o aplicativo.
- A consulta de `latest.json` passa a validar estrutura, `version_code`, URL HTTPS confiável e a responder com mensagem amigável quando o canal estiver indisponível.
- O pacote volta a preservar `bootstrap/cache` e as estruturas graváveis de `storage` por meio de marcadores `.gitignore`, evitando falha de inicialização do Laravel após deploy que recrie a árvore do projeto.
- Adicionado catálogo nativo de traduções Laravel em `lang/pt_BR` para validação, autenticação, recuperação de senha e paginação; mensagens como `validation.required` deixam de chegar à interface.
- Erros JSON de validação passam a retornar como mensagem principal o primeiro erro realmente traduzido, sem o resumo em inglês `(and N more errors)`.
- O Mobile ganhou uma camada adicional de compatibilidade que converte chaves `validation.*` e mensagens de validação em inglês recebidas de backends antigos antes de exibi-las ao cliente.
- Termos visíveis da Web/PWA/Mobile foram padronizados para português: `Check-in` virou `Chegada/Registrar chegada`, `Trial` virou `Período de teste`, `Onboarding` virou `Implantação`, `Powered by` virou `Tecnologia`, `Access Token` virou `Chave de acesso`, `Slug` virou `Identificador público`, `Ticket médio` virou `Gasto médio` e `Status` virou `Situação` nos cabeçalhos e formulários.
- Situações, tipos de evento, perfis, prioridades, formas de pagamento, verificações de saúde e ações de auditoria passam por um catálogo central de rótulos em português, evitando códigos internos em inglês nas telas administrativas.
- Mensagens operacionais de cópia de segurança, migrações, implantação, pagamento, chegada e diagnóstico de produção também foram revisadas para português.
- Corrigido o retorno visual de estados do Mercado Pago para usar rótulos traduzidos quando o provedor responder com valores internos como `pending`, `approved` ou `in_process`.
- Adicionada regressão automatizada para garantir que a API Mobile não volte a expor `validation.*`, `field is required` ou o sufixo `(and ... more errors)`.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2726`; Android/iOS build `27026`.

## 2.7.25 — compatibilidade FTP 550 e validação remota resiliente

- Corrigida a falha após upload bem-sucedido na Hostinger quando o servidor FTP responde `550` ao comando `SIZE`: o publicador passa a reconhecer que o recurso pode estar indisponível mesmo com o arquivo existente.
- Quando `SIZE` não está disponível, a integridade de `PRUMO.apk` e `latest.json` é validada por SHA-256 usando download FTP em streaming, sem carregar o APK inteiro na memória.
- Erros FTP diferentes de `550` continuam interrompendo a publicação; divergência de hash também bloqueia a ativação, preservando o fail-safe do `latest.json`.
- O fluxo `hostinger-publish` continua reaproveitando `dist/mobile`, permitindo republicar um pacote já compilado sem executar Gradle novamente.
- `CMAKE_OBJECT_PATH_MAX` retorna a `240`: o log real do Windows mostrou que `180` aumentava os avisos `cannot be safely placed`; o workspace físico curto e Ninja 1.13.2 continuam sendo a proteção principal contra caminhos longos.
- Corrigido no histórico o título da revisão de máscaras, que pertence à `2.7.23`.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2725`; Android/iOS build `27025`.

## 2.7.24 — publicação Hostinger e release Android atômico

- Publicador Hostinger passa a validar a autenticação FTP antes de criar diretórios ou enviar o APK e traduz `530` em diagnóstico específico de host/IP, usuário e senha FTP, sem confundir falha de login com caminho remoto.
- Defaults e assistente foram alinhados ao hPanel: FTP simples na porta `21` como padrão e SFTP/SSH na porta `65002`; FTP/FTPS/SFTP continuam suportados.
- O pacote de atualização agora usa a versão e o `versionCode` capturados no início do build, impedindo que uma atualização da árvore fonte durante uma compilação longa misture APK `2.7.x` com `latest.json` de outra versão.
- O gerador aborta antes de compilar se `VERSION`, `mobile/package.json`, `mobile/app.json`, Android `versionCode` e iOS `buildNumber` estiverem inconsistentes.
- `CMAKE_OBJECT_PATH_MAX` foi reduzido de `240` para `180`, forçando o CMake a aplicar hashing mais cedo nos objetos gerados pelo Codegen e eliminando o aviso observado no `react-native-gesture-handler` mesmo dentro de `D:\MobileApp\PRUMO`.
- Em falha de autenticação, o pacote pronto permanece em `dist/mobile`, permitindo corrigir/testar o canal e publicar sem recompilar o APK.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2724`; Android/iOS build `27024`.

## 2.7.23 — máscaras de telefone e nascimento no Mobile

- Campo WhatsApp do Perfil e do cadastro passa a formatar números brasileiros durante a digitação, como `(28) 99995-9005`, aceitando somente o tamanho útil e enviando à API apenas os dígitos.
- Campo Nascimento deixa de expor a serialização ISO do Laravel (`1970-08-18T03:00:00.000000Z`) e passa a exibir/editar `DD/MM/AAAA`; no salvamento, o Mobile converte de volta para `AAAA-MM-DD`.
- Datas inválidas e WhatsApp sem DDD são bloqueados no próprio aplicativo com mensagem objetiva antes da chamada à API.
- O retorno `Perfil atualizado.` passa a usar o estado visual de sucesso em vez da cor de erro.
- Máscaras foram centralizadas em `mobile/src/masks.ts`, evitando duplicação entre cadastro e perfil.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2723`; Android/iOS build `27023`.

## 2.7.22 — hotfix da publicação Hostinger no PowerShell

- Corrigida a publicação FTP/FTPS/SFTP no Windows: variáveis locais `$host` foram renomeadas para `$serverHost`, evitando colisão case-insensitive com a variável automática somente leitura `$Host` do PowerShell.
- O erro `Não é possível substituir a variável Host porque ela é somente leitura ou constante` deixa de interromper o envio imediatamente após preparar `PRUMO.apk`.
- Adicionada regressão estática para impedir que o publicador Hostinger volte a declarar `$host`.
- Gradle passa a usar `MaxMetaspaceSize=1024m` mantendo heap de 2 GiB, evitando que o daemon seja descartado após builds Expo/React Native pesados por esgotamento do Metaspace.
- Mantidos o workspace Android físico `MobileApp\PRUMO`, a quota de 8 GB, caches incrementais e todas as otimizações da 2.7.21.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2722`; Android/iOS build `27022`.

## 2.7.21 — estabilidade do workspace Android físico

- O workspace `D:\MobileApp\PRUMO` passa a ter quota automática de 8 GB, medida no máximo uma vez a cada 24 horas; ao exceder o limite, somente o ambiente gerado é recriado.
- Temporários descartáveis de cada execução em `cache\temp\<timestamp>` agora são removidos no `finally`, inclusive quando o build falha; caches persistentes de Gradle/npm/Expo continuam preservados.
- Quando o grafo npm precisa ser reinstalado, resíduos `.cxx` conhecidos são removidos antes do próximo Gradle, evitando caminhos/artefatos CMake presos a dependências antigas.
- Quando a configuração nativa muda, o Expo Prebuild passa a usar `--clean`; builds consecutivos sem mudança continuam dispensando o prebuild pelo fingerprint.
- Mantidos o workspace físico curto, `CMAKE_OBJECT_PATH_MAX=240`, Ninja 1.13.2 validado por SHA-256, restauração do Ninja do SDK e ausência de junction/SUBST no fluxo atual.
- Nenhuma migration e nenhuma dependência nova.
- PWA sincronizado em `v2721`; Android/iOS build `27021`.

## 2.7.20 — workspace Android físico no padrão FitPulse

- O build Android local deixa de criar/reutilizar junctions curtos como `D:\P` e passa a sincronizar o Mobile para `<drive>:\MobileApp\PRUMO\build`.
- Expo Prebuild, React Native Codegen, Gradle, CMake e Ninja passam a trabalhar na mesma cópia física curta, sem `SUBST` e sem junction no fluxo atual.
- Caches dedicados de Gradle, npm e Expo ficam organizados em `<drive>:\MobileApp\PRUMO\cache`; temporários e ferramentas Android auxiliares também ficam fora da árvore do projeto.
- A sincronização usa Robocopy e preserva `node_modules` e o Android gerado dentro do workspace para acelerar builds consecutivos, copiando de volta o `package-lock.json` se o npm precisar sincronizá-lo.
- O gerador remove somente aliases `SUBST` e junctions antigos que os marcadores persistentes confirmem pertencer a esta instalação do PRUMO.
- `prepare_android_local_build.mjs` recebe `--mobile-root`, impedindo mistura entre caminhos da árvore original e do workspace físico.
- `CMAKE_OBJECT_PATH_MAX=240` passa a ser aplicado ao Android gerado para encurtar caminhos de objetos nativos.
- Ninja 1.13.2 é armazenado em `MobileApp\PRUMO\tools`, validado por SHA-256 antes do uso, aplicado temporariamente ao CMake do Android SDK e restaurado no encerramento do build.
- O comando de limpeza remove o ambiente `MobileApp\PRUMO` sem apagar código-fonte, `.env`, `node_modules` do projeto ou assinatura Android persistente.
- Mantidas as otimizações de desempenho/concorrência da 2.7.19 e a descoberta de barbearias da 2.7.18; nenhuma migration ou dependência nova.
- PWA sincronizado em `v2720`; Android/iOS build `27020`.

## 2.7.19 — pente fino de velocidade, estabilidade e concorrência

- Descoberta pública de barbearias passa a filtrar assinatura válida diretamente no SQL, eliminando consultas N+1 e evitando que empresas suspensas ocupem o limite de resultados antes do filtro.
- Sessões Mobile cliente/profissional carregam a assinatura junto da empresa; o `SaasService` reutiliza a relação já carregada e evita uma consulta extra em praticamente toda chamada autenticada.
- Busca de horários com `Qualquer disponível` foi reescrita em lote: agendas, compromissos e bloqueios de todos os profissionais são carregados em apenas três consultas, em vez de três consultas por profissional.
- Disponibilidade passa a testar sobreposição real (`scheduled_at < fim` e `end_at > início`), cobrindo corretamente atendimentos que atravessem a borda do dia.
- Mobile ganhou cache em memória de 60 segundos para `/bootstrap`, compartilhado entre início e agendamento e invalidado no logout; atualização manual força refresh.
- O cache de bootstrap e a tela inicial passaram a ignorar respostas antigas quando existe um refresh mais novo em andamento, evitando regressão visual de dados em redes lentas.
- Pesquisas de barbearias e horários agora cancelam requisições anteriores; respostas lentas antigas não sobrescrevem a seleção mais recente e cancelamento interno não é exibido como falso timeout.
- Agenda profissional aplica o mesmo cancelamento de requisições ao trocar rapidamente de data.
- Ao trocar serviço/profissional com uma data já escolhida, os horários são recarregados automaticamente sem exigir novo toque no dia.
- Reenvio do código de verificação ganhou estado de carregamento e mensagem de sucesso separada do erro, impedindo duplo envio acidental e feedback vermelho incorreto.
- BI operacional recebe cache curto de 30 segundos e o resumo CRM do dashboard Web cache de 60 segundos, reduzindo consultas repetidas sem transformar os indicadores em dados permanentemente defasados.
- Fila de automações reaproveita `AutomationSetting` já carregado no scheduler, remove consulta repetida do slug dentro da lista de espera e usa `firstOrCreate` no `dedupe_key`, tornando a deduplicação resistente a dois workers concorrentes.
- Adicionadas regressões para descoberta SaaS e disponibilidade em lote; nenhuma migration ou dependência nova.
- PWA sincronizado em `v2719`; Android/iOS build `27019`.

## 2.7.18 — descoberta de barbearias no aplicativo cliente

- O aplicativo cliente deixa de exigir que a pessoa conheça ou digite o slug/código técnico da barbearia.
- Nova entrada `Encontre sua barbearia`, com busca pública por nome, cidade ou UF e cards com nome, localização e descrição.
- A seleção abre um perfil da barbearia com ações para entrar, criar conta ou continuar com Google; o `company_slug` permanece interno e invisível ao cliente.
- As últimas barbearias escolhidas são lembradas com SecureStore para acesso rápido, sem alterar o isolamento multiempresa.
- Login, cadastro e recuperação de senha passam a receber a empresa selecionada e exibem somente nome/localização, com opção `Trocar`.
- O modo profissional continua separado e pode ser acessado diretamente pela tela de descoberta.
- Adicionada rota nativa `barbearia/[slug]`, preparando deep links como `prumo://barbearia/<slug>` e QR codes por estabelecimento.
- O endpoint público `/api/v1/mobile/companies` foi ampliado para pesquisar também `city` e `state`, reaproveitando `CompanyProfile` e sem migration nova.
- Mensagens de autenticação deixam de orientar o usuário a conferir um código técnico de barbearia.
- PWA sincronizado em `v2718`; Android/iOS build `27018`.

## 2.7.17 — build Android com junction no mesmo drive

- Corrigida a falha `this and base files have different roots` do React Native Codegen, provocada quando o CLI era resolvido em `P:\...` e os módulos autolinkados permaneciam em `D:\...`.
- Removida a estratégia de build por unidade `SUBST`; o gerador agora cria um junction NTFS curto diretamente no mesmo drive do projeto, preferencialmente `D:\P -> ...\PRUMO\mobile`.
- `expo prebuild`, React Native Codegen, Gradle, CMake e Ninja passam a executar pelo mesmo caminho curto, evitando raízes diferentes e reduzindo os caminhos de objetos nativos.
- Aliases `SUBST` legados que apontam para este PRUMO são removidos automaticamente; mapeamentos de outros projetos/usuários não são alterados.
- O junction escolhido é persistido em `%USERPROFILE%\.prumo\android\build-junction.txt`, validado antes de reutilizar e nunca sobrescreve pasta real existente.
- Caches `.cxx` são renovados uma única vez na migração `junction-v1`; dependências, Gradle cache e assinatura persistente são preservados.
- O fingerprint nativo foi atualizado para `junction-v1`, garantindo um único prebuild de migração e retomando o build incremental nas execuções seguintes.
- PWA sincronizado em `v2717`; Android/iOS build `27017`.

## 2.7.16 — Expo prebuild compatível com alias curto no Windows

- Corrigida a falha `Couldn't find "package.json" up from path "P:\\"` do `expo-modules-autolinking` quando o prebuild era iniciado na raiz da unidade `SUBST`.
- `expo prebuild` agora executa pelo caminho físico de `mobile`; apenas Gradle/CMake/Ninja usam o alias curto, exatamente onde o limite de 260 caracteres precisa ser evitado.
- A unidade curta agora aponta para a raiz do PRUMO e o `assembleRelease` roda em `P:\mobile\android` (ou outra letra livre), evitando a raiz lógica problemática e mantendo o workaround do Ninja.
- O alias legado da 2.7.15, que apontava diretamente para `mobile`, é detectado, removido e recriado automaticamente apontando para a raiz do PRUMO.
- Android Studio passa a abrir o projeto pelo alias curto para preservar o mesmo comportamento em builds manuais.
- Esquema do caminho curto e do toolchain incrementados para renovar uma única vez caches nativos potencialmente gravados com a estratégia anterior.
- Versão sincronizada em `2.7.16`, Android/iOS build `27016` e cache PWA `v2716`.

## 2.7.15 — build Android protegido contra limite de 260 caracteres no Windows

- Corrigida a falha nativa `Filename longer than 260 characters` do Ninja/CMake ao compilar o codegen do `react-native-gesture-handler` em projetos armazenados em caminhos longos.
- O gerador Mobile cria/reutiliza automaticamente uma unidade virtual curta via `SUBST` (preferencialmente `P:`), apontando para `mobile`, sem mover ou copiar o projeto.
- `expo prebuild`, Gradle e CMake passam a executar pelo alias curto, reduzindo drasticamente os caminhos de objetos nativos.
- A primeira migração para o caminho curto remove somente caches `.cxx` conhecidos que podem conter caminhos absolutos antigos; `node_modules`, Gradle cache, JKS e fontes são preservados.
- A unidade escolhida fica registrada em `%USERPROFILE%\.prumo\android\build-drive.txt` e é reaproveitada nas próximas compilações; letras já ocupadas nunca são sobrescritas.
- O fingerprint nativo recebeu schema próprio para forçar um único `expo prebuild` após esta mudança e depois voltar ao modo incremental.
- Mantidas as otimizações de dependências, daemon/build cache, ABIs ARM, assinatura persistente e publicação automática Hostinger.
- Versão sincronizada em `2.7.15`, Android/iOS build `27015` e cache PWA `v2715`.

## 2.7.14 — fingerprint compatível com package-lock v3 no PowerShell 5.1

- Corrigida a causa real do erro imediato `o valor do argumento "name" não é válido`: o Windows PowerShell 5.1 não consegue converter com `ConvertFrom-Json` o objeto `packages` do `package-lock.json` v3 porque ele contém a chave raiz vazia `""`.
- O fingerprint de dependências deixa de desserializar o `package-lock.json`; o lockfile passa a ser normalizado como texto bruto, neutralizando apenas as duas ocorrências da versão do aplicativo raiz.
- A otimização permanece: bump de `2.7.x` sem alteração do grafo npm não força `npm ci`, mas qualquer mudança real no lockfile altera o fingerprint.
- Removido também o último uso de `PSObject.Properties['Success']` no diagnóstico profundo do Gradle, evitando a mesma classe de incompatibilidade no PowerShell 5.1.
- Adicionada regressão para proibir `ConvertFrom-Json` do `package-lock.json` dentro do gerador Mobile.
- Versão sincronizada em `2.7.15`, Android/iOS build `27015` e cache PWA `v2715`.

## 2.7.13 — compatibilidade do fingerprint com Windows PowerShell 5.1

- Corrigido erro imediato `o valor do argumento "name" não é válido` no gerador Mobile ao calcular o fingerprint de dependências no Windows PowerShell 5.1.
- O cálculo incremental não usa mais o indexador `PSObject.Properties['nome']` para propriedades opcionais ausentes; a leitura agora é explícita e compatível com PowerShell 5.1.
- Dependências opcionais ausentes em `package.json` e campos opcionais do `package-lock.json` passam a ser tratados como ausência válida, sem interromper o build.
- Mantidas as otimizações da 2.7.12: reutilização de `node_modules`, projeto Android incremental, Gradle daemon/build cache e preflights pesados opcionais.
- Adicionada regressão estática para impedir a volta do indexador incompatível na rotina de fingerprint.
- Cache PWA e assets sincronizados em `v2715`; Android/iOS build `27015`.

## 2.7.12 — correção do retorno Gradle no PowerShell 5.1

- Corrigido o erro `A propriedade 'Success' não foi encontrada neste objeto` no diagnóstico Gradle: as linhas de `stdout/stderr` deixam de vazar pelo pipeline de retorno de `Invoke-GradleDetailed`.
- O executor Gradle agora imprime o console via `Write-Host`, grava o log completo e retorna somente um objeto estruturado com `Success`, `ExitCode` e `Log`.
- O modo de diagnóstico profundo normaliza explicitamente o resultado antes de consultar `.Success`, mantendo compatibilidade com Windows PowerShell 5.1.
- Preservadas as otimizações da 2.7.11: sem bundle Metro duplicado, sem preflight Java no caminho normal, `node_modules` reaproveitável e build Gradle incremental.
- Cache PWA e assets CSS/JS sincronizados em `v2712`.
- Versão sincronizada em `2.7.12`, Android/iOS build `27012`.

## 2.7.11 — build Android incremental e publicação mais rápida

- O fingerprint de dependências passou a ignorar apenas o número da release: trocar `2.7.x` sem alterar o grafo npm não executa mais `npm ci` desnecessariamente.
- `node_modules` existente e íntegro migra automaticamente para o novo fingerprint sem reinstalar centenas de pacotes.
- O build release normal não executa mais um `expo export` completo antes do Gradle nem um `compileReleaseJavaWithJavac` separado; ambos ficaram disponíveis somente no modo de diagnóstico profundo (`PRUMO_MOBILE_DEEP_PREFLIGHT=1`).
- O projeto Android gerado recebe fingerprint de configuração e pode ser reaproveitado entre tentativas/releases quando a configuração nativa não mudou; `versionName` e `versionCode` são sincronizados sem novo `expo prebuild`.
- Caches compilados dos plugins React Native/Expo deixam de ser apagados em toda execução e só são renovados quando o toolchain realmente muda.
- Gradle passa a reaproveitar daemon, build cache e paralelismo no build local.
- APK release compila apenas `armeabi-v7a` e `arm64-v8a`; ABIs x86/x86_64 continuam disponíveis no debug para emuladores.
- Mantido log detalhado do Gradle e diagnóstico completo sob demanda, sem penalizar a rotina normal.
- Versão sincronizada em `2.7.11`, Android/iOS build `27011` e cache PWA `v2711`.

## 2.7.10 — diagnóstico real do Gradle e preflight Android no Windows

- O build Android passa a capturar `stdout` + `stderr` completos do Gradle em log dedicado, executando com `--console=plain --stacktrace`; em falha, a Central mostra automaticamente o bloco `What went wrong`/`Caused by` em vez de apenas `BUILD FAILED`.
- Adicionado preflight `:app:compileReleaseJavaWithJavac` antes do `assembleRelease`, reduzindo o tempo para detectar problemas de JDK/SDK/AGP.
- O bundle JavaScript/Expo é validado antes do Gradle com `expo export`, evitando descobrir erros de Metro somente no final da compilação nativa.
- O gerador prioriza JDK 17 para React Native 0.86/Expo SDK 57 e só usa JDK superior como fallback com aviso explícito.
- Android SDK Platform 36, Build-Tools 36.0.0 e NDK 27.1.12297006 passam por validação prévia; estruturas acidentalmente aninhadas `android-36/android-36` e `ndk/<versao>/<versao>` são reparadas automaticamente quando o arquivo canônico está ausente.
- A Central alerta quando `Android SDK Command-line Tools (latest)` não está instalado, cenário compatível com o aviso de SDK XML divergente observado no Windows.
- O cache Gradle isolado recebeu novo schema para renovar bytecode/cache após a mudança de toolchain.
- Versão sincronizada em `2.7.10`, Android/iOS build `27010` e cache PWA `v2710`.

## 2.7.9 — correção do bundle release e dependências Expo

- `expo-application ~57.0.2` voltou a ser dependência direta porque `expo-notifications 57.0.13` o importa no bundle de notificações; isso corrige o erro `Unable to resolve module expo-application` no `assembleRelease`.
- `package.json` e `package-lock.json` foram sincronizados com a dependência nativa necessária.
- O gerador Mobile valida módulos Expo críticos antes do prebuild/Gradle, evitando descobrir dependências ausentes somente depois de vários minutos de compilação.
- Builds `release` e `publish` definem `NODE_ENV=production` antes do Expo prebuild/Metro.
- Versão sincronizada em `2.7.9`, Android/iOS build `27009` e cache PWA `v2709`.

## 2.7.8 — correção definitiva do toolchain Gradle/React Native no Windows

- Removido o workaround legado que apagava o bloco `foojay-resolver-convention` de `@react-native/gradle-plugin`; React Native 0.86.2 volta a usar o plugin oficial `1.0.0`.
- Gradle Wrapper do Android local é validado/fixado em `9.3.1`, combinação esperada pelo React Native 0.86.2/Expo SDK 57.
- Builds Android passam a usar `GRADLE_USER_HOME` persistente e isolado em `%USERPROFILE%\.prumo\gradle`, evitando cache Kotlin/Gradle contaminado por outros projetos ou versões.
- Quando o toolchain homologado muda, somente os caches internos do Gradle do PRUMO são limpos; distribuições baixadas podem ser reaproveitadas.
- `assembleDebug` e `assembleRelease` executam sem configuration cache para reduzir incompatibilidades de scripts Kotlin incluídos.
- O reparador Android restaura automaticamente instalações `node_modules` que tenham recebido o workaround antigo, sem exigir reinstalação dos 559 pacotes.
- Versão sincronizada em `2.7.8`, Android/iOS build `27008` e cache PWA `v2708`.

## 2.7.7 — validação de JKS/EAS e preservação definitiva da assinatura

- Corrigido o erro em branco ao importar/validar uma keystore existente no Windows PowerShell 5.1: a saída do `keytool` passa a ser capturada pelo código de retorno, sem transformar `stderr` em exceção vazia.
- A validação agora identifica separadamente **senha do keystore**, **alias** e **senha da chave/alias**, informando exatamente qual etapa falhou e exibindo um resumo seguro do diagnóstico do `keytool`.
- A senha privada da chave passa a ser validada de verdade por uma importação temporária e não destrutiva para PKCS12; a keystore original nunca é alterada.
- Uma JKS/EAS escolhida dentro da pasta do projeto é validada e depois copiada para `%USERPROFILE%\.prumo\android`, evitando perder a assinatura ao substituir o ZIP do PRUMO.
- Se `prumo-release.jks` persistente já existir com outro conteúdo, o importador não sobrescreve a chave: cria uma cópia persistente com nome próprio.
- O tratamento final de erro ganhou fallback e nunca mais deve exibir apenas `[ERRO]` sem mensagem.
- Versão sincronizada em `2.7.7`, Android/iOS build `27007` e cache PWA `v2707`.

## 2.7.6 — assinatura sem falso erro e Central Mobile simplificada

- `Validar assinatura Android` deixa de lançar exceção quando a assinatura ainda não existe; a própria validação abre o assistente de primeira configuração e, ao terminar, valida a chave criada/recuperada.
- Erros reais de assinatura agora são exibidos em formato limpo (`[ERRO] ...`) sem stack trace bruto do PowerShell.
- `mobile signing` passa a abrir o mesmo assistente seguro usado pelo build oficial: reutilizar chave anterior/EAS ou criar a primeira chave oficial.
- O menu Mobile foi simplificado: a rotina principal mantém o build/publicação automática na opção `[5]`, enquanto assinatura, EAS e operações manuais da Hostinger ficam em `Ferramentas avançadas`.
- Nenhuma configuração existente de assinatura é sobrescrita automaticamente.
- Versão sincronizada em `2.7.6`, Android/iOS build `27006` e cache PWA `v2706`.

## 2.7.5 — assinatura Android integrada ao fluxo automático

- `mobile publish` e `mobile release` não exigem mais executar `mobile signing` previamente; o próprio gerador chama o modo `ensure`.
- Se `%USERPROFILE%\.prumo\android\signing.env` já existir e for válido, a mesma assinatura é reutilizada sem perguntas.
- No primeiro build oficial, a Central oferece usar a chave anterior/EAS ou criar automaticamente a primeira chave oficial do PRUMO.
- A criação automática gera senha forte aleatória, grava keystore + configuração fora do projeto e não exibe as credenciais no console ou log.
- Configuração existente porém inválida nunca é sobrescrita automaticamente, evitando perda da capacidade de atualizar APKs já instalados.
- O assistente informa que APK assinado por outra chave precisa ser desinstalado uma única vez caso seja adotada uma nova chave oficial.
- Versão sincronizada em `2.7.5`, Android/iOS build `27005` e cache PWA `v2705`.

## 2.7.4 — publicação Mobile tolerante a backend atrasado

- O fluxo `mobile publish` não interrompe mais a compilação quando a API de produção está atrasada.
- Se a API não estiver alinhada, o APK release é gerado e enviado para a Hostinger, mas `latest.json` é preservado; nenhum usuário recebe uma atualização incompatível.
- Adicionada ativação posterior sem recompilar: `PRUMO.bat mobile hostinger-activate`.
- A ativação valida novamente `/health/ready`, `/api/v1/mobile/status` e as rotas de autenticação antes de publicar `latest.json`.
- O publicador Hostinger ganhou os modos `stage` e `activate`, e confirma que o `PRUMO.apk` remoto corresponde ao pacote local antes da ativação.
- A publicação manual também segue o mesmo comportamento seguro: backend atrasado prepara o APK, mas não anuncia a versão.
- Versão sincronizada em `2.7.4`, Android/iOS build `27004` e cache PWA `v2704`.


## 2.7.3 — APK oficial local e publicação Hostinger em uma etapa

### Added
- Fluxo `PRUMO.bat mobile publish` para gerar APK release local assinado, preparar o canal de atualização e publicar automaticamente na Hostinger.
- `PRUMO.bat mobile release` para gerar o mesmo APK oficial sem publicar.
- Configurador de assinatura Android persistente em `scripts/configure-android-signing.ps1`, com ações para configurar chave existente, validar e criar uma nova chave somente quando necessário.
- Assinatura fica fora do projeto em `%USERPROFILE%\.prumo\android`, permitindo trocar o ZIP sem perder a configuração.
- Scripts npm `build:android:release` e `publish:android:hostinger` reutilizam o mesmo `mobile/scripts/Gerar-Apk.ps1`.

### Changed
- O gerador Mobile local agora suporta `assembleRelease` com keystore persistente e continua usando a mesma cadeia de prebuild/JDK/SDK/typecheck do APK debug.
- A opção principal de distribuição na Central passa a ser **Gerar APK oficial + publicar na Hostinger — automático**; EAS continua disponível como alternativa e para AAB.
- O publicador automático verifica a API de produção antes de anunciar a nova versão e publica `latest.json` somente depois do APK.
- Versão sincronizada em `2.7.3`, Android/iOS build `27003` e cache PWA `v2703`.

### Safety
- A Central não gera silenciosamente uma nova chave: se uma versão já instalada foi assinada pelo EAS, é obrigatório configurar a mesma keystore para preservar atualizações sobre a instalação existente.
- Keystore e senhas não entram no projeto, ZIP ou Git.

## 2.7.2 — Central Windows e Mobile no padrão operacional unificado

- `PRUMO.bat` reorganizado no fluxo Mobile seguindo o padrão operacional consolidado do MegaMonetis, sem trocar a tecnologia React Native/Expo do PRUMO.
- Nova automação `mobile/scripts/Gerar-Apk.ps1`: dependências, lockfile, typecheck, JDK/Android SDK, Expo prebuild, APK debug, Android Studio, EAS e limpeza passam por uma única rotina com logs em `mobile/logs`.
- APK debug local passa a ser organizado em `mobile/dist` com SHA-256, mantendo `dist/mobile` exclusivamente como pacote final de atualização da Hostinger.
- A Central ganhou acesso direto a `mobile/logs` (`PRUMO.bat mobile logs`) para diagnóstico sem navegar manualmente pelas pastas.
- Comandos diretos `PRUMO.bat mobile check|start|debug|studio|eas|aab|clean` adicionados, preservando os aliases anteriores.
- Canal Hostinger centralizado em `scripts/publish-mobile-hostinger.ps1`, com ações configurar, testar, publicar e listar e suporte a FTP, FTPS ou SFTP.
- Teste Hostinger envia arquivo temporário, valida a mesma URL HTTPS pública e tenta layouts comuns de diretório remoto antes de gravar o caminho correto no `.env`.
- Publicação envia `latest.json` por último, valida tamanho remoto/HTTPS e mantém senha fora do projeto.
- `prepare_mobile_distribution.mjs` passa a reutilizar `PRUMO_MOBILE_RELEASE_BASE_URL` do `.env` em vez de depender de URL paralela.
- Removidos o publicador Node/`basic-ftp` e o `scripts/package.json`; não há duas rotinas concorrentes de publicação.
- Versão sincronizada em `2.7.2`, Android/iOS build `27002` e cache PWA `v2702`.

## 2.7.1 — alinhamento Web/API, diagnóstico de produção e responsividade SaaS

### Added
- Endpoint público `GET /api/v1/mobile/status` para informar versão/revisão da API usada pelo aplicativo.
- Diagnóstico remoto na Central Windows (`api-prod`) que compara `/health/ready`, status Mobile, catálogo e rotas de autenticação com a versão local.
- Código da barbearia usado pelo aplicativo passa a ser exibido explicitamente na Administração da plataforma.

### Changed
- Administração SaaS reaproveita o drawer Mobile já existente no PRUMO; a sidebar desktop não ocupa mais a tela pequena.
- Tabela de empresas mantém a mesma fonte de dados, mas vira cards legíveis no celular; filtros, onboarding e edição dos planos se adaptam a telas estreitas.
- Busca pública de empresas do Mobile aceita nome ou slug.
- Versão sincronizada em `2.7.1`, Android/iOS build `27001` e cache PWA `v2701`.

### Fixed
- Aplicativo deixa de mostrar o erro técnico `The route api/v1/mobile/... could not be found` e orienta corretamente quando a Web/API publicada está atrasada.
- Preparo de distribuição Android avisa quando o backend em produção não corresponde à base local, reduzindo risco de publicar APK antes do Laravel.
- Menu da Administração em telas pequenas deixa de consumir grande parte da página e passa a usar a mesma infraestrutura de drawer do restante do sistema.

## 2.7.0 — inteligência, conversação, reputação e PIX integrado
- Corrigido o lockfile do Mobile: removidas dependências OAuth antigas que deixaram de ser usadas e sincronizado `expo-web-browser`; a Central agora também recupera automaticamente `package-lock.json` incompatível antes de repetir `npm ci`.
- Corrigida a publicação Hostinger no Windows: removido o pipe PowerShell → Node que causava `ParserError: EmptyPipeElement`; a senha FTP/FTPS agora é lida de forma oculta diretamente pelo publicador Node, sem ser gravada nem exposta na linha de comando.

### Added
- BI operacional no dashboard Web com ocupação, projeção, ticket, retenção, faltas, cancelamentos, receita por cliente e destaques.
- Indicadores gerenciais reaproveitados no aplicativo operacional para proprietário/administrador.
- Avaliação pós-atendimento no Mobile e reputação média dos profissionais no booking e no aplicativo.
- Atendimento conversacional WhatsApp com estado, idempotência e agendamento usando a disponibilidade e a fila já existentes.
- PIX Mercado Pago opcional por barbearia, com credencial criptografada, idempotência, QR Code e confirmação server-side antes do fechamento da comanda.
- Opção dedicada na Central Windows para republicar um pacote Android já preparado.

### Changed
- Criação de agendamentos de Web, booking público, Mobile e WhatsApp foi concentrada em `AppointmentBookingService`; disponibilidade, limite SaaS, conflito, histórico, lista de espera e confirmação deixaram de ter caminhos paralelos.
- Versão unificada em `2.7.0`, Android/iOS build `27000` e cache PWA `v2700`.
- Dashboard e Mobile de gestão passam a ler os mesmos cálculos de `BusinessInsightService`.
- Mercado Pago da operação da barbearia permanece isolado da credencial usada na cobrança SaaS do PRUMO.

### Fixed
- Reservas do mesmo profissional agora são serializadas no banco antes da checagem de conflito, fechando a janela de corrida entre dois agendamentos simultâneos.
- Cancelamento no Mobile volta a registrar o histórico corretamente em runtime; o controller agora importa explicitamente `AppointmentStatusHistory`.
- Cobrança PIX só pode ser criada com caixa aberto e, enquanto estiver pendente e válida, a comanda fica protegida contra alteração de itens para impedir divergência entre valor cobrado e valor final.
- Instalações novas aceitam o tipo `conversation` já na migration canônica da fila, mantendo o mesmo schema de bancos atualizados.
- Publicação Hostinger não fecha mais silenciosamente no fluxo normal: senha é lida de forma oculta, falhas retornam ao menu, o log é preservado e o upload é validado por nome/tamanho remoto.
- Reenvio Hostinger não exige preparar novamente o APK.
- Evento WhatsApp que falha durante o processamento libera o `message_id` para retry em vez de ficar falsamente marcado como processado.
- Saudação simples no WhatsApp abre o menu, sem iniciar agendamento involuntariamente.

### Tests
- Regressões para BI, avaliação, WhatsApp idempotente, PIX aprovado reutilizando `OrderService` e robustez da Central Windows.

## 2.6.13 — estabilidade, sessão e endurecimento Mobile

### Fixed
- APIs Mobile de cliente e equipe agora respeitam imediatamente suspensão, vencimento e bloqueio da assinatura SaaS, inclusive para sessões já emitidas.
- Busca/criação de horários no Mobile respeita `booking_enabled`; desativar o agendamento online não deixa uma rota alternativa aberta pelo aplicativo.
- Datas do agendamento e da agenda profissional usam o calendário local do aparelho, evitando avançar um dia à noite por conversão UTC.
- Requisições do aplicativo têm timeout e mensagens de falha de rede, evitando telas presas indefinidamente quando a conexão degrada.
- Logout nativo foi unificado: revoga o token do servidor e desativa o push daquele aparelho; removidas chamadas duplicadas que podiam deixar notificações ativas após sair.
- Tokens Expo rejeitados como `DeviceNotRegistered` passam a ser desativados automaticamente no servidor.
- Verificação de atualização Android ganhou timeout e controle de concorrência, evitando verificações penduradas ou alertas sobrepostos.
- Códigos de recuperação de senha da equipe não podem ser emitidos para o administrador global da plataforma.
- Redefinição de senha deixou de expor por 404 se um e-mail inexistente foi informado.
- Verificação de e-mail do cliente não emite nova sessão quando a empresa/assinatura ficou indisponível durante o processo.
- Após entrar na lista de espera pública, a identidade Google temporária é removida da sessão do navegador.
- Cliente Google já cadastrado pode entrar no app mesmo com novos agendamentos desativados; somente novas contas ficam impedidas nesse cenário.
- `ProductionReadinessService` deixou de ler `env()` em runtime e agora respeita `config:cache` ao validar Mercado Pago.
- Publicador Hostinger corrigido para FTPS explícito na porta 21 por padrão; FTPS implícito na 990 e FTP simples continuam disponíveis de forma explícita.

### Changed
- Versão unificada em `2.6.13`, Android/iOS build `26013` e cache PWA `v2613`.
- Publicação Android recomenda FTPS por padrão e alerta quando FTP sem criptografia é escolhido.
- Sessões Mobile expiradas ou corrompidas são removidas do SecureStore na inicialização.

### Tests
- Adicionadas regressões para bloqueio SaaS no Mobile, agendamento online desativado, logout/push, token Expo inválido, reset de plataforma e leitura de configuração de pagamento.

## 2.6.12 — Google no Web/Mobile e atualização própria

### Added
- Login/cadastro Google para clientes no aplicativo nativo e na página pública de agendamento.
- Entrada Google para proprietários e equipe no aplicativo, vinculada aos acessos autorizados no painel Web.
- Ponte OAuth Mobile pelo backend: o APK recebe apenas um código temporário de uso único, sem segredo Google embarcado.
- Canal de atualização Android em `updates.megaonline.app.br/android/prumo-app`, com consulta ao abrir/retomar o aplicativo.

### Changed
- Versão unificada em `2.6.12`, sem sufixos de pré-lançamento, com Android/iOS build `26012`.
- Pacote de distribuição usa o nome estável `PRUMO.apk`, sem versão no nome do arquivo.
- Página pública preenche dados Google também na lista de espera.
- Configuração FTP da publicação Android foi consolidada no `.env` principal; o `.env.hostinger-mobile.example` foi removido.

### Fixed
- A mesma conta Google de cliente pode existir em empresas diferentes sem conflito de unicidade.
- Agendamento público mantém o mesmo cliente vinculado ao Google após o preenchimento do WhatsApp, evitando cadastros duplicados.
- Falhas/cancelamentos no Google público retornam à página da empresa em vez de cair em 404.
- Verificação de atualização evita alertas duplicados quando a abertura e o retorno ao primeiro plano ocorrem ao mesmo tempo.

## 2.6.11 — Build APK local compatível com Gradle

- corrigida a falha do plugin de resolução automática de toolchains durante o build local do React Native;
- a Central agora exige um JDK completo, valida Java 17 ou superior e informa a versão localizada;
- o ajuste é aplicado somente ao ambiente local; o projeto EAS e suas credenciais permanecem inalterados;
- removida a configuração de tema que gerava aviso de dependência ausente durante o `expo prebuild`.

## 2.6.10 — Compatibilidade com TypeScript 6

### Fixed
- Removida a opção obsoleta `baseUrl` do TypeScript; os aliases usam caminhos explicitamente relativos ao `tsconfig.json`.
- Validação Mobile deixa de reinstalar todas as dependências após simples mudança de versão quando `npm ls` confirma o ambiente íntegro.

### Notes
- O aviso de `uuid` vem de uma dependência transitiva das ferramentas nativas e não deve ser corrigido com `npm audit fix --force`.

## 2.6.9 — APK local no Windows

### Added
- Build local de APK de homologação pela Central Windows e pelo script `build:android:local`.
- Diagnóstico de Java, Android SDK e Platform Tools antes de iniciar o Gradle.
- Cópia automática do APK final para `dist/mobile-local` com identificação da release.

### Changed
- Menu Mobile reorganizado para manter builds locais e EAS como caminhos independentes.
- Documentação diferencia a chave local de desenvolvimento da assinatura usada em distribuição pública.

## 2.6.8 — Conexão WhatsApp universal

### Added
- Conectores neutros para webhook padrão, API HTTP configurável e API oficial.
- Autenticação Bearer, cabeçalho personalizado ou conexão sem autenticação para APIs HTTP.
- Mapeamento dos campos de telefone, mensagem, referência e instância sem dependência de fornecedor.
- Modelos aprovados por tipo de automação na API oficial e teste seguro de conexão.

### Security
- Tokens permanecem criptografados e nunca são reapresentados no formulário.
- Endpoints exigem HTTPS e conexões a endereços privados, reservados ou locais são bloqueadas.
- Cada envio recebe referência única para idempotência e mantém auditoria da resposta.

## 2.6.7 — Expediente com salvamento automático

### Changed
- Expediente semanal salva cada alteração diretamente no interruptor ou no campo de horário, sem botão de confirmação por linha.
- Alterações rápidas são enfileiradas para que a gravação mais recente prevaleça sem desfazer os demais dias.
- Rótulos antigos de versão foram removidos da interface e das rotinas operacionais.

### Fixed
- API de expediente agora responde em JSON nas gravações automáticas e mantém o redirecionamento nos envios tradicionais.
- Versão canônica e builds Mobile sincronizados com a release atual.

## 2.6.6 — Distribuição Android própria

### Added
- Verificação nativa de atualizações publicadas no domínio do PRUMO.
- Preparador de APK para Hostinger com página de download, manifesto, tamanho e SHA-256.
- Nova opção na Central Windows para preparar um APK baixado do EAS para publicação.

### Fixed
- Splash migrado para o plugin compatível com o Expo atual.
- TypeScript alinhado à versão exigida pelo SDK, eliminando as duas falhas do Expo Doctor.
- Documentado o conflito de assinatura que causa “App não instalado” ao substituir builds antigos.

## 2.6.5 — Build Android no Windows

### Fixed
- A Central Windows não solicita mais que o EAS instale o APK automaticamente no emulador após o build, evitando o comando inválido `ll` no Windows.
- Builds são enviados em modo assíncrono e terminam corretamente após exibir o link de acompanhamento.
- Definida a origem local da versão do aplicativo, removendo o aviso futuro do EAS.
- Projeto vinculado à conta EAS oficial já criada para o PRUMO.

## 2.6.4 — Jornada operacional nativa

### Added
- Recuperação de senha por código de e-mail para clientes e equipe.
- Comanda nativa para adicionar serviços e produtos, escolher pagamento e concluir atendimento.
- Registro de dispositivos, notificações push, lembretes e atalhos para a tela relacionada.
- Configuração externa do projeto EAS por ambiente, sem gravar credenciais no código.
- Testes das novas jornadas de acesso, checkout e dispositivos.

### Changed
- Todos os testes com versões ou codinomes no nome do arquivo foram renomeados por finalidade funcional.
- Documentação e validação passaram a usar os novos nomes legíveis.

## 2.6.3 — Organização e identidade Mobile

### Changed
- Documentação consolidada em índice, notas da release atual e roadmap de pendências.
- Ícone e splash do aplicativo nativo alinhados ao ícone canônico do projeto.
- Foreground adaptativo Android separado para evitar recorte incorreto da marca.
- Build Android e iOS incrementado para `26003`.

### Removed
- Relatórios históricos avulsos e notas redundantes da raiz do projeto.

## 2.6.2 — Hotfix do build Android

### Fixed
- Builds APK/AAB não dependem mais de uma instalação global do comando `eas`.
- Scripts Mobile executam automaticamente a versão atual do EAS CLI via `npx`.
- Central Windows orienta login Expo e configuração das credenciais no primeiro build.

## 2.6.1 — Experiência por perfil

### Added
- Um único aplicativo nativo com entrada separada para cliente e profissional.
- Área profissional com Hoje, Agenda, Comissão e Conta.
- Ações rápidas para receber cliente, iniciar atendimento e registrar falta.
- Tokens independentes e revogáveis para usuários da equipe.
- Isolamento da agenda do barbeiro pelo vínculo com o profissional.
- Opção “Qualquer disponível” no agendamento do cliente.
- Atalhos “Agendar novamente” e repetição do último serviço.

### Changed
- Navegação e conteúdo agora são definidos pelo perfil autenticado.
- O cliente agenda em quatro passos com menos decisões obrigatórias.
- O profissional vê somente informações necessárias à operação diária.

## 2.5.2 — Aplicativo nativo do cliente

### Added
- Aplicativo React Native/Expo para Android e iOS, sem WebView.
- Cadastro e login do cliente com confirmação de e-mail e tokens revogáveis.
- Início, agendamento, histórico/cancelamento, benefícios e perfil em telas nativas.
- API Laravel versionada e isolada por empresa/cliente.
- Builds de homologação e produção com EAS.

### Fixed
- Agenda reorganizada antes de a sidebar comprimir a grade em notebooks e desktops menores.
- Campos de data/hora dos bloqueios passam a respeitar a largura do card, sem vazamento lateral.
- Grade diária mantém a rolagem horizontal contida e utilizável em telas pequenas.
- Validação garante que o OAuth Google nativo do PRUMO não use o endpoint local do Supabase.
- Corrigido o carregamento das rotas de portal, financeiro e suporte SaaS.
- Removida a exposição pública acidental da rota Enterprise.
- Corrigida a homologação, que ainda bloqueava a release exigindo a v1.2.5.
- Sincronizados Web, PWA, Android, documentação e identificação visual.
- Corrigido o MRR para considerar somente assinaturas ativas.
- Substituídos indicadores fixos do financeiro e suporte por dados reais.

### Security
- Webhooks do Mercado Pago agora rejeitam assinatura expirada/reutilizada.
- Pagamentos só ativam assinatura quando moeda e valor coincidem com o checkout local.
- Token ausente também bloqueia consultas de pagamento recebidas pelo webhook.

### Tests
- Adicionadas regressões de autorização Enterprise e integridade do webhook de pagamento.

## 2.4.1 — Enterprise Platform

### Added

#### Enterprise Security
- Estrutura inicial de segurança Enterprise.
- Controle de sessões e preparação para gestão de dispositivos.
- Serviços de validação operacional.

#### Operação SaaS
- Health Check Enterprise.
- Estrutura de monitoramento operacional.
- Base para rotinas automáticas.

#### Financeiro SaaS
- Estrutura inicial de faturas.
- Preparação para ciclo de cobrança recorrente.
- Base para evolução de recuperação de pagamentos.

#### Atendimento
- Estrutura inicial de chamados de suporte.

### Changed
- Padronização da versão do projeto para 2.4.1.
- Sincronização dos identificadores de versão.
- Organização do histórico de releases.

### Fixed
- Correção de divergências entre versão exibida e versão real do sistema.

---

## Histórico anterior

As versões anteriores permanecem registradas abaixo como histórico de evolução do produto.
