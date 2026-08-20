## 1.1.4 - 2026-08-20

### Corrigido
- Backup privado agora possui fallback compatível com hospedagens compartilhadas como Hostinger, onde `proc_open` ou `mysqldump` podem estar indisponíveis.
- O comando `prumo:backup` continua gerando manifesto com SHA-256 e passa a usar exportação via PDO quando necessário.
- Production Check deixa de depender exclusivamente de ferramentas do sistema operacional para validar backups.

### Compatibilidade
- Migrations 001–012 preservadas sem alteração.
- Sem alteração de banco de dados.
- Compatível com MariaDB/MySQL em ambiente local e Hostinger.

### Versão
- Web/PWA/Mobile sincronizados em 1.1.4.

## 1.1.3 - 2026-08-20

### Corrigido
- Removida a dependência `laravel/socialite` adicionada na v1.1.0 sem sincronização do `composer.lock`, causa do erro `Required package "laravel/socialite" is not present in the lock file` no Windows.
- Login/cadastro Google passa a usar OAuth 2.0 + OpenID Connect diretamente pelo backend Laravel, preservando vinculação por e-mail, cadastro de nova barbearia, `state` anti-CSRF e consulta ao `userinfo`.
- `PRUMO.bat` valida `composer.json` x `composer.lock` antes da instalação quando o lock existe e não executa `composer update` automaticamente.
- Corrigida a verificação de `mobile\node_modules` no diagnóstico geral da Central Windows.

### Compatibilidade
- Migrations 001–012 preservadas sem alteração.
- O `composer.lock` existente antes da inclusão do Socialite volta a ser compatível com o `composer.json` atual.
- Instalações novas sem lock continuam suportadas: `composer install` resolve as dependências e cria o lock local.

### Versão
- Web/PWA/Mobile sincronizados em 1.1.3.
- Android versionName 1.1.3 / versionCode 22.
- Cache PWA `prumo-shell-v113`.

## 1.1.2 - 2026-08-20

### Corrigido
- `PRUMO.bat` nao encerra mais imediatamente ao abrir: o bootstrap agora possui entrada protegida por `goto :BOOTSTRAP`, sem `exit /b` solto antes do menu.
- Criada a subrotina `CLEAN_OBSOLETE_PROJECT_FILES_SILENT`, que era chamada na v1.1.1 mas nao existia.
- Removidos caracteres de controle ocultos que corrompiam caminhos de backup, Android, autoload e `validate_release.php`.
- Gate de release passa a validar labels duplicadas/ausentes, caracteres de controle e o entrypoint da Central Windows.

### Documentacao
- `README.md` refeito em formato profissional, com menu, arquitetura, recursos, tecnologias, requisitos, inicio rapido, Mobile, Google OAuth, producao, seguranca e indice da documentacao.

### Versao
- Web/PWA/Mobile sincronizados em 1.1.2.
- Android versionName 1.1.2 / versionCode 21.
- Cache PWA `prumo-shell-v112`.
- Nenhuma migration nova; permanecem 12 migrations.

## 1.1.1 - 2026-08-20

### Organização

- `PRUMO.bat` passa a seguir a Central Windows do MegaMonetis, com menu principal por áreas, submenus e comandos diretos.
- `VERSION` passa a ser a referência de versão exibida pelo BAT, junto com caminho do projeto e branch Git.
- O launcher unificado concentra Web, banco, qualidade, Mobile, produção/SaaS, backup, Google, Git/atalhos e diagnóstico.
- A Central remove silenciosamente nomes conhecidos de launchers antigos, preservando apenas `PRUMO.bat`.
- `docs/` foi consolidado em documentação canônica com índice próprio; 20 arquivos `UPDATE_v*.md` e `INSTALACAO.md` redundantes foram removidos.
- `COMMIT.txt` e `VALIDACAO.md` deixam de fazer parte da árvore do projeto e continuam apenas como artefatos externos de cada entrega.
- Snapshots SQL históricos foram removidos; `database/schema/prumo.sql` passa a ser o único snapshot de referência, enquanto migrations seguem como fonte de verdade.
- README foi reescrito para apontar apenas para a documentação atual.

