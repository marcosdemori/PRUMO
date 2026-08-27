import * as Linking from 'expo-linking';
import * as WebBrowser from 'expo-web-browser';
import {useCallback, useEffect, useState} from 'react';
import {api, WEB_URL} from './api';

type GoogleMode = 'client' | 'staff';
type GoogleStatus = {
  features?: {
    google_login?: {enabled?: boolean; message?: string | null};
  };
};

const ENABLED_BY_BUILD = process.env.EXPO_PUBLIC_GOOGLE_ENABLED !== 'false';
const RETURN_URL = 'prumo://google';

function queryValue(value: string | string[] | undefined): string {
  if (Array.isArray(value)) return String(value[0] ?? '');
  return String(value ?? '');
}

async function serverAvailability(): Promise<{enabled:boolean; message:string}> {
  if (!ENABLED_BY_BUILD) return {enabled:false,message:'O acesso com Google não está habilitado neste aplicativo.'};
  const status=await api<GoogleStatus>('/status');
  const google=status.features?.google_login;
  if (!google) {
    return {enabled:false,message:'O servidor do PRUMO precisa ser atualizado para liberar o acesso com Google no aplicativo.'};
  }
  return {
    enabled:google.enabled===true,
    message:String(google.message||'O acesso com Google está temporariamente indisponível. Entre com e-mail e senha ou tente novamente mais tarde.'),
  };
}

/**
 * O Google sempre retorna primeiro ao backend HTTPS do PRUMO. Depois que o
 * servidor valida o acesso, ele devolve ao aplicativo apenas um código opaco,
 * de uso único e com expiração curta. A disponibilidade exibida no aplicativo
 * vem do servidor para evitar botão ativo quando a integração não está pronta.
 */
export function useGoogleSignIn() {
  const [loading, setLoading] = useState(false);
  const [enabled, setEnabled] = useState(false);

  const refreshAvailability=useCallback(async()=>{
    try{
      const availability=await serverAvailability();
      setEnabled(availability.enabled);
      return availability;
    }catch{
      setEnabled(false);
      return {enabled:false,message:'Não foi possível conferir o acesso com Google agora. Verifique sua internet e tente novamente.'};
    }
  },[]);

  useEffect(()=>{void refreshAvailability()},[refreshAvailability]);

  const signIn = useCallback(async (mode: GoogleMode, companySlug?: string): Promise<string | null> => {
    setLoading(true);
    try {
      const availability=await refreshAvailability();
      if(!availability.enabled) throw new Error(availability.message);

      const params = new URLSearchParams({mode});
      if (mode === 'client' && companySlug) params.set('company_slug', companySlug.trim());
      const startUrl = `${WEB_URL}/mobile/google?${params.toString()}`;
      const result = await WebBrowser.openAuthSessionAsync(startUrl, RETURN_URL);
      if (result.type !== 'success' || !('url' in result) || !result.url) return null;

      const parsed = Linking.parse(result.url);
      const error = queryValue(parsed.queryParams?.error as string | string[] | undefined);
      if (error) throw new Error(error);

      const returnedMode = queryValue(parsed.queryParams?.mode as string | string[] | undefined);
      if (returnedMode && returnedMode !== mode) throw new Error('O retorno do Google não corresponde ao tipo de acesso solicitado.');

      const code = queryValue(parsed.queryParams?.code as string | string[] | undefined);
      if (!code) throw new Error('O Google não devolveu um código de acesso válido. Tente novamente.');
      return code;
    } finally {
      setLoading(false);
    }
  }, [refreshAvailability]);

  return {signIn, loading, enabled, refreshAvailability};
}
