# Publicação do PRUMO na Hostinger

Destino previsto: `https://app.prumo.example.com`.

## Requisitos

- PHP 8.3+
- MariaDB/MySQL
- Composer disponível no deploy ou `vendor` gerado de forma controlada
- Document root apontando para `public/`
- SSL ativo
- Cron disponível

## Variáveis

Use o `.env.example` principal como referência e ajuste o `.env` real do servidor para produção. Nunca publique `.env`, `.env.*`, logs (`storage/logs/*.log`), chaves/certificados (`*.pem`, `*.key`, `*.p12`, `*.pfx`, `*.keystore`, `*.jks`) ou arquivos `CREDENCIAIS*` / `SERVER_CREDENTIALS*` no repositório ou em ZIP de distribuição — o `.gitignore` bloqueia esses arquivos e mantém apenas `.env.example` versionado.

Pontos importantes:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://app.prumo.example.com
# APP_URL já é aceito como host canônico; informe extras somente se realmente necessários.
PRUMO_TRUSTED_HOSTS=
PRUMO_CORS_ALLOWED_ORIGINS=https://app.prumo.example.com
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
QUEUE_CONNECTION=database
LOG_LEVEL=warning
MOBILE_TOKEN_DAYS=30

# Recuperação de senha e confirmações exigem transporte real em produção.
MAIL_MAILER=smtp
MAIL_HOST=SEU_SMTP
MAIL_PORT=587
MAIL_USERNAME=SEU_USUARIO
MAIL_PASSWORD=SUA_SENHA
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@prumo.example.com
```

Preencha também as credenciais reais do banco e, se usar Google OAuth, as variáveis descritas em `docs/ACESSO_GOOGLE.md`.

## Baseline de segurança para produção

A 2.7.31 trata `APP_URL` como host canônico e rejeita `Host`/`X-Forwarded-Host` fora da allowlist. Não use `*` em `PRUMO_CORS_ALLOWED_ORIGINS`. Se precisar de um domínio adicional legítimo, inclua-o explicitamente; aplicativos Android/iOS nativos não dependem de CORS.

Use `SESSION_DRIVER=database` (ou Redis, quando disponível) para permitir revogação imediata de sessões após desativação de usuário/empresa ou troca de senha. `SESSION_ENCRYPT=true` e `SESSION_SECURE_COOKIE=true` são obrigatórios no gate de produção.

A recuperação de senha Web usa o broker do Laravel e exige SMTP real. O `prumo:production-check --strict` reprova produção com `MAIL_MAILER=log`/`array`, sessão não revogável, CORS wildcard, host local ou token Mobile acima de 90 dias. O padrão desta release para novos tokens Mobile é 30 dias.

A retenção é automática pelo scheduler. Ajustes opcionais:

```env
PRUMO_SECURITY_EVENT_RETENTION_DAYS=180
PRUMO_TENANT_AUDIT_RETENTION_DAYS=365
PRUMO_PLATFORM_AUDIT_RETENTION_DAYS=730
PRUMO_WEBHOOK_RETENTION_DAYS=90
```

Nunca coloque chaves Mercado Pago, Google, SMTP ou tokens de integração em arquivos versionados, logs ou tickets.
A interface também exige a senha atual antes de alterar credenciais Mercado Pago do SaaS ou da barbearia.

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

Não execute `db:seed` em produção. Depois da atualização, confirme que `GET /health/ready` e `GET /api/v1/mobile/status` exibem a mesma versão do arquivo `VERSION`.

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

## Diagnóstico de versão e API

No Windows, execute `PRUMO.bat api-prod`. O diagnóstico diferencia um problema no APK de um backend desatualizado: testa o health, a rota de status, o catálogo e envia payload vazio às rotas de autenticação apenas para confirmar que estão registradas. Uma resposta `422` nessas rotas é esperada com payload vazio; `404` significa que a API publicada não acompanha o aplicativo.

Se o Mobile exibir que a rota `api/v1/mobile/...` não foi encontrada, o conserto é publicar a base Laravel correspondente e executar:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Reinstalar o mesmo APK não cria rotas no servidor.

## Mobile

O aplicativo nativo consome `https://app.prumo.example.com/api/v1/mobile`. Publique primeiro as migrations e a API Laravel; depois configure `EXPO_PUBLIC_API_URL` no EAS e distribua o novo APK/AAB.

### APK e atualizações próprias

O PRUMO pode gerar o APK distribuível localmente com uma assinatura persistente fora do projeto. Não é mais necessário executar `mobile signing` antes: no primeiro `PRUMO.bat mobile publish`, a própria Central pergunta se deve usar **a mesma keystore das versões já instaladas** ou criar automaticamente a primeira chave oficial. Depois disso, `mobile publish` reutiliza a assinatura, gera o APK release, prepara `PRUMO.apk` + `latest.json`, publica na Hostinger e valida o canal automaticamente. O fluxo com APK EAS/arquivo existente permanece disponível como contingência.

O canal Hostinger agora segue o mesmo padrão operacional consolidado do MegaMonetis, adaptado ao PRUMO:

