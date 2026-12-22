## Build Android físico no Windows

A Central sincroniza este diretório para `<drive>:\MobileApp\PRUMO\build` antes de builds Android locais. Dependências, Android gerado e caches ficam fora da árvore Git em `MobileApp\PRUMO`, sem junction/SUBST. Artefatos finais e logs continuam voltando para `mobile\dist` e `mobile\logs` no projeto original.

# PRUMO Mobile para Android e iOS

A pasta `mobile` contem o unico aplicativo oficial do PRUMO em React Native + Expo. Nao existe BAT proprio dentro desta pasta: toda a administracao Windows fica concentrada em `PRUMO.bat`, na raiz.

```text
mobile/
├── app/                     Telas Expo Router
├── src/                     API, autenticacao, tema, notificacoes e atualizacao
├── scripts/Gerar-Apk.ps1    Automacao Android usada pela Central Windows
├── dist/                    APKs locais e checksums gerados
├── logs/                    Logs do gerador Android
├── app.json                 Identidade e versao nativa
├── eas.json                 Perfis de build EAS
└── package-lock.json        Lockfile canonico do Mobile
```

## Experiencia do cliente

Ao abrir o aplicativo sem sessao, o cliente entra em **Encontre sua barbearia**. A busca aceita nome, cidade ou UF e nao exibe o slug tecnico da empresa. Depois da escolha, o perfil da barbearia oferece login, cadastro e Google; as ultimas cinco barbearias ficam no SecureStore para acesso rapido.

A rota `barbearia/[slug]` tambem permite deep links como `prumo://barbearia/barbearia-modelo`, preparando QR codes e links diretos por estabelecimento. O acesso de profissionais continua separado.

## Velocidade e estabilidade

O catalogo autenticado (`/bootstrap`) e reutilizado em memoria por ate 60 segundos entre Inicio e Agendamento; o gesto de atualizar ignora o cache. Pesquisas de barbearias, horarios e datas da agenda profissional cancelam a requisicao anterior quando a selecao muda, evitando respostas antigas sobrescrevendo a tela. O modo **Qualquer disponivel** calcula os horarios dos profissionais em lote no backend.

## Central Windows

Na raiz do projeto:

```bat
PRUMO.bat
```

Ou diretamente:

```bat
PRUMO.bat mobile prepare
PRUMO.bat mobile check
PRUMO.bat mobile start
PRUMO.bat mobile debug
PRUMO.bat mobile release
PRUMO.bat mobile publish
PRUMO.bat mobile studio
PRUMO.bat mobile eas
PRUMO.bat mobile aab
PRUMO.bat mobile signing
PRUMO.bat mobile signing-check
PRUMO.bat mobile signing-new
PRUMO.bat mobile clean
PRUMO.bat mobile hostinger-config
PRUMO.bat mobile hostinger-test
PRUMO.bat mobile hostinger-publish
PRUMO.bat mobile hostinger-list
PRUMO.bat mobile logs
PRUMO.bat mobile api
```

## Gerador Android

`mobile/scripts/Gerar-Apk.ps1` centraliza a rotina que antes ficava espalhada pelo BAT:

- valida Node.js/npm;
- prepara o workspace com feedback `[FAST]`, sem varredura recursiva ilimitada logo após o preflight;
- mantém a quota de 8 GB com medição profunda limitada a 3 segundos e proteção adicional por espaço livre;
- sincroniza fontes com Robocopy multithread (`/MT:8`);
- confere `package.json` x `package-lock.json`;
- reaproveita `node_modules` pelo grafo real de dependencias, sem reinstalar por simples bump de versao;
- reaproveita por 24 horas o `npm ls` completo quando fingerprint e módulos obrigatórios continuam válidos;
- executa `npm ci` apenas quando as dependencias realmente mudam e repara lockfile fora de sincronia;
- roda o typecheck;
- localiza JDK 17+ e Android SDK;
- reaproveita o projeto Android e executa Expo prebuild apenas quando a configuracao nativa muda;
- aplica Gradle daemon, paralelismo, build cache e release somente ARM;
- compila APK debug local;
- compila APK release local com assinatura persistente;
- pode preparar e publicar o APK oficial automaticamente na Hostinger;
- abre o Android Studio;
- dispara APK/AAB pelo EAS;
- grava logs em `mobile\logs`;
- copia APK debug/release para `mobile\dist` com SHA-256.

O modo `clean` remove apenas caches e artefatos gerados. Codigo-fonte, `.env`, `package-lock.json` e `node_modules` sao preservados.

## Assinatura e Hostinger

A assinatura Android e resolvida automaticamente no primeiro build oficial e fica fora do projeto em `%USERPROFILE%\.prumo\android`. Se precisar configurar antes, `PRUMO.bat mobile signing` abre o mesmo assistente seguro. Use a mesma keystore das versoes ja instaladas; se o APK anterior veio do EAS, exporte e configure essa mesma chave.

Depois de configurar a assinatura e o canal Hostinger, `PRUMO.bat mobile publish` faz o fluxo completo automaticamente: release assinado → `PRUMO.apk`/`latest.json` → upload → validacao publica.

A publicacao usa `scripts/publish-mobile-hostinger.ps1`, chamado pela mesma Central. O canal suporta FTP, FTPS e SFTP, pode ser configurado/testado antes da publicacao e nunca grava a senha no projeto.

O pacote publico permanece em:

```text
https://updates.prumo.example.com/android/prumo-app/PRUMO.apk
https://updates.prumo.example.com/android/prumo-app/latest.json
```

O fluxo com APK baixado do EAS continua disponivel como contingencia. No fluxo automatico, o APK release local e preparado em `dist\mobile` e o manifesto `latest.json` e publicado por ultimo para evitar anunciar uma versao antes do APK terminar de subir.

Desde a 2.7.37, a atualização do Android é concluída pelo próprio PRUMO: o Mobile consulta o mesmo `latest.json`, abre `prumo-update://install`, baixa o APK internamente, valida SHA-256/pacote/versionCode e chama apenas a confirmação oficial do instalador do Android. O navegador não participa desse fluxo. A primeira atualização interna em Android 8+ pode solicitar a autorização de instalação para o próprio PRUMO.
