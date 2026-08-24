import {useFocusEffect} from 'expo-router';
import React,{useCallback,useState} from 'react';
import {RefreshControl,ScrollView,StyleSheet,Text,View} from 'react-native';
import {api,ApiError} from '@/api';
import {useAuth} from '@/auth';
import {Card,ErrorText,H1,Muted,Screen} from '@/components';
import {colors} from '@/theme';

const money=(value:unknown)=>`R$ ${Number(value||0).toFixed(2).replace('.',',')}`;
const dateTime=(value?:string|null)=>value?new Date(value).toLocaleString('pt-BR',{dateStyle:'short',timeStyle:'short'}):'—';
const paymentMethod=(value?:string)=>({cash:'Dinheiro',pix:'PIX',bank_transfer:'Transferência',other:'Outro'} as Record<string,string>)[value||'']||'Outro';

export default function Commissions(){
  const {session,signOut}=useAuth();
  const [data,setData]=useState<any>();
  const [loading,setLoading]=useState(false);
  const [error,setError]=useState('');
  const load=useCallback(async()=>{
    if(!session)return;
    setLoading(true);
    try{setData(await api<any>('/staff/commissions',{},session.token));setError('')}
    catch(e){const err=e as ApiError;if(err.status===401)await signOut();else setError(err.message)}
    finally{setLoading(false)}
  },[session,signOut]);
  useFocusEffect(useCallback(()=>{load()},[load]));

  return <Screen><ScrollView refreshControl={<RefreshControl refreshing={loading} onRefresh={load} tintColor={colors.green}/>} contentContainerStyle={styles.content}>
    <H1>Minha comissão</H1>
    {!data?.professional?<Card><Muted>Este acesso não está vinculado a um profissional. A comissão individual fica disponível para perfis vinculados.</Muted></Card>:<>
      <Card style={styles.hero}><Muted>TOTAL DO MÊS</Muted><Text style={styles.total}>{money(data?.month_total)}</Text><Muted>{money(data?.pending_total)} ainda pendente</Muted></Card>

      <View style={styles.sectionTitle}><Text style={styles.sectionText}>Comissões do mês</Text><Muted>{data?.commissions?.length||0} lançamento(s)</Muted></View>
      {data?.commissions?.length?data.commissions.map((item:any)=><Card key={item.id} style={styles.item}>
        <View style={styles.grow}><Text style={styles.name}>{item.order?.client?.name||'Atendimento'}</Text><Muted>{dateTime(item.generated_at)} · {item.status==='paid'?'Pago':'Pendente'}</Muted></View><Text style={styles.amount}>{money(item.amount)}</Text>
      </Card>):<Card><Muted>Nenhuma comissão gerada neste mês.</Muted></Card>}

      <View style={styles.sectionTitle}><Text style={styles.sectionText}>Meus repasses</Text><Muted>Últimos 24</Muted></View>
      {data?.payments?.length?data.payments.map((payment:any)=><Card key={payment.id} style={styles.paymentCard}>
        <View style={styles.paymentHead}><View style={styles.grow}><Text style={styles.name}>{dateTime(payment.paid_at)}</Text><Muted>{paymentMethod(payment.payment_method)}{payment.reference?` · ${payment.reference}`:''}</Muted></View><Text style={styles.amount}>{money(payment.amount)}</Text></View>
        <View style={styles.paymentItems}>{payment.items?.slice(0,4).map((line:any)=><View key={line.id} style={styles.paymentLine}><Muted>{line.commission?.order?.client?.name||`Comissão #${line.commission_id}`}</Muted><Text style={styles.lineAmount}>{money(line.amount)}</Text></View>)}</View>
        {(payment.items?.length||0)>4?<Muted>+ {(payment.items?.length||0)-4} comissão(ões) neste repasse</Muted>:null}
      </Card>):<Card><Muted>Nenhum repasse registrado ainda.</Muted></Card>}
    </>}
    <ErrorText message={error}/>
  </ScrollView></Screen>
}

const styles=StyleSheet.create({
  content:{gap:12,paddingBottom:30},hero:{gap:6,backgroundColor:colors.greenDark},total:{color:colors.green,fontSize:32,fontWeight:'900'},
  item:{flexDirection:'row',justifyContent:'space-between',alignItems:'center',gap:10},grow:{flex:1},name:{color:colors.text,fontWeight:'800'},amount:{color:colors.green,fontWeight:'900',fontSize:17},
  sectionTitle:{marginTop:8,flexDirection:'row',justifyContent:'space-between',alignItems:'center'},sectionText:{color:colors.text,fontWeight:'900',fontSize:16},
  paymentCard:{gap:10},paymentHead:{flexDirection:'row',alignItems:'center',gap:10},paymentItems:{gap:6,borderTopWidth:1,borderTopColor:colors.line,paddingTop:8},paymentLine:{flexDirection:'row',justifyContent:'space-between',gap:8},lineAmount:{color:colors.text,fontWeight:'800',fontSize:12},
});
