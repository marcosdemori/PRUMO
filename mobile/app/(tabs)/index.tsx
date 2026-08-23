import {router,useFocusEffect} from 'expo-router';
import React,{useCallback,useMemo,useRef,useState} from 'react';
import {RefreshControl,ScrollView,StyleSheet,Text,View} from 'react-native';
import {api,ApiError} from '@/api';
import {useAuth} from '@/auth';
import {getClientBootstrap} from '@/catalog';
import {Button,Card,ErrorText,H1,Muted,Screen} from '@/components';
import {colors} from '@/theme';

export default function Home(){
  const {session,signOut}=useAuth();
  const [data,setData]=useState<any>();
  const [appointments,setAppointments]=useState<any[]>([]);
  const [loading,setLoading]=useState(false);
  const [error,setError]=useState('');
  const loadGeneration=useRef(0);

  const load=useCallback(async(forceBootstrap=false)=>{
    if(!session)return;
    const generation=++loadGeneration.current;
    setLoading(true);
    try{
      const [boot,list]=await Promise.all([
        getClientBootstrap(session.token,forceBootstrap),
        api<any>('/appointments',{},session.token),
      ]);
      if(loadGeneration.current!==generation)return;
      setData(boot);
      setAppointments(list.appointments||[]);
      setError('');
    }catch(e){
      const err=e as ApiError;
      if(loadGeneration.current!==generation)return;
      if(err.status===401)await signOut();else setError(err.message);
    }finally{if(loadGeneration.current===generation)setLoading(false)}
  },[session,signOut]);

  useFocusEffect(useCallback(()=>{load(false)},[load]));

  const next=useMemo(()=>appointments
    .filter(a=>new Date(a.scheduled_at)>new Date()&&!['cancelled','no_show'].includes(a.status))
    .sort((a,b)=>+new Date(a.scheduled_at)-+new Date(b.scheduled_at))[0],[appointments]);
  const last=useMemo(()=>appointments
    .filter(a=>a.status==='completed')
    .sort((a,b)=>+new Date(b.scheduled_at)-+new Date(a.scheduled_at))[0],[appointments]);
  const repeat=()=>last&&router.push({pathname:'/schedule',params:{service_id:String(last.service_id),professional_id:String(last.professional_id)}});

  return <Screen><ScrollView refreshControl={<RefreshControl refreshing={loading} onRefresh={()=>load(true)} tintColor={colors.green}/>} contentContainerStyle={styles.content}>
    <Muted>OLÁ, {(session?.client?.name||'CLIENTE').toUpperCase()}</Muted>
    <H1>{data?.company?.name||session?.company.name}</H1>
    <Muted>{data?.company?.profile?.tagline||'Seu cuidado começa com um bom horário.'}</Muted>
    <Card style={styles.hero}>{next?<>
      <Text style={styles.kicker}>PRÓXIMO HORÁRIO</Text>
      <Text style={styles.nextDate}>{new Date(next.scheduled_at).toLocaleDateString('pt-BR',{weekday:'long',day:'2-digit',month:'long'})}</Text>
      <Text style={styles.nextTime}>{new Date(next.scheduled_at).toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'})} · {next.service?.name}</Text>
      <Muted>com {next.professional?.name}</Muted>
    </>:<>
      <Text style={styles.nextDate}>Nenhum horário marcado</Text><Muted>Escolha um serviço e encontre o melhor momento.</Muted>
    </>}</Card>
    <Button title="Agendar novo horário" onPress={()=>router.push('/schedule')}/>
    {last&&<Button title={`Repetir ${last.service?.name}`} kind="ghost" onPress={repeat}/>} 
    <View style={styles.row}><Card style={styles.stat}><Text style={styles.statValue}>{data?.services?.length||0}</Text><Muted>serviços</Muted></Card><Card style={styles.stat}><Text style={styles.statValue}>{data?.professionals?.length||0}</Text><Muted>profissionais</Muted></Card></View>
    <ErrorText message={error}/>
  </ScrollView></Screen>
}
const styles=StyleSheet.create({content:{gap:15,paddingBottom:30},hero:{gap:8,backgroundColor:colors.greenDark,padding:20},kicker:{color:colors.green,fontWeight:'900',fontSize:12,letterSpacing:1.5},nextDate:{color:colors.text,fontSize:22,fontWeight:'800',textTransform:'capitalize'},nextTime:{color:colors.text,fontSize:16,fontWeight:'700'},row:{flexDirection:'row',gap:12},stat:{flex:1},statValue:{color:colors.text,fontSize:25,fontWeight:'900'}});
