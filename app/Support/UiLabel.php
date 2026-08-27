<?php

namespace App\Support;

final class UiLabel
{
    private const STATUS = [
        'active' => 'Ativo', 'authorized' => 'Autorizado', 'inactive' => 'Inativo', 'pending' => 'Pendente', 'paid' => 'Pago',
        'cancelled' => 'Cancelado', 'canceled' => 'Cancelado', 'completed' => 'Concluído', 'failed' => 'Falhou',
        'sent' => 'Enviado', 'sending' => 'Enviando', 'scheduled' => 'Agendado', 'confirmed' => 'Confirmado',
        'in_service' => 'Em atendimento', 'no_show' => 'Faltou', 'open' => 'Aberto', 'closed' => 'Finalizado',
        'resolved' => 'Resolvido', 'suspended' => 'Suspenso', 'past_due' => 'Pagamento pendente',
        'trial' => 'Período de teste', 'missing' => 'Sem assinatura', 'waiting' => 'Aguardando',
        'contacted' => 'Contatado', 'booked' => 'Agendou', 'expired' => 'Expirado', 'exhausted' => 'Esgotado',
        'blocked' => 'Bloqueado', 'approved' => 'Aprovado', 'rejected' => 'Recusado', 'superseded' => 'Substituído',
        'processed' => 'Processado', 'received' => 'Recebido', 'ignored' => 'Ignorado', 'error' => 'Erro',
        'refunded' => 'Reembolsado', 'authorized' => 'Autorizado', 'created' => 'Criado', 'queued' => 'Na fila',
        'rewarded' => 'Recompensado', 'delivered' => 'Entregue', 'disabled' => 'Desativado',
        'in_process' => 'Em processamento', 'charged_back' => 'Estornado', 'paused' => 'Pausado',
    ];

    private const TYPE = [
        'general' => 'Geral', 'service' => 'Atendimento', 'product' => 'Produto', 'contact' => 'Contato',
        'receivable' => 'A receber', 'payable' => 'A pagar', 'percentage' => 'Percentual', 'fixed' => 'Valor fixo',
        'supply' => 'Suprimento', 'withdrawal' => 'Sangria', 'expense' => 'Despesa', 'sale' => 'Venda',
        'coupon' => 'Cupom', 'loyalty' => 'Fidelidade', 'package' => 'Pacote', 'membership' => 'Clube',
        'earn' => 'Crédito de pontos', 'redeem' => 'Resgate de pontos', 'referral' => 'Indicação',
        'export' => 'Exportação', 'anonymize' => 'Anonimização', 'subscription_payment' => 'Pagamento de assinatura',
        'trial_ending' => 'Fim do período de teste', 'payment_approved' => 'Pagamento aprovado',
        'confirmation' => 'Confirmação', 'reminder_24h' => 'Lembrete de 24 h', 'reminder_2h' => 'Lembrete de 2 h',
        'recovery' => 'Recuperação', 'birthday' => 'Aniversário', 'waitlist' => 'Lista de espera',
        'conversation' => 'Atendimento', 'login_failed' => 'Falha de acesso', 'login_success' => 'Acesso realizado',
        'google_login_success' => 'Acesso com Google realizado', 'logout' => 'Saída do sistema',
        'invoice_created' => 'Fatura criada', 'payment_pending' => 'Pagamento pendente',
        'subscription_suspended' => 'Assinatura suspensa', 'subscription_recurring_cancelled' => 'Renovação automática cancelada',
    ];

    private const ROLE = [
        'owner' => 'Proprietário', 'admin' => 'Administrador', 'reception' => 'Recepção', 'barber' => 'Barbeiro',
        'staff' => 'Profissional', 'client' => 'Cliente',
    ];

    private const PRIORITY = [
        'low' => 'Baixa', 'medium' => 'Média', 'normal' => 'Normal', 'high' => 'Alta', 'critical' => 'Crítica',
        'urgent' => 'Urgente',
    ];

    private const PAYMENT_METHOD = [
        'cash' => 'Dinheiro', 'pix' => 'Pix', 'debit_card' => 'Cartão de débito',
        'credit_card' => 'Cartão de crédito', 'bank_transfer' => 'Transferência bancária', 'other' => 'Outro',
    ];

    private const HEALTH_CHECK = [
        'database' => 'Banco de dados',
        'storage' => 'Armazenamento de arquivos',
        'bootstrap_cache' => 'Arquivos temporários de inicialização',
        'storage_framework' => 'Pastas internas de funcionamento',
        'storage_logs' => 'Histórico do sistema',
        'storage_private' => 'Arquivos protegidos',
        'cache' => 'Memória temporária',
        'queue_configured' => 'Processamento em segundo plano configurado',
        'mail_configured' => 'Envio de e-mails configurado',
        'backup_service' => 'Cópia de segurança disponível',
        'audit_service' => 'Histórico de alterações disponível',
    ];


    private const AUDIT_ACTION = [
        'company.created' => 'Barbearia criada',
        'company.activated' => 'Barbearia ativada',
        'company.deactivated' => 'Barbearia desativada',
        'subscription.updated' => 'Assinatura atualizada',
        'plan.created' => 'Plano criado',
        'plan.updated' => 'Plano atualizado',
        'saas.billing_settings.updated' => 'Configuração das assinaturas atualizada',
        'saas.mercadopago.connection_tested' => 'Conexão Mercado Pago testada',
        'saas.monitor.executed' => 'Processamento das assinaturas executado',
    ];

    public static function status(?string $value): string { return self::map($value, self::STATUS, 'Situação não reconhecida'); }
    public static function type(?string $value): string { return self::map($value, self::TYPE, 'Tipo não reconhecido'); }
    public static function role(?string $value): string { return self::map($value, self::ROLE, 'Perfil não reconhecido'); }
    public static function priority(?string $value): string { return self::map($value, self::PRIORITY, 'Prioridade não reconhecida'); }
    public static function paymentMethod(?string $value): string { return self::map($value, self::PAYMENT_METHOD, 'Forma de pagamento não reconhecida'); }
    public static function healthCheck(?string $value): string { return self::map($value, self::HEALTH_CHECK, 'Verificação operacional'); }
    public static function auditAction(?string $value): string { return self::map($value, self::AUDIT_ACTION, 'Ação administrativa'); }
    public static function yesNo(mixed $value): string { return $value ? 'Sim' : 'Não'; }

    private static function map(?string $value, array $labels, string $fallback): string
    {
        $key = trim((string) $value);
        if ($key === '') return '—';
        return $labels[$key] ?? $fallback;
    }
}
