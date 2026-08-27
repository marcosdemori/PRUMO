# Roadmap do PRUMO

Estado funcional revisado na versão `2.7.31`. Este documento registra somente lacunas reais; o histórico concluído fica no [`CHANGELOG.md`](../../CHANGELOG.md).

## Entregue

- gestão Web de agenda, clientes, CRM, recorrência, profissionais, serviços, comandas, produtos, financeiro e administração;
- aplicativo nativo único, sem WebView, com fluxos separados para cliente e profissional;
- cadastro, verificação de e-mail, login, perfil, benefícios, histórico, cancelamento e novo agendamento do cliente;
- seleção de “qualquer profissional disponível” e repetição do último serviço;
- agenda diária, comissão e ações operacionais básicas do profissional;
- API Mobile versionada, tokens revogáveis e isolamento por empresa;
- PWA, Central Windows, backups, health checks e validação comercial;
- BI operacional Web/Mobile, avaliações pós-atendimento e reputação profissional;
- atendimento conversacional WhatsApp reaproveitando disponibilidade, agenda e fila existentes;
- PIX Mercado Pago por barbearia com confirmação server-side e fechamento pela mesma comanda.
- cobrança SaaS recorrente com faturas, tolerância e suspensão, além de configuração/diagnóstico do Mercado Pago pela própria tela Financeiro SaaS.
- hardening comercial 2.7.31: isolamento multiempresa central, recuperação de senha Web, revogação de sessão, OTP lento, proteção Host/CORS/CSP/SSRF e retenção de segurança.

## Entregas concluídas nesta etapa

- atendimento completo no Mobile profissional, com itens, comanda, pagamento e conclusão;
- recuperação de senha por código de e-mail para cliente e profissional;
- registro de dispositivos, notificações push, lembrete de horário e atalhos internos;
- configuração do EAS por variáveis seguras, sem identificadores privados no código;
- testes automatizados das jornadas de cliente, profissional, recepção e administrador.
- conexão WhatsApp neutra com webhook padrão, API HTTP configurável e API oficial.

## Ações externas antes da publicação

1. Configurar as credenciais iOS quando a publicação na App Store for iniciada; a chave Android já foi criada no EAS.
2. Homologar em aparelhos reais, gerar o AAB e publicar em faixa interna da Play Console.
3. Confirmar que o scheduler do servidor executa os lembretes do aplicativo.

## Prioridade média

- sinal/pagamento antecipado no booking público usando a mesma infraestrutura PIX da comanda;
- agenda semanal, lista compacta e reagendamento mais rápido para a equipe;
- portfólio do profissional e compartilhamento do link/QR de agendamento;
- regras avançadas de serviço: adicionais, intervalo, recursos e combinações.

## Evolução posterior

- emissão fiscal/NFS-e após definição do provedor nacional/municipal e credenciais reais;
- split de pagamento e repasse;
- múltiplas unidades com visão consolidada;
- integrações de aquisição e reservas de terceiros.

## Critério para remover uma pendência

Uma entrega só sai deste roadmap quando tiver implementação Web/API/Mobile aplicável, teste automatizado, documentação operacional e homologação em dispositivo ou navegador real.
