# Login e cadastro com Google

O PRUMO usa **OAuth 2.0 + OpenID Connect do Google diretamente**, sem depender do pacote Laravel Socialite. A integração usa o cliente HTTP já disponível no ecossistema Laravel, valida `state` na sessão e consulta o endpoint oficial de `userinfo` após a troca do código OAuth.

## Google Cloud

Crie um **OAuth Client ID** do tipo **Web application** e cadastre os redirects autorizados:

```text
http://127.0.0.1:8000/auth/google/callback
https://noprumo.megaonline.app.br/auth/google/callback
```

No ambiente local, use o mesmo host configurado em `APP_URL`. Se trocar `127.0.0.1` por `localhost`, o redirect cadastrado no Google também precisa usar exatamente `localhost`.

## Variáveis de ambiente

```env
GOOGLE_LOGIN_ENABLED=true
GOOGLE_SELF_REGISTRATION=true
GOOGLE_CLIENT_ID=SEU_CLIENT_ID
GOOGLE_CLIENT_SECRET=SEU_CLIENT_SECRET
GOOGLE_REDIRECT_URI=/auth/google/callback
```

Em produção, mantenha `GOOGLE_CLIENT_SECRET` somente no `.env` do servidor.

## Fluxo

- usuário existente com o mesmo e-mail: o PRUMO vincula `google_id` e inicia a sessão;
- usuário novo, quando `GOOGLE_SELF_REGISTRATION=true`: informa a barbearia e recebe Company, perfil, unidade principal, Owner e plano Starter/trial;
- usuário novo com auto cadastro desativado: o acesso é recusado até que um administrador crie o usuário;
- a senha da conta Google e o access token não são persistidos pelo PRUMO.

## Segurança

O PRUMO gera um `state` aleatório por tentativa e exige correspondência no callback. O código recebido é trocado por token diretamente no backend usando `client_id`, `client_secret` e o mesmo redirect URI. O perfil é então consultado no endpoint OpenID Connect `userinfo`.

## Central Windows

Use **Google e integrações > Status Google OAuth** para verificar as variáveis locais. Não é necessário instalar Socialite nem qualquer pacote Composer adicional para o Google.