### Versões

- Web/PWA/Mobile sincronizados em 1.1.1.
- Android versionName 1.1.1 / versionCode 20.
- Cache PWA `prumo-shell-v111`.

## 1.1.0 - 2026-08-20

### Adicionado

- Login e cadastro com Google usando Laravel Socialite 5.29.
- Fluxo de vinculação automática para usuários existentes pelo e-mail Google.
- Cadastro self-service para novo owner com barbearia, unidade principal e plano Starter em trial.
- Campos `google_id`, `google_avatar_url` e `google_linked_at` em usuários pela migration 012.
- Documentação `docs/GOOGLE_LOGIN.md` com redirect URIs local e produção.

### Corrigido

- Backdrop mobile fechado deixa de capturar cliques invisivelmente; drawer usa `pointer-events`, `visibility`, `hidden` e `inert` de forma defensiva.
- Ambiente local remove service worker/cache PRUMO para evitar JS/CSS antigo durante homologação.
- Service worker de produção usa network-first para CSS/JS e cache `prumo-shell-v110`.
- `PRUMO.bat` instala Socialite quando `vendor` existe mas a dependência nova ainda não está presente.
- Web/PWA/Mobile sincronizados em 1.1.0, Android versionCode 19.

## 1.0.8 - 2026-08-20

### Corrigido

- Corrigido `ParseError` da tela Financeiro; a view foi reestruturada para evitar diretivas Blade compactadas/ambíguas e passa a compilar antes do start.
- Corrigido `Undefined array key "appointment"` em Minha conta; a tela agora consome dinamicamente o contrato atual do `OnboardingService`.
- Corrigido `@endsection` aparecendo literalmente no topo de Clientes ao separar a diretiva customizada de permissão da diretiva Blade de seção.
- `PRUMO.bat` passa a executar `php artisan view:cache` após migrations e aborta o start quando houver erro de compilação Blade.
- Adicionado `ViewContractsV108Test` cobrindo `/financeiro`, `/conta` e `/clientes`.
- Sem migration ou alteração de schema.
- Web/PWA/Mobile sincronizados em 1.0.8, Android versionCode 18 e cache PWA `prumo-shell-v108`.

## 1.0.7 - 2026-08-19

### Corrigido

- Corrigida a migration 008 no MariaDB/MySQL: o índice automático `waitlist_entries_company_id_status_desired_from_desired_until_index` excedia o limite de 64 caracteres e causava erro 1059.
- O índice da lista de espera passa a usar o nome curto `waitlist_company_status_dates_idx`.
- A migration 008 agora é retomável após falha parcial: detecta colunas/tabelas/índices já criados e completa somente o que estiver faltando, sem exigir apagar o banco ou refazer migrations 001–007.
- Índices de `message_outbox` passam a ter nomes explícitos e curtos, alinhados ao schema de referência.
- Adicionado gate de regressão para impedir novo índice automático acima do limite suportado pelo MariaDB.
- Web/PWA/Mobile sincronizados em 1.0.7, Android versionCode 17 e cache PWA `prumo-shell-v107`.

## 1.0.6 - 2026-08-19

### Corrigido

- Corrigido o preflight Laravel/PDO que falhava após criar `prumo_app` com `SQLSTATE[42000] [1064]` na consulta `SELECT CURRENT_USER() AS current_user, DATABASE() AS current_database`.
- `CURRENT_USER()` foi preservado para validar a conta efetivamente autenticada, mas os aliases foram trocados para `authenticated_account` e `selected_database`, evitando conflito do parser do MariaDB 12.3.
- O hotfix não recria usuário, não pede novamente a senha administrativa quando `prumo_app` já está válido e não altera migrations/schema.
- Web/PWA/Mobile sincronizados em 1.0.6, Android versionCode 16 e cache PWA `prumo-shell-v106`.

## 1.0.5 - 2026-08-19

### Corrigido

