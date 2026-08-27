import {createHash} from 'node:crypto';
import {copyFileSync,existsSync,mkdirSync,readFileSync,rmSync,statSync,writeFileSync} from 'node:fs';
import {basename,resolve} from 'node:path';

const root=resolve(import.meta.dirname,'..');
const source=process.argv[2]?resolve(process.argv[2]):'';
const expectedVersion=String(process.argv[3]||'').trim();
const expectedVersionCode=Number(process.argv[4]||0);
if(!source||!existsSync(source)||!source.toLowerCase().endsWith('.apk')){
  console.error('[ERRO] Informe o caminho de um APK valido.');process.exit(2);
}
if(!expectedVersion||!Number.isInteger(expectedVersionCode)||expectedVersionCode<1){
  console.error('[ERRO] Informe a versao e o versionCode capturados no inicio do build.');process.exit(4);
}
const header=readFileSync(source).subarray(0,2).toString('hex');
if(header!=='504b'){console.error('[ERRO] O arquivo informado nao parece ser um APK valido.');process.exit(3);}

function readEnvFile(path){
  if(!existsSync(path)) return {};
  const values={};
  for(const raw of readFileSync(path,'utf8').split(/\r?\n/)){
    const line=raw.trim();
    if(!line||line.startsWith('#')) continue;
    const pos=line.indexOf('=');
    if(pos<=0) continue;
    const key=line.slice(0,pos).trim();
    let value=line.slice(pos+1).trim();
    if((value.startsWith('"')&&value.endsWith('"'))||(value.startsWith("'")&&value.endsWith("'"))) value=value.slice(1,-1);
    values[key]=value;
  }
  return values;
}
const rootEnv=readEnvFile(resolve(root,'.env'));
const env=(name,fallback='')=>String(process.env[name]??rootEnv[name]??fallback).trim();

const config=JSON.parse(readFileSync(resolve(root,'mobile/app.json'),'utf8')).expo;
const currentVersion=String(config.version||'').trim();
const currentVersionCode=Number(config.android?.versionCode||0);
const artifactVersion=basename(source).match(/^PRUMO-(.+)-release\.apk$/i)?.[1]||'';
if(artifactVersion!==expectedVersion){
  console.error(`[ERRO] O APK ${basename(source)} pertence a ${artifactVersion||'versao desconhecida'}, mas o build foi iniciado como ${expectedVersion}.`);process.exit(6);
}
if(currentVersion!==expectedVersion||currentVersionCode!==expectedVersionCode){
  console.warn(`[ATENCAO] A arvore fonte mudou durante o build (${currentVersion}/${currentVersionCode}); o pacote sera mantido atomicamente em ${expectedVersion}/${expectedVersionCode}.`);
}
const version=expectedVersion;
const versionCode=expectedVersionCode;

const output=resolve(root,'dist/mobile');
rmSync(output,{recursive:true,force:true});
mkdirSync(output,{recursive:true});
const filename='PRUMO.apk';
const target=resolve(output,filename);
copyFileSync(source,target);
const bytes=statSync(target).size;
const sha256=createHash('sha256').update(readFileSync(target)).digest('hex');
const base=env('PRUMO_MOBILE_RELEASE_BASE_URL','https://updates.megaonline.app.br/android/prumo-app').replace(/\/$/,'');
let releaseUrl;
try{
  releaseUrl=new URL(base);
  if(releaseUrl.protocol!=='https:') throw new Error('HTTPS obrigatorio');
}catch(error){
  console.error(`[ERRO] PRUMO_MOBILE_RELEASE_BASE_URL invalida: ${base}. ${error.message}`);process.exit(5);
}
const release={
  version,
  version_code:versionCode,
  apk_url:`${base}/${filename}`,
  sha256,
  size_bytes:bytes,
  mandatory:false,
  published_at:new Date().toISOString()
};
writeFileSync(resolve(output,'latest.json'),JSON.stringify(release,null,2)+'\n');
writeFileSync(resolve(output,'.htaccess'),`AddType application/vnd.android.package-archive .apk\n<IfModule mod_headers.c>\n  <FilesMatch "\\.(apk|json)$">\n    Header always set Cache-Control "no-store, no-cache, must-revalidate, max-age=0"\n    Header always set Pragma "no-cache"\n    Header always set Expires "0"\n  </FilesMatch>\n</IfModule>\n<IfModule mod_expires.c>\n  ExpiresActive On\n  ExpiresByType application/json "access plus 0 seconds"\n</IfModule>\nFileETag None\n`);
writeFileSync(resolve(output,'index.html'),`<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Baixar PRUMO</title><style>body{margin:0;background:#111315;color:#f8fafc;font:16px system-ui;display:grid;min-height:100vh;place-items:center}.card{width:min(420px,calc(100% - 40px));padding:32px;border:1px solid #303532;border-radius:20px;background:#191d1b;text-align:center}.brand{color:#22c55e;font-weight:900;letter-spacing:6px}a{display:block;margin-top:24px;padding:15px;border-radius:12px;background:#22c55e;color:#05210f;text-decoration:none;font-weight:900}small{color:#94a3b8}</style><main class="card"><div class="brand">PRUMO</div><h1>Aplicativo Android</h1><p>Versao ${version}</p><a href="${filename}" download>Baixar PRUMO</a><p><small>${(bytes/1048576).toFixed(1)} MB · instalacao oficial</small></p></main></html>`);
console.log('[OK] Pacote para Hostinger preparado.');
console.log('Origem : '+basename(source));
console.log('Destino: '+output);
console.log('APK    : '+filename);
console.log('Versao : '+version+' ('+versionCode+')');
console.log('URL    : '+base+'/'+filename);
console.log('SHA-256: '+sha256);
