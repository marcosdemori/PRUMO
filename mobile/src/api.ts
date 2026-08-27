export const API_URL=(process.env.EXPO_PUBLIC_API_URL||'https://noprumo.megaonline.app.br/api/v1/mobile').replace(/\/$/,'');
export const WEB_URL=(process.env.EXPO_PUBLIC_WEB_URL||API_URL.replace(/\/api\/v1\/mobile$/,'')).replace(/\/$/,'');
const API_TIMEOUT_MS=20000;
export const API_CANCELLED_STATUS=499;


const validationKeyMessages:Record<string,string>={
  'validation.required':'Preencha os campos obrigatórios.',
  'validation.email':'Informe um e-mail válido.',
  'validation.confirmed':'A confirmação informada não confere.',
  'validation.date':'Informe uma data válida.',
  'validation.before':'Informe uma data anterior à data atual.',
  'validation.digits':'Informe o código com a quantidade correta de números.',
  'validation.in':'Selecione uma opção válida.',
  'validation.integer':'Informe um número inteiro válido.',
  'validation.numeric':'Informe um valor numérico válido.',
  'validation.min':'O valor informado está abaixo do mínimo permitido.',
  'validation.max':'O valor informado excede o máximo permitido.',
  'validation.unique':'Este dado já está em uso.',
  'validation.exists':'A opção selecionada não é mais válida.',
};

function readableServerMessage(body:any):string{
  const firstFieldError=body?.errors&&typeof body.errors==='object'
    ? Object.values(body.errors).flat().find(item=>typeof item==='string'&&item.trim())
    : undefined;
  const source=String(firstFieldError||body?.message||'').trim();
  if(!source)return 'Não foi possível concluir a operação.';
  const exact=validationKeyMessages[source];
  if(exact)return exact;
  const validationKey=source.match(/validation\.[a-z_]+/i)?.[0]?.toLowerCase();
  if(validationKey)return validationKeyMessages[validationKey]||'Confira os dados informados e tente novamente.';
  return source
    .replace(/\s*\(and\s+\d+\s+more\s+errors?\)\.?/gi,'')
    .replace(/The ([^.]*) field is required\.?/gi,'O campo $1 é obrigatório.')
    .replace(/The ([^.]*) field must be a valid email address\.?/gi,'Informe um e-mail válido no campo $1.')
    .trim();
}

export class ApiError extends Error {
  constructor(message:string,public status:number,public fields?:Record<string,string[]>){super(message);}
}

export async function api<T>(path:string,options:RequestInit={},token?:string|null):Promise<T>{
  const controller=new AbortController();
  const timeout=setTimeout(()=>controller.abort(),API_TIMEOUT_MS);
  const originalSignal=options.signal;
  let cancelledByCaller=!!originalSignal?.aborted;
  const abortFromCaller=()=>{cancelledByCaller=true;controller.abort()};
  if(originalSignal&&!originalSignal.aborted)originalSignal.addEventListener('abort',abortFromCaller,{once:true});
  if(cancelledByCaller)controller.abort();

  try{
    const response=await fetch(`${API_URL}${path}`,{
      ...options,
      signal:controller.signal,
      headers:{
        Accept:'application/json',
        'Content-Type':'application/json',
        ...(token?{Authorization:`Bearer ${token}`}:{}) ,
        ...(options.headers||{}),
      },
    });
    const body=await response.json().catch(()=>({message:'Resposta inválida do servidor.'}));
    const rawMessage=typeof body?.message==='string'?body.message:'';
    const readableMessage=readableServerMessage(body);
    const missingApiRoute=response.status===404&&/route\s+api\/v1\/mobile/i.test(rawMessage);
    if(!response.ok)throw new ApiError(missingApiRoute?'O servidor do PRUMO está desatualizado em relação a este aplicativo. Atualize o sistema no servidor e tente novamente.':readableMessage,response.status,body.errors);
    return body as T;
  }catch(error){
    if(error instanceof ApiError)throw error;
    if(cancelledByCaller||originalSignal?.aborted)throw new ApiError('Solicitação cancelada.',API_CANCELLED_STATUS);
    if(controller.signal.aborted)throw new ApiError('A conexão demorou demais. Verifique sua internet e tente novamente.',0);
    throw new ApiError('Não foi possível conectar ao PRUMO. Verifique sua internet e tente novamente.',0);
  }finally{
    clearTimeout(timeout);
    originalSignal?.removeEventListener('abort',abortFromCaller);
  }
}

export const post=<T>(path:string,data:unknown,token?:string|null)=>api<T>(path,{method:'POST',body:JSON.stringify(data)},token);
export const put=<T>(path:string,data:unknown,token?:string|null)=>api<T>(path,{method:'PUT',body:JSON.stringify(data)},token);
export const del=<T>(path:string,token?:string|null)=>api<T>(path,{method:'DELETE'},token);
