import {Ionicons} from '@expo/vector-icons';
import {router,useLocalSearchParams} from 'expo-router';
import React,{useEffect,useMemo,useState} from 'react';
import {ActivityIndicator,Pressable,ScrollView,StyleSheet,Text,TextInput,View} from 'react-native';
import {API_CANCELLED_STATUS,ApiError} from '@/api';
import {CompanySummary,companyLocation,loadRecentCompanies,rememberCompany,searchCompanies} from '@/companies';
import {Button,ErrorText,H1,Muted,Screen} from '@/components';
import {colors,radius} from '@/theme';

export default function Companies(){
  const params=useLocalSearchParams<{intent?:string;email?:string}>();
  const [query,setQuery]=useState('');
  const [items,setItems]=useState<CompanySummary[]>([]);
  const [recent,setRecent]=useState<CompanySummary[]>([]);
  const [loading,setLoading]=useState(true);
  const [error,setError]=useState('');

  useEffect(()=>{loadRecentCompanies().then(setRecent);},[]);
  useEffect(()=>{
    let active=true;
    const controller=new AbortController();
    const timer=setTimeout(async()=>{
      setLoading(true);setError('');
      try{const result=await searchCompanies(query,controller.signal);if(active)setItems(result)}
      catch(e){const error=e as ApiError;if(active&&error.status!==API_CANCELLED_STATUS)setError(error.message)}
      finally{if(active)setLoading(false)}
    },query.trim()?260:0);
    return()=>{active=false;clearTimeout(timer);controller.abort()};
  },[query]);

  const recentVisible=useMemo(()=>query.trim()?[]:recent,[query,recent]);
  const open=async(company:CompanySummary)=>{
    await rememberCompany(company).catch(()=>{});
    const companyParams={company:company.slug,company_name:company.name,company_city:company.city||'',company_state:company.state||''};
    if(params.intent==='register'){router.replace({pathname:'/register',params:companyParams});return}
    if(params.intent==='login'){router.replace({pathname:'/login',params:{...companyParams,mode:'client'}});return}
    if(params.intent==='password'){router.replace({pathname:'/password',params:{...companyParams,mode:'client',email:String(params.email||'')}});return}
    router.push({pathname:'/barbearia/[slug]' as any,params:{slug:company.slug}});
  };

  return <Screen>
    <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
      <View style={styles.hero}>
        <Text style={styles.brand}>PRUMO</Text>
        <H1>Encontre sua barbearia</H1>
        <Muted>Busque pelo nome da barbearia, cidade ou estado. Você não precisa saber nenhum código.</Muted>
      </View>

      <View style={styles.searchBox}>
        <Ionicons name="search" size={20} color={colors.muted}/>
        <TextInput
          autoCapitalize="words"
          autoCorrect={false}
          placeholder="Nome da barbearia ou cidade"
          placeholderTextColor={colors.muted}
          style={styles.searchInput}
          value={query}
          onChangeText={setQuery}
          returnKeyType="search"
        />
        {!!query&&<Pressable accessibilityLabel="Limpar busca" onPress={()=>setQuery('')}><Ionicons name="close-circle" size={20} color={colors.muted}/></Pressable>}
      </View>

      {recentVisible.length>0&&<Section title="Suas barbearias" icon="time-outline">
        {recentVisible.map(company=><CompanyCard key={`recent-${company.slug}`} company={company} onPress={()=>open(company)}/>) }
      </Section>}

      <View style={styles.resultsTitleRow}>
        <Text style={styles.sectionTitle}>{query.trim()?'Resultados':'Barbearias disponíveis'}</Text>
        {loading&&<ActivityIndicator size="small" color={colors.green}/>} 
      </View>
      <ErrorText message={error}/>
      {!loading&&!error&&items.length===0?<View style={styles.empty}><Ionicons name="storefront-outline" size={30} color={colors.muted}/><Text style={styles.emptyTitle}>Nenhuma barbearia encontrada</Text><Muted>Tente buscar por parte do nome, cidade ou UF.</Muted></View>:items.map(company=><CompanyCard key={company.slug} company={company} onPress={()=>open(company)}/>)}

      <View style={styles.staffBox}>
        <Text style={styles.staffTitle}>Você trabalha em uma barbearia?</Text>
        <Muted>O acesso profissional continua separado do aplicativo do cliente.</Muted>
        <Button title="Entrar como profissional" kind="ghost" onPress={()=>router.push({pathname:'/login',params:{mode:'staff'}})}/>
      </View>
    </ScrollView>
  </Screen>
}

function Section({title,icon,children}:{title:string;icon:any;children:React.ReactNode}){return <View style={styles.section}><View style={styles.sectionHeading}><Ionicons name={icon} size={17} color={colors.green}/><Text style={styles.sectionTitle}>{title}</Text></View>{children}</View>}

function CompanyCard({company,onPress}:{company:CompanySummary;onPress:()=>void}){
  const location=companyLocation(company);
  return <Pressable onPress={onPress} style={({pressed})=>[styles.card,pressed&&{opacity:.82}]}>
    <View style={styles.avatar}><Ionicons name="cut-outline" size={22} color={colors.green}/></View>
    <View style={styles.cardBody}>
      <Text style={styles.companyName}>{company.name}</Text>
      {!!location&&<View style={styles.locationRow}><Ionicons name="location-outline" size={14} color={colors.muted}/><Text style={styles.location}>{location}</Text></View>}
      {!!company.tagline&&<Text style={styles.tagline} numberOfLines={2}>{company.tagline}</Text>}
    </View>
    <Ionicons name="chevron-forward" size={20} color={colors.muted}/>
  </Pressable>
}

const styles=StyleSheet.create({
  content:{gap:14,paddingVertical:16,paddingBottom:52},hero:{gap:8,paddingTop:8,paddingBottom:4},brand:{color:colors.green,fontSize:14,fontWeight:'900',letterSpacing:5},searchBox:{minHeight:54,borderRadius:radius.md,borderWidth:1,borderColor:colors.line,backgroundColor:colors.surface,flexDirection:'row',alignItems:'center',gap:10,paddingHorizontal:14},searchInput:{flex:1,color:colors.text,fontSize:16,paddingVertical:12},section:{gap:9,marginTop:2},sectionHeading:{flexDirection:'row',alignItems:'center',gap:7},sectionTitle:{color:colors.text,fontSize:15,fontWeight:'800'},resultsTitleRow:{flexDirection:'row',alignItems:'center',justifyContent:'space-between',marginTop:4},card:{backgroundColor:colors.surface,borderWidth:1,borderColor:colors.line,borderRadius:radius.md,padding:14,flexDirection:'row',alignItems:'center',gap:12},avatar:{width:44,height:44,borderRadius:14,backgroundColor:colors.surface2,alignItems:'center',justifyContent:'center'},cardBody:{flex:1,gap:4},companyName:{color:colors.text,fontSize:16,fontWeight:'800'},locationRow:{flexDirection:'row',alignItems:'center',gap:4},location:{color:colors.muted,fontSize:13},tagline:{color:colors.muted,fontSize:13,lineHeight:18},empty:{alignItems:'center',gap:8,paddingVertical:28,paddingHorizontal:18,borderWidth:1,borderColor:colors.line,borderRadius:radius.md,backgroundColor:colors.surface},emptyTitle:{color:colors.text,fontSize:15,fontWeight:'800'},staffBox:{gap:10,marginTop:10,paddingTop:18,borderTopWidth:1,borderTopColor:colors.line},staffTitle:{color:colors.text,fontSize:15,fontWeight:'800'}
});
