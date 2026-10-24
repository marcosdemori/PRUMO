const {withAndroidManifest,withDangerousMod}=require('@expo/config-plugins');
const fs=require('fs');
const path=require('path');

const ACTIVITY='.update.PrumoUpdateActivity';
const PROVIDER='androidx.core.content.FileProvider';
const AUTHORITY='${applicationId}.prumo-updates';

function ensureArray(value){return Array.isArray(value)?value:[];}

function withManifest(config){
  return withAndroidManifest(config,mod=>{
    const manifest=mod.modResults.manifest;
    manifest['uses-permission']=ensureArray(manifest['uses-permission']);
    if(!manifest['uses-permission'].some(item=>item?.$?.['android:name']==='android.permission.REQUEST_INSTALL_PACKAGES')){
      manifest['uses-permission'].push({$:{'android:name':'android.permission.REQUEST_INSTALL_PACKAGES'}});
    }

    const app=manifest.application?.[0];
    if(!app)throw new Error('Aplicacao Android nao encontrada no manifesto gerado.');

    app.activity=ensureArray(app.activity).filter(item=>item?.$?.['android:name']!==ACTIVITY);
    app.activity.push({
      $:{
        'android:name':ACTIVITY,
        'android:exported':'true',
        'android:screenOrientation':'portrait',
        'android:theme':'@android:style/Theme.Material.NoActionBar',
      },
      'intent-filter':[{
        action:[{$:{'android:name':'android.intent.action.VIEW'}}],
        category:[
          {$:{'android:name':'android.intent.category.DEFAULT'}},
          {$:{'android:name':'android.intent.category.BROWSABLE'}},
        ],
        data:[{$:{'android:scheme':'prumo-update','android:host':'install'}}],
      }],
    });

    app.provider=ensureArray(app.provider).filter(item=>item?.$?.['android:authorities']!==AUTHORITY);
    app.provider.push({
      $:{
        'android:name':PROVIDER,
        'android:authorities':AUTHORITY,
        'android:exported':'false',
        'android:grantUriPermissions':'true',
      },
      'meta-data':[{$:{
        'android:name':'android.support.FILE_PROVIDER_PATHS',
        'android:resource':'@xml/prumo_update_paths',
      }}],
    });

    return mod;
  });
}

function withNativeFiles(config){
  return withDangerousMod(config,['android',async mod=>{
    const projectRoot=mod.modRequest.platformProjectRoot;
    const javaDir=path.join(projectRoot,'app','src','main','java','br','com','megaonline','prumo','update');
    const xmlDir=path.join(projectRoot,'app','src','main','res','xml');
    fs.mkdirSync(javaDir,{recursive:true});
    fs.mkdirSync(xmlDir,{recursive:true});

    const source=fs.readFileSync(path.join(__dirname,'PrumoUpdateActivity.java'),'utf8');
    fs.writeFileSync(path.join(javaDir,'PrumoUpdateActivity.java'),source,'utf8');
    fs.writeFileSync(path.join(xmlDir,'prumo_update_paths.xml'),`<?xml version="1.0" encoding="utf-8"?>\n<paths xmlns:android="http://schemas.android.com/apk/res/android">\n    <cache-path name="prumo_updates" path="updates/" />\n</paths>\n`,'utf8');
    return mod;
  }]);
}

module.exports=function withPrumoUpdateInstaller(config){
  config=withManifest(config);
  config=withNativeFiles(config);
  return config;
};
