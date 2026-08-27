import {useFocusEffect} from 'expo-router';
import React,{useCallback,useState} from 'react';
import {ScrollView,StyleSheet,Switch,Text,View} from 'react-native';
import {api,ApiError,put} from '@/api';
import {useAuth} from '@/auth';
import {Button,ErrorText,Field,H1,Muted,Screen,SuccessText} from '@/components';
import {birthDateToApi,formatBirthDate,formatBrazilianPhone,normalizeBrazilianPhone} from '@/masks';
import {checkForAppUpdate,getInstalledAppVersion} from '@/updates';
import {colors} from '@/theme';

type ProfileForm={name:string;phone:string;birth_date:string;marketing_opt_in:boolean};

export default function Profile(){
  const {session,save:saveSession,signOut}=useAuth();
  const [form,setForm]=useState<ProfileForm>({name:'',phone:'',birth_date:'',marketing_opt_in:false});
  const [loading,setLoading]=useState(false);
  const [error,setError]=useState('');
  const [success,setSuccess]=useState('');
  const [checkingUpdate,setCheckingUpdate]=useState(false);
  const installedApp=getInstalledAppVersion();

  const load=useCallback(async()=>{
    if(!session)return;
    try{
      const r=await api<any>('/profile',{},session.token);
      setForm({
        name:r.client.name||'',
        phone:formatBrazilianPhone(r.client.phone||''),
        birth_date:formatBirthDate(r.client.birth_date||''),
        marketing_opt_in:!!r.client.marketing_opt_in,
      });
      setError('');
    }catch(e){
      if((e as ApiError).status===401)await signOut();
      else setError((e as Error).message);
    }
  },[session,signOut]);

  useFocusEffect(useCallback(()=>{load()},[load]));

  const save=async()=>{
    const phone=normalizeBrazilianPhone(form.phone);
    if(phone.length<10){
      setSuccess('');
      setError('Informe um WhatsApp válido com DDD.');
      return;
    }

    const birthDate=birthDateToApi(form.birth_date);
    if(birthDate===undefined){
      setSuccess('');
      setError('Informe a data de nascimento no formato DD/MM/AAAA.');
      return;
    }

    setLoading(true);
    setError('');
    setSuccess('');
    try{
      const r=await put<any>('/profile',{
        name:form.name,
        phone,
        birth_date:birthDate,
        marketing_opt_in:form.marketing_opt_in,
      },session?.token);
      setForm(current=>({
        ...current,
        phone:formatBrazilianPhone(r.client.phone||phone),
        birth_date:formatBirthDate(r.client.birth_date||birthDate||''),
      }));
      if(session)await saveSession({...session,profile_required:false,client:session.client?{...session.client,name:r.client.name}:session.client});
      setSuccess(r.message||'Perfil atualizado.');
    }catch(e){
      setError((e as ApiError).message);
    }finally{
      setLoading(false);
    }
  };

  const verifyUpdate=async()=>{
    setCheckingUpdate(true);
    try{await checkForAppUpdate({interactive:true});}
    finally{setCheckingUpdate(false);}
  };

  const logout=async()=>{await signOut()};

  return <Screen><ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
    <H1>Seu perfil</H1>
    <Muted>{session?.company.name}</Muted>
    {session?.profile_required&&<Muted>Complete seu WhatsApp para receber confirmações e lembretes dos seus horários.</Muted>}
    <Field label="Nome" value={form.name} onChangeText={v=>setForm({...form,name:v})}/>
    <Field
      label="WhatsApp"
      keyboardType="phone-pad"
      textContentType="telephoneNumber"
      autoComplete="tel"
      maxLength={19}
      placeholder="(00) 00000-0000"
      value={form.phone}
      onChangeText={v=>setForm({...form,phone:formatBrazilianPhone(v)})}
    />
    <Field
      label="Nascimento"
      keyboardType="number-pad"
      maxLength={10}
      placeholder="DD/MM/AAAA"
      value={form.birth_date}
      onChangeText={v=>setForm({...form,birth_date:formatBirthDate(v)})}
    />
    <View style={styles.opt}><View style={{flex:1}}><Text style={styles.optTitle}>Lembretes e novidades</Text><Muted>Receber comunicações da sua barbearia.</Muted></View><Switch value={form.marketing_opt_in} onValueChange={v=>setForm({...form,marketing_opt_in:v})} trackColor={{true:colors.green}}/></View>
    <ErrorText message={error}/>
    <SuccessText message={success}/>
    <Button title="Salvar perfil" onPress={save} loading={loading}/>
    <Button title="Verificar atualização" kind="ghost" onPress={verifyUpdate} loading={checkingUpdate}/>
    <Muted>Versão instalada: {installedApp.version} (código {installedApp.build||'indisponível'})</Muted>
    <Button title="Sair do aplicativo" kind="ghost" onPress={logout}/>
  </ScrollView></Screen>;
}

const styles=StyleSheet.create({content:{gap:15,paddingBottom:30},opt:{flexDirection:'row',alignItems:'center',gap:12,paddingVertical:8},optTitle:{color:colors.text,fontWeight:'800'}});
