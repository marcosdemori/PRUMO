import {Ionicons} from '@expo/vector-icons';
import {router,useLocalSearchParams} from 'expo-router';
import React,{useMemo,useState} from 'react';
import {KeyboardAvoidingView,Platform,Pressable,ScrollView,StyleSheet,Switch,Text,View} from 'react-native';
import {ApiError,post} from '@/api';
import {useAuth} from '@/auth';
import {Button,Divider,ErrorText,Field,GoogleButton,H1,Muted,Screen} from '@/components';
import {useGoogleSignIn} from '@/google-auth';
import {formatBrazilianPhone,normalizeBrazilianPhone} from '@/masks';
import {colors,radius} from '@/theme';

export default function Register(){
  const params=useLocalSearchParams<{company?:string;company_name?:string;company_city?:string;company_state?:string}>();
  const company=useMemo(()=>({slug:String(params.company||''),name:String(params.company_name||''),city:String(params.company_city||''),state:String(params.company_state||'')}),[params.company,params.company_name,params.company_city,params.company_state]);
  const {save}=useAuth();const {signIn,loading:googleLoading,enabled:googleEnabled}=useGoogleSignIn();
  const [form,setForm]=useState({name:'',phone:'',email:'',password:''});const [terms,setTerms]=useState(false);const [loading,setLoading]=useState(false);const [error,setError]=useState('');const set=(key:string,value:string)=>setForm(v=>({...v,[key]:value}));
  const submit=async()=>{if(!company.slug){router.replace({pathname:'/companies',params:{intent:'register'}});return}const phone=normalizeBrazilianPhone(form.phone);if(phone.length<10){setError('Informe um WhatsApp válido com DDD.');return}setLoading(true);setError('');try{await post('/auth/register',{...form,phone,company_slug:company.slug,terms});router.replace({pathname:'/verify',params:{company_slug:company.slug,email:form.email}})}catch(e){setError((e as ApiError).message)}finally{setLoading(false)}};
  const submitGoogle=async()=>{setError('');if(!company.slug){router.replace({pathname:'/companies',params:{intent:'register'}});return}try{const code=await signIn('client',company.slug);if(!code)return;const session=await post<any>('/auth/google/exchange',{code,device_name:Platform.OS});await save(session);router.replace(session.profile_required?'/(tabs)/profile':'/(tabs)')}catch(e){setError((e as ApiError).message)}};

  return <Screen><KeyboardAvoidingView behavior={Platform.OS==='ios'?'padding':'height'} style={{flex:1}}><ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
    <H1>Crie sua conta</H1>
    <Muted>Seu cadastro ficará vinculado à barbearia escolhida.</Muted>
    <CompanyCard company={company} onChange={()=>router.push({pathname:'/companies',params:{intent:'register'}})}/>
    {!!company.slug&&<>
      {googleEnabled&&<><GoogleButton title="Cadastrar com Google" onPress={submitGoogle} loading={googleLoading}/><Divider/></>}
      <Field label="Nome" value={form.name} onChangeText={v=>set('name',v)}/>
      <Field label="WhatsApp" keyboardType="phone-pad" textContentType="telephoneNumber" autoComplete="tel" maxLength={19} placeholder="(00) 00000-0000" value={form.phone} onChangeText={v=>set('phone',formatBrazilianPhone(v))}/>
      <Field label="E-mail" autoCapitalize="none" keyboardType="email-address" value={form.email} onChangeText={v=>set('email',v)}/>
      <Field label="Senha" secureTextEntry value={form.password} onChangeText={v=>set('password',v)} placeholder="12+ caracteres, maiúscula, número e símbolo"/>
      <View style={styles.terms}><Switch value={terms} onValueChange={setTerms} trackColor={{true:colors.green}}/><Text style={styles.termsText}>Aceito os termos de uso e o tratamento dos dados necessários para agendamentos.</Text></View>
      <ErrorText message={error}/><Button title="Criar minha conta" onPress={submit} loading={loading} disabled={!terms}/>
      <Button title="Já tenho conta" kind="ghost" onPress={()=>router.push({pathname:'/login',params:{mode:'client',company:company.slug,company_name:company.name,company_city:company.city,company_state:company.state}})}/>
    </>}
  </ScrollView></KeyboardAvoidingView></Screen>
}

function CompanyCard({company,onChange}:{company:{slug:string;name:string;city:string;state:string};onChange:()=>void}){if(!company.slug)return <View style={styles.missing}><Ionicons name="storefront-outline" size={26} color={colors.green}/><Text style={styles.companyName}>Escolha uma barbearia antes de criar sua conta.</Text><Button title="Buscar barbearia" onPress={onChange}/></View>;const location=[company.city,company.state].filter(Boolean).join(' - ');return <View style={styles.companyCard}><View style={styles.companyIcon}><Ionicons name="cut-outline" size={20} color={colors.green}/></View><View style={{flex:1}}><Text style={styles.companyName}>{company.name||'Barbearia selecionada'}</Text>{!!location&&<Text style={styles.companyLocation}>{location}</Text>}</View><Pressable onPress={onChange}><Text style={styles.change}>Trocar</Text></Pressable></View>}
const styles=StyleSheet.create({content:{gap:15,paddingVertical:20,paddingBottom:52},terms:{flexDirection:'row',alignItems:'center',gap:10},termsText:{color:colors.muted,flex:1,lineHeight:19},missing:{gap:12,padding:18,borderRadius:radius.md,borderWidth:1,borderColor:colors.line,backgroundColor:colors.surface,alignItems:'center'},companyCard:{flexDirection:'row',alignItems:'center',gap:10,padding:13,borderRadius:radius.md,borderWidth:1,borderColor:colors.line,backgroundColor:colors.surface},companyIcon:{width:38,height:38,borderRadius:12,backgroundColor:colors.surface2,alignItems:'center',justifyContent:'center'},companyName:{color:colors.text,fontSize:15,fontWeight:'800',textAlign:'left'},companyLocation:{color:colors.muted,fontSize:12,marginTop:3},change:{color:colors.green,fontSize:13,fontWeight:'800'}});
