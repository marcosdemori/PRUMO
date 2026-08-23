import Constants from 'expo-constants';
import {Alert, Linking, Platform} from 'react-native';

type Release={version:string;version_code:number;apk_url:string;mandatory?:boolean;sha256?:string};
const UPDATE_URL=process.env.EXPO_PUBLIC_UPDATE_URL||'https://updates.megaonline.app.br/android/prumo-app/latest.json';
const TRUSTED_APK_PREFIX='https://updates.megaonline.app.br/android/prumo-app/';
const UPDATE_TIMEOUT_MS=10000;
let lastPromptedCode=0;
let checking:Promise<void>|null=null;

async function runCheck():Promise<void>{
  if(Platform.OS!=='android')return;
  const controller=new AbortController();
  const timeout=setTimeout(()=>controller.abort(),UPDATE_TIMEOUT_MS);
  try{
    const response=await fetch(`${UPDATE_URL}${UPDATE_URL.includes('?')?'&':'?'}t=${Date.now()}`,{signal:controller.signal,headers:{Accept:'application/json','Cache-Control':'no-cache'}});
    if(!response.ok)return;
    const release=await response.json() as Release;
    const installed=Number((Constants.expoConfig?.android as any)?.versionCode||0);
    const available=Number(release.version_code||0);
    if(!release.apk_url||!release.apk_url.startsWith(TRUSTED_APK_PREFIX)||!Number.isFinite(available)||available<=installed||available===lastPromptedCode)return;
    lastPromptedCode=available;
    Alert.alert('Atualização disponível',`Uma nova versão do PRUMO (${release.version}) está pronta para instalar.`,[
      ...(!release.mandatory?[{text:'Depois',style:'cancel' as const}]:[]),
      {text:'Baixar atualização',onPress:()=>Linking.openURL(release.apk_url)},
    ],{cancelable:!release.mandatory});
  }finally{clearTimeout(timeout);}
}

export function checkForAppUpdate():Promise<void>{
  if(checking)return checking;
  checking=runCheck().catch(()=>{}).finally(()=>{checking=null});
  return checking;
}