- Corrigida a passagem de argumentos do `mariadb.exe` no Windows PowerShell 5.1 quando `--plugin-dir` aponta para `Program Files`; na v1.0.4 o caminho podia ser truncado para `D:\Program` e o cliente abria a tela de ajuda em vez de autenticar.
- `repair_local_mariadb_auth.ps1` agora usa `System.Diagnostics.ProcessStartInfo`, cota argumentos nativos individualmente e envia o SQL diretamente pelo stdin.
- Adicionado `--no-defaults` como primeiro argumento para isolar o bootstrap de opções locais de `my.ini`.
- Saída `Usage:`/help do cliente passa a ser classificada como erro de invocação, evitando pedir credencial administrativa repetidamente quando a senha nem chegou a ser testada.
- A senha administrativa continua somente em memória e não é colocada na linha de comando; `root` não é alterado.
- Nenhuma migration, tabela ou regra de negócio foi alterada.
- Web/PWA/Mobile sincronizados em 1.0.5, Android versionCode 15 e cache PWA `prumo-shell-v105`.

## 1.0.4 - 2026-08-19

### Corrigido

- Corrigida falha do `repair_local_mariadb_auth.ps1` no Windows PowerShell 5.1 quando `stderr.txt` existia, mas estava vazio: `Get-Content -Raw` podia retornar `$null` e a chamada direta a `.Trim()` interrompia o bootstrap.
- Adicionada leitura segura de stdout/stderr com retorno vazio para arquivo ausente, vazio ou ilegível.
- Falhas de `Start-Process` agora retornam código controlado ao fluxo de bootstrap, sem encerrar o BAT por exceção não tratada.
- O fluxo continua normalmente para a solicitação segura de credencial administrativa quando as tentativas automáticas não autenticam.
- Nenhuma migration, tabela ou regra de negócio foi alterada.
- Web/PWA/Mobile sincronizados em 1.0.4, Android versionCode 14 e cache PWA `prumo-shell-v104`.

## 1.0.3 - 2026-08-19

- Corrige o cenário em que a Web podia continuar abrindo com uma configuração MariaDB antiga e cair em `auth_gssapi_client` mesmo após o hotfix de bootstrap.
- Adiciona `scripts/check_database_connection.php`, que inicializa o próprio Laravel e valida a conexão efetiva usada pela aplicação antes de migrations, Web, Queue ou Scheduler.
- O preflight bloqueia `DB_USERNAME=root` em ambiente local, detecta `DB_URL` sobrescrevendo `DB_*`, identifica GSSAPI/1045 e aciona o reparo somente quando apropriado.
- O reparo local limpa `DB_URL`, grava apenas `prumo_app` e a senha dedicada no `.env`, limpa o cache Laravel e exige nova validação Laravel/PDO antes de continuar.
- `PRUMO.bat` não executa migrations nem abre navegador quando o preflight falha; `[3] Iniciar somente Web` também passa pela preparação/validação do banco.
- Antes de iniciar Web/Queue/Scheduler, o BAT encerra apenas processos antigos do próprio projeto que estejam executando `artisan serve`, `queue:work` ou `schedule:work`, evitando processo antigo com configuração em memória.
- O localizador de `auth_gssapi_client.dll` passou a procurar o plugin recursivamente dentro da instalação MariaDB, além dos diretórios convencionais.
- Em ambiente local, falhas de autenticação MariaDB deixam de exibir o stack trace bruto no navegador e mostram uma página PRUMO orientando o reparo.
- `.env.example` passa a declarar `DB_URL=` vazio para deixar explícito que o ambiente local usa `DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD`.
- Sem migration ou alteração de schema; migrations 001–011 permanecem inalteradas.
- Web/PWA/Mobile sincronizados em 1.0.3, Android versionCode 13 e cache PWA `prumo-shell-v103`.

## 1.0.2 - 2026-08-19

