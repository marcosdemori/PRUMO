import {Ionicons} from '@expo/vector-icons';
import {router,useLocalSearchParams} from 'expo-router';
import React,{useMemo,useState} from 'react';
import {KeyboardAvoidingView,Platform,Pressable,ScrollView,StyleSheet,Text,View} from 'react-native';
import {ApiError,post} from '@/api';
import {useAuth} from '@/auth';
import {Button,Divider,ErrorText,Field,GoogleButton,H1,Muted,Screen} from '@/components';
import {useGoogleSignIn} from '@/google-auth';
import {colors,radius} from '@/theme';

export default function Login(){
  const params=useLocalSearchParams<{mode?:string;company?:string;company_name?:string;company_city?:string;company_state?:string}>();
  const {save}=useAuth();
  const {signIn,loading:googleLoading,enabled:googleEnabled}=useGoogleSignIn();
  const initialMode=params.mode==='staff'?'staff':'client';
  const [mode,setMode]=useState<'client'|'staff'>(initialMode);
  const company=useMemo(()=>({slug:String(params.company||''),name:String(params.company_name||''),city:String(params.company_city||''),state:String(params.company_state||'')}),[params.company,params.company_name,params.company_city,params.company_state]);
  const [email,setEmail]=useState('');
  const [password,setPassword]=useState('');
  const [loading,setLoading]=useState(false);
  const [error,setError]=useState('');

  const changeMode=(next:'client'|'staff')=>{setMode(next);setError('');if(next==='client'&&!company.slug)router.replace({pathname:'/companies',params:{intent:'login'}})};
  const submit=async()=>{setLoading(true);setError('');try{const path=mode==='staff'?'/staff/auth/login':'/auth/login';if(mode==='client'&&!company.slug){router.replace({pathname:'/companies',params:{intent:'login'}});return}const payload=mode==='staff'?{email:email.trim(),password,device_name:Platform.OS}:{company_slug:company.slug,email:email.trim(),password,device_name:Platform.OS};const session=await post<any>(path,payload);await save(session);router.replace(mode==='staff'?'/(staff)':(session.profile_required?'/(tabs)/profile':'/(tabs)'))}catch(e){const err=e as ApiError;if(mode==='client'&&err.status===403&&company.slug)router.push({pathname:'/verify',params:{company_slug:company.slug,email}});else setError(err.message)}finally{setLoading(false)}};
  const submitGoogle=async()=>{setError('');if(mode==='client'&&!company.slug){router.replace({pathname:'/companies',params:{intent:'login'}});return}try{const code=await signIn(mode,company.slug);if(!code)return;const path=mode==='staff'?'/staff/auth/google/exchange':'/auth/google/exchange';const session=await post<any>(path,{code,device_name:Platform.OS});await save(session);router.replace(mode==='staff'?'/(staff)':(session.profile_required?'/(tabs)/profile':'/(tabs)'))}catch(e){setError((e as ApiError).message)}};

  return <Screen><KeyboardAvoidingView behavior={Platform.OS==='ios'?'padding':'height'} style={{flex:1}}><ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
    <Text style={styles.brand}>PRUMO</Text>
    <H1>{mode==='client'?'Seu horário, no seu ritmo.':'Seu dia, sem complicação.'}</H1>
    <Muted>{mode==='client'?'Entre na barbearia que você escolheu para agendar e acompanhar seus benefícios.':'Veja sua agenda, receba o cliente e inicie o atendimento.'}</Muted>

    <View style={styles.switch}><Mode active={mode==='client'} title="Sou cliente" onPress={()=>changeMode('client')}/><Mode active={mode==='staff'} title="Sou profissional" onPress={()=>changeMode('staff')}/></View>

    {mode==='client'&&<SelectedCompany company={company} onChange={()=>router.push({pathname:'/companies',params:{intent:'login'}})}/>} 
    {(mode==='staff'||company.slug)&&<>
      <Field label="E-mail" autoCapitalize="none" keyboardType="email-address" value={email} onChangeText={setEmail}/>
      <Field label="Senha" secureTextEntry value={password} onChangeText={setPassword}/>
      <ErrorText message={error}/>
      <Button title={mode==='client'?'Entrar como cliente':'Entrar na minha agenda'} onPress={submit} loading={loading}/>
      {googleEnabled&&<><Divider/><GoogleButton onPress={submitGoogle} loading={googleLoading}/></>}
      <Button title="Esqueci minha senha" kind="ghost" onPress={()=>router.push({pathname:'/password' as any,params:{mode,company:company.slug,company_name:company.name,company_city:company.city,company_state:company.state,email}})}/>
      {mode==='client'&&<Button title="Criar minha conta" kind="ghost" onPress={()=>router.push({pathname:'/register',params:{company:company.slug,company_name:company.name,company_city:company.city,company_state:company.state}})}/>} 
    </>}
    {mode==='staff'&&<Muted>Use o mesmo acesso fornecido pela barbearia.</Muted>}
  </ScrollView></KeyboardAvoidingView></Screen>
}

function SelectedCompany({company,onChange}:{company:{slug:string;name:string;city:string;state:string};onChange:()=>void}){
  if(!company.slug)return <View style={styles.companyMissing}><Ionicons name="storefront-outline" size={24} color={colors.green}/><Text style={styles.companyTitle}>Escolha sua barbearia para continuar</Text><Button title="Buscar barbearia" onPress={onChange}/></View>;
  const location=[company.city,company.state].filter(Boolean).join(' - ');
  return <View style={styles.companyCard}><View style={styles.companyIcon}><Ionicons name="cut-outline" size={20} color={colors.green}/></View><View style={{flex:1}}><Text style={styles.companyName}>{company.name||'Barbearia selecionada'}</Text>{!!location&&<Text style={styles.companyLocation}>{location}</Text>}</View><Pressable onPress={onChange}><Text style={styles.change}>Trocar</Text></Pressable></View>
}

function Mode({active,title,onPress}:{active:boolean;title:string;onPress:()=>void}){return <Pressable onPress={onPress} style={[styles.mode,active&&styles.modeActive]}><Text style={[styles.modeText,active&&styles.modeTextActive]}>{title}</Text></Pressable>}

const styles=StyleSheet.create({content:{flexGrow:1,justifyContent:'center',gap:16,paddingVertical:30,paddingBottom:52},brand:{color:colors.green,fontSize:15,fontWeight:'900',letterSpacing:6},switch:{flexDirection:'row',gap:6,padding:5,backgroundColor:colors.surface,borderRadius:radius.md,borderWidth:1,borderColor:colors.line},mode:{flex:1,minHeight:44,alignItems:'center',justifyContent:'center',borderRadius:radius.sm},modeActive:{backgroundColor:colors.green},modeText:{color:colors.muted,fontWeight:'800'},modeTextActive:{color:'#05210f'},companyMissing:{gap:12,padding:18,borderRadius:radius.md,borderWidth:1,borderColor:colors.line,backgroundColor:colors.surface,alignItems:'center'},companyTitle:{color:colors.text,fontWeight:'800',textAlign:'center'},companyCard:{flexDirection:'row',alignItems:'center',gap:10,padding:13,borderRadius:radius.md,borderWidth:1,borderColor:colors.line,backgroundColor:colors.surface},companyIcon:{width:38,height:38,borderRadius:12,backgroundColor:colors.surface2,alignItems:'center',justifyContent:'center'},companyName:{color:colors.text,fontSize:15,fontWeight:'800'},companyLocation:{color:colors.muted,fontSize:12,marginTop:3},change:{color:colors.green,fontSize:13,fontWeight:'800'}});
