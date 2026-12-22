# PRUMO 2.7.37

## Atualização do Android sem sair do PRUMO

- ao tocar em **Atualizar agora**, o aplicativo não abre mais site ou navegador;
- o próprio PRUMO baixa a nova versão e mostra o andamento do download;
- no fim, o Android abre apenas a confirmação oficial de instalação do pacote;
- na primeira vez, o Android solicita autorização para o PRUMO instalar a própria atualização. Essa autorização fica salva no aparelho;
- o instalador interno aceita somente o canal oficial de atualizações do PRUMO e não segue redirecionamentos;
- SHA-256, identificador do aplicativo, versão anunciada e versão instalada são conferidos antes da instalação;
- qualquer pacote divergente é descartado;
- o canal Hostinger e o `latest.json` continuam os mesmos, portanto não existe um segundo mecanismo de publicação.

> Observação de transição: aparelhos que ainda executam uma versão anterior à 2.7.37 usam o comportamento antigo na última atualização para chegar à 2.7.37. A partir da 2.7.37, as próximas atualizações são feitas dentro do próprio PRUMO.

## Acesso Google no aplicativo corrigido

- o botão Google agora acompanha a disponibilidade real informada pelo servidor;
- configuração desativada ou incompleta não abre mais uma página 404 no navegador;
- antes de abrir o Google, o aplicativo reconfirma que a integração está pronta;
- o servidor devolve erro amigável ao aplicativo se a integração ficar indisponível durante o fluxo;
- Web, agendamento público e Mobile usam a mesma regra central de disponibilidade;
- o diagnóstico de produção informa se o Google está disponível e a revisão da API Mobile passa a ser 2;
- nenhum Client Secret é incluído no APK.

## Atualização Android confirmada ponta a ponta

- o publicador só informa sucesso quando o `latest.json` público entrega a mesma versão, build e SHA-256 do pacote local;
- a leitura pública usa cache-busting, cabeçalhos `no-cache` e até 6 tentativas curtas;
- se a hospedagem continuar entregando uma versão antiga, a Central mostra esperado x recebido e encerra com erro;
- `hostinger-activate` e `hostinger-publish` recusam `dist/mobile` de versão anterior ao projeto atual;
- o SHA-256 do `PRUMO.apk` também precisa corresponder ao manifesto local antes de qualquer publicação;
- `.htaccess` reforça `no-store`, `max-age=0`, `Pragma`, `Expires` e desativa ETag no canal;
- a mensagem manual de atualização no aplicativo usa linguagem simples, sem exibir build ou nome interno do canal.

## Correção de localização do Android SDK

- a Central reaproveita o último Android SDK aprovado pelo PRUMO;
- consulta variáveis da sessão, do usuário e do Windows, mesmo quando a janela atual ainda não recebeu a alteração;
- recupera `sdk.dir` de `local.properties` do projeto Android já gerado;
- localiza o SDK a partir de `adb.exe` quando ele está no PATH;
- verifica o caminho padrão do Android Studio e caminhos comuns em outros discos sem varredura recursiva pesada;
- o SDK deixa de ser rejeitado apenas porque `platform-tools` não está presente; os componentes realmente necessários ao build continuam validados individualmente;
- quando um caminho funciona, ele é salvo em `%USERPROFILE%\.prumo\android\android-sdk.path` para as próximas publicações.

## Linguagem mais simples

Esta revisão reduz nomes técnicos nas telas, mensagens, menus da Central Windows e nomes dos principais guias. A mudança é apenas de linguagem: identificadores internos necessários ao banco de dados, integrações e compatibilidade continuam intactos.

- **CRM** volta a ser o nome visível do módulo de relacionamento.
- **Automações** volta a ser o nome visível do módulo de mensagens automáticas.
- **Benefícios e fidelidade** substitui Recorrência.
- **Financeiro de assinaturas** substitui Financeiro SaaS.
- **Histórico**, **Conferência**, **Acompanhamento** e **Situação geral** substituem nomes operacionais excessivamente técnicos.
- A Central Windows usa nomes diretos para aplicativo, assinaturas, cópias de segurança, projeto e conferências.
- Os guias foram reorganizados com nomes autoexplicativos, sem pastas como architecture, release, product ou brand.
- Mensagens do aplicativo evitam termos como manifesto, build e Web/API para o cliente final.
- Nenhuma migration e nenhuma dependência nova.

