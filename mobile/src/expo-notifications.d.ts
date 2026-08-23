declare module 'expo-notifications' {
  export const AndroidImportance:{HIGH:number};
  export function setNotificationHandler(handler:any):void;
  export function getPermissionsAsync():Promise<{status:string}>;
  export function requestPermissionsAsync():Promise<{status:string}>;
  export function setNotificationChannelAsync(id:string,settings:any):Promise<void>;
  export function getExpoPushTokenAsync(options:{projectId:string}):Promise<{data:string}>;
  export function addNotificationResponseReceivedListener(listener:(response:any)=>void):{remove():void};
}