- Corrige o bootstrap local MariaDB quando `root`/conta administrativa exige senha e o primeiro fallback nativo retorna `ERROR 1045`.
- `repair_local_mariadb_auth.ps1` tenta credenciais já configuradas e a identidade Windows atual antes de solicitar intervenção.
- Se ainda necessário, pede usuário administrativo (padrão `root`) e senha com `Read-Host -AsSecureString`, por até 3 tentativas.
- A credencial administrativa fica somente em memória durante o bootstrap e não é gravada no `.env`, argumentos de processo, logs ou arquivos do PRUMO.
- O usuário administrativo não é alterado; o sistema cria/atualiza apenas `prumo_app` com senha aleatória e privilégios em `prumo.*`.
- Mantém as migrations 001-011 e não altera schema/regra de negócio.
- Web/PWA/Mobile sincronizados em 1.0.2, Android versionCode 12.


## 1.0.1 - 2026-08-19

### Corrigido
- Detecta o erro `auth_gssapi_client` do MariaDB no Windows durante a preparacao local.
- Cria automaticamente o usuario dedicado `prumo_app` por meio do cliente nativo MariaDB, preservando o `root`/GSSAPI.
- Atualiza `.env` com credencial aleatoria e privilegios restritos ao banco `prumo`.
- Interrompe a preparacao com orientacao objetiva quando o cliente MariaDB ou a autenticacao administrativa nao estiverem disponiveis.
- Adiciona `docs/TROUBLESHOOTING_MARIADB_WINDOWS.md`.

## 1.0.0 - 2026-08-19
- Release comercial consolidando as fases de fundação, agenda, atendimento, financeiro, CRM, recorrência, automação, SaaS e produção.
- Landing comercial passa a ser a rota `/`, mantendo `/login` separado para clientes.
- Onboarding definitivo por barbearia com perfil público, contato, cidade/UF, texto do booking, status do agendamento online e conclusão auditável.
- Migration 011 cria `company_profiles` e garante planos Starter, Profissional e Rede quando ainda não existirem.
- Booking público respeita a chave `booking_enabled` e passa a exibir informações comerciais configuradas pela barbearia.
- Navegação Web/Mobile refinada com ícones SVG, painel móvel “Mais”, foco visível, skip link e suporte a redução de movimento.
- Páginas próprias 403, 404, 419, 429 e 500 substituem erros genéricos do framework.
- Novo `prumo:commercial-check` combina prontidão de produção com landing, planos, versão comercial e onboarding.
- `PRUMO.bat` adiciona `[18] HOMOLOGACAO COMERCIAL v1.0` e comandos diretos `commercial`/`homologar`.
- Web/PWA/Mobile sincronizados em 1.0.0; Android versionCode 10.

## 0.9.0 - 2026-08-19
- Permissões granulares por função aplicadas no backend e na navegação: owner/admin, recepção e barbeiro.
- Login protegido por rate limit composto por e-mail + IP e limite adicional por IP; sucessos, falhas e logout entram em `security_events`.
- Auditoria de mutações tenant em `tenant_audit_logs`, sem persistir conteúdo de formulários ou senhas.
- Headers de segurança, HSTS em HTTPS e cache `no-store` para páginas autenticadas.
- Fotos de clientes permanecem privadas e recebem validação de formato, 4 MB e até 4096×4096.
- LGPD operacional com exportação JSON e anonimização auditável, preservando histórico financeiro/operacional e bloqueando conflitos ativos.
- Backup privado MariaDB/MySQL via `mysqldump`, manifesto SHA-256, retenção e restore protegido.
- `GET /health/ready`, heartbeat do scheduler e `prumo:production-check` para prontidão do ambiente.
- `PRUMO.bat` adiciona `[15] HOMOLOGACAO DE PRODUCAO`, `[16] Criar backup` e `[17] Restaurar backup local`.
- Produção passa a recomendar sessão segura e criptografada; senha de administrador da plataforma exige 12+ caracteres com complexidade.
- Índices operacionais adicionais em clientes, agendamentos e comandas.
- Migration obrigatória `2026_08_19_000010_create_production_readiness_tables.php`.
- Web/Mobile sincronizados em 0.9.0; Android versionCode 9.