1. **Configurar canal Hostinger** — grava apenas host, usuário, protocolo, porta, diretório e URL pública no `.env` principal;
2. **Testar conexão Hostinger** — envia um arquivo temporário, confirma pela URL HTTPS pública e tenta diretórios remotos comuns quando necessário;
3. **Publicar pacote pronto** — envia `PRUMO.apk`, `index.html` e `.htaccess`, valida o destino e publica `latest.json` por último;
4. **Listar arquivos publicados** — permite conferir o diretório remoto sem abrir outro programa.

`scripts/publish-mobile-hostinger.ps1` aceita FTP, FTPS e SFTP. Para hospedagem Web/Cloud da Hostinger, o padrão do hPanel é **FTP simples na porta 21**, usando como host o **IP FTP** mostrado em `Sites > Dashboard > Contas FTP`; para SFTP/SSH, use a porta **65002** quando esse acesso estiver habilitado. Senhas nunca são gravadas no projeto. Em FTP/FTPS o PowerShell usa `Read-Host -AsSecureString`; em SFTP o Windows OpenSSH usa chave configurada ou solicita a senha no terminal. Falhas ficam em `storage/logs/hostinger-upload.log` e a Central não fecha.
Se o servidor responder **530**, a conexão chegou à Hostinger, mas o login foi recusado. Confirme que host/IP e usuário pertencem ao mesmo plano, use a senha **FTP** exata (não a senha do hPanel) e, se necessário, redefina a senha em `Contas FTP`. Depois use `Mobile > Ferramentas avançadas > Testar conexão Hostinger`; se o APK já foi compilado, use `Publicar pacote pronto na Hostinger` para reenviar sem gastar outro build.
Se o upload terminar e a Hostinger responder **550** somente na conferência `SIZE`, o publicador não trata mais isso como arquivo ausente: ele baixa o arquivo remoto em streaming e compara o **SHA-256** com o pacote local. Apenas divergência real de conteúdo ou outro erro FTP interrompe a ativação.
 Se preferir enviar manualmente, os arquivos gerados em `dist/mobile` vão para o caminho que corresponde a:

`https://updates.prumo.example.com/android/prumo-app`

Publique juntos o APK, `latest.json`, `index.html` e `.htaccess`. Não renomeie apenas o APK nem reutilize um APK assinado por outra chave. O manifesto contém versão, build, URL, tamanho e SHA-256 usados pelo canal de atualização do aplicativo.


## Publicação segura quando a API está atrasada

`PRUMO.bat mobile publish` continua gerando o APK mesmo se o diagnóstico detectar que o Laravel de produção está em versão anterior. Nesse caso o arquivo `PRUMO.apk` é enviado e validado na Hostinger, porém `latest.json` não é alterado. Isso permite concluir o build e o upload sem anunciar aos usuários uma versão incompatível com a API.

Depois de publicar a mesma base Laravel no servidor e executar as migrations/caches, use:

```bat
PRUMO.bat mobile hostinger-activate
```

A ativação repete o diagnóstico da API, confirma que o APK remoto corresponde ao pacote local e só então envia `latest.json`. Não é necessário recompilar o APK.

## Deploy protegido por releases

Para reduzir o risco de arquivos parcialmente enviados no Laravel, a base inclui `scripts/deploy-production.sh`. O script não cria uma segunda lógica de aplicação: ele reutiliza os gates existentes (`validate_release.php`, `prumo:backup`, `prumo:production-check` e `prumo:commercial-check`) e apenas organiza a troca do código em releases versionadas.

O layout é opt-in. Enquanto `noprumo` for um diretório físico, o fluxo manual atual continua funcionando. A inicialização do modo por releases exige confirmação explícita e deve ser feita apenas em uma janela de manutenção:

```bash
cd /home/usuario/domains/prumo.example.com/public_html/prumo
bash scripts/deploy-production.sh status --live /home/usuario/domains/prumo.example.com/public_html/prumo

PRUMO_DEPLOY_CONFIRM=ATOMIC bash scripts/deploy-production.sh init \
  --live /home/usuario/domains/prumo.example.com/public_html/prumo
```

Depois da inicialização, envie o ZIP da nova versão para uma pasta fora do `noprumo` ativo e execute:

```bash
bash /home/usuario/domains/prumo.example.com/public_html/prumo/scripts/deploy-production.sh deploy \
  --live /home/usuario/domains/prumo.example.com/public_html/prumo \
  --archive /home/usuario/PRUMO_RELEASE.zip
```

O fluxo prepara a release em diretório isolado, reutiliza `.env` e `storage` compartilhados, instala dependências, valida a estrutura, cria backup, entra em manutenção, executa migrations/caches/gates e só então troca o symlink do código ativo. Se o health HTTP falhar após a ativação, o código anterior é restaurado automaticamente. Migrations nunca são revertidas de forma automática.

Rollback somente do código:

```bash
bash scripts/deploy-production.sh rollback \
  --live /home/usuario/domains/prumo.example.com/public_html/prumo
```

Use `status` a qualquer momento para conferir a release ativa e a anterior. O script mantém por padrão as cinco releases mais recentes.
