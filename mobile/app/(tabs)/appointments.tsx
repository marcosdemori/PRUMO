import {router,useFocusEffect} from 'expo-router';
import React,{useCallback,useState} from 'react';
import {Alert,Pressable,RefreshControl,ScrollView,StyleSheet,Text,View} from 'react-native';
import {api,ApiError,post} from '@/api';
import {useAuth} from '@/auth';
import {Button,Card,ErrorText,H1,Muted,Screen} from '@/components';
import {colors} from '@/theme';
import {statusLabel} from '@/labels';

const labels:Record<string,string>={scheduled:'Aguardando confirmação',confirmed:'Confirmado',in_service:'Em atendimento',completed:'Concluído',cancelled:'Cancelado',no_show:'Não compareceu'};

export default function Appointments(){
  const {session,signOut}=useAuth();
  const [items,setItems]=useState<any[]>([]);
  const [loading,setLoading]=useState(false);
  const [error,setError]=useState('');
  const [ratings,setRatings]=useState<Record<number,number>>({});
  const [ratingId,setRatingId]=useState<number>();

  const load=useCallback(async()=>{
    if(!session)return;
    setLoading(true);
    try{
      const r=await api<any>('/appointments',{},session.token);
      setItems(r.appointments||[]);
      setError('');
    }catch(e){
      const err=e as ApiError;
      if(err.status===401)await signOut(); else setError(err.message);
    }finally{setLoading(false)}
  },[session,signOut]);

  useFocusEffect(useCallback(()=>{load()},[load]));

  const cancel=(item:any)=>Alert.alert('Cancelar horário','Deseja realmente liberar este horário?',[{text:'Voltar',style:'cancel'},{text:'Cancelar horário',style:'destructive',onPress:async()=>{try{await post(`/appointments/${item.id}/cancel`,{},session?.token);await load()}catch(e){setError((e as ApiError).message)}}}]);
  const repeat=(item:any)=>router.push({pathname:'/schedule',params:{service_id:String(item.service_id),professional_id:String(item.professional_id)}});
  const sendRating=async(item:any)=>{
    const rating=ratings[item.id];
    if(!rating)return;
    setRatingId(item.id);
    try{
      await post(`/appointments/${item.id}/review`,{rating},session?.token);
      await load();
    }catch(e){setError((e as ApiError).message)}finally{setRatingId(undefined)}
  };

  return <Screen><ScrollView refreshControl={<RefreshControl refreshing={loading} onRefresh={load} tintColor={colors.green}/>} contentContainerStyle={styles.content}>
    <H1>Meus horários</H1>
    <ErrorText message={error}/>
    {items.map(item=>{
      const future=new Date(item.scheduled_at)>new Date();
      const canCancel=future&&['scheduled','confirmed'].includes(item.status);
      const selected=ratings[item.id]||0;
      return <Card key={item.id} style={styles.card}>
        <View style={styles.row}><View style={{flex:1}}><Text style={styles.date}>{new Date(item.scheduled_at).toLocaleDateString('pt-BR',{weekday:'long',day:'2-digit',month:'long'})}</Text><Text style={styles.time}>{new Date(item.scheduled_at).toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'})}</Text></View><Text style={[styles.badge,item.status==='cancelled'&&{color:colors.danger}]}>{labels[item.status]||statusLabel(item.status)}</Text></View>
        <Text style={styles.service}>{item.service?.name}</Text><Muted>com {item.professional?.name}</Muted>
        {canCancel&&<Button title="Cancelar horário" kind="ghost" onPress={()=>cancel(item)}/>} 
        {!future&&item.status==='completed'&&<Button title="Agendar novamente" onPress={()=>repeat(item)}/>} 
        {!future&&item.status==='completed'&&(item.review?<View style={styles.reviewDone}><Muted>SUA AVALIAÇÃO</Muted><Text style={styles.reviewStars}>{'★'.repeat(Number(item.review.rating))}{'☆'.repeat(5-Number(item.review.rating))}</Text></View>:<View style={styles.reviewBox}><Muted>COMO FOI SEU ATENDIMENTO?</Muted><View style={styles.stars}>{[1,2,3,4,5].map(value=><Pressable key={value} accessibilityRole="button" accessibilityLabel={`Avaliar com ${value} estrela${value>1?'s':''}`} onPress={()=>setRatings(current=>({...current,[item.id]:value}))}><Text style={[styles.star,value<=selected&&styles.starActive]}>★</Text></Pressable>)}</View><Button title={selected?'Enviar avaliação':'Toque nas estrelas'} kind="ghost" disabled={!selected} loading={ratingId===item.id} onPress={()=>sendRating(item)}/></View>)}
      </Card>
    })}
    {!items.length&&!loading&&<Card><Muted>Você ainda não possui horários no aplicativo.</Muted></Card>}
  </ScrollView></Screen>
}

const styles=StyleSheet.create({content:{gap:13,paddingBottom:30},card:{gap:10},row:{flexDirection:'row',gap:10},date:{color:colors.text,fontWeight:'800',fontSize:16,textTransform:'capitalize'},time:{color:colors.green,fontWeight:'900',fontSize:22},service:{color:colors.text,fontSize:16,fontWeight:'700'},badge:{color:colors.warning,fontSize:11,fontWeight:'800',textTransform:'uppercase',maxWidth:100,textAlign:'right'},reviewBox:{gap:8,borderTopWidth:1,borderTopColor:colors.line,paddingTop:12,marginTop:2},reviewDone:{gap:4,borderTopWidth:1,borderTopColor:colors.line,paddingTop:12},stars:{flexDirection:'row',gap:8},star:{fontSize:30,color:colors.line},starActive:{color:colors.warning},reviewStars:{fontSize:21,color:colors.warning,letterSpacing:2}});
