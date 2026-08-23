import {useLocalSearchParams,router} from 'expo-router';
import React,{useState} from 'react';
import {StyleSheet} from 'react-native';
import {ApiError,post} from '@/api';
import {useAuth} from '@/auth';
import {Button,ErrorText,Field,H1,Muted,Screen,SuccessText} from '@/components';

export default function Verify(){
  const params=useLocalSearchParams<{company_slug:string;email:string}>();
  const {save}=useAuth();
  const [code,setCode]=useState('');
  const [loading,setLoading]=useState(false);
  const [resending,setResending]=useState(false);
  const [error,setError]=useState('');
  const [message,setMessage]=useState('');

  const verify=async()=>{
    setLoading(true);setError('');setMessage('');
    try{
      const session=await post<any>('/auth/verify',{company_slug:params.company_slug,email:params.email,code,device_name:'mobile'});
      await save(session);router.replace('/(tabs)');
    }catch(e){setError((e as ApiError).message)}finally{setLoading(false)}
  };
  const resend=async()=>{
    if(resending)return;
    setResending(true);setError('');setMessage('');
    try{await post('/auth/resend',{company_slug:params.company_slug,email:params.email});setMessage('Novo código enviado. Verifique sua caixa de entrada.')}
    catch(e){setError((e as ApiError).message)}finally{setResending(false)}
  };

  return <Screen style={styles.content}><H1>Confirme seu e-mail</H1><Muted>Digite o código de seis números enviado para {params.email}.</Muted><Field label="Código" keyboardType="number-pad" maxLength={6} value={code} onChangeText={setCode}/><ErrorText message={error}/><SuccessText message={message}/><Button title="Confirmar" onPress={verify} loading={loading} disabled={code.length!==6}/><Button title="Reenviar código" kind="ghost" onPress={resend} loading={resending}/></Screen>
}
const styles=StyleSheet.create({content:{gap:16,paddingTop:40}});
