# PRUMO no Windows

## Requisitos

- PHP 8.3 ou superior
- Composer
- MariaDB/MySQL
- Node.js 22+ e npm para Mobile
- PowerShell 5.1+ para scripts auxiliares
- Java/Android Studio quando for gerar ou executar Android

## Launcher oficial

Use somente:

```bat
PRUMO.bat
```

Launchers antigos ou paralelos não fazem parte do projeto. A Central Windows remove nomes legados conhecidos quando encontrados.

## Primeira execução

1. Abra `PRUMO.bat`.
2. Entre em **Ambiente local e Web**.
3. Execute **SUBIR TUDO**.
4. Se o MariaDB solicitar credencial administrativa, informe a conta configurada na instalação. Essa credencial é usada apenas para criar/validar `prumo_app` e não é gravada no `.env`.

O fluxo executa:

- validação de `composer.json` x `composer.lock` quando o lock existe
- Composer / OAuth Google nativo
- `.env` e APP_KEY
- preflight Laravel/PDO
- criação/validação de `prumo_app`
- migrations
- compilação Blade (`view:cache`)
- seed demo somente em `APP_ENV=local`
- dependências Mobile / Capacitor
- Web + Queue + Scheduler

## Comandos diretos

```bat
PRUMO.bat iniciar
PRUMO.bat atualizar
PRUMO.bat web
PRUMO.bat parar
PRUMO.bat quality
PRUMO.bat homologar
PRUMO.bat mobile
PRUMO.bat backup
PRUMO.bat diagnostico
```

## Cache local

A opção **Limpar caches Laravel** executa `optimize:clear` e `view:clear`. Em ambiente local, o PRUMO também evita que service workers antigos mantenham CSS/JS defasados durante homologação.


## Composer e lock

O PRUMO não executa `composer update` automaticamente. Se `composer.json` e `composer.lock` estiverem divergentes, a Central interrompe a preparação e mostra o diagnóstico do Composer. A integração Google não depende mais de Socialite, portanto o lock anterior permanece compatível após a atualização para v1.1.3.
