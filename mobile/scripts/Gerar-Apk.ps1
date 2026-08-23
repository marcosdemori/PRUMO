param(
    [ValidateSet('prepare', 'check', 'start', 'debug', 'release', 'publish', 'studio', 'eas-apk', 'aab', 'clean')]
    [string]$BuildType = 'check',
    [string]$ApiUrl = ''
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$mobileRoot = Split-Path -Parent $PSScriptRoot
$projectRoot = Split-Path -Parent $mobileRoot
$androidDir = Join-Path $mobileRoot 'android'
$distDir = Join-Path $mobileRoot 'dist'
$logDir = Join-Path $mobileRoot 'logs'
$timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$logFile = Join-Path $logDir ("prumo-mobile-{0}-{1}.log" -f $BuildType, $timestamp)
$dependencyMarker = Join-Path $mobileRoot 'node_modules\.prumo-dependencies.sha256'
$signingEnvFile = Join-Path $env:USERPROFILE '.prumo\android\signing.env'
$gradleUserHome = Join-Path $env:USERPROFILE '.prumo\gradle'
$gradleToolchainMarker = Join-Path $gradleUserHome '.prumo-toolchain.txt'
$expectedGradleToolchain = 'react-native=0.86.2;gradle=9.3.1;foojay=1.0.0;schema=1'
$transcriptStarted = $false

function Write-Section {
    param([string]$Message)
    Write-Host ''
    Write-Host ('=' * 72)
    Write-Host $Message
    Write-Host ('=' * 72)
}

function Write-Step {
    param([string]$Message)
    Write-Host ''
    Write-Host (">>> {0}" -f $Message) -ForegroundColor Cyan
}

function Require-Command {
    param([string]$Name, [string]$HelpMessage)
    $command = Get-Command $Name -ErrorAction SilentlyContinue
    if (-not $command) {
        throw ("{0} nao foi encontrado. {1}" -f $Name, $HelpMessage)
    }
    return $command.Source
}

function Invoke-Native {
    param(
        [string]$Description,
        [string]$Command,
        [string[]]$Arguments = @(),
        [string]$WorkingDirectory = ''
    )

    Write-Step $Description
    $previous = $null
    if ($WorkingDirectory) {
        $previous = (Get-Location).Path
        Set-Location -LiteralPath $WorkingDirectory
    }
    try {
        & $Command @Arguments
        $code = $LASTEXITCODE
        if ($null -eq $code) { $code = 0 }
        if ($code -ne 0) {
            throw ("{0} falhou com codigo {1}." -f $Description, $code)
        }
    } finally {
        if ($null -ne $previous) {
            Set-Location -LiteralPath $previous
        }
    }
}

function Get-FileFingerprint {
    $sha = [System.Security.Cryptography.SHA256]::Create()
    try {
        $buffer = New-Object System.Collections.Generic.List[byte]
        foreach ($path in @((Join-Path $mobileRoot 'package.json'), (Join-Path $mobileRoot 'package-lock.json'))) {
            if (-not (Test-Path -LiteralPath $path)) { continue }
            $bytes = [IO.File]::ReadAllBytes($path)
            $buffer.AddRange($bytes)
        }
        $hash = $sha.ComputeHash($buffer.ToArray())
        return ([BitConverter]::ToString($hash)).Replace('-', '').ToLowerInvariant()
    } finally {
        $sha.Dispose()
    }
}

function Test-DependencyInstallCurrent {
    if (-not (Test-Path -LiteralPath (Join-Path $mobileRoot 'node_modules\expo\package.json'))) { return $false }
    if (-not (Test-Path -LiteralPath $dependencyMarker)) { return $false }
    $expected = Get-FileFingerprint
    $actual = (Get-Content -LiteralPath $dependencyMarker -Raw).Trim()
    return $expected -and ($expected -eq $actual)
}

function Save-DependencyInstallFingerprint {
    $folder = Split-Path -Parent $dependencyMarker
    New-Item -ItemType Directory -Path $folder -Force | Out-Null
    Set-Content -LiteralPath $dependencyMarker -Value (Get-FileFingerprint) -Encoding ASCII
}

function Ensure-MobileDependencies {
    param([string]$NpmCommand)

    $current = Test-DependencyInstallCurrent
    if ($current) {
        Push-Location $mobileRoot
        try {
            & $NpmCommand ls --depth=0 --silent *> $null
            if ($LASTEXITCODE -eq 0) {
                Write-Step '[2/5] Dependencias Mobile ja instaladas e sincronizadas'
                return
            }
        } finally {
            Pop-Location
        }
        Write-Warning 'node_modules existe, mas a arvore de dependencias esta incompleta. Sera reparada.'
    }

    Write-Step '[2/5] Instalando dependencias Mobile pelo package-lock.json'
    Push-Location $mobileRoot
    try {
        & $NpmCommand ci --no-audit --no-fund
        $code = $LASTEXITCODE
        if ($code -ne 0) {
            Write-Warning 'npm ci falhou. Tentando sincronizar somente o package-lock.json e repetir a instalacao limpa.'
            & $NpmCommand install --package-lock-only --ignore-scripts --no-audit --no-fund
            if ($LASTEXITCODE -ne 0) {
                throw 'Nao foi possivel sincronizar o package-lock.json.'
            }
            & $NpmCommand ci --no-audit --no-fund
            if ($LASTEXITCODE -ne 0) {
                throw 'npm ci continuou falhando depois da sincronizacao do lockfile.'
            }
        }

        & $NpmCommand ls --depth=0 --silent *> $null
        if ($LASTEXITCODE -ne 0) {
            throw 'A instalacao terminou, mas npm ls detectou dependencias incompletas.'
        }
    } finally {
        Pop-Location
    }
    Save-DependencyInstallFingerprint
}

function Get-JavaVersionInfo {
    param([string]$JavaCommand)
    $startInfo = New-Object System.Diagnostics.ProcessStartInfo
    $startInfo.FileName = $JavaCommand
    $startInfo.Arguments = '-version'
    $startInfo.UseShellExecute = $false
    $startInfo.RedirectStandardOutput = $true
    $startInfo.RedirectStandardError = $true
    $startInfo.CreateNoWindow = $true
    $process = New-Object System.Diagnostics.Process
    $process.StartInfo = $startInfo
    try {
        if (-not $process.Start()) { throw 'o processo nao foi iniciado' }
        $out = $process.StandardOutput.ReadToEnd()
        $err = $process.StandardError.ReadToEnd()
        $process.WaitForExit()
    } finally {
        $process.Dispose()
    }
    $text = (@($err, $out) -join [Environment]::NewLine).Trim()
    $line = ($text -split '\r?\n' | Where-Object { $_ } | Select-Object -First 1)
    if ($line -match '"1\.(\d+)') { $major = [int]$Matches[1] }
    elseif ($line -match '"(\d+)') { $major = [int]$Matches[1] }
    else { throw ("Nao foi possivel identificar a versao do Java: {0}" -f $line) }
    return [pscustomobject]@{ Major = $major; Line = $line }
}

function Resolve-JavaHome {
    $candidates = New-Object System.Collections.Generic.List[string]
    if ($env:JAVA_HOME) { $candidates.Add($env:JAVA_HOME) }
    $javac = Get-Command 'javac.exe' -ErrorAction SilentlyContinue
    if ($javac) { $candidates.Add((Split-Path -Parent (Split-Path -Parent $javac.Source))) }
    foreach ($base in @($env:ProgramFiles, ${env:ProgramFiles(x86)}, $env:LOCALAPPDATA)) {
        if ($base) {
            $candidates.Add((Join-Path $base 'Android\Android Studio\jbr'))
            $candidates.Add((Join-Path $base 'Programs\Android Studio\jbr'))
        }
    }

    $checked = @()
    foreach ($candidate in ($candidates | Select-Object -Unique)) {
        if (-not $candidate) { continue }
        $java = Join-Path $candidate 'bin\java.exe'
        $javacExe = Join-Path $candidate 'bin\javac.exe'
        if (-not (Test-Path -LiteralPath $java) -or -not (Test-Path -LiteralPath $javacExe)) { continue }
        try {
            $info = Get-JavaVersionInfo $java
            $checked += ("{0} (Java {1})" -f $candidate, $info.Major)
            if ($info.Major -ge 17) {
                return [pscustomobject]@{ Home = (Resolve-Path -LiteralPath $candidate).Path; Info = $info }
            }
        } catch {
            $checked += ("{0} (invalido)" -f $candidate)
        }
    }
    $details = if ($checked.Count) { $checked -join '; ' } else { 'nenhum JDK candidato localizado' }
    throw ("JDK 17 ou superior nao encontrado. Verificados: {0}" -f $details)
}

function Initialize-PrumoGradleHome {
    New-Item -ItemType Directory -Force -Path $gradleUserHome | Out-Null
    $current = ''
    if (Test-Path -LiteralPath $gradleToolchainMarker) {
        $current = (Get-Content -LiteralPath $gradleToolchainMarker -Raw -ErrorAction SilentlyContinue).Trim()
    }

    if ($current -ne $expectedGradleToolchain) {
        foreach ($name in @('caches','daemon','native','notifications','workers')) {
            $path = Join-Path $gradleUserHome $name
            if (Test-Path -LiteralPath $path) {
                Remove-Item -LiteralPath $path -Recurse -Force -ErrorAction SilentlyContinue
            }
        }
        Set-Content -LiteralPath $gradleToolchainMarker -Value ($expectedGradleToolchain + "`r`n") -Encoding ASCII
        Write-Host '[INFO] Cache Gradle isolado preparado para o toolchain atual do PRUMO.' -ForegroundColor Yellow
    }

    $env:GRADLE_USER_HOME = $gradleUserHome
}

function Resolve-AndroidSdk {
    $candidates = @()
    if ($env:ANDROID_HOME) { $candidates += $env:ANDROID_HOME }
    if ($env:ANDROID_SDK_ROOT) { $candidates += $env:ANDROID_SDK_ROOT }
    if ($env:LOCALAPPDATA) { $candidates += (Join-Path $env:LOCALAPPDATA 'Android\Sdk') }
    foreach ($candidate in ($candidates | Select-Object -Unique)) {
        if ((Test-Path -LiteralPath $candidate) -and (Test-Path -LiteralPath (Join-Path $candidate 'platform-tools'))) {
            return (Resolve-Path -LiteralPath $candidate).Path
        }
    }
    throw 'Android SDK nao encontrado. Instale o Android Studio ou configure ANDROID_HOME.'
}

function Write-AndroidLocalProperties {
    param([string]$AndroidSdk)
    if (-not (Test-Path -LiteralPath $androidDir)) { return }
    $escaped = $AndroidSdk.Replace('\', '\\').Replace(':', '\:')
    $path = Join-Path $androidDir 'local.properties'
    Set-Content -LiteralPath $path -Value ("# Gerado automaticamente por PRUMO.bat`r`nsdk.dir={0}`r`n" -f $escaped) -Encoding ASCII
}

function Prepare-AndroidProject {
    param([string]$NodeCommand, [string]$NpxCommand, [switch]$ReleaseSigning)
    Invoke-Native '[1/3] Gerando/atualizando o projeto Android nativo' $NpxCommand @('expo', 'prebuild', '--platform', 'android', '--no-install') $mobileRoot
    $prepareArgs = @((Join-Path $projectRoot 'scripts\prepare_android_local_build.mjs'))
    if ($ReleaseSigning) { $prepareArgs += '--release-signing' }
    Invoke-Native '[2/3] Aplicando compatibilidade do Gradle para build local' $NodeCommand $prepareArgs $mobileRoot
}

function Read-SigningEnv {
    if (-not (Test-Path -LiteralPath $signingEnvFile)) {
        throw ("Assinatura Android nao configurada. Use PRUMO.bat mobile signing. Arquivo esperado: {0}" -f $signingEnvFile)
    }
    $values = @{}
    foreach ($raw in [IO.File]::ReadAllLines($signingEnvFile, [Text.Encoding]::UTF8)) {
        $line = $raw.Trim()
        if (-not $line -or $line.StartsWith('#')) { continue }
        if ($line -notmatch '^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$') { continue }
        $name = $Matches[1]
        $value = $Matches[2].Trim()
        if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
            $value = $value.Substring(1, $value.Length - 2).Replace('\"', '"')
        }
        $values[$name] = $value
    }
    foreach ($name in @('PRUMO_MOBILE_KEYSTORE_FILE','PRUMO_MOBILE_KEYSTORE_PASSWORD','PRUMO_MOBILE_KEY_ALIAS','PRUMO_MOBILE_KEY_PASSWORD')) {
        if (-not $values.ContainsKey($name) -or [string]::IsNullOrWhiteSpace([string]$values[$name])) {
            throw ("Configuracao de assinatura incompleta: {0}. Use PRUMO.bat mobile signing." -f $name)
        }
        [Environment]::SetEnvironmentVariable($name, [string]$values[$name], 'Process')
    }
    if (-not (Test-Path -LiteralPath $env:PRUMO_MOBILE_KEYSTORE_FILE -PathType Leaf)) {
        throw ("Keystore configurado nao foi encontrado: {0}" -f $env:PRUMO_MOBILE_KEYSTORE_FILE)
    }
}

function Copy-ReleaseArtifact {
    param([string]$Version)
    $source = Join-Path $androidDir 'app\build\outputs\apk\release\app-release.apk'
    if (-not (Test-Path -LiteralPath $source)) { throw ("APK release nao encontrado em: {0}" -f $source) }
    New-Item -ItemType Directory -Force -Path $distDir | Out-Null
    $targetName = "PRUMO-{0}-release.apk" -f $Version
    $target = Join-Path $distDir $targetName
    Copy-Item -LiteralPath $source -Destination $target -Force
    $hash = (Get-FileHash -LiteralPath $target -Algorithm SHA256).Hash.ToLowerInvariant()
    Set-Content -LiteralPath (Join-Path $distDir 'SHA256SUMS-RELEASE.txt') -Value ("{0}  {1}`r`n" -f $hash, $targetName) -Encoding ASCII
    return $target
}

function Clear-MobileResidues {
    Write-Step '[1/1] Limpando caches e artefatos gerados do Mobile'
    $paths = @(
        (Join-Path $mobileRoot '.expo'),
        $distDir,
        (Join-Path $androidDir '.gradle'),
        (Join-Path $androidDir 'build'),
        (Join-Path $androidDir 'app\build')
    )
    foreach ($path in $paths) {
        if (Test-Path -LiteralPath $path) {
            Remove-Item -LiteralPath $path -Recurse -Force
            Write-Host ("Removido: {0}" -f $path)
        }
    }
    if (Test-Path -LiteralPath $logDir) {
        Get-ChildItem -LiteralPath $logDir -Filter '*.log' -File -ErrorAction SilentlyContinue |
            Where-Object { $_.FullName -ne $logFile } |
            Remove-Item -Force -ErrorAction SilentlyContinue
    }
    Write-Host 'Preservados: codigo-fonte, package-lock.json, node_modules, .env e configuracoes do projeto.' -ForegroundColor Green
}

function Copy-DebugArtifact {
    param([string]$Version)
    $source = Join-Path $androidDir 'app\build\outputs\apk\debug\app-debug.apk'
    if (-not (Test-Path -LiteralPath $source)) { throw ("APK debug nao encontrado em: {0}" -f $source) }
    New-Item -ItemType Directory -Force -Path $distDir | Out-Null
    $targetName = "PRUMO-{0}-debug.apk" -f $Version
    $target = Join-Path $distDir $targetName
    Copy-Item -LiteralPath $source -Destination $target -Force
    $hash = (Get-FileHash -LiteralPath $target -Algorithm SHA256).Hash.ToLowerInvariant()
    Set-Content -LiteralPath (Join-Path $distDir 'SHA256SUMS-DEBUG.txt') -Value ("{0}  {1}`r`n" -f $hash, $targetName) -Encoding ASCII
    return $target
}

function Find-AndroidStudio {
    $candidates = @()
    foreach ($base in @($env:ProgramFiles, ${env:ProgramFiles(x86)}, $env:LOCALAPPDATA)) {
        if ($base) {
            $candidates += (Join-Path $base 'Android\Android Studio\bin\studio64.exe')
            $candidates += (Join-Path $base 'Programs\Android Studio\bin\studio64.exe')
        }
    }
    foreach ($candidate in ($candidates | Select-Object -Unique)) {
        if (Test-Path -LiteralPath $candidate) { return $candidate }
    }
    return ''
}

try {
    New-Item -ItemType Directory -Force -Path $logDir | Out-Null
    try {
        Start-Transcript -Path $logFile -Force | Out-Null
        $transcriptStarted = $true
    } catch {
        Write-Warning ("Nao foi possivel iniciar o log detalhado: {0}" -f $_.Exception.Message)
    }

    Write-Section ("PRUMO Mobile - {0}" -f $BuildType.ToUpperInvariant())
    Write-Host ("Projeto : {0}" -f $projectRoot)
    Write-Host ("Mobile  : {0}" -f $mobileRoot)
    Write-Host ("Log     : {0}" -f $logFile)

    foreach ($required in @('package.json', 'package-lock.json', 'app.json')) {
        $path = Join-Path $mobileRoot $required
        if (-not (Test-Path -LiteralPath $path)) { throw ("Arquivo obrigatorio nao encontrado: {0}" -f $path) }
    }
    $versionFile = Join-Path $projectRoot 'VERSION'
    if (-not (Test-Path -LiteralPath $versionFile)) { throw 'VERSION nao encontrado na raiz do projeto.' }
    $version = (Get-Content -LiteralPath $versionFile -Raw).Trim()

    if ($BuildType -eq 'clean') {
        Clear-MobileResidues
        Write-Section 'Limpeza do PRUMO Mobile concluida'
        return
    }

    Write-Step '[1/5] Verificando Node.js e npm'
    $nodeCommand = Require-Command 'node.exe' 'Instale Node.js 22 ou superior.'
    $npmCommand = Require-Command 'npm.cmd' 'Reinstale o Node.js com npm.'
    $npxCommand = Require-Command 'npx.cmd' 'Reinstale o Node.js com npm/npx.'
    $nodeVersion = [version]((& $nodeCommand -p 'process.versions.node').Trim())
    if ($nodeVersion.Major -lt 22) { throw ("Node.js {0} encontrado. O PRUMO exige Node.js 22 ou superior." -f $nodeVersion) }
    Write-Host ("Node.js : {0}" -f $nodeVersion)
    Write-Host ("npm     : {0}" -f ((& $npmCommand --version).Trim()))

    Ensure-MobileDependencies $npmCommand

    Write-Step '[3/5] Executando typecheck do aplicativo nativo'
    Invoke-Native 'TypeScript do PRUMO Mobile' $npmCommand @('run', 'typecheck') $mobileRoot

    if ($ApiUrl) {
        if ($ApiUrl -notmatch '^https?://') { throw ("ApiUrl invalida: {0}" -f $ApiUrl) }
        $env:EXPO_PUBLIC_API_URL = $ApiUrl.TrimEnd('/')
        Write-Host ("API Mobile: {0}" -f $env:EXPO_PUBLIC_API_URL)
    }

    if ($BuildType -in @('debug', 'release', 'publish', 'studio', 'check')) {
        Write-Step '[4/5] Verificando JDK e Android SDK'
        $javaRuntime = Resolve-JavaHome
        $androidSdk = Resolve-AndroidSdk
        $env:JAVA_HOME = $javaRuntime.Home
        $env:Path = (Join-Path $env:JAVA_HOME 'bin') + ';' + $env:Path
        $env:ANDROID_HOME = $androidSdk
        $env:ANDROID_SDK_ROOT = $androidSdk
        Initialize-PrumoGradleHome
        Write-Host ("Java        : {0}" -f $javaRuntime.Info.Line)
        Write-Host ("JAVA_HOME    : {0}" -f $env:JAVA_HOME)
        Write-Host ("Android SDK  : {0}" -f $androidSdk)
        Write-Host ("Gradle Home  : {0}" -f $env:GRADLE_USER_HOME)
        if (Test-Path -LiteralPath $androidDir) { Write-AndroidLocalProperties $androidSdk }
    } else {
        Write-Step '[4/5] Build remoto/Expo: JDK local nao e obrigatorio'
    }

    if ($BuildType -eq 'prepare') {
        Write-Step '[4/4] Aplicativo Mobile preparado'
        Write-Section 'PRUMO Mobile preparado'
        Write-Host 'Dependencias e TypeScript validados. Nenhuma compilacao foi executada.' -ForegroundColor Green
        return
    }

    if ($BuildType -eq 'check') {
        Write-Step '[5/5] Ambiente Mobile/Android validado'
        Write-Section 'PRUMO Mobile pronto para Android'
        Write-Host 'Node, npm, dependencias, TypeScript, JDK e Android SDK aprovados.' -ForegroundColor Green
        return
    }

    if ($BuildType -eq 'start') {
        Write-Step '[5/5] Iniciando Expo'
        Invoke-Native 'Expo Development Server' $npmCommand @('run', 'start') $mobileRoot
        return
    }

    if ($BuildType -eq 'debug') {
        Prepare-AndroidProject $nodeCommand $npxCommand
        $javaRuntime = Resolve-JavaHome
        $androidSdk = Resolve-AndroidSdk
        $env:JAVA_HOME = $javaRuntime.Home
        $env:ANDROID_HOME = $androidSdk
        $env:ANDROID_SDK_ROOT = $androidSdk
        Write-AndroidLocalProperties $androidSdk
        Write-Step '[3/3] Compilando APK debug local'
        $gradle = Join-Path $androidDir 'gradlew.bat'
        if (-not (Test-Path -LiteralPath $gradle)) { throw 'gradlew.bat nao foi gerado pelo Expo prebuild.' }
        Invoke-Native 'Gradle assembleDebug' $gradle @('assembleDebug', '--no-daemon', '--no-configuration-cache') $androidDir
        $artifact = Copy-DebugArtifact $version
        Write-Section 'APK debug concluido'
        Write-Host ("Arquivo : {0}" -f $artifact) -ForegroundColor Green
        Write-Host ("Pasta   : {0}" -f $distDir)
        return
    }

    if ($BuildType -in @('release', 'publish')) {
        $apiAligned = $true
        if ($BuildType -eq 'publish') {
            Write-Step 'Preflight: conferindo API Mobile em producao'
            $diag = Join-Path $projectRoot 'scripts\check_production_mobile.ps1'
            if (Test-Path -LiteralPath $diag) {
                & powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File $diag -BaseUrl 'https://noprumo.megaonline.app.br' -ExpectedVersion $version
                $apiAligned = ($LASTEXITCODE -eq 0)
                if (-not $apiAligned) {
                    Write-Host ''
                    Write-Host '[ATENCAO] A Web/API esta desatualizada, mas o build vai continuar.' -ForegroundColor Yellow
                    Write-Host '[ATENCAO] O APK sera enviado para a Hostinger SEM atualizar latest.json.' -ForegroundColor Yellow
                    Write-Host '[ATENCAO] Nenhum usuario recebera a atualizacao ate a API ser alinhada.' -ForegroundColor Yellow
                }
            }
        }

        Write-Step '[5/8] Garantindo assinatura Android persistente'
        $signingScript = Join-Path $projectRoot 'scripts\configure-android-signing.ps1'
        if (-not (Test-Path -LiteralPath $signingScript)) { throw 'Validador de assinatura Android nao encontrado.' }
        & powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File $signingScript -Action ensure
        if ($LASTEXITCODE -ne 0) { throw 'A assinatura Android nao foi configurada/validada.' }
        Read-SigningEnv

        Write-Step '[6/8] Preparando projeto Android para release local'
        Prepare-AndroidProject $nodeCommand $npxCommand -ReleaseSigning
        $javaRuntime = Resolve-JavaHome
        $androidSdk = Resolve-AndroidSdk
        $env:JAVA_HOME = $javaRuntime.Home
        $env:ANDROID_HOME = $androidSdk
        $env:ANDROID_SDK_ROOT = $androidSdk
        Write-AndroidLocalProperties $androidSdk

        Write-Step '[7/8] Compilando APK release assinado'
        $gradle = Join-Path $androidDir 'gradlew.bat'
        if (-not (Test-Path -LiteralPath $gradle)) { throw 'gradlew.bat nao foi gerado pelo Expo prebuild.' }
        Invoke-Native 'Gradle assembleRelease' $gradle @('assembleRelease', '--no-daemon', '--no-configuration-cache') $androidDir
        $artifact = Copy-ReleaseArtifact $version
        Write-Host ("[OK] APK release: {0}" -f $artifact) -ForegroundColor Green

        if ($BuildType -eq 'publish') {
            Write-Step '[8/8] Preparando canal de atualizacao na Hostinger'
            Invoke-Native 'Preparar pacote de atualizacao' $nodeCommand @((Join-Path $projectRoot 'scripts\prepare_mobile_distribution.mjs'), $artifact) $projectRoot
            $publisher = Join-Path $projectRoot 'scripts\publish-mobile-hostinger.ps1'
            if (-not (Test-Path -LiteralPath $publisher)) { throw 'Publicador Hostinger nao encontrado.' }

            $publishAction = if ($apiAligned) { 'publish' } else { 'stage' }
            & powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File $publisher -Action $publishAction
            if ($LASTEXITCODE -ne 0) { throw ("Publicacao Hostinger falhou com codigo {0}." -f $LASTEXITCODE) }

            if ($apiAligned) {
                Write-Section 'APK oficial publicado automaticamente'
                Write-Host 'Build release, pacote e latest.json foram publicados e validados.' -ForegroundColor Green
            } else {
                Write-Section 'APK oficial preparado na Hostinger - ativacao pendente'
                Write-Host 'O APK foi gerado e enviado, mas latest.json NAO foi alterado.' -ForegroundColor Yellow
                Write-Host 'Atualize primeiro o Laravel em producao e depois execute:' -ForegroundColor Yellow
                Write-Host '  PRUMO.bat mobile hostinger-activate' -ForegroundColor Cyan
                Write-Host 'Isso valida a API novamente e ativa a atualizacao sem recompilar o APK.' -ForegroundColor DarkGray
            }
            return
        }

        Write-Section 'APK release local concluido'
        Write-Host ("Arquivo : {0}" -f $artifact) -ForegroundColor Green
        Write-Host 'Este APK usa a assinatura persistente configurada no PRUMO.'
        return
    }

    if ($BuildType -eq 'studio') {
        Prepare-AndroidProject $nodeCommand $npxCommand
        $javaRuntime = Resolve-JavaHome
        $androidSdk = Resolve-AndroidSdk
        $env:JAVA_HOME = $javaRuntime.Home
        $env:ANDROID_HOME = $androidSdk
        $env:ANDROID_SDK_ROOT = $androidSdk
        Write-AndroidLocalProperties $androidSdk
        $studio = Find-AndroidStudio
        if ($studio) {
            Write-Step '[3/3] Abrindo Android Studio'
            Start-Process -FilePath $studio -ArgumentList ('"{0}"' -f $androidDir)
            Write-Host '[OK] Android Studio iniciado.' -ForegroundColor Green
        } else {
            Write-Warning 'Android Studio nao foi localizado automaticamente. A pasta Android sera aberta no Explorer.'
            Start-Process explorer.exe -ArgumentList ('"{0}"' -f $androidDir)
        }
        return
    }

    if ($BuildType -eq 'eas-apk') {
        Write-Step '[5/5] Enviando APK de homologacao para o EAS'
        Invoke-Native 'EAS APK preview' $npmCommand @('run', 'build:android:preview') $mobileRoot
        Write-Section 'Build APK enviado ao EAS'
        Write-Host 'Baixe o APK pelo link exibido pelo EAS e depois prepare/publice pela Central.' -ForegroundColor Green
        return
    }

    if ($BuildType -eq 'aab') {
        Write-Step '[5/5] Enviando AAB de producao para o EAS'
        Invoke-Native 'EAS AAB production' $npmCommand @('run', 'build:android:production') $mobileRoot
        Write-Section 'Build AAB enviado ao EAS'
        Write-Host 'Confirme as credenciais de assinatura e acompanhe o build pelo EAS.' -ForegroundColor Green
        return
    }

    throw ("BuildType nao tratado: {0}" -f $BuildType)
} catch {
    Write-Host ''
    Write-Host ('[ERRO] {0}' -f $_.Exception.Message) -ForegroundColor Red
    Write-Host ("[INFO] Log desta execucao: {0}" -f $logFile)
    exit 1
} finally {
    if ($transcriptStarted) {
        try { Stop-Transcript | Out-Null } catch { }
    }
}