## Proteções para comercialização
A 2.7.37 preserva a rodada voltada a venda/produção e restaura os nomes CRM e Automações. A base mantém: isolamento multiempresa central, recuperação de senha Web, OTP com hash lento, revogação de sessão, Host/CORS/CSP, SSRF, minimização de webhook, retenção de logs e gates de produção mais rígidos. Não há dependência nova. A única migration nova amplia `code_hash` para comportar hashes lentos sem quebrar códigos legados.

## Inicialização do build Mobile otimizada

- elimina a varredura recursiva sem limite que podia deixar o `mobile publish` aparentemente parado logo após mostrar Node.js e npm;
- quota do workspace físico continua em 8 GB, porém a medição profunda recebe orçamento máximo de 3 segundos;
- quando a medição não termina dentro do orçamento, o build segue normalmente, registra o resultado parcial e só tenta nova medição no próximo ciclo de 24 horas;
- espaço livre do drive é consultado sem enumeração recursiva e, abaixo de 6 GB, o workspace dedicado é recriado pela proteção segura já existente;
- verificação completa `npm ls --depth=0` é cacheada por 24 horas quando o fingerprint e os módulos nativos obrigatórios continuam válidos;
- `npm ci` continua obrigatório quando package/lock mudarem ou quando a instalação estiver inconsistente;
- Robocopy passa a usar `/MT:8` para acelerar a sincronização incremental do código;
- mensagens `[FAST]` tornam visíveis as etapas de quota, workspace e dependências.

## Base preservada da 2.7.29 — Financeiro SaaS configurável

- a tela **Financeiro SaaS** agora une acompanhamento, configuração e diagnóstico da cobrança;
- Mercado Pago pode ser ativado/desativado pelo painel, com controle separado para novas renovações automáticas;
- Access Token e segredo do webhook são armazenados com criptografia do Laravel; `.env` permanece como fallback e pode ser retomado removendo o override do painel;
- antecedência de fatura, dias de tolerância e janela antirreplay do webhook são configuráveis sem editar arquivo no servidor;
- botão **Testar Mercado Pago** valida a credencial ativa contra a API;
- diagnóstico informa último teste, último webhook, última cobrança, última execução do monitor, recorrências autorizadas e falhas dos últimos 7 dias;
- botão **Executar monitor agora** reutiliza o mesmo `SaasMonitorService` executado pelo scheduler;
- gateway, billing, webhook e readiness usam a mesma fonte central `SaasBillingSettingsService`;
- planos são apenas resumidos nessa tela e continuam editáveis somente em **Empresas e planos**;
- migration nova `2026_08_24_000030_create_saas_billing_settings`; nenhuma dependência nova.

## Cobrança recorrente e financeiro profissional preservados

- renovação automática SaaS via Mercado Pago reutilizando o checkout/fatura/assinatura existentes;
- faturas locais geradas antes do vencimento e ciclo automático `active → past_due → suspended`, com recuperação após pagamento aprovado;
- processamento idempotente dos webhooks `payment`, `subscription_preapproval` e `subscription_authorized_payment`;
- repasse profissional selecionável por comissão ou período e **Meus repasses** no Mobile profissional.

## Base preservada da 2.7.27

## Hardening de produção

- `X-Request-ID` passa a correlacionar requisições Web/API e logs; respostas JSON de validação devolvem o identificador para suporte.
- o logger existente registra requisições acima de `PRUMO_SLOW_REQUEST_MS`, sem novo canal ou banco de telemetria;
- health/readiness validam permissões reais de `bootstrap/cache` e `storage`, informam a restrição de `proc_open` e conferem InnoDB nas tabelas críticas da agenda em produção;
- a Central amplia o diagnóstico já existente para cobrir Laravel, release, API publicada e `latest.json`;
- agendamento, expediente e bloqueios passam a compartilhar lock transacional do profissional, evitando corrida entre operações concorrentes;
- bloqueios sobrepostos a atendimento ou outro bloqueio são recusados em vez de gerar registros redundantes;
- `scripts/deploy-production.sh` adiciona staging, backup, gates, troca por release e rollback de código sem substituir os comandos Artisan já existentes;
- nenhuma migration e nenhuma dependência nova.

