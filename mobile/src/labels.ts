const statusLabels:Record<string,string>={
  active:'Ativo',inactive:'Inativo',pending:'Pendente',paid:'Pago',cancelled:'Cancelado',canceled:'Cancelado',
  completed:'Concluído',failed:'Falhou',sent:'Enviado',sending:'Enviando',scheduled:'Agendado',confirmed:'Confirmado',
  in_service:'Em atendimento',no_show:'Faltou',open:'Aberto',closed:'Finalizado',resolved:'Resolvido',suspended:'Suspenso',
  past_due:'Pagamento pendente',trial:'Período de teste',missing:'Sem assinatura',waiting:'Aguardando',contacted:'Contatado',
  booked:'Agendou',expired:'Expirado',exhausted:'Esgotado',blocked:'Bloqueado',approved:'Aprovado',rejected:'Recusado',
  processed:'Processado',received:'Recebido',ignored:'Ignorado',error:'Erro',rewarded:'Recompensado',
  authorized:'Autorizado',refunded:'Reembolsado',charged_back:'Estornado',in_process:'Em processamento',queued:'Na fila',delivered:'Entregue',disabled:'Desativado',
};

const roleLabels:Record<string,string>={owner:'Proprietário',admin:'Administrador',reception:'Recepção',barber:'Barbeiro',staff:'Profissional',client:'Cliente'};

export function statusLabel(value:unknown):string{return label(value,statusLabels,'Situação não reconhecida')}
export function roleLabel(value:unknown):string{return label(value,roleLabels,'Perfil não reconhecido')}

function label(value:unknown,map:Record<string,string>,fallback:string):string{
  const key=String(value??'').trim();
  if(!key)return '—';
  return map[key]||fallback;
}
