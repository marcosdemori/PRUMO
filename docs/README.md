# Documentação do PRUMO

Este diretório contém apenas documentação canônica e atual. O histórico de mudanças por versão fica exclusivamente no [`CHANGELOG.md`](../CHANGELOG.md), evitando manter dezenas de arquivos `UPDATE_v*.md` redundantes.

## Desenvolvimento

- [`WINDOWS.md`](WINDOWS.md) — instalação, atualização e uso da Central Windows.
- [`ARCHITECTURE.md`](ARCHITECTURE.md) — visão técnica, módulos e responsabilidades.

## Operação

- [`OPERATIONS.md`](OPERATIONS.md) — filas, scheduler, backup, restore, health e manutenção.
- [`DEPLOY_HOSTINGER.md`](DEPLOY_HOSTINGER.md) — publicação e atualização em hospedagem PHP/MariaDB.
- [`TROUBLESHOOTING_MARIADB_WINDOWS.md`](TROUBLESHOOTING_MARIADB_WINDOWS.md) — autenticação e diagnóstico MariaDB local.

## Integrações

- [`GOOGLE_LOGIN.md`](GOOGLE_LOGIN.md) — login/cadastro via Google OAuth.

## Mobile

- [`mobile/ANDROID.md`](mobile/ANDROID.md) — app nativo, Expo/EAS, Android, APK/AAB e API.

## Produto e release

- [`brand/IDENTIDADE.md`](brand/IDENTIDADE.md) — identidade visual PRUMO.
- [`product/ROADMAP.md`](product/ROADMAP.md) — escopo entregue, pendências e prioridades do produto.
- [`release/RELEASE_NOTES.md`](release/RELEASE_NOTES.md) — estado da versão candidata atual.
- [`release/HOMOLOGACAO_COMERCIAL.md`](release/HOMOLOGACAO_COMERCIAL.md) — checklist de release comercial.

Relatórios pontuais de auditoria não são mantidos como arquivos separados. O resultado consolidado entra no roadmap, nas notas da versão atual e no changelog.

## Banco

As migrations em `database/migrations/` são a fonte de verdade do schema. `database/schema/prumo.sql` é apenas um snapshot de referência da estrutura atual e não substitui `php artisan migrate`.
