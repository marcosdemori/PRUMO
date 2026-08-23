export const API_URL=(process.env.EXPO_PUBLIC_API_URL||'https://noprumo.megaonline.app.br/api/v1/mobile').replace(/\/$/,'');
export const WEB_URL=(process.env.EXPO_PUBLIC_WEB_URL||API_URL.replace(/\/api\/v1\/mobile$/,'')).replace(/\/$/,'');
const API_TIMEOUT_MS=20000;
export const API_CANCELLED_STATUS=499;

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
    const missingApiRoute=response.status===404&&/route\s+api\/v1\/mobile/i.test(rawMessage);
    if(!response.ok)throw new ApiError(missingApiRoute?'O servidor do PRUMO está desatualizado em relação a este aplicativo. Atualize a Web/API no servidor e tente novamente.':(rawMessage||'Não foi possível concluir a operação.'),response.status,body.errors);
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
