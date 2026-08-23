import * as Linking from 'expo-linking';
import * as WebBrowser from 'expo-web-browser';
import {useCallback, useState} from 'react';
import {WEB_URL} from './api';

type GoogleMode = 'client' | 'staff';

const ENABLED = process.env.EXPO_PUBLIC_GOOGLE_ENABLED !== 'false';
const RETURN_URL = 'prumo://google';

function queryValue(value: string | string[] | undefined): string {
  if (Array.isArray(value)) return String(value[0] ?? '');
  return String(value ?? '');
}

/**
 * O Google sempre retorna primeiro ao backend HTTPS do PRUMO. Depois que o
 * servidor valida o OAuth, ele devolve ao aplicativo apenas um código opaco,
 * de uso único e com expiração curta. Assim o APK não precisa carregar Client
 * ID/secret do Google nem depender de redirect OAuth direto para o Android.
 */
export function useGoogleSignIn() {
  const [loading, setLoading] = useState(false);

  const signIn = useCallback(async (mode: GoogleMode, companySlug?: string): Promise<string | null> => {
    if (!ENABLED) return null;
    setLoading(true);
    try {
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
  }, []);

  return {signIn, loading, enabled: ENABLED};
}