## Português do Brasil e mensagens de validação

- Laravel passa a carregar traduções locais de validação, autenticação, senha e paginação em `lang/pt_BR`.
- Respostas JSON de validação usam o primeiro erro traduzido como `message`, sem expor chaves internas ou o resumo inglês do framework.
- O aplicativo mantém uma proteção adicional para interpretar `validation.*` e mensagens antigas em inglês durante períodos de atualização gradual do backend.
- Rótulos de situação, tipo, perfil, prioridade, forma de pagamento, saúde operacional e auditoria são traduzidos antes de chegar à interface.
- Termos visíveis remanescentes em inglês foram substituídos por equivalentes em português nas telas Web/PWA/Mobile.


## Ajustes desta revisão

- adicionados arquivos locais de idioma para validação, autenticação, redefinição de senha e paginação do Laravel;
- respostas de validação da API passam a usar o primeiro erro traduzido, sem expor `validation.*` nem o resumo inglês do framework;
- o Mobile converte mensagens legadas de servidores ainda não atualizados para português antes de exibi-las;
- situações, tipos, perfis, prioridades, formas de pagamento, auditoria e verificações operacionais passaram a usar rótulos centralizados em português;
- termos estrangeiros remanescentes nas interfaces Web, PWA e Mobile foram substituídos por equivalentes naturais em português;
- mensagens operacionais de pagamento, cópia de segurança, implantação, acesso Google e registro de chegada foram padronizadas;
- WhatsApp e nascimento permanecem formatados no Mobile, sem alterar o contrato da API;
- nenhuma migration e nenhuma dependência nova.

## Base técnica preservada da 2.7.25

- publicação Hostinger mantém validação alternativa por SHA-256 via download FTP em streaming quando o servidor não disponibiliza o comando `SIZE`;
- divergência de hash continua bloqueando a ativação de `latest.json`;
- `hostinger-publish` continua reaproveitando o pacote em `dist/mobile`, sem exigir nova compilação depois de erro de canal;
- autenticação FTP permanece validada antes da remessa e erros `530` seguem diagnosticados como credencial ou host recusado;
- APK e `latest.json` continuam usando a versão capturada atomicamente no início da compilação;
- `CMAKE_OBJECT_PATH_MAX=240` permanece aplicado ao projeto Android gerado.

## Workspace Android físico

- build local sincronizado para `<drive>:\MobileApp\PRUMO\build`;
- caches dedicados em `<drive>:\MobileApp\PRUMO\cache\gradle`, `npm`, `expo` e temporários;
- nenhuma junction e nenhuma unidade `SUBST` são usadas no novo fluxo;
- Robocopy sincroniza somente fontes/configuração e preserva dependências/Android gerado do workspace entre builds;
- aliases/junctions legados são removidos apenas quando pertencem comprovadamente a esta instalação;
- `prepare_android_local_build.mjs` recebe `--mobile-root`, evitando qualquer mistura entre o projeto original e o workspace;
- `CMAKE_OBJECT_PATH_MAX=240` é aplicado ao Android gerado;
- Ninja 1.13.2 é baixado uma única vez, validado por SHA-256, usado temporariamente pelo CMake do Android SDK e restaurado ao final;
- `mobile clean` também remove `MobileApp\PRUMO`, sem tocar código-fonte, `.env` ou assinatura persistente.

## Velocidade e estabilidade

- `/api/v1/mobile/companies` aplica acesso SaaS válido no próprio SQL e não executa mais uma consulta de assinatura por resultado;
- autenticação Mobile carrega `subscription.plan` junto da empresa e o `SaasService` reutiliza a relação;
- `Qualquer disponível` carrega agendas, agendamentos e bloqueios em lote, mantendo o custo de banco constante conforme aumenta o número de profissionais;
- Home e Agendamento compartilham cache em memória de `/bootstrap` por 60 segundos; pull-to-refresh ignora o cache;
- busca de empresas, horários e agenda profissional cancelam requisições obsoletas;
- BI operacional usa cache de 30 segundos e resumo CRM Web usa 60 segundos;
- automações reaproveitam configuração já carregada e deduplicam a fila de forma segura sob concorrência;
- nenhuma migration ou pacote novo.

