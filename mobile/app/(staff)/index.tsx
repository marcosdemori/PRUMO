import {router,useFocusEffect} from 'expo-router';
import React,{useCallback,useState} from 'react';
import {RefreshControl,ScrollView,StyleSheet,Text,View} from 'react-native';
import {api,ApiError} from '@/api';
import {useAuth} from '@/auth';
import {Button,Card,ErrorText,H1,Muted,Screen} from '@/components';
import {colors} from '@/theme';

export default function StaffHome(){
  const {session,signOut}=useAuth();
  const [data,setData]=useState<any>();
  const [loading,setLoading]=useState(false);
  const [error,setError]=useState('');
  const load=useCallback(async()=>{
    if(!session)return;
    setLoading(true);
    try{setData(await api<any>('/staff/bootstrap',{},session.token));setError('')}
    catch(e){const err=e as ApiError;if(err.status===401)await signOut();else setError(err.message)}
    finally{setLoading(false)}
  },[session,signOut]);
  useFocusEffect(useCallback(()=>{load()},[load]));
  const next=data?.next_appointment;
  const business=data?.business;
  return <Screen><ScrollView refreshControl={<RefreshControl refreshing={loading} onRefresh={load} tintColor={colors.green}/>} contentContainerStyle={styles.content}>
    <Muted>OLÁ, {session?.user?.name.toUpperCase()}</Muted><H1>Sua operação de hoje</H1><Muted>{session?.company.name}</Muted>
    <Card style={styles.hero}>{next?<><Text style={styles.kicker}>PRÓXIMO CLIENTE</Text><Text style={styles.time}>{new Date(next.scheduled_at).toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'})}</Text><Text style={styles.client}>{next.client?.name}</Text><Muted>{next.service?.name}</Muted></>:<><Text style={styles.client}>Agenda livre por agora</Text><Muted>Os próximos atendimentos aparecerão aqui.</Muted></>}</Card>
    <Button title="Abrir agenda de hoje" onPress={()=>router.push('/(staff)/agenda')}/>
    <View style={styles.stats}><Stat value={data?.summary?.today_total||0} label="atendimentos"/><Stat value={data?.summary?.waiting||0} label="aguardando"/><Stat value={data?.summary?.completed||0} label="concluídos"/></View>
    {business&&<Card style={styles.business}><Muted>GESTÃO DO MÊS</Muted><View style={styles.businessGrid}><Metric value={`${Number(business.occupancy||0).toFixed(0)}%`} label="ocupação"/><Metric value={`R$ ${money(business.projection)}`} label="projeção"/><Metric value={`R$ ${money(business.ticket_average)}`} label="ticket médio"/><Metric value={`${Number(business.no_show_rate||0).toFixed(1)}%`} label="faltas"/></View>{business.top_professional?.name&&<Muted>Destaque: {business.top_professional.name} · R$ {money(business.top_professional.revenue)}</Muted>}</Card>}
    {session?.user?.professional&&<Card><Muted>COMISSÃO NO MÊS</Muted><Text style={styles.money}>R$ {money(data?.summary?.month_commission)}</Text></Card>}
    <ErrorText message={error}/>
  </ScrollView></Screen>
}
function money(value:any){return Number(value||0).toFixed(2).replace('.',',')}
function Stat({value,label}:{value:number;label:string}){return <Card style={styles.stat}><Text style={styles.statValue}>{value}</Text><Muted>{label}</Muted></Card>}
function Metric({value,label}:{value:string;label:string}){return <View style={styles.metric}><Text style={styles.metricValue}>{value}</Text><Muted>{label}</Muted></View>}
const styles=StyleSheet.create({content:{gap:14,paddingBottom:30},hero:{backgroundColor:colors.greenDark,gap:6,padding:20},kicker:{color:colors.green,fontSize:11,fontWeight:'900',letterSpacing:1.5},time:{color:colors.green,fontSize:34,fontWeight:'900'},client:{color:colors.text,fontSize:21,fontWeight:'800'},stats:{flexDirection:'row',gap:8},stat:{flex:1,padding:12},statValue:{color:colors.text,fontSize:22,fontWeight:'900'},business:{gap:12},businessGrid:{flexDirection:'row',flexWrap:'wrap',gap:8},metric:{width:'48%',gap:2},metricValue:{color:colors.text,fontSize:19,fontWeight:'900'},money:{color:colors.green,fontSize:26,fontWeight:'900',marginTop:5}});
