import {router,useFocusEffect} from 'expo-router';
import React,{useCallback,useEffect,useRef,useState} from 'react';
import {Alert,RefreshControl,ScrollView,StyleSheet,Text,View} from 'react-native';
import {api,API_CANCELLED_STATUS,ApiError,post} from '@/api';
import {useAuth} from '@/auth';
import {Button,Card,ErrorText,H1,Muted,Screen} from '@/components';
import {colors} from '@/theme';
import {statusLabel} from '@/labels';
import {localDateKey} from '@/date';

const labels:Record<string,string>={scheduled:'Agendado',confirmed:'Presente',in_service:'Em atendimento',completed:'Concluído',cancelled:'Cancelado',no_show:'Faltou'};

export default function StaffAgenda(){
  const {session,signOut}=useAuth();
  const [date,setDate]=useState(new Date());
  const [items,setItems]=useState<any[]>([]);
  const [loading,setLoading]=useState(false);
  const [error,setError]=useState('');
  const requestRef=useRef<AbortController|null>(null);
  const iso=localDateKey(date);

  const load=useCallback(async()=>{
    if(!session)return;
    requestRef.current?.abort();
    const controller=new AbortController();
    requestRef.current=controller;
    setLoading(true);
    try{
      const r=await api<any>(`/staff/agenda?date=${iso}`,{signal:controller.signal},session.token);
      setItems(r.appointments||[]);setError('');
    }catch(e){
      const err=e as ApiError;
      if(err.status===API_CANCELLED_STATUS)return;
      if(err.status===401)await signOut();else setError(err.message);
    }finally{
      if(requestRef.current===controller){requestRef.current=null;setLoading(false)}
    }
  },[session,iso,signOut]);

  useEffect(()=>()=>requestRef.current?.abort(),[]);
  useFocusEffect(useCallback(()=>{load()},[load]));

  const move=(days:number)=>{const next=new Date(date);next.setDate(next.getDate()+days);setDate(next)};
  const act=async(item:any,action:string)=>{
    setLoading(true);setError('');
    try{await post(`/staff/appointments/${item.id}/action`,{action},session?.token);await load()}
    catch(e){setError((e as ApiError).message)}finally{setLoading(false)}
  };
  const noShow=(item:any)=>Alert.alert('Registrar falta',`Confirmar que ${item.client?.name} não compareceu?`,[{text:'Voltar',style:'cancel'},{text:'Registrar',style:'destructive',onPress:()=>act(item,'no_show')}]);

  return <Screen><ScrollView refreshControl={<RefreshControl refreshing={loading} onRefresh={load} tintColor={colors.green}/>} contentContainerStyle={styles.content}>
    <H1>Minha agenda</H1>
    <View style={styles.dayNav}><Button title="‹" kind="ghost" onPress={()=>move(-1)}/><View style={{flex:1,alignItems:'center'}}><Text style={styles.day}>{date.toLocaleDateString('pt-BR',{weekday:'long'})}</Text><Muted>{date.toLocaleDateString('pt-BR')}</Muted></View><Button title="›" kind="ghost" onPress={()=>move(1)}/></View>
    <ErrorText message={error}/>
    {items.map(item=><Card key={item.id} style={[styles.card,item.status==='in_service'&&styles.active]}><View style={styles.row}><Text style={styles.time}>{new Date(item.scheduled_at).toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'})}</Text><Text style={styles.badge}>{labels[item.status]||statusLabel(item.status)}</Text></View><Text style={styles.client}>{item.client?.name}</Text><Muted>{item.service?.name} · {item.professional?.name}</Muted>{item.client?.phone&&<Muted>{item.client.phone}</Muted>}<View style={styles.actions}>{['scheduled','confirmed'].includes(item.status)&&<Button title="Cliente chegou" kind="ghost" onPress={()=>act(item,'check_in')}/>} {['scheduled','confirmed'].includes(item.status)&&<Button title="Iniciar" onPress={()=>act(item,'start')}/>} {item.status==='in_service'&&<Button title="Abrir comanda" onPress={()=>router.push({pathname:'/(staff)/service' as any,params:{id:item.id}})}/>} {item.status==='scheduled'&&<Button title="Faltou" kind="ghost" onPress={()=>noShow(item)}/>}</View></Card>)}
    {!items.length&&!loading&&<Card><Muted>Nenhum atendimento nesta data.</Muted></Card>}
  </ScrollView></Screen>
}
const styles=StyleSheet.create({content:{gap:12,paddingBottom:30},dayNav:{flexDirection:'row',alignItems:'center',gap:10},day:{color:colors.text,fontWeight:'800',textTransform:'capitalize'},card:{gap:7},active:{borderColor:colors.green,backgroundColor:colors.greenDark},row:{flexDirection:'row',justifyContent:'space-between',alignItems:'center'},time:{color:colors.green,fontSize:25,fontWeight:'900'},badge:{color:colors.warning,fontSize:10,fontWeight:'900',textTransform:'uppercase'},client:{color:colors.text,fontSize:18,fontWeight:'800'},actions:{gap:8,marginTop:7}});