## 0.8.0 - 2026-08-19
- Administração SaaS separada do painel das barbearias em `/plataforma`.
- Planos com mensalidade, trial e limites de unidades, usuários, profissionais e agendamentos mensais.
- Assinatura por empresa com estados trial, active, past_due, suspended e cancelled, período, tolerância e notas administrativas.
- Onboarding transacional cria empresa, unidade, responsável owner e assinatura.
- Empresas anteriores recebem plano Legado ativo automaticamente, evitando bloqueio na atualização.
- Middleware central bloqueia operação de contas suspensas/canceladas sem apagar dados e mantém a página Minha conta acessível.
- Booking público, ações assinadas e automações respeitam a situação da assinatura.
- Limites de unidades, usuários, profissionais e agendamentos são validados no backend; Configurações passa a gerir unidades e acessos internos.
- Auditoria de ações da plataforma e visão de MRR/uso por empresa.
- Comando seguro `prumo:platform-admin` cria o primeiro administrador sem seed; `PRUMO.bat` adiciona opções 13 e 14 para administração SaaS.
- Migration obrigatória `2026_08_19_000009_create_saas_platform_tables.php`.
- Web/Mobile sincronizados em 0.8.0; Android versionCode 8.

## 0.7.0 - 2026-08-19
- Automacao de confirmacao e lembretes de agenda com links publicos assinados; a abertura do link apenas exibe a acao e a mudanca de status exige confirmacao por POST, evitando alteracoes por pre-visualizacao de links.
- Cancelamento online com janela configuravel e liberacao da vaga para a lista de espera.
- Lista de espera publica/interna com periodo, profissional opcional e aviso de oportunidade.
- Recuperacao de clientes e aniversario somente para clientes com opt-in de relacionamento.
- `message_outbox` auditavel com deduplicacao, agendamento, tentativas, falhas, cancelamento e historico.
- Envio manual via WhatsApp ou automatico por webhook HTTPS com token criptografado.
- Scheduler executa `prumo:automations` a cada cinco minutos com `withoutOverlapping(10)`.
- Mensagens enviadas entram automaticamente no historico de contatos do CRM.
- `PRUMO.bat` preserva `[9] SUBIR TUDO` e adiciona `[12] Executar automacoes agora`.
- Migration obrigatoria `2026_08_19_000008_create_automation_tables.php`.
- Web/Mobile sincronizados em 0.7.0; Android versionCode 7.

## 0.6.0 - 2026-08-19
- Recorrência integrada: pacotes de serviços, clube por ciclos, fidelidade, cupons e indicações.
- Pacotes e planos definem quantidades por serviço; usos só são consumidos no fechamento transacional da comanda.
- Comanda suporta desconto por pacote ou clube, cupom e resgate de pontos, com `order_adjustments` auditável.
- Pontos são ganhos apenas após comanda fechada e calculados sobre o valor efetivamente pago após benefícios.
- Indicação premia indicador e indicado somente após a primeira comanda concluída do novo cliente.
- Venda de pacote/clube gera `recurrence_sales`; dinheiro exige caixa aberto e gera movimento físico.
- Financeiro e dashboard passam a incluir receita de pacotes/clube.
- Ficha do cliente exibe saldo de pontos, pacotes e clubes ativos.
- Seed local cria Pacote 4 Cortes, Clube Essencial e cupom VOLTE10.
- Migration obrigatória `2026_08_19_000007_create_recurrence_loyalty_tables.php`.
- Web/Mobile sincronizados em 0.6.0; Android versionCode 6.

## 0.5.0 - 2026-08-19

- adiciona CRM e ficha avançada do cliente
- cria preferências técnicas de corte, barba, acabamento e produtos
- adiciona fotos de referência em armazenamento privado, servidas por rota autenticada
- adiciona anotações internas e histórico manual de contatos
- calcula visitas, ticket médio, gasto histórico, frequência média e próximo retorno a partir de comandas fechadas
- identifica clientes com retorno vencido, aniversariantes e clientes fiéis
- permite definir profissional preferido e ciclo de retorno manual sem duplicar métricas financeiras
- adiciona busca, filtros, edição e ativação/inativação de clientes
- dashboard passa a alertar clientes para recuperar e aniversariantes
- agendamento público atualiza nome/e-mail do cliente existente pelo mesmo telefone sem duplicar cadastro
- Web/Mobile sincronizados em 0.5.0; Android versionCode 5
- migration obrigatória `2026_08_19_000006_create_client_crm_tables.php`

