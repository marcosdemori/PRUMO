# PRUMO Mobile Android

## Identificação

- appId: `br.com.megaonline.prumo`
- versionName: `1.2.5`
- versionCode: `25`
- Capacitor: `8.5.0`

## Arquitetura atual

O aplicativo é um container Capacitor conectado à Web PRUMO. Produção:

`https://noprumo.megaonline.app.br`

Em emulador Android local, o PRUMO usa:

`http://10.0.2.2:8000`

## Central Windows

Use `PRUMO.bat` → **Mobile e Android** para:

- preparar dependências/Capacitor;
- executar no emulador;
- abrir Android Studio;
- gerar APK debug;
- gerar AAB release;
- restaurar a URL de produção.

## Publicação

Antes de publicar:

1. configure assinatura permanente;
2. gere AAB release;
3. valide login, booking, permissões, uploads e notificações em aparelho físico;
4. confirme que a URL é HTTPS de produção;
5. execute a homologação comercial.

Não inclua keystore, senhas de assinatura, APK/AAB ou `mobile/android` gerado no ZIP fonte oficial.
