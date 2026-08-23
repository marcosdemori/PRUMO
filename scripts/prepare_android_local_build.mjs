import { existsSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const rawArgs = process.argv.slice(2);
const args = new Set(rawArgs);
const enableReleaseSigning = args.has('--release-signing');
const mobileRootArgIndex = rawArgs.indexOf('--mobile-root');
if (mobileRootArgIndex >= 0 && !rawArgs[mobileRootArgIndex + 1]) {
  console.error('[ERRO] --mobile-root exige um caminho.');
  process.exit(1);
}
const mobileRoot = mobileRootArgIndex >= 0
  ? resolve(rawArgs[mobileRootArgIndex + 1])
  : join(root, 'mobile');
const reactNativePackage = JSON.parse(readFileSync(join(mobileRoot, 'package.json'), 'utf8'));
const reactNativeVersion = String(reactNativePackage.dependencies?.['react-native'] || '').trim();
const supportedGradleByReactNative = new Map([
  ['0.86.2', '9.3.1'],
]);
const expectedGradleVersion = supportedGradleByReactNative.get(reactNativeVersion);
const expectedFoojayVersion = '1.0.0';

if (!expectedGradleVersion) {
  console.error(`[ERRO] React Native ${reactNativeVersion || '(nao identificado)'} ainda nao possui toolchain Android homologado pelo PRUMO.`);
  console.error('[INFO] Atualize scripts/prepare_android_local_build.mjs somente depois de homologar a nova combinacao React Native/Gradle.');
  process.exit(1);
}

const settingsFile = join(
  mobileRoot,
  'node_modules',
  '@react-native',
  'gradle-plugin',
  'settings.gradle.kts',
);
const pluginDeclaration = /^\s*plugins\s*\{\s*id\("org\.gradle\.toolchains\.foojay-resolver-convention"\)\.version\("([^"]+)"\)\s*\}\s*$/m;
const legacyMarker = '// PRUMO local build: use the JDK already validated by PRUMO.bat.';
const officialDeclaration = `plugins { id("org.gradle.toolchains.foojay-resolver-convention").version("${expectedFoojayVersion}") }`;

let contents;
try {
  contents = readFileSync(settingsFile, 'utf8');
} catch {
  console.error(`[ERRO] Plugin Gradle do React Native nao encontrado: ${settingsFile}`);
  console.error('[INFO] Reinstale as dependencias Mobile e tente novamente.');
  process.exit(1);
}

let settingsChanged = false;
if (contents.includes(legacyMarker)) {
  contents = contents.replace(legacyMarker, officialDeclaration);
  settingsChanged = true;
  console.log('[OK] Correcao legada removida; plugin Foojay oficial do React Native foi restaurado.');
}

const declarationMatch = contents.match(pluginDeclaration);
if (!declarationMatch) {
  console.error('[ERRO] A configuracao do plugin Gradle do React Native mudou e nao pode ser validada com seguranca.');
  console.error('[INFO] Reinstale as dependencias Mobile e confirme a versao do React Native antes de tentar novamente.');
  process.exit(1);
}
if (declarationMatch[1] !== expectedFoojayVersion) {
  contents = contents.replace(pluginDeclaration, officialDeclaration);
  settingsChanged = true;
  console.log(`[OK] Foojay ajustado para ${expectedFoojayVersion}, compativel com Gradle 9.`);
}
if (settingsChanged) writeFileSync(settingsFile, contents, 'utf8');
else console.log(`[OK] Plugin React Native preservado com Foojay ${expectedFoojayVersion}.`);

const includedBuildCaches = [
  join(mobileRoot, 'node_modules', '@react-native', 'gradle-plugin', '.gradle'),
  join(mobileRoot, 'node_modules', '@react-native', 'gradle-plugin', 'build'),
  join(mobileRoot, 'node_modules', 'expo-modules-autolinking', 'android', 'expo-gradle-plugin', '.gradle'),
  join(mobileRoot, 'node_modules', 'expo-modules-autolinking', 'android', 'expo-gradle-plugin', 'build'),
];

const wrapperFile = join(mobileRoot, 'android', 'gradle', 'wrapper', 'gradle-wrapper.properties');
let wrapper;
try {
  wrapper = readFileSync(wrapperFile, 'utf8');
} catch {
  console.error(`[ERRO] gradle-wrapper.properties nao encontrado: ${wrapperFile}`);
  process.exit(1);
}
let wrapperChanged = false;
const wrapperRegex = /distributionUrl=.*gradle-([0-9.]+)-(?:bin|all)\.zip/;
const wrapperMatch = wrapper.match(wrapperRegex);
if (!wrapperMatch) {
  console.error('[ERRO] Nao foi possivel identificar a versao do Gradle Wrapper gerado pelo Expo.');
  process.exit(1);
}
if (wrapperMatch[1] !== expectedGradleVersion) {
  wrapper = wrapper.replace(
    /distributionUrl=.*gradle-[0-9.]+-(?:bin|all)\.zip/,
    `distributionUrl=https\\://services.gradle.org/distributions/gradle-${expectedGradleVersion}-bin.zip`,
  );
  writeFileSync(wrapperFile, wrapper, 'utf8');
  wrapperChanged = true;
  console.log(`[OK] Gradle Wrapper fixado em ${expectedGradleVersion} para React Native ${reactNativeVersion}.`);
} else {
  console.log(`[OK] Gradle Wrapper ${expectedGradleVersion} compativel com React Native ${reactNativeVersion}.`);
}

// Caches dos included builds so sao removidos quando o toolchain realmente mudou.
// Apaga-los em todo build forca recompilacao de plugins Kotlin/Gradle sem necessidade.
if (settingsChanged || wrapperChanged) {
  let removedIncludedCache = false;
  for (const cachePath of includedBuildCaches) {
    if (!existsSync(cachePath)) continue;
    rmSync(cachePath, { recursive: true, force: true });
    removedIncludedCache = true;
  }
  if (removedIncludedCache) console.log('[OK] Caches compilados dos plugins Gradle renovados apos mudanca de toolchain.');
} else {
  console.log('[FAST] Caches compilados dos plugins Gradle preservados.');
}

const gradlePropertiesFile = join(mobileRoot, 'android', 'gradle.properties');
let gradleProperties = readFileSync(gradlePropertiesFile, 'utf8');
const originalGradleProperties = gradleProperties;
function setGradleProperty(name, value) {
  const pattern = new RegExp(`^${name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}=.*$`, 'm');
  const line = `${name}=${value}`;
  if (pattern.test(gradleProperties)) gradleProperties = gradleProperties.replace(pattern, line);
  else gradleProperties += `${gradleProperties.endsWith('\n') ? '' : '\n'}${line}\n`;
}
setGradleProperty('org.gradle.daemon', 'true');
setGradleProperty('org.gradle.parallel', 'true');
setGradleProperty('org.gradle.caching', 'true');
setGradleProperty('org.gradle.jvmargs', '-Xmx2048m -XX:MaxMetaspaceSize=1024m -Dfile.encoding=UTF-8');
// Release distribuido nao precisa dos ABIs x86/x86_64 de emulador.
setGradleProperty('reactNativeArchitectures', enableReleaseSigning ? 'armeabi-v7a,arm64-v8a' : 'armeabi-v7a,arm64-v8a,x86,x86_64');
if (gradleProperties !== originalGradleProperties) writeFileSync(gradlePropertiesFile, gradleProperties, 'utf8');
console.log(`[OK] Gradle incremental: daemon, paralelismo e build cache ativos; ABIs ${enableReleaseSigning ? 'ARM' : 'padrao'}.`);

const appConfig = JSON.parse(readFileSync(join(mobileRoot, 'app.json'), 'utf8'));
const expectedVersionName = String(appConfig.expo?.version || '').trim();
const expectedVersionCode = Number(appConfig.expo?.android?.versionCode || 0);
if (!expectedVersionName || !Number.isInteger(expectedVersionCode) || expectedVersionCode <= 0) {
  console.error('[ERRO] app.json nao possui version/versionCode Android validos.');
  process.exit(1);
}

const appGradleVersionFile = join(mobileRoot, 'android', 'app', 'build.gradle');
let appGradleVersionText = readFileSync(appGradleVersionFile, 'utf8');
const originalAppGradleVersionText = appGradleVersionText;

// Em Windows o Codegen do React Native produz nomes de objetos muito longos.
// Informar o limite ao CMake permite que ele encurte/hash caminhos antes de o
// Ninja atingir o limite Win32 de 260 caracteres.
const cmakePathMarker = '// PRUMO Windows short-path CMake';
const cmakeObjectLimit = 240;
const cmakeObjectArgument = `-DCMAKE_OBJECT_PATH_MAX=${cmakeObjectLimit}`;
if (!appGradleVersionText.includes(cmakePathMarker)) {
  const defaultConfigPattern = /(\s+defaultConfig\s*\{\r?\n)/;
  if (!defaultConfigPattern.test(appGradleVersionText)) {
    console.error('[ERRO] Nao foi possivel localizar defaultConfig no build.gradle para configurar CMAKE_OBJECT_PATH_MAX.');
    process.exit(1);
  }
  const cmakeConfig = `        ${cmakePathMarker}\n        externalNativeBuild {\n            cmake {\n                arguments "${cmakeObjectArgument}"\n            }\n        }\n`;
  appGradleVersionText = appGradleVersionText.replace(defaultConfigPattern, `$1${cmakeConfig}`);
  console.log(`[OK] CMAKE_OBJECT_PATH_MAX=${cmakeObjectLimit} aplicado em ${appGradleVersionFile}.`);
} else if (!appGradleVersionText.includes(cmakeObjectArgument)) {
  const oldCmakeObjectArgument = /-DCMAKE_OBJECT_PATH_MAX=\d+/g;
  appGradleVersionText = appGradleVersionText.replace(oldCmakeObjectArgument, cmakeObjectArgument);
  console.log(`[OK] CMAKE_OBJECT_PATH_MAX atualizado para ${cmakeObjectLimit} em ${appGradleVersionFile}.`);
} else {
  console.log(`[FAST] CMAKE_OBJECT_PATH_MAX=${cmakeObjectLimit} ja configurado.`);
}
const versionCodePattern = /versionCode\s+\d+/;
const versionNamePattern = /versionName\s+"[^"]+"/;
if (!versionCodePattern.test(appGradleVersionText) || !versionNamePattern.test(appGradleVersionText)) {
  console.error('[ERRO] Nao foi possivel localizar versionCode/versionName no build.gradle Android.');
  process.exit(1);
}
appGradleVersionText = appGradleVersionText
  .replace(versionCodePattern, `versionCode ${expectedVersionCode}`)
  .replace(versionNamePattern, `versionName "${expectedVersionName}"`);
if (appGradleVersionText !== originalAppGradleVersionText) writeFileSync(appGradleVersionFile, appGradleVersionText, 'utf8');
console.log(`[OK] Android sincronizado em ${expectedVersionName} / versionCode ${expectedVersionCode}.`);

if (!enableReleaseSigning) process.exit(0);

const appGradle = join(mobileRoot, 'android', 'app', 'build.gradle');
const releaseMarker = '// PRUMO local release signing';
let gradle;
try {
  gradle = readFileSync(appGradle, 'utf8');
} catch {
  console.error(`[ERRO] build.gradle Android nao encontrado: ${appGradle}`);
  process.exit(1);
}

if (!gradle.includes(releaseMarker)) {
  const buildTypesIndex = gradle.indexOf('    buildTypes {');
  if (buildTypesIndex < 0) {
    console.error('[ERRO] O build.gradle gerado mudou e o bloco buildTypes nao foi encontrado.');
    process.exit(1);
  }

  const signingBlock = `    ${releaseMarker}\n    signingConfigs {\n        prumoRelease {\n            def prumoKeystore = System.getenv("PRUMO_MOBILE_KEYSTORE_FILE")\n            def prumoStorePassword = System.getenv("PRUMO_MOBILE_KEYSTORE_PASSWORD")\n            def prumoKeyAlias = System.getenv("PRUMO_MOBILE_KEY_ALIAS")\n            def prumoKeyPassword = System.getenv("PRUMO_MOBILE_KEY_PASSWORD")\n            if (prumoKeystore && prumoStorePassword && prumoKeyAlias && prumoKeyPassword) {\n                storeFile file(prumoKeystore)\n                storePassword prumoStorePassword\n                keyAlias prumoKeyAlias\n                keyPassword prumoKeyPassword\n            }\n        }\n    }\n\n`;
  gradle = gradle.slice(0, buildTypesIndex) + signingBlock + gradle.slice(buildTypesIndex);

  const releaseStart = gradle.indexOf('        release {', buildTypesIndex + signingBlock.length);
  if (releaseStart < 0) {
    console.error('[ERRO] O build.gradle gerado mudou e o buildType release nao foi encontrado.');
    process.exit(1);
  }
  const signingLine = '            signingConfig signingConfigs.debug';
  const signingIndex = gradle.indexOf(signingLine, releaseStart);
  if (signingIndex < 0) {
    console.error('[ERRO] Nao foi possivel substituir a assinatura debug do build release com seguranca.');
    process.exit(1);
  }
  gradle = gradle.slice(0, signingIndex) + '            signingConfig signingConfigs.prumoRelease' + gradle.slice(signingIndex + signingLine.length);
  writeFileSync(appGradle, gradle, 'utf8');
  console.log('[OK] Build release configurado para usar a assinatura persistente do PRUMO.');
} else {
  console.log('[OK] Assinatura local de release ja aplicada ao projeto Android gerado.');
}
