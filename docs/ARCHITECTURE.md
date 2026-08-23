# Arquitetura do PRUMO

## Aplicação

PRUMO é um monólito Laravel multiempresa. Regras de negócio, autenticação, painel, booking público, SaaS e APIs usadas pelo Mobile ficam na mesma aplicação.

## Camadas principais

- `app/Http/Controllers` — entrada HTTP e coordenação de fluxos.
- `app/Services` — regras de agenda, financeiro, CRM, automação, recorrência, SaaS, segurança e prontidão.
- `app/Models` — entidades Eloquent.
- `resources/views` — Blade Web/PWA.
- `database/migrations` — fonte de verdade do banco.
- `routes/web.php` — rotas Web, booking e plataforma.
- `routes/console.php` — scheduler/rotinas Artisan.
- `mobile/` — aplicativo nativo React Native/Expo com experiência de cliente e profissional. Clientes usam `/api/v1/mobile`; equipe usa `/api/v1/mobile/staff` com tokens e escopo próprios.

## Multiempresa

Os dados operacionais são isolados por `company_id` e, quando aplicável, `branch_id`. A administração SaaS usa estruturas próprias (`platform_admins`, `saas_plans`, `company_subscriptions`) e não reutiliza papéis internos da barbearia.

## Módulos

- Agenda e booking
- Atendimento, comandas e pagamentos
- Produtos, estoque e comissões
- Caixa e financeiro
- CRM e ficha do cliente
- Pacotes, clube, fidelidade e cupons
- Automação e lista de espera
- SaaS / administração da plataforma
- Segurança, auditoria, LGPD e backups
- Google OAuth

## Banco

MariaDB/MySQL com migrations Laravel. O snapshot `database/schema/prumo.sql` é apenas referência; atualizações devem ser realizadas por migrations.
