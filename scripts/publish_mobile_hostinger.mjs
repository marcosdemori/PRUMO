// Publica dist/mobile no Hostinger e valida os arquivos enviados.
// A configuracao vem do .env principal. A senha nunca e gravada em arquivo.

import {Client} from 'basic-ftp';
import {appendFileSync, existsSync, mkdirSync, readFileSync, readdirSync, statSync} from 'node:fs';
import {dirname, resolve} from 'node:path';

const root = resolve(import.meta.dirname, '..');
const distDir = resolve(root, 'dist/mobile');
const envFile = resolve(root, '.env');
const logFile = resolve(root, 'storage/logs/hostinger-upload.log');

mkdirSync(dirname(logFile), {recursive:true});
const stamp = () => new Date().toISOString();
const writeLog = (level, message) => {
  const line = `[${stamp()}] [${level}] ${message}`;
  appendFileSync(logFile, line+'\n', 'utf8');
  const fn = level === 'ERRO' ? console.error : level === 'ATENCAO' ? console.warn : console.log;
  fn(`[${level}] ${message}`);
};

function readEnvFile(path) {
  if (!existsSync(path)) return {};
  const values = {};
  for (const rawLine of readFileSync(path, 'utf8').split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith('#')) continue;
    const separator = line.indexOf('=');
    if (separator <= 0) continue;
    const key = line.slice(0, separator).trim();
    let value = line.slice(separator + 1).trim();
    if ((value.startsWith('"') && value.endsWith('"')) || (value.startsWith("'") && value.endsWith("'"))) value = value.slice(1, -1);
    values[key] = value;
  }
  return values;
}

const fileEnv = readEnvFile(envFile);
const env = (name, fallback='') => {
  const value = (process.env[name] ?? fileEnv[name] ?? '').trim();
  return value !== '' ? value : fallback;
};

if (!existsSync(distDir) || readdirSync(distDir).length === 0) {
  writeLog('ERRO', 'dist/mobile esta vazio ou nao existe. Prepare o APK antes de publicar.');
  process.exit(2);
}
for (const required of ['PRUMO.apk','latest.json']) {
  if (!existsSync(resolve(distDir, required))) {
    writeLog('ERRO', `Arquivo obrigatorio ausente em dist/mobile: ${required}`);
    process.exit(2);
  }
}

const protocol = env('PRUMO_HOSTINGER_FTP_PROTOCOL', 'ftps').toLowerCase();
const allowedProtocols = new Set(['ftp','ftps','ftps-implicit']);
if (!allowedProtocols.has(protocol)) {
  writeLog('ERRO', 'PRUMO_HOSTINGER_FTP_PROTOCOL deve ser ftp, ftps ou ftps-implicit.');
  process.exit(2);
}
const host = env('PRUMO_HOSTINGER_FTP_HOST');
const port = Number(env('PRUMO_HOSTINGER_FTP_PORT', protocol === 'ftps-implicit' ? '990' : '21'));
const user = env('PRUMO_HOSTINGER_FTP_USER');
const remoteDir = env('PRUMO_HOSTINGER_FTP_REMOTE_DIR', '/android/prumo-app').replace(/\\/g,'/');
if (!host || !user) {
  writeLog('ERRO', 'Preencha PRUMO_HOSTINGER_FTP_HOST e PRUMO_HOSTINGER_FTP_USER no .env principal.');
  process.exit(2);
}
if (!Number.isInteger(port) || port < 1 || port > 65535) {
  writeLog('ERRO', 'PRUMO_HOSTINGER_FTP_PORT deve ser uma porta TCP valida.');
  process.exit(2);
}
if (!remoteDir.startsWith('/') || remoteDir.includes('..') || remoteDir === '/' || remoteDir.split('/').filter(Boolean).length < 2) {
  writeLog('ERRO', 'PRUMO_HOSTINGER_FTP_REMOTE_DIR deve apontar para uma pasta dedicada, como /android/prumo-app. A raiz FTP nao e permitida.');
  process.exit(2);
}

