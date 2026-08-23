import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import * as SecureStore from 'expo-secure-store';
import {router} from 'expo-router';
import {Platform} from 'react-native';
import {post} from './api';
import type {Session} from './auth';

const PUSH_TOKEN_KEY='prumo.push.token';

Notifications.setNotificationHandler({handleNotification:async()=>({shouldShowBanner:true,shouldShowList:true,shouldPlaySound:true,shouldSetBadge:false})});

export async function registerNotifications(session:Session):Promise<void>{
  if(!Device.isDevice)return;
  const current=await Notifications.getPermissionsAsync();
  const permission=current.status==='granted'?current:await Notifications.requestPermissionsAsync();
  if(permission.status!=='granted')return;
  if(Platform.OS==='android')await Notifications.setNotificationChannelAsync('appointments',{name:'Agendamentos',importance:Notifications.AndroidImportance.HIGH});
  const projectId=Constants.expoConfig?.extra?.eas?.projectId||Constants.easConfig?.projectId;
  if(!projectId)return;
  const token=(await Notifications.getExpoPushTokenAsync({projectId})).data;
  await post(session.kind==='staff'?'/staff/devices':'/devices',{push_token:token,platform:Platform.OS},session.token);
  await SecureStore.setItemAsync(PUSH_TOKEN_KEY,token);
}

export function getStoredPushToken():Promise<string|null>{
  return SecureStore.getItemAsync(PUSH_TOKEN_KEY);
}

export function clearStoredPushToken():Promise<void>{
  return SecureStore.deleteItemAsync(PUSH_TOKEN_KEY);
}

export function listenNotificationLinks(){
  return Notifications.addNotificationResponseReceivedListener(response=>{
    const screen=response.notification.request.content.data?.screen;
    if(screen==='appointments')router.push('/(tabs)/appointments' as any);
    if(screen==='agenda')router.push('/(staff)/agenda' as any);
  });
}
