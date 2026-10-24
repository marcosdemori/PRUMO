import * as Application from 'expo-application';
import Constants from 'expo-constants';
import {Alert,Linking,Platform} from 'react-native';

type Release={version:string;version_code:number;apk_url:string;mandatory?:boolean;sha256?:string};
type UpdateCheckOptions={interactive?:boolean};

const UPDATE_URL=process.env.EXPO_PUBLIC_UPDATE_URL||'https://updates.megaonline.app.br/android/prumo-app/latest.json';
const TRUSTED_APK_PREFIX='https://updates.megaonline.app.br/android/prumo-app/';
const INTERNAL_INSTALL_SCHEME='prumo-update://install';
const UPDATE_TIMEOUT_MS=10000;
let lastPromptedCode=0;
let checking:Promise<void>|null=null;

function installedBuildCode():number{
  const native=Number(Application.nativeBuildVersion||0);
  if(Number.isFinite(native)&&native>0)return native;
  const embedded=Number((Constants.expoConfig?.android as any)?.versionCode||0);
  return Number.isFinite(embedded)&&embedded>0?embedded:0;
}

function installedVersion():string{
  return Application.nativeApplicationVersion||Constants.expoConfig?.version||'desconhecida';
}

function validRelease(value:unknown):value is Release{
  if(!value||typeof value!=='object')return false;
  const release=value as Partial<Release>;
  const code=Number(release.version_code||0);
  const sha=(release.sha256||'').trim().toLowerCase();
  return typeof release.version==='string'&&!!release.version.trim()
    &&Number.isInteger(code)&&code>0
    &&typeof release.apk_url==='string'&&release.apk_url.startsWith(TRUSTED_APK_PREFIX)
    &&/^[a-f0-9]{64}$/.test(sha);
}

function internalInstallerUrl(release:Release):string{
  const params=[
    `url=${encodeURIComponent(release.apk_url)}`,
    `sha256=${encodeURIComponent((release.sha256||'').trim().toLowerCase())}`,
    `version=${encodeURIComponent(release.version.trim())}`,
    `version_code=${encodeURIComponent(String(release.version_code))}`,
  ];
  return `${INTERNAL_INSTALL_SCHEME}?${params.join('&')}`;
}

async function startInternalUpdate(release:Release):Promise<void>{
  try{
    await Linking.openURL(internalInstallerUrl(release));
  }catch{
    Alert.alert(
      'Não foi possível iniciar a atualização',
      'O instalador interno do PRUMO não está disponível nesta versão. Feche o aplicativo, abra novamente e tente de novo.',
    );
  }
}

async function runCheck({interactive=false}:UpdateCheckOptions={}):Promise<void>{
  if(Platform.OS!=='android'){
    if(interactive)Alert.alert('Atualizações','A atualização direta pelo aplicativo está disponível somente no Android.');
    return;
  }

  const controller=new AbortController();
  const timeout=setTimeout(()=>controller.abort(),UPDATE_TIMEOUT_MS);
  try{
    const response=await fetch(`${UPDATE_URL}${UPDATE_URL.includes('?')?'&':'?'}t=${Date.now()}`,{
      signal:controller.signal,
      headers:{Accept:'application/json','Cache-Control':'no-cache, no-store',Pragma:'no-cache'},
    });
    if(!response.ok)throw new Error(`Não foi possível consultar as atualizações (erro ${response.status}).`);

    const payload=await response.json() as unknown;
    if(!validRelease(payload))throw new Error('A atualização disponível não passou pela conferência de segurança.');

    const release=payload;
    const installed=installedBuildCode();
    const available=Number(release.version_code);
    if(installed<1)throw new Error('Não foi possível identificar a versão interna instalada do PRUMO.');

    if(available>installed){
      if(available===lastPromptedCode&&!interactive)return;
      lastPromptedCode=available;
      Alert.alert(
        'Atualização disponível',
        `A versão ${release.version} está pronta. O PRUMO fará o download sem abrir o navegador e o Android pedirá apenas a confirmação da instalação.`,
        [
          ...(!release.mandatory?[{text:'Depois',style:'cancel' as const}]:[]),
          {text:'Atualizar agora',onPress:()=>{startInternalUpdate(release).catch(()=>{});}},
        ],
        {cancelable:!release.mandatory},
      );
      return;
    }

    if(interactive){
      Alert.alert('PRUMO atualizado',`Você já está na versão mais recente disponível.\n\nVersão instalada: ${installedVersion()}\nVersão disponível: ${release.version}`);
    }
  }catch(error){
    if(interactive){
      const message=error instanceof Error?error.message:'Não foi possível consultar as atualizações.';
      Alert.alert('Não foi possível verificar',`${message}\n\nConfira sua conexão e tente novamente.`);
    }
  }finally{
    clearTimeout(timeout);
  }
}

export function checkForAppUpdate(options:UpdateCheckOptions={}):Promise<void>{
  if(checking){
    if(options.interactive)return checking.then(()=>runCheck(options));
    return checking;
  }
  checking=runCheck(options).finally(()=>{checking=null});
  return checking;
}

export function getInstalledAppVersion(){
  return {version:installedVersion(),build:installedBuildCode()};
}