function askHiddenPassword(prompt) {
  return new Promise((resolvePromise, rejectPromise) => {
    const stdin = process.stdin;
    if (!stdin.isTTY || typeof stdin.setRawMode !== 'function') {
      rejectPromise(new Error('A senha precisa ser informada em um terminal interativo. Execute a publicacao pelo PRUMO.bat.'));
      return;
    }

    let value = '';
    let finished = false;
    const finish = (result) => {
      if (finished) return;
      finished = true;
      stdin.off('data', onData);
      try { stdin.setRawMode(false); } catch {}
      stdin.pause();
      process.stdout.write('\n');
      resolvePromise(result.trim());
    };
    const fail = (error) => {
      if (finished) return;
      finished = true;
      stdin.off('data', onData);
      try { stdin.setRawMode(false); } catch {}
      stdin.pause();
      process.stdout.write('\n');
      rejectPromise(error);
    };
    const onData = (chunk) => {
      for (const char of chunk.toString('utf8')) {
        if (char === '\r' || char === '\n' || char === '\u0004') {
          finish(value);
          return;
        }
        if (char === '\u0003') {
          finish('');
          return;
        }
        if (char === '\u007f' || char === '\b') {
          value = value.slice(0, -1);
          continue;
        }
        // Ignora sequencias de controle comuns (setas, Home/End etc.).
        if (char === '\u001b') continue;
        value += char;
      }
    };

    try {
      process.stdout.write(prompt);
      stdin.setEncoding('utf8');
      stdin.setRawMode(true);
      stdin.resume();
      stdin.on('data', onData);
    } catch (error) {
      fail(error);
    }
  });
}

const password = (process.env.PRUMO_HOSTINGER_FTP_PASSWORD ?? '').trim()
  || await askHiddenPassword(`Senha FTP para ${user}@${host}: `);
if (!password) {
  writeLog('ERRO', 'Senha vazia ou leitura cancelada. Publicacao nao iniciada.');
  process.exit(2);
}

const client = new Client(30_000);
client.ftp.verbose = false;
let exitCode = 0;
try {
  writeLog('INFO', `Conectando por ${protocol.toUpperCase()} em ${host}:${port}.`);
  const secure = protocol === 'ftps' ? true : protocol === 'ftps-implicit' ? 'implicit' : false;
  if (protocol === 'ftp') writeLog('ATENCAO', 'FTP simples nao criptografa credenciais. Prefira FTPS.');
  await client.access({host, port, user, password, secure, secureOptions:{rejectUnauthorized:true}});
  writeLog('INFO', `Conexao aceita. Publicando em ${remoteDir}.`);
  await client.ensureDir(remoteDir);
  // Nao apaga o diretorio remoto: apenas sobrescreve os arquivos do pacote atual.
  // Isso evita perda acidental caso a hospedagem contenha arquivos adicionais.
  await client.uploadFromDir(distDir);

  const remoteFiles = await client.list();
  for (const filename of ['PRUMO.apk','latest.json']) {
    const remote = remoteFiles.find(file => file.name === filename);
    if (!remote) throw new Error(`Upload terminou, mas ${filename} nao foi encontrado no destino remoto.`);
    const localSize = statSync(resolve(distDir, filename)).size;
    if (remote.size !== localSize) throw new Error(`${filename} foi enviado com tamanho divergente (local ${localSize}, remoto ${remote.size}).`);
  }
  writeLog('OK', 'Publicacao concluida e arquivos remotos conferidos.');
  writeLog('OK', 'APK: https://updates.megaonline.app.br/android/prumo-app/PRUMO.apk');
  writeLog('OK', 'Manifesto: https://updates.megaonline.app.br/android/prumo-app/latest.json');
} catch (error) {
  exitCode = 1;
  writeLog('ERRO', `Falha na publicacao: ${error?.message || error}`);
  writeLog('INFO', `Detalhes registrados em ${logFile}`);
} finally {
  client.close();
}
process.exitCode = exitCode;