## Descoberta e seleção de barbearia

- a entrada sem sessão abre `Encontre sua barbearia` em vez do formulário de login;
- `/api/v1/mobile/companies` pesquisa nome, slug interno, cidade e UF e continua retornando apenas empresas ativas, com agendamento habilitado e acesso SaaS válido;
- resultados exibem nome, cidade/UF e tagline; o slug continua sendo usado somente internamente;
- as cinco últimas barbearias selecionadas são mantidas no SecureStore;
- cada resultado abre `barbearia/[slug]`, com ações para entrar, criar conta e continuar com Google;
- a rota dinâmica prepara deep links `prumo://barbearia/<slug>` e QR codes sem nova tabela.

## Autenticação do cliente

- login, cadastro e recuperação de senha não exibem mais o campo `Código da barbearia`;
- a empresa selecionada é apresentada por nome/localização e o slug é enviado à API de forma transparente;
- o cliente pode trocar de barbearia sem digitar identificador técnico;
- o modo profissional permanece separado e acessível pela tela de descoberta;
- logout do cliente retorna à descoberta; logout profissional retorna ao acesso da equipe.

## Compatibilidade

- nenhuma migration nova;
- Google OAuth continua usando o backend e recebe o `company_slug` selecionado internamente;
- build Android usa workspace físico curto `MobileApp\PRUMO`, JDK 17, Gradle incremental e assinatura persistente.

## Assinatura Android/EAS

- validação separada de senha do keystore, alias e senha da chave;
- diagnóstico do `keytool` sem erro em branco no Windows PowerShell;
- validação real da senha privada por importação temporária não destrutiva;
- JKS existente é copiada para `%USERPROFILE%\.prumo\android` após validação, para sobreviver à troca do projeto;
- configuração persistente nunca sobrescreve silenciosamente uma chave diferente.

## Toolchain Android/Gradle

- corrigido o erro `Error resolving plugin [id: com.facebook.react.settings]` com exceção `KotlinScriptHost`;
- removido o workaround legado que apagava o bloco Foojay do `@react-native/gradle-plugin`;
- React Native `0.86.2` volta a usar o `foojay-resolver-convention` oficial `1.0.0`;
- Gradle Wrapper é validado/fixado em `9.3.1` para esta combinação homologada;
- o Gradle usa `GRADLE_USER_HOME=<drive>:\MobileApp\PRUMO\cache\gradle`, isolado de caches de outros projetos;
- caches compilados dos included builds do React Native/Expo só são renovados quando o toolchain realmente muda;
- builds locais usam `--no-configuration-cache`;
- instalações antigas com o comentário de workaround são reparadas automaticamente, sem reinstalar `node_modules` apenas para restaurar o plugin.

## Central Windows e Mobile

- `PRUMO.bat` continua sendo o único launcher customizado do projeto;
- a rotina Android pesada foi centralizada em `mobile/scripts/Gerar-Apk.ps1` em vez de permanecer espalhada pelo BAT;
- o mesmo gerador atende verificação, Expo local, APK debug, APK release local assinado, publicação automática, Android Studio, EAS APK, EAS AAB e limpeza;
- cada execução Mobile grava log próprio em `mobile/logs`;
- dependências são reaproveitadas por fingerprint do grafo npm (ignorando apenas a versão da release) e validadas com `npm ls`;
- quando `npm ci` encontra lockfile fora de sincronia, a rotina sincroniza somente o lock e repete a instalação limpa;
- JDK, Android SDK, `local.properties`, Expo prebuild e Gradle ficam em uma única implementação;
- `npm run build:android:local` também delega ao mesmo `Gerar-Apk.ps1`, evitando uma segunda rotina de build local;
- APK debug e checksum ficam em `mobile/dist`, separados do pacote oficial de atualização em `dist/mobile`.

## Assinatura Android e publicação automática

