import {Ionicons} from '@expo/vector-icons';
import {router,useLocalSearchParams} from 'expo-router';
import React,{useMemo,useState} from 'react';
import {KeyboardAvoidingView,Platform,Pressable,ScrollView,StyleSheet,Text,View} from 'react-native';
import {ApiError,post} from '@/api';
import {Button,ErrorText,Field,H1,Muted,Screen} from '@/components';
import {colors,radius} from '@/theme';

export default function Password(){
  const params=useLocalSearchParams<{mode?:string;company?:string;company_name?:string;company_city?:string;company_state?:string;email?:string}>();
  const mode=params.mode==='staff'?'staff':'client';
  const company=useMemo(()=>({slug:String(params.company||''),name:String(params.company_name||''),city:String(params.company_city||''),state:String(params.company_state||'')}),[params.company,params.company_name,params.company_city,params.company_state]);
  const [step,setStep]=useState<'request'|'reset'>('request');const [email,setEmail]=useState(params.email||'');const [code,setCode]=useState('');const [password,setPassword]=useState('');const [confirmation,setConfirmation]=useState('');const [message,setMessage]=useState('');const [loading,setLoading]=useState(false);
  const request=async()=>{if(mode==='client'&&!company.slug){router.replace({pathname:'/companies',params:{intent:'password',email}});return}setLoading(true);try{const path=mode==='staff'?'/staff/auth/password/request':'/auth/password/request';const r=await post<any>(path,mode==='staff'?{email}:{company_slug:company.slug,email});setMessage(r.message);setStep('reset')}catch(e){setMessage((e as ApiError).message)}finally{setLoading(false)}};
  const reset=async()=>{setLoading(true);try{const path=mode==='staff'?'/staff/auth/password/reset':'/auth/password/reset';const base={email,code,password,password_confirmation:confirmation};const r=await post<any>(path,mode==='staff'?base:{...base,company_slug:company.slug});setMessage(r.message);setTimeout(()=>{if(mode==='staff')router.replace({pathname:'/login',params:{mode:'staff'}});else router.replace({pathname:'/login',params:{mode:'client',company:company.slug,company_name:company.name,company_city:company.city,company_state:company.state}})},900)}catch(e){setMessage((e as ApiError).message)}finally{setLoading(false)}};
  return <Screen><KeyboardAvoidingView behavior={Platform.OS==='ios'?'padding':undefined} style={{flex:1}}><ScrollView contentContainerStyle={styles.content}>
    <H1>Nova senha</H1><Muted>{step==='request'?'Informe os dados do seu acesso.':'Digite o código recebido e escolha a nova senha.'}</Muted>
    {mode==='client'&&<Company company={company} onChange={()=>router.push({pathname:'/companies',params:{intent:'password',email}})}/>} 
    {(mode==='staff'||company.slug)&&<><Field label="E-mail" autoCapitalize="none" keyboardType="email-address" value={email} onChangeText={setEmail}/>{step==='reset'&&<><Field label="Código de 6 números" keyboardType="number-pad" maxLength={6} value={code} onChangeText={setCode}/><Field label="Nova senha" secureTextEntry value={password} onChangeText={setPassword}/><Field label="Repita a nova senha" secureTextEntry value={confirmation} onChangeText={setConfirmation}/></>}<ErrorText message={message}/><Button title={step==='request'?'Enviar código':'Alterar senha'} onPress={step==='request'?request:reset} loading={loading}/></>}
    <Button title="Voltar" kind="ghost" onPress={()=>router.back()}/>
  </ScrollView></KeyboardAvoidingView></Screen>
}
function Company({company,onChange}:{company:{slug:string;name:string;city:string;state:string};onChange:()=>void}){if(!company.slug)return <View style={styles.company}><Ionicons name="storefront-outline" size={22} color={colors.green}/><Text style={styles.companyName}>Escolha sua barbearia para recuperar o acesso.</Text><Button title="Buscar barbearia" onPress={onChange}/></View>;const location=[company.city,company.state].filter(Boolean).join(' - ');return <View style={styles.company}><View style={{flex:1}}><Text style={styles.companyName}>{company.name||'Barbearia selecionada'}</Text>{!!location&&<Text style={styles.companyLocation}>{location}</Text>}</View>{stepButton(onChange)}</View>}
function stepButton(onChange:()=>void){return <Pressable onPress={onChange}><Text style={styles.change}>Trocar</Text></Pressable>}
const styles=StyleSheet.create({content:{gap:15,paddingVertical:24},company:{flexDirection:'row',alignItems:'center',gap:10,padding:13,borderRadius:radius.md,borderWidth:1,borderColor:colors.line,backgroundColor:colors.surface},companyName:{color:colors.text,fontSize:14,fontWeight:'800',flexShrink:1},companyLocation:{color:colors.muted,fontSize:12,marginTop:3},change:{color:colors.green,fontSize:13,fontWeight:'800'}});
