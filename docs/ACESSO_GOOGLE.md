# Login e cadastro com Google

O PRUMO usa OAuth 2.0/OpenID Connect diretamente no backend Laravel. O segredo do Google fica somente no servidor. No aplicativo nativo, o Google retorna primeiro ao endereço HTTPS do PRUMO; depois da validação, o backend devolve ao app apenas um código temporário de uso único.

## Google Cloud

Crie um **OAuth Client ID** do tipo **Web application** e cadastre os redirects autorizados usados pelo ambiente.

Produção:

```text
https://noprumo.megaonline.app.br/auth/google/callback
https://noprumo.megaonline.app.br/agendar/google/callback
https://noprumo.megaonline.app.br/mobile/google/callback
```

Desenvolvimento local, quando necessário:

```text
http://127.0.0.1:8000/auth/google/callback
http://127.0.0.1:8000/agendar/google/callback
http://127.0.0.1:8000/mobile/google/callback
```

O host deve ser exatamente o mesmo configurado em `APP_URL`. Se usar `localhost` em vez de `127.0.0.1`, cadastre os redirects com `localhost` também.

## Servidor

Configure no `.env`:

```env
GOOGLE_LOGIN_ENABLED=true
GOOGLE_SELF_REGISTRATION=true
GOOGLE_CLIENT_ID=SEU_CLIENT_ID
GOOGLE_CLIENT_SECRET=SEU_CLIENT_SECRET
GOOGLE_REDIRECT_URI=/auth/google/callback
GOOGLE_BOOKING_REDIRECT_URI=/agendar/google/callback
GOOGLE_MOBILE_REDIRECT_URI=/mobile/google/callback
MOBILE_GOOGLE_DEEP_LINK=prumo://google
```

Depois execute:

```bash
php artisan migrate --force
php artisan optimize:clear
```

Nunca coloque `GOOGLE_CLIENT_SECRET` no aplicativo, no JavaScript público ou no repositório.

## Aplicativo nativo

O arquivo `mobile/.env` precisa apenas habilitar o recurso e apontar para o Web/API do PRUMO:

```env
EXPO_PUBLIC_API_URL=https://noprumo.megaonline.app.br/api/v1/mobile
EXPO_PUBLIC_WEB_URL=https://noprumo.megaonline.app.br
EXPO_PUBLIC_GOOGLE_ENABLED=true
```

Não é necessário colocar Client ID ou Client Secret do Google no APK. O fluxo é:

1. app abre `/mobile/google` no servidor;
2. servidor redireciona para o Google;
3. Google retorna para `/mobile/google/callback`;
4. servidor valida `state`, código, perfil e vínculo;
5. servidor cria um código aleatório de uso único com expiração curta;
6. navegador retorna para `prumo://google`;
7. app troca o código pela sessão do PRUMO.

## Quem pode usar

- **Cliente:** pode criar/vincular sua conta Google dentro da empresa informada no app ou preencher seus dados pelo agendamento público. A mesma conta Google pode ser cliente de mais de uma empresa.
- **Proprietário:** pode criar uma nova empresa pelo cadastro Google no Web e depois usar o mesmo acesso no app operacional.
- **Administrador/recepção/profissional:** o acesso deve existir e estar autorizado pela empresa. O Google vincula esse usuário existente; não cria profissionais arbitrariamente pelo app.

## Segurança

- `state` aleatório e com expiração é validado no callback;
- o código Mobile é de uso único, expira em poucos minutos e só é armazenado como hash;
- o access token do Google não é persistido;
- o Client Secret fica apenas no servidor;
- clientes Google são isolados por empresa;
- equipe continua sujeita a usuário ativo, empresa ativa, função permitida e, para barbeiro, profissional ativo vinculado.

## Diagnóstico

Se o botão Google não aparecer, confirme `GOOGLE_LOGIN_ENABLED=true`, Client ID/Secret e execute `php artisan optimize:clear`.

Se o Google mostrar `redirect_uri_mismatch`, confira os três redirects de produção acima no Google Cloud e o valor real de `APP_URL`.

Use **PRUMO.bat → Google e conexões → Verificar acesso com Google** para revisar a configuração local.

A partir da 2.7.36, o aplicativo consulta `/api/v1/mobile/status` antes de mostrar/tentar o Google. O servidor precisa retornar `features.google_login.enabled=true`. Se estiver `false`, confira primeiro o `.env` e limpe o cache de configuração.

Se o navegador do celular abrir a página **“Página não encontrada”** ao tocar em Google, o servidor publicado está antigo ou a integração Google está desativada/incompleta. Atualize o Laravel para a mesma versão do aplicativo, execute `php artisan optimize:clear` e depois refaça a conferência. O fluxo Mobile não deve mais transformar esse caso em 404 nas versões atuais.
