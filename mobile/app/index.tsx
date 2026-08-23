import {Redirect} from 'expo-router';
import {ActivityIndicator,View} from 'react-native';
import {useAuth} from '@/auth';
import {colors} from '@/theme';
export default function Index(){const {session,ready}=useAuth();if(!ready)return <View style={{flex:1,backgroundColor:colors.bg,alignItems:'center',justifyContent:'center'}}><ActivityIndicator color={colors.green}/></View>;if(!session)return <Redirect href="/companies"/>;return <Redirect href={session.kind==='staff'?'/(staff)':'/(tabs)'}/>;}
