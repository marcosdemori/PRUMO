import {Stack} from 'expo-router';
import {StatusBar} from 'expo-status-bar';
import {AuthProvider} from '@/auth';
import {colors} from '@/theme';

export default function RootLayout(){return <AuthProvider><StatusBar style="light"/><Stack screenOptions={{headerStyle:{backgroundColor:colors.bg},headerTintColor:colors.text,contentStyle:{backgroundColor:colors.bg},headerShadowVisible:false}}><Stack.Screen name="index" options={{headerShown:false}}/><Stack.Screen name="companies" options={{title:'Barbearias'}}/><Stack.Screen name="barbearia/[slug]" options={{title:'Barbearia'}}/><Stack.Screen name="login" options={{title:'Entrar'}}/><Stack.Screen name="register" options={{title:'Criar conta'}}/><Stack.Screen name="verify" options={{title:'Confirmar e-mail'}}/><Stack.Screen name="password" options={{title:'Nova senha'}}/><Stack.Screen name="(tabs)" options={{headerShown:false}}/><Stack.Screen name="(staff)" options={{headerShown:false}}/></Stack></AuthProvider>}
