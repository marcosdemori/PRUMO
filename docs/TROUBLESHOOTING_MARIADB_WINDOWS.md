# MariaDB no Windows — diagnóstico

## Erro `auth_gssapi_client`

Em algumas instalações MariaDB/Windows, a conta administrativa pode usar GSSAPI/SSPI. O `pdo_mysql` do PHP pode não autenticar com esse método.

O PRUMO resolve isso usando um usuário dedicado:

`prumo_app`

A aplicação não deve usar `root`.

## Fluxo automático

`PRUMO.bat`:

1. valida a conexão pelo próprio Laravel/PDO;
2. detecta `root`, `DB_URL`, GSSAPI e erros 1045;
3. localiza `mariadb.exe` e o plugin GSSAPI quando necessário;
4. solicita credencial administrativa de forma oculta somente se precisar criar/ajustar `prumo_app`;
5. preserva a conta administrativa;
6. grava no `.env` apenas `prumo_app` e sua senha dedicada;
7. limpa cache Laravel e repete o preflight.

## Diagnóstico manual

Execute:

```bat
PRUMO.bat diagnostico
```

Ou:

```bash
php scripts/check_database_connection.php
php artisan migrate:status
```

## Se o bootstrap não autenticar

Confirme a conta administrativa definida na instalação do MariaDB. O PRUMO não reseta `root`, não usa `skip-grant-tables` e não altera mecanismos de autenticação administrativos automaticamente.

## Migration parcialmente aplicada

A migration de automações (`000008`) é retomável porque houve uma correção histórica de índice MariaDB. Não apague o banco se ela já tiver criado tabelas antes de falhar; atualize o projeto e execute `php artisan migrate` novamente.
