import {api} from './api';

const CLIENT_BOOTSTRAP_TTL_MS=60000;
type CacheEntry={expiresAt:number;data?:any;pending?:Promise<any>;generation:number};
const clientBootstrapCache=new Map<string,CacheEntry>();

export async function getClientBootstrap(token:string,force=false):Promise<any>{
  const now=Date.now();
  const current=clientBootstrapCache.get(token);
  if(!force&&current?.data&&current.expiresAt>now)return current.data;
  if(!force&&current?.pending)return current.pending;

  const generation=(current?.generation??0)+1;
  const pending=api<any>('/bootstrap',{},token).then(data=>{
    const latest=clientBootstrapCache.get(token);
    if(!latest||latest.generation===generation){
      clientBootstrapCache.set(token,{data,expiresAt:Date.now()+CLIENT_BOOTSTRAP_TTL_MS,generation});
    }
    return data;
  }).catch(error=>{
    if(clientBootstrapCache.get(token)?.generation===generation)clientBootstrapCache.delete(token);
    throw error;
  });

  clientBootstrapCache.set(token,{expiresAt:now+CLIENT_BOOTSTRAP_TTL_MS,pending,generation});
  return pending;
}

export function clearClientBootstrapCache(token?:string|null):void{
  if(token)clientBootstrapCache.delete(token);
  else clientBootstrapCache.clear();
}
