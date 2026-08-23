import * as SecureStore from 'expo-secure-store';
import {router} from 'expo-router';
import React,{createContext,useContext,useEffect,useMemo,useState} from 'react';
import {AppState} from 'react-native';
import {post} from './api';
import {clearStoredPushToken,getStoredPushToken,listenNotificationLinks,registerNotifications} from './notifications';
import {clearClientBootstrapCache} from './catalog';
import {checkForAppUpdate} from './updates';

export type Session={kind:'client'|'staff';token:string;expires_at:string;profile_required?:boolean;company:{id:number;name:string;slug?:string};client?:{id:number;name:string;email:string};user?:{id:number;name:string;email:string;role:string;professional?:{id:number;name:string;color:string}|null}};
type AuthValue={session:Session|null;ready:boolean;save:(session:Session)=>Promise<void>;signOut:()=>Promise<void>};
const AuthContext=createContext<AuthValue|null>(null);
const KEY='prumo.client.session';

export function AuthProvider({children}:{children:React.ReactNode}){
  const [session,setSession]=useState<Session|null>(null);
  const [ready,setReady]=useState(false);

  useEffect(()=>{
    SecureStore.getItemAsync(KEY).then(value=>{
      if(value){
        try{
          const parsed=JSON.parse(value) as Session;
          if(new Date(parsed.expires_at)>new Date())setSession({...parsed,kind:parsed.kind||'client'});
          else SecureStore.deleteItemAsync(KEY).catch(()=>{});
        }catch{SecureStore.deleteItemAsync(KEY).catch(()=>{});}
      }
    }).finally(()=>setReady(true));

    const appState=AppState.addEventListener('change',state=>{if(state==='active')checkForAppUpdate().catch(()=>{})});
    const listener=listenNotificationLinks();
    return()=>{appState.remove();listener.remove();};
  },[]);

  useEffect(()=>{if(ready)checkForAppUpdate().catch(()=>{});},[ready]);
  useEffect(()=>{if(session)registerNotifications(session).catch(()=>{});},[session]);

  const value=useMemo<AuthValue>(()=>({
    session,
    ready,
    save:async next=>{await SecureStore.setItemAsync(KEY,JSON.stringify(next));setSession(next);},
    signOut:async()=>{
      const current=session;
      const pushToken=await getStoredPushToken().catch(()=>null);
      if(current){
        try{
          await post(current.kind==='staff'?'/staff/auth/logout':'/auth/logout',{push_token:pushToken||undefined},current.token);
        }catch{}
      }
      clearClientBootstrapCache(current?.token);
      await Promise.allSettled([SecureStore.deleteItemAsync(KEY),clearStoredPushToken()]);
      setSession(null);
      if(current?.kind==='staff') router.replace({pathname:'/login',params:{mode:'staff'}});
      else router.replace('/companies');
    },
  }),[session,ready]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(){
  const value=useContext(AuthContext);
  if(!value)throw new Error('Provedor de autenticação ausente');
  return value;
}