- a assinatura de release local usa uma keystore persistente fora do projeto em `%USERPROFILE%\.prumo\android\signing.env`;
- `mobile publish`/`mobile release` usam um assistente de primeiro uso: reutilizam a chave existente/EAS ou criam automaticamente a primeira chave oficial quando ainda não houver assinatura;
- se o APK já instalado foi assinado pelo EAS, é obrigatório exportar e configurar a mesma keystore antes de usar o build local;
- `PRUMO.bat mobile release` gera um APK release local assinado em `mobile\dist`;
- `PRUMO.bat mobile publish` executa em uma única rotina: validação, build release, empacotamento `PRUMO.apk` + `latest.json`, publicação Hostinger e validação do canal;
- a chave, senhas e arquivo de configuração de assinatura não entram no ZIP nem no Git.

## Hostinger

- a publicação própria foi centralizada em `scripts/publish-mobile-hostinger.ps1`;
- foram removidos o publicador Node/`basic-ftp` e o `scripts/package.json` que existiam apenas para esse fluxo;
- a Central oferece configurar, testar, publicar e listar o canal Hostinger;
- suporte a FTP, FTPS e SFTP, com FTP/21 como padrão do hPanel e SFTP/65002 quando habilitado;
- configuração não secreta usa somente o `.env` principal;
- senha FTP/FTPS é solicitada com `Read-Host -AsSecureString` e nunca é gravada;
- SFTP reutiliza o OpenSSH do Windows e pode usar chave configurada;
- o teste envia um arquivo temporário e confirma a publicação pela URL HTTPS antes de persistir o diretório remoto correto;
- a publicação envia `PRUMO.apk`, `index.html` e `.htaccess` antes de `latest.json`, evitando anunciar a versão antes do APK terminar de subir;
- o diretório remoto é validado e a raiz `/` é recusada;
- o publicador não remove arquivos alheios do servidor;
- falhas ficam registradas em `storage/logs/hostinger-upload.log` e retornam para a Central sem fechar o menu.

## Diagnóstico e compatibilidade

- permanece disponível `GET /api/v1/mobile/status` para confirmar rapidamente versão e disponibilidade da API usada pelo aplicativo;
- `PRUMO.bat api-prod` compara a versão publicada com a base local antes da distribuição Android;
- o preparo do APK alerta quando o backend publicado está atrasado;
- mensagens de rota Mobile ausente no app orientam atualização da Web/API em vez de expor o texto técnico do Laravel;
- o cache PWA e os assets CSS/JS pré-carregados estão sincronizados em `v2737`.

## Administração e experiência Mobile

- Administração da plataforma preserva o mesmo dataset e componentes, com drawer e cards responsivos em telas pequenas;
- filtros, onboarding e planos foram ajustados para evitar overflow no celular;
- o cliente escolhe a barbearia por nome, cidade ou UF; o slug técnico permanece interno ao sistema;
- formulários Mobile usam redimensionamento do teclado Android;
- busca pública de barbearias aceita nome, cidade ou UF e lista somente empresas ativas, com agendamento habilitado e acesso SaaS válido.

## Identificação

- versão do aplicativo: `2.7.37`;
- Android `versionCode`: `27037`;
- iOS `buildNumber`: `27037`;
- cache PWA: `prumo-shell-v2737`;
- APK oficial de distribuição: `PRUMO.apk`;
- endereço oficial: `https://updates.prumo.example.com/android/prumo-app`.

## Banco de dados

Esta release cria duas migrations evolutivas para recorrência/faturas e catálogo comercial. No servidor execute o fluxo padrão:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Antes de publicar o APK

Execute `PRUMO.bat mobile check` e depois `PRUMO.bat api-prod`. O diagnóstico de produção deve reconhecer `/health/ready`, `/api/v1/mobile/status` e as rotas de autenticação. Se a API estiver atrasada, publique primeiro a base Laravel; o APK não cria rotas no servidor.

Na primeira vez, configure apenas o canal Hostinger:

```bat
PRUMO.bat mobile hostinger-config
PRUMO.bat mobile hostinger-test
```

Depois execute `PRUMO.bat mobile publish`. Se a assinatura ainda não existir, o próprio fluxo abre o assistente único para reutilizar a chave anterior/EAS ou criar a primeira chave oficial do PRUMO.

Depois disso, para cada nova versão basta executar:

```bat
PRUMO.bat mobile publish
```

Esse comando gera o APK release assinado e publica a atualização automaticamente.