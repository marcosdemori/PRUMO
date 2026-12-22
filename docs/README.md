# Guias do PRUMO

Aqui ficam somente os guias atuais do projeto. O histórico de mudanças permanece no [`CHANGELOG.md`](../CHANGELOG.md), evitando arquivos repetidos por versão.

## Instalação e uso

- [`CENTRAL_WINDOWS.md`](CENTRAL_WINDOWS.md) — instalação, atualização e uso da Central Windows.
- [`COMO_FUNCIONA.md`](COMO_FUNCIONA.md) — visão geral de como as partes do PRUMO trabalham juntas.
- [`ROTINAS.md`](ROTINAS.md) — rotinas de manutenção, cópia de segurança e tarefas automáticas.
- [`PUBLICACAO.md`](PUBLICACAO.md) — publicação e atualização do PRUMO na hospedagem.
- [`SOLUCAO_DE_PROBLEMAS.md`](SOLUCAO_DE_PROBLEMAS.md) — solução dos problemas mais comuns no Windows e no banco de dados.

## Acessos e aplicativo

- [`ACESSO_GOOGLE.md`](ACESSO_GOOGLE.md) — configuração do acesso com Google.
- [`APLICATIVO_ANDROID.md`](APLICATIVO_ANDROID.md) — preparação e publicação do aplicativo Android.

## Produto

- [`IDENTIDADE.md`](IDENTIDADE.md) — identidade visual PRUMO.
- [`EVOLUCAO.md`](EVOLUCAO.md) — melhorias entregues e próximos passos.
- [`NOVIDADES.md`](NOVIDADES.md) — resumo da versão atual.
- [`CONFERENCIA.md`](CONFERENCIA.md) — conferência antes de liberar uma versão para clientes.

## Repositório e licença

- [`LICENSE`](../LICENSE) — licença MIT do projeto.
- [`CHANGELOG.md`](../CHANGELOG.md) — histórico consolidado de versões.
- **Versionamento seguro:** apenas `.env.example` deve ser versionado. Arquivos `.env*`, logs (`storage/logs/*.log`), chaves/certificados (`*.pem`, `*.key`, `*.p12`, `*.pfx`, `*.keystore`, `*.jks`) e arquivos `CREDENCIAIS*` / `SERVER_CREDENTIALS*` são ignorados no `.gitignore`.

Relatórios pontuais de revisão não são mantidos como arquivos separados. O resultado consolidado entra na evolução do produto, nas novidades da versão e no histórico de mudanças.
