# Conferência antes de liberar o PRUMO

## Conferência automática

Pelo Windows:

```bat
PRUMO.bat homologar
```

Ou pelo Laravel:

```bash
php scripts/validate_release.php
php artisan test
php artisan prumo:production-check --strict
php artisan prumo:commercial-check --strict
```

## Conferência do sistema

- landing e login
- acesso com Google, quando habilitado
- implantação
- agenda / agendamento público / lista de espera
- clientes / CRM
- comandas / estoque / comissões
- caixa / financeiro
- benefícios e fidelidade
- Automações
- administração SaaS
- privacidade / segurança
- páginas de erro e health check

## Checklist operacional

- migrations concluídas
- views Blade compiladas
- backup recente íntegro
- scheduler com heartbeat
- Queue operacional
- conta de administração da plataforma válida
- nenhum seed/demo exposto em produção
- apenas `.env.example` versionado no Git (sem `.env*`, credenciais, chaves/certificados ou arquivos em `storage/logs/*.log`)

## Checklist Mobile

- versão sincronizada
- URL de produção restaurada
- APK debug testado
- AAB release assinado para distribuição
- navegação e cliques validados em tela estreita/aparelho físico
- recuperação de senha validada para cliente e profissional
- comanda concluída no Mobile com item e pagamento
- notificações recebidas e abrindo a tela correta
- lembrete de 24 horas enviado uma única vez
- recepção, administrador e profissional respeitando suas agendas
- atualização Android validada em aparelho físico sem abrir navegador
- primeira autorização de instalação interna validada no Android 8+
- segunda atualização validada sem repetir a autorização quando ela permanece concedida

## Critério de liberação

Nenhuma pendência crítica de banco, segurança, backup, scheduler, autenticação ou navegação pode permanecer aberta antes da publicação comercial.
