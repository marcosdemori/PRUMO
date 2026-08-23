# Homologação comercial do PRUMO

## Gate automatizado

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

## Checklist Web

- landing e login
- Google OAuth, quando habilitado
- onboarding
- agenda / booking / lista de espera
- clientes / CRM
- comandas / estoque / comissões
- caixa / financeiro
- recorrência e fidelidade
- automações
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

## Critério de liberação

Nenhuma pendência crítica de banco, segurança, backup, scheduler, autenticação ou navegação pode permanecer aberta antes da publicação comercial.
