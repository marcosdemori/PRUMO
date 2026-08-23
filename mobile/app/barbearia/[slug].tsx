import {Ionicons} from '@expo/vector-icons';
import {router,useLocalSearchParams} from 'expo-router';
import React,{useEffect,useState} from 'react';
import {ActivityIndicator,Platform,ScrollView,StyleSheet,Text,View} from 'react-native';
import {ApiError,post} from '@/api';
import {useAuth} from '@/auth';
import {CompanySummary,companyLocation,rememberCompany,searchCompanies} from '@/companies';
import {Button,Divider,ErrorText,GoogleButton,H1,Muted,Screen} from '@/components';
import {useGoogleSignIn} from '@/google-auth';
import {colors,radius} from '@/theme';

export default function CompanyProfile(){
  const {slug}=useLocalSearchParams<{slug:string}>();
  const {save}=useAuth();
  const {signIn,loading:googleLoading,enabled:googleEnabled}=useGoogleSignIn();
  const [company,setCompany]=useState<CompanySummary|null>(null);
  const [loading,setLoading]=useState(true);
  const [error,setError]=useState('');

  useEffect(()=>{let active=true;(async()=>{setLoading(true);setError('');try{const companies=await searchCompanies(String(slug||''));const exact=companies.find(item=>item.slug===slug)||null;if(!exact)throw new ApiError('Barbearia não encontrada ou indisponível.',404);if(active){setCompany(exact);rememberCompany(exact).catch(()=>{})}}catch(e){if(active)setError((e as ApiError).message)}finally{if(active)setLoading(false)}})();return()=>{active=false}},[slug]);

  const params=company?{company:company.slug,company_name:company.name,company_city:company.city||'',company_state:company.state||''}:{};
  const google=async()=>{if(!company)return;setError('');try{const code=await signIn('client',company.slug);if(!code)return;const session=await post<any>('/auth/google/exchange',{code,device_name:Platform.OS});await save(session);router.replace(session.profile_required?'/(tabs)/profile':'/(tabs)')}catch(e){setError((e as ApiError).message)}};

  if(loading)return <Screen style={styles.center}><ActivityIndicator color={colors.green}/></Screen>;
  if(!company)return <Screen style={styles.center}><ErrorText message={error}/><Button title="Voltar para busca" onPress={()=>router.replace('/companies')}/></Screen>;

  const location=companyLocation(company);
  return <Screen><ScrollView contentContainerStyle={styles.content}>
    <View style={styles.heroCard}>
      <View style={styles.logo}><Ionicons name="cut-outline" size={34} color={colors.green}/></View>
      <H1>{company.name}</H1>
      {!!location&&<View style={styles.location}><Ionicons name="location-outline" size={16} color={colors.muted}/><Text style={styles.locationText}>{location}</Text></View>}
      {!!company.tagline&&<Muted>{company.tagline}</Muted>}
    </View>

    <View style={styles.actions}>
      <Text style={styles.question}>Como deseja continuar?</Text>
      <Button title="Entrar como cliente" onPress={()=>router.push({pathname:'/login',params:{...params,mode:'client'}})}/>
      <Button title="Criar minha conta" kind="ghost" onPress={()=>router.push({pathname:'/register',params})}/>
      {googleEnabled&&<><Divider/><GoogleButton title="Continuar com Google" onPress={google} loading={googleLoading}/></>}
      <ErrorText message={error}/>
    </View>

    <Button title="Escolher outra barbearia" kind="ghost" onPress={()=>router.replace('/companies')}/>
  </ScrollView></Screen>
}

const styles=StyleSheet.create({center:{alignItems:'center',justifyContent:'center',gap:16},content:{gap:18,paddingVertical:24,paddingBottom:52},heroCard:{alignItems:'center',gap:10,backgroundColor:colors.surface,borderWidth:1,borderColor:colors.line,borderRadius:radius.md,padding:22},logo:{width:70,height:70,borderRadius:24,backgroundColor:colors.surface2,alignItems:'center',justifyContent:'center'},location:{flexDirection:'row',alignItems:'center',gap:5},locationText:{color:colors.muted,fontSize:14},actions:{gap:12},question:{color:colors.text,fontSize:16,fontWeight:'800',marginBottom:2}});
