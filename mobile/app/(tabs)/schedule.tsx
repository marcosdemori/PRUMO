import {router,useFocusEffect,useLocalSearchParams} from 'expo-router';
import React,{useCallback,useEffect,useMemo,useRef,useState} from 'react';
import {Pressable,ScrollView,StyleSheet,Text,View} from 'react-native';
import {api,API_CANCELLED_STATUS,ApiError,post} from '@/api';
import {useAuth} from '@/auth';
import {getClientBootstrap} from '@/catalog';
import {Button,ErrorText,H1,Muted,Screen} from '@/components';
import {colors,radius} from '@/theme';
import {localDateKey} from '@/date';

type Slot={starts_at:string;professional:{id:number;name:string;color?:string}};

export default function Schedule(){
  const params=useLocalSearchParams<{service_id?:string;professional_id?:string}>();
  const {session,signOut}=useAuth();
  const [boot,setBoot]=useState<any>();
  const [service,setService]=useState<number|undefined>(params.service_id?Number(params.service_id):undefined);
  const [professional,setProfessional]=useState<number|undefined>(params.professional_id?Number(params.professional_id):undefined);
  const [date,setDate]=useState('');
  const [slots,setSlots]=useState<Slot[]>([]);
  const [slot,setSlot]=useState<Slot>();
  const [loadingSlots,setLoadingSlots]=useState(false);
  const [submitting,setSubmitting]=useState(false);
  const [error,setError]=useState('');
  const slotsRequest=useRef<AbortController|null>(null);
  const dates=useMemo(()=>Array.from({length:14},(_,i)=>{const d=new Date();d.setDate(d.getDate()+i);return d}),[]);

  useFocusEffect(useCallback(()=>{
    if(!session)return;
    let active=true;
    getClientBootstrap(session.token).then(data=>{if(active)setBoot(data)}).catch(async e=>{
      if(!active)return;
      if((e as ApiError).status===401)await signOut();else setError((e as Error).message);
    });
    return()=>{active=false};
  },[session,signOut]));

  useEffect(()=>()=>slotsRequest.current?.abort(),[]);

  const loadSlots=useCallback(async(iso:string,serviceId:number,professionalId?:number)=>{
    if(!session)return;
    slotsRequest.current?.abort();
    const controller=new AbortController();
    slotsRequest.current=controller;
    setLoadingSlots(true);setError('');setSlot(undefined);
    try{
      if(professionalId){
        const r=await api<any>(`/slots?professional_id=${professionalId}&service_id=${serviceId}&date=${iso}`,{signal:controller.signal},session.token);
        const pro=boot?.professionals?.find((x:any)=>x.id===professionalId);
        if(!pro)throw new ApiError('Profissional indisponível. Atualize a tela e tente novamente.',422);
        setSlots((r.slots||[]).map((value:string)=>({starts_at:value,professional:pro})));
      }else{
        const r=await api<any>(`/slots/any?service_id=${serviceId}&date=${iso}`,{signal:controller.signal},session.token);
        setSlots(r.slots||[]);
      }
    }catch(e){
      const apiError=e as ApiError;
      if(apiError.status!==API_CANCELLED_STATUS){setSlots([]);setError(apiError.message)}
    }finally{
      if(slotsRequest.current===controller){slotsRequest.current=null;setLoadingSlots(false)}
    }
  },[session,boot]);

  const selectDate=(d:Date)=>{
    if(!boot)return setError('Aguarde o carregamento dos serviços e profissionais.');
    if(!service)return setError('Escolha primeiro o serviço.');
    const iso=localDateKey(d);setDate(iso);loadSlots(iso,service,professional);
  };
  const selectService=(id:number)=>{setService(id);setSlots([]);setSlot(undefined);if(date)loadSlots(date,id,professional)};
  const selectProfessional=(id?:number)=>{setProfessional(id);setSlots([]);setSlot(undefined);if(date&&service)loadSlots(date,service,id)};

  const confirm=async()=>{
    if(!slot||!service||!session)return;
    setSubmitting(true);setError('');
    try{
      await post('/appointments',{service_id:service,professional_id:slot.professional.id,scheduled_at:slot.starts_at},session.token);
      router.replace('/appointments');
    }catch(e){setError((e as ApiError).message)}finally{setSubmitting(false)}
  };

  return <Screen><ScrollView contentContainerStyle={styles.content}>
    <H1>Agendar horário</H1><Muted>Escolha o serviço, diga se tem preferência e selecione o melhor horário.</Muted>
    <Text style={styles.step}>1 · SERVIÇO</Text><View style={styles.chips}>{boot?.services?.map((x:any)=><Chip key={x.id} active={service===x.id} label={`${x.name} · R$ ${Number(x.price).toFixed(2).replace('.',',')}`} onPress={()=>selectService(x.id)}/>)}</View>
    <Text style={styles.step}>2 · PROFISSIONAL</Text><View style={styles.chips}><Chip active={!professional} label="Qualquer disponível" onPress={()=>selectProfessional(undefined)}/>{boot?.professionals?.map((x:any)=><Chip key={x.id} active={professional===x.id} label={`${x.name}${x.reviews_count?` · ★ ${Number(x.reviews_avg_rating||0).toFixed(1)}`:''}`} onPress={()=>selectProfessional(x.id)}/>)}</View>
    <Text style={styles.step}>3 · DIA</Text><ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.days}>{dates.map(d=>{const iso=localDateKey(d);return <Pressable key={iso} onPress={()=>selectDate(d)} style={[styles.day,date===iso&&styles.active]}><Text style={styles.dayWeek}>{d.toLocaleDateString('pt-BR',{weekday:'short'}).replace('.','')}</Text><Text style={styles.dayNum}>{d.getDate()}</Text></Pressable>})}</ScrollView>
    <Text style={styles.step}>4 · HORÁRIO</Text><View style={styles.chips}>{slots.map(value=><Chip key={`${value.starts_at}-${value.professional.id}`} active={slot?.starts_at===value.starts_at&&slot?.professional.id===value.professional.id} label={`${new Date(value.starts_at).toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'})}${professional?'':` · ${value.professional.name}`}`} onPress={()=>setSlot(value)}/>)}</View>
    {loadingSlots&&<Muted>Buscando horários disponíveis…</Muted>}
    {date&&!slots.length&&!loadingSlots&&!error&&<Muted>Não há horários disponíveis nesta data.</Muted>}
    <ErrorText message={error}/>
    <Button title={slot?`Confirmar com ${slot.professional.name}`:'Escolha um horário'} onPress={confirm} loading={submitting} disabled={!slot||loadingSlots}/>
  </ScrollView></Screen>
}
function Chip({active,label,onPress}:{active:boolean;label:string;onPress:()=>void}){return <Pressable onPress={onPress} style={[styles.chip,active&&styles.active]}><Text style={[styles.chipText,active&&{color:'#05210f'}]}>{label}</Text></Pressable>}
const styles=StyleSheet.create({content:{gap:14,paddingBottom:30},step:{color:colors.green,fontSize:11,fontWeight:'900',letterSpacing:1.4,marginTop:5},chips:{flexDirection:'row',flexWrap:'wrap',gap:9},chip:{borderWidth:1,borderColor:colors.line,backgroundColor:colors.surface,paddingHorizontal:14,paddingVertical:11,borderRadius:99},chipText:{color:colors.text,fontWeight:'700'},active:{backgroundColor:colors.green,borderColor:colors.green},days:{gap:9},day:{width:62,alignItems:'center',gap:4,backgroundColor:colors.surface,borderColor:colors.line,borderWidth:1,borderRadius:radius.md,paddingVertical:11},dayWeek:{color:colors.muted,textTransform:'uppercase',fontSize:11},dayNum:{color:colors.text,fontSize:20,fontWeight:'800'}});