## 0.4.0 - 2026-08-18

- Financeiro e caixa integrados ao fechamento das comandas.
- Sessão de caixa com abertura, saldo inicial, fechamento, dinheiro esperado/contado e diferença.
- Toda comanda finalizada exige caixa aberto e grava `cash_register_id` nos pagamentos.
- Dinheiro gera movimento físico de caixa; PIX/cartão permanecem vinculados à sessão sem alterar o saldo físico.
- Suprimento, sangria/retirada e despesa imediata de caixa.
- Contas a pagar/receber com vencimento, status, categoria e baixa por forma de pagamento.
- Despesa imediata em dinheiro também gera lançamento financeiro pago.
- Repasse auditável de comissões por profissional com vínculo comissão -> pagamento.
- Repasse em dinheiro gera saída física do caixa.
- Relatório mensal de receitas, despesas, comissões e resultado operacional.
- Dashboard mostra situação do caixa e pendências financeiras.
- Testes de regressão para caixa, baixa de recebíveis e repasse de comissões.
- Web/Mobile sincronizados em 0.4.0; Android versionCode 4.

## 0.3.0 - 2026-08-18

- Fluxo Check-in → Atendimento → Comanda → Pagamento → Finalização.
- Comandas integradas aos agendamentos, sem fluxo financeiro paralelo.
- Serviços e produtos adicionais na comanda.
- Pagamento único ou dividido em até cinco formas.
- Produtos, estoque mínimo, estoque inicial e ajustes auditáveis.
- Baixa de estoque transacional apenas no fechamento da comanda.
- Comissão automática por item de serviço, percentual ou fixa.
- Faturamento do dashboard baseado em comandas fechadas.
- Migração de atendimentos concluídos da v0.2 para histórico de comandas.
- Conclusão manual na agenda bloqueada: fechamento passa obrigatoriamente pela comanda.
- `PRUMO.bat` passa a executar seed demo somente em `APP_ENV=local`.
- Web/Mobile sincronizados em 0.3.0; Android versionCode 3.

## 0.2.0 - 2026-08-18

- Nova grade diária de agenda por profissional.
- Expediente semanal configurável por barbeiro.
- Folgas e bloqueios de intervalos.
- Encaixes identificados separadamente.
- Validação de disponibilidade por duração real do serviço.
- Agendamento público por slug da barbearia.
- Histórico auditável de status do agendamento.
- Origem do agendamento (`admin`, `walk_in`, `public`).
- Migração com backfill seguro para profissionais e agendamentos existentes.
- Rate limit no login e no agendamento público.
- Credenciais demo deixam de ser pré-preenchidas fora do ambiente local.
- PWA com manifest, ícones e service worker somente para assets públicos.
- Mobile Android via Capacitor 8.5.0, app ID `br.com.megaonline.prumo`.
- Assets de identidade para Android e script de versionamento nativo.
- `PRUMO.bat` refeito como central Web + Mobile.
- Nova opção `SUBIR TUDO` para preparar banco, Web, fila, scheduler e Android.
- `PRUMO.bat` cria o banco local automaticamente quando as credenciais MariaDB permitem.
- Opções para executar app local, abrir Android Studio, gerar APK debug e AAB release.
- Schema SQL de referência atualizado para v0.2.0.

## 0.1.0 - 2026-08-18

- Fundação Laravel 13 + MariaDB.
- Identidade PRUMO aplicada.
- URL de produção preparada para `noprumo.megaonline.app.br`.
- Login e sessão.
- Multiempresa e unidade.
- Clientes, profissionais, serviços e agenda.
- Validação de conflito de horários.
- Dashboard operacional.
- Layout responsivo com navegação mobile.
- Seed de demonstração.
