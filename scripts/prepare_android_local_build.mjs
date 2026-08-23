import { existsSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const args = new Set(process.argv.slice(2));
const enableReleaseSigning = args.has('--release-signing');

const mobileRoot = join(root, 'mobile');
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
let removedIncludedCache = false;
for (const cachePath of includedBuildCaches) {
  if (!existsSync(cachePath)) continue;
  rmSync(cachePath, { recursive: true, force: true });
  removedIncludedCache = true;
}
if (removedIncludedCache) console.log('[OK] Caches compilados dos plugins Gradle incluidos foram renovados.');

const wrapperFile = join(mobileRoot, 'android', 'gradle', 'wrapper', 'gradle-wrapper.properties');
let wrapper;
try {
  wrapper = readFileSync(wrapperFile, 'utf8');
} catch {
  console.error(`[ERRO] gradle-wrapper.properties nao encontrado: ${wrapperFile}`);
  process.exit(1);
}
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
  console.log(`[OK] Gradle Wrapper fixado em ${expectedGradleVersion} para React Native ${reactNativeVersion}.`);
} else {
  console.log(`[OK] Gradle Wrapper ${expectedGradleVersion} compativel com React Native ${reactNativeVersion}.`);
}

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
