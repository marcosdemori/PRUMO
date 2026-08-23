import * as SecureStore from 'expo-secure-store';
import {api} from './api';

export type CompanySummary={
  name:string;
  slug:string;
  city?:string|null;
  state?:string|null;
  tagline?:string|null;
};

const RECENT_KEY='prumo.client.recent-companies';
const MAX_RECENT=5;

export async function searchCompanies(query='',signal?:AbortSignal):Promise<CompanySummary[]>{
  const q=query.trim();
  const suffix=q?`?q=${encodeURIComponent(q)}`:'';
  const result=await api<{companies:CompanySummary[]}>(`/companies${suffix}`,{signal});
  return Array.isArray(result.companies)?result.companies:[];
}

export async function loadRecentCompanies():Promise<CompanySummary[]>{
  try{
    const raw=await SecureStore.getItemAsync(RECENT_KEY);
    if(!raw)return [];
    const parsed=JSON.parse(raw);
    if(!Array.isArray(parsed))return [];
    return parsed.filter(item=>item&&typeof item.slug==='string'&&typeof item.name==='string').slice(0,MAX_RECENT);
  }catch{return []}
}

export async function rememberCompany(company:CompanySummary):Promise<void>{
  const current=await loadRecentCompanies();
  const next=[company,...current.filter(item=>item.slug!==company.slug)].slice(0,MAX_RECENT);
  await SecureStore.setItemAsync(RECENT_KEY,JSON.stringify(next));
}

export function companyLocation(company:CompanySummary):string{
  return [company.city,company.state].filter(Boolean).join(' - ');
}
