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
$dependencyMarker = Join-Path $mobileRoot 'node_modules\.prumo-dependencies-v2.sha256'
$nativeMarker = Join-Path $mobileRoot '.prumo-native.sha256'
$signingEnvFile = Join-Path $env:USERPROFILE '.prumo\android\signing.env'
$gradleUserHome = Join-Path $env:USERPROFILE '.prumo\gradle'
$gradleToolchainMarker = Join-Path $gradleUserHome '.prumo-toolchain.txt'
$expectedGradleToolchain = 'react-native=0.86.2;gradle=9.3.1;foojay=1.0.0;jdk=17-preferred;schema=5'
$shortBuildStateDir = Join-Path $env:USERPROFILE '.prumo\android'
$shortBuildDriveMarker = Join-Path $shortBuildStateDir 'build-drive.txt'
$shortBuildSchemaMarker = Join-Path $shortBuildStateDir 'build-path-schema.txt'
$script:androidBuildMobileRoot = $mobileRoot
$script:androidBuildDir = $androidDir
$script:androidBuildDrive = ''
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

function Get-StringSha256 {
    param([string]$Text)
    $sha = [System.Security.Cryptography.SHA256]::Create()
    try {
        $bytes = [Text.Encoding]::UTF8.GetBytes($Text)
        $hash = $sha.ComputeHash($bytes)
        return ([BitConverter]::ToString($hash)).Replace('-', '').ToLowerInvariant()
    } finally {
        $sha.Dispose()
    }
}

function Find-PSObjectProperty {
    param(
        [object]$InputObject,
        [string]$PropertyName
    )

    if ($null -eq $InputObject -or [string]::IsNullOrWhiteSpace($PropertyName)) { return $null }
    foreach ($property in @($InputObject.PSObject.Properties)) {
        if ($property.Name -eq $PropertyName) { return $property }
    }
    return $null
}

function Get-DependencyFingerprint {
    # O package-lock v3 possui a chave vazia packages[""]. O ConvertFrom-Json do
    # Windows PowerShell 5.1 nao consegue materializar uma propriedade com nome vazio
    # e lanca ArgumentException: argumento "name" nao e valido. Por isso o lockfile
    # e tratado como texto bruto nesta rotina; somente a versao do app raiz e
    # neutralizada, de forma que bump 2.7.x nao force npm ci sem mudanca de dependencias.
    $packagePath = Join-Path $mobileRoot 'package.json'
    $lockPath = Join-Path $mobileRoot 'package-lock.json'
    $package = Get-Content -LiteralPath $packagePath -Raw | ConvertFrom-Json
    $lockRaw = Get-Content -LiteralPath $lockPath -Raw
    $builder = New-Object Text.StringBuilder

    foreach ($sectionName in @('dependencies','devDependencies','optionalDependencies','peerDependencies')) {
        $sectionProperty = Find-PSObjectProperty $package $sectionName
        if ($null -eq $sectionProperty -or $null -eq $sectionProperty.Value) { continue }
        foreach ($prop in @($sectionProperty.Value.PSObject.Properties | Sort-Object -Property Name)) {
            [void]$builder.AppendLine(("pkg|{0}|{1}|{2}" -f $sectionName, $prop.Name, [string]$prop.Value))
        }
    }

    $appVersion = [string]$package.version
    if (-not [string]::IsNullOrWhiteSpace($appVersion)) {
        $pattern = '("version"\s*:\s*")' + [regex]::Escape($appVersion) + '(")'
        $versionRegex = New-Object System.Text.RegularExpressions.Regex($pattern)
        # package-lock v3 repete a versao do app no topo e em packages[""].
        # Limitar a duas substituicoes evita tocar versoes de dependencias por acaso.
        $lockRaw = $versionRegex.Replace($lockRaw, '${1}__PRUMO_APP_VERSION__${2}', 2)
    }

    [void]$builder.AppendLine('package-lock-v3-normalized')
    [void]$builder.Append($lockRaw)
    return (Get-StringSha256 ($builder.ToString()))
}

function Get-NativeConfigurationFingerprint {
    # VersionName/versionCode sao sincronizados no build.gradle sem regenerar o Android.
    $app = Get-Content -LiteralPath (Join-Path $mobileRoot 'app.json') -Raw | ConvertFrom-Json
    if ($app.expo) {
        $app.expo.version = '__VERSION__'
        if ($app.expo.android) { $app.expo.android.versionCode = 0 }
        if ($app.expo.ios) { $app.expo.ios.buildNumber = '__BUILD__' }
    }
    $normalizedApp = $app | ConvertTo-Json -Depth 100 -Compress
    $configPath = Join-Path $mobileRoot 'app.config.js'
    $configText = if (Test-Path -LiteralPath $configPath) { Get-Content -LiteralPath $configPath -Raw } else { '' }
    return Get-StringSha256 ($normalizedApp + "`n" + $configText + "`nshort-build-path=subst-v3`n" + (Get-DependencyFingerprint))
}

function Test-DependencyInstallCurrent {
    if (-not (Test-Path -LiteralPath (Join-Path $mobileRoot 'node_modules\expo\package.json'))) { return $false }
    if (-not (Test-Path -LiteralPath $dependencyMarker)) { return $false }
    $expected = Get-DependencyFingerprint
    $actual = (Get-Content -LiteralPath $dependencyMarker -Raw).Trim()
    return $expected -and ($expected -eq $actual)
}

function Save-DependencyInstallFingerprint {
    $folder = Split-Path -Parent $dependencyMarker
    New-Item -ItemType Directory -Path $folder -Force | Out-Null
    Set-Content -LiteralPath $dependencyMarker -Value (Get-DependencyFingerprint) -Encoding ASCII
}

function Test-NativeProjectCurrent {
    if (-not (Test-Path -LiteralPath (Join-Path $androidDir 'gradlew.bat') -PathType Leaf)) { return $false }
    if (-not (Test-Path -LiteralPath $nativeMarker -PathType Leaf)) { return $false }
    $expected = Get-NativeConfigurationFingerprint
    $actual = (Get-Content -LiteralPath $nativeMarker -Raw -ErrorAction SilentlyContinue).Trim()
    return $expected -and ($expected -eq $actual)
}

function Save-NativeProjectFingerprint {
    Set-Content -LiteralPath $nativeMarker -Value (Get-NativeConfigurationFingerprint) -Encoding ASCII
}

function Assert-MobileRuntimeDependencies {
    $requiredModules = @(
        'expo-application',
        'expo-notifications',
        'expo-web-browser'
    )
    $missing = @()
    foreach ($module in $requiredModules) {
        $packageFile = Join-Path $mobileRoot ("node_modules\{0}\package.json" -f $module)
        if (-not (Test-Path -LiteralPath $packageFile -PathType Leaf)) {
            $missing += $module
        }
    }
    if ($missing.Count -gt 0) {
        throw ("Dependencias nativas ausentes: {0}. Execute novamente a Central para reparar pelo package-lock.json." -f ($missing -join ', '))
    }
}

function Ensure-MobileDependencies {
    param([string]$NpmCommand)

    $hasExpo = Test-Path -LiteralPath (Join-Path $mobileRoot 'node_modules\expo\package.json') -PathType Leaf
    $current = Test-DependencyInstallCurrent
    if ($current) {
        Push-Location $mobileRoot
        try {
            & $NpmCommand ls --depth=0 --silent *> $null
            if ($LASTEXITCODE -eq 0) {
                Assert-MobileRuntimeDependencies
                Write-Step '[2/5] Dependencias Mobile ja instaladas e sincronizadas'
                return
            }
        } finally {
            Pop-Location
        }
        Write-Warning 'node_modules existe, mas a arvore de dependencias esta incompleta. Sera reparada.'
    }

    # Migra o fingerprint antigo sem reinstalar centenas de pacotes quando a arvore
    # instalada continua valida (caso comum em bump apenas de versao).
    if ($hasExpo) {
        Push-Location $mobileRoot
        try {
            & $NpmCommand ls --depth=0 --silent *> $null
            if ($LASTEXITCODE -eq 0) {
                Assert-MobileRuntimeDependencies
                Save-DependencyInstallFingerprint
                Write-Step '[2/5] Dependencias existentes validadas; reinstalacao dispensada'
                Write-Host '[OK] Fingerprint atualizado sem executar npm ci.' -ForegroundColor Green
                return
            }
        } finally {
            Pop-Location
        }
    }

    Write-Step '[2/5] Instalando dependencias Mobile pelo package-lock.json'
    Push-Location $mobileRoot
    try {
        & $NpmCommand ci --no-audit --no-fund
        $code = $LASTEXITCODE
        if ($code -ne 0) {
            Write-Warning 'npm ci falhou. Tentando sincronizar somente o package-lock.json e repetir a instalacao limpa.'
            & $NpmCommand install --package-lock-only --ignore-scripts --no-audit --no-fund
            if ($LASTEXITCODE -ne 0) { throw 'Nao foi possivel sincronizar o package-lock.json.' }
            & $NpmCommand ci --no-audit --no-fund
            if ($LASTEXITCODE -ne 0) { throw 'npm ci continuou falhando depois da sincronizacao do lockfile.' }
        }

        & $NpmCommand ls --depth=0 --silent *> $null
        if ($LASTEXITCODE -ne 0) { throw 'A instalacao terminou, mas npm ls detectou dependencias incompletas.' }
        Assert-MobileRuntimeDependencies
    } finally {
        Pop-Location
    }
    Save-DependencyInstallFingerprint
}

function Get-SubstMappings {
    $mappings = @{}
    $substCommand = Get-Command 'subst.exe' -ErrorAction SilentlyContinue
    if (-not $substCommand) { return $mappings }

    $lines = @(& $substCommand.Source 2>$null)
    foreach ($line in $lines) {
        if ([string]$line -match '^\s*([A-Za-z]):\\:\s*=>\s*(.+?)\s*$') {
            $drive = $Matches[1].ToUpperInvariant()
            $target = $Matches[2].Trim().TrimEnd('\\')
            $mappings[$drive] = $target
        }
    }
    return $mappings
}

function Reset-NativeCxxCachesForShortPath {
    param([string]$DriveLetter)

    New-Item -ItemType Directory -Force -Path $shortBuildStateDir | Out-Null
    $schema = "subst-v3|$DriveLetter"
    $current = ''
    if (Test-Path -LiteralPath $shortBuildSchemaMarker -PathType Leaf) {
        $current = (Get-Content -LiteralPath $shortBuildSchemaMarker -Raw -ErrorAction SilentlyContinue).Trim()
    }
    if ($current -eq $schema) { return }

    $cacheCandidates = @(
        (Join-Path $androidDir '.cxx'),
        (Join-Path $androidDir 'app\.cxx'),
        (Join-Path $mobileRoot 'node_modules\react-native-gesture-handler\android\.cxx'),
        (Join-Path $mobileRoot 'node_modules\react-native-screens\android\.cxx'),
        (Join-Path $mobileRoot 'node_modules\react-native-reanimated\android\.cxx'),
        (Join-Path $mobileRoot 'node_modules\react-native-worklets\android\.cxx'),
        (Join-Path $mobileRoot 'node_modules\expo-modules-core\android\.cxx')
    )
    $removed = 0
    foreach ($cache in $cacheCandidates) {
        if (-not (Test-Path -LiteralPath $cache)) { continue }
        Remove-Item -LiteralPath $cache -Recurse -Force -ErrorAction SilentlyContinue
        if (-not (Test-Path -LiteralPath $cache)) { $removed++ }
    }
    Set-Content -LiteralPath $shortBuildSchemaMarker -Value ($schema + "`r`n") -Encoding ASCII
    if ($removed -gt 0) {
        Write-Host ("[INFO] {0} cache(s) CMake antigos removidos na migracao para caminho curto." -f $removed) -ForegroundColor Yellow
    }
}

function Initialize-ShortAndroidBuildPath {
    # A unidade curta aponta para a raiz do projeto, nao diretamente para mobile.
    # Assim o toolchain nativo usa P:\mobile\android e o Node/Expo nunca recebe a
    # pasta mobile como raiz logica da unidade, situacao que quebra o find-up do
    # expo-modules-autolinking no Windows.
    $target = (Resolve-Path -LiteralPath $projectRoot).Path.TrimEnd('\')
    $legacyTarget = (Resolve-Path -LiteralPath $mobileRoot).Path.TrimEnd('\')
    $mappings = Get-SubstMappings
    $preferred = ''
    if (Test-Path -LiteralPath $shortBuildDriveMarker -PathType Leaf) {
        $candidate = (Get-Content -LiteralPath $shortBuildDriveMarker -Raw -ErrorAction SilentlyContinue).Trim().TrimEnd(':').ToUpperInvariant()
        if ($candidate -match '^[A-Z]$') { $preferred = $candidate }
    }

    $letters = @()
    if ($preferred) { $letters += $preferred }
    $letters += @('P','Q','R','S','T','U','V','W','X','Y','Z')
    $letters = @($letters | Select-Object -Unique)
    $substCommand = Require-Command 'subst.exe' 'O comando SUBST do Windows e necessario para evitar o limite de 260 caracteres do Ninja/CMake.'

    foreach ($letter in $letters) {
        if ($mappings.ContainsKey($letter)) {
            if ([string]::Equals([string]$mappings[$letter], $target, [StringComparison]::OrdinalIgnoreCase)) {
                $script:androidBuildDrive = "$letter`:"
                $script:androidBuildMobileRoot = "$letter`:\mobile"
                $script:androidBuildDir = "$letter`:\mobile\android"
                New-Item -ItemType Directory -Force -Path $shortBuildStateDir | Out-Null
                Set-Content -LiteralPath $shortBuildDriveMarker -Value ($letter + "`r`n") -Encoding ASCII
                Reset-NativeCxxCachesForShortPath $letter
                Write-Host ("[OK] Caminho curto Android reutilizado: {0} -> {1}" -f $script:androidBuildDrive, $target) -ForegroundColor Green
                Write-Host ("[INFO] Mobile no alias: {0}" -f $script:androidBuildMobileRoot) -ForegroundColor DarkGray
                return
            }

            # Migra automaticamente o alias criado pela 2.7.15, que apontava
            # diretamente para mobile e fazia o Expo enxergar P:\ como raiz do app.
            if ([string]::Equals([string]$mappings[$letter], $legacyTarget, [StringComparison]::OrdinalIgnoreCase)) {
                & $substCommand ("{0}:" -f $letter) /d | Out-Null
                if ($LASTEXITCODE -eq 0) {
                    [void]$mappings.Remove($letter)
                    Write-Host ("[INFO] Alias legado {0}: -> mobile removido; migrando para a raiz do PRUMO." -f $letter) -ForegroundColor Yellow
                } else {
                    continue
                }
            } else {
                continue
            }
        }

        if (Test-Path -LiteralPath ("{0}:\" -f $letter)) { continue }
        & $substCommand ("{0}:" -f $letter) $target | Out-Null
        if ($LASTEXITCODE -ne 0 -or -not (Test-Path -LiteralPath ("{0}:\" -f $letter))) { continue }

        $script:androidBuildDrive = "$letter`:"
        $script:androidBuildMobileRoot = "$letter`:\mobile"
        $script:androidBuildDir = "$letter`:\mobile\android"
        New-Item -ItemType Directory -Force -Path $shortBuildStateDir | Out-Null
        Set-Content -LiteralPath $shortBuildDriveMarker -Value ($letter + "`r`n") -Encoding ASCII
        Reset-NativeCxxCachesForShortPath $letter
        Write-Host ("[OK] Caminho curto Android criado: {0} -> {1}" -f $script:androidBuildDrive, $target) -ForegroundColor Green
        Write-Host ("[INFO] Mobile no alias: {0}" -f $script:androidBuildMobileRoot) -ForegroundColor DarkGray
        Write-Host '[INFO] O alias SUBST reduz os caminhos CMake/Ninja sem mover ou copiar o projeto.' -ForegroundColor DarkGray
        return
    }

    throw 'Nao foi possivel reservar uma unidade curta (P:..Z:) para o build Android. Libere uma dessas letras ou defina outro local para o projeto.'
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

    # React Native 0.86 e a imagem oficial do Expo SDK 57 usam/recomendam JDK 17.
    # Procuramos primeiro instalacoes 17 explicitas, mesmo que JAVA_HOME aponte para o JBR 21 do Android Studio.
    foreach ($pattern in @(
        (Join-Path $env:ProgramFiles 'Microsoft\jdk-17*'),
        (Join-Path $env:ProgramFiles 'Eclipse Adoptium\jdk-17*'),
        (Join-Path $env:ProgramFiles 'Java\jdk-17*'),
        (Join-Path $env:LOCALAPPDATA 'Programs\Eclipse Adoptium\jdk-17*'),
        (Join-Path $env:LOCALAPPDATA 'Programs\Microsoft\jdk-17*')
    )) {
        if (-not $pattern) { continue }
        Get-Item -Path $pattern -ErrorAction SilentlyContinue | ForEach-Object { $candidates.Add($_.FullName) }
    }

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
    $supportedFallbacks = @()
    foreach ($candidate in ($candidates | Select-Object -Unique)) {
        if (-not $candidate) { continue }
        $java = Join-Path $candidate 'bin\java.exe'
        $javacExe = Join-Path $candidate 'bin\javac.exe'
        if (-not (Test-Path -LiteralPath $java) -or -not (Test-Path -LiteralPath $javacExe)) { continue }
        try {
            $info = Get-JavaVersionInfo $java
            $checked += ("{0} (Java {1})" -f $candidate, $info.Major)
            $resolved = [pscustomobject]@{ Home = (Resolve-Path -LiteralPath $candidate).Path; Info = $info }
            if ($info.Major -eq 17) { return $resolved }
            if ($info.Major -gt 17) { $supportedFallbacks += $resolved }
        } catch {
            $checked += ("{0} (invalido)" -f $candidate)
        }
    }

    if ($supportedFallbacks.Count -gt 0) {
        $fallback = $supportedFallbacks | Select-Object -First 1
        Write-Warning ("JDK {0} sera usado porque JDK 17 nao foi localizado. React Native 0.86 recomenda JDK 17; se o Gradle falhar, instale Microsoft OpenJDK 17." -f $fallback.Info.Major)
        return $fallback
    }

    $details = if ($checked.Count) { $checked -join '; ' } else { 'nenhum JDK candidato localizado' }
    throw ("JDK 17 nao encontrado. Verificados: {0}. Instale Microsoft OpenJDK 17 para o toolchain React Native 0.86/Expo 57." -f $details)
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


function Repair-NestedSdkDirectory {
    param([string]$ParentDirectory, [string]$NestedName, [string]$RequiredFile)
    $required = Join-Path $ParentDirectory $RequiredFile
    if (Test-Path -LiteralPath $required -PathType Leaf) { return $false }

    $nested = Join-Path $ParentDirectory $NestedName
    $nestedRequired = Join-Path $nested $RequiredFile
    if (-not (Test-Path -LiteralPath $nestedRequired -PathType Leaf)) { return $false }

    Write-Warning ("Estrutura Android SDK aninhada detectada em {0}. Reparando automaticamente." -f $nested)
    Get-ChildItem -LiteralPath $nested -Force | ForEach-Object {
        Move-Item -LiteralPath $_.FullName -Destination $ParentDirectory -Force
    }
    Remove-Item -LiteralPath $nested -Recurse -Force -ErrorAction SilentlyContinue
    return (Test-Path -LiteralPath $required -PathType Leaf)
}

function Assert-AndroidSdkIntegrity {
    param([string]$AndroidSdk)

    $platformDir = Join-Path $AndroidSdk 'platforms\android-36'
    if (-not (Test-Path -LiteralPath $platformDir -PathType Container)) {
        throw ("Android SDK Platform 36 nao encontrado em {0}. Instale Android SDK Platform 36 pelo SDK Manager." -f $platformDir)
    }
    [void](Repair-NestedSdkDirectory $platformDir 'android-36' 'android.jar')
    $androidJar = Join-Path $platformDir 'android.jar'
    if (-not (Test-Path -LiteralPath $androidJar -PathType Leaf)) {
        throw ("Android SDK Platform 36 esta incompleto: android.jar nao encontrado em {0}. Reinstale 'Android SDK Platform 36' no SDK Manager." -f $platformDir)
    }

    $buildToolsDir = Join-Path $AndroidSdk 'build-tools\36.0.0'
    if (-not (Test-Path -LiteralPath (Join-Path $buildToolsDir 'aapt2.exe') -PathType Leaf)) {
        throw ("Android SDK Build-Tools 36.0.0 nao encontrado/incompleto em {0}. Instale a versao 36.0.0 pelo SDK Manager." -f $buildToolsDir)
    }

    $ndkDir = Join-Path $AndroidSdk 'ndk\27.1.12297006'
    if (Test-Path -LiteralPath $ndkDir -PathType Container) {
        [void](Repair-NestedSdkDirectory $ndkDir '27.1.12297006' 'source.properties')
    }
    if (-not (Test-Path -LiteralPath (Join-Path $ndkDir 'source.properties') -PathType Leaf)) {
        throw ("Android NDK 27.1.12297006 nao encontrado/incompleto em {0}. Instale NDK 27.1.12297006 pelo SDK Manager." -f $ndkDir)
    }

    $sdkManagerCandidates = @(
        (Join-Path $AndroidSdk 'cmdline-tools\latest\bin\sdkmanager.bat')
    )
    $cmdlineRoot = Join-Path $AndroidSdk 'cmdline-tools'
    if (Test-Path -LiteralPath $cmdlineRoot) {
        $cmdlineDirs = @(Get-ChildItem -LiteralPath $cmdlineRoot -Directory -ErrorAction SilentlyContinue | Sort-Object Name -Descending)
        foreach ($dir in $cmdlineDirs) {
            $sdkManagerCandidates += (Join-Path $dir.FullName 'bin\sdkmanager.bat')
        }
    }
    $sdkManager = $sdkManagerCandidates | Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } | Select-Object -First 1
    if (-not $sdkManager) {
        Write-Warning 'Android SDK Command-line Tools nao foram encontrados. Instale "Android SDK Command-line Tools (latest)" no SDK Manager para evitar incompatibilidades de metadata/XML.'
    } elseif (-not (Test-Path -LiteralPath (Join-Path $AndroidSdk 'cmdline-tools\latest\bin\sdkmanager.bat') -PathType Leaf)) {
        Write-Warning ("Command-line Tools existem, mas nao ha instalacao 'latest'. Localizado: {0}. Atualize pelo SDK Manager se aparecer aviso de SDK XML." -f $sdkManager)
    }

    Write-Host '[OK] Android SDK 36, Build-Tools 36.0.0 e NDK 27.1 validados.' -ForegroundColor Green
}

function Show-GradleFailureSummary {
    param([string]$GradleLog)
    if (-not (Test-Path -LiteralPath $GradleLog -PathType Leaf)) { return }
    $lines = @(Get-Content -LiteralPath $GradleLog -ErrorAction SilentlyContinue)
    if ($lines.Count -eq 0) { return }

    Write-Host ''
    Write-Host '---------------- ERRO REAL DO GRADLE ----------------' -ForegroundColor Red
    $indexes = New-Object System.Collections.Generic.List[int]
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match '^FAILURE:|^\* What went wrong:|^Execution failed for task|^Could not determine|^Caused by:|MissingValueException|error:|Exception:') {
            $indexes.Add($i)
        }
    }
    if ($indexes.Count -eq 0) {
        $start = [Math]::Max(0, $lines.Count - 80)
        $lines[$start..($lines.Count - 1)] | ForEach-Object { Write-Host $_ }
    } else {
        $start = [Math]::Max(0, ($indexes | Select-Object -First 1) - 3)
        $end = [Math]::Min($lines.Count - 1, $start + 100)
        $lines[$start..$end] | ForEach-Object { Write-Host $_ }
    }
    Write-Host '------------------------------------------------------' -ForegroundColor Red
    Write-Host ("[INFO] Log Gradle completo: {0}" -f $GradleLog) -ForegroundColor Yellow
}

function Invoke-GradleDetailed {
    param(
        [string]$Description,
        [string]$GradleCommand,
        [string[]]$GradleArguments,
        [string]$WorkingDirectory,
        [switch]$AllowFailure
    )

    Write-Step $Description
    $safeName = ($Description -replace '[^A-Za-z0-9]+','-').Trim('-').ToLowerInvariant()
    $gradleLog = Join-Path $logDir ("gradle-{0}-{1}.log" -f $safeName, $timestamp)
    $previous = (Get-Location).Path
    Set-Location -LiteralPath $WorkingDirectory
    try {
        $argText = ($GradleArguments -join ' ')
        $commandLine = ('""{0}" {1} 2>&1"' -f $GradleCommand, $argText)
        # Consome a saida textual do Gradle na propria funcao. No Windows PowerShell 5.1,
        # deixar o Tee-Object escrever no success stream faria a funcao retornar as linhas
        # do console junto com o objeto abaixo, transformando o chamador em um array.
        & $env:ComSpec /d /s /c $commandLine | Tee-Object -FilePath $gradleLog | ForEach-Object { Write-Host $_ }
        $code = $LASTEXITCODE
        if ($null -eq $code) { $code = 0 }
        if ($code -ne 0) {
            Show-GradleFailureSummary $gradleLog
            if ($AllowFailure) {
                return [pscustomobject]@{ Success = $false; ExitCode = $code; Log = $gradleLog }
            }
            throw ("{0} falhou com codigo {1}. Consulte: {2}" -f $Description, $code, $gradleLog)
        }
        return [pscustomobject]@{ Success = $true; ExitCode = 0; Log = $gradleLog }
    } finally {
        Set-Location -LiteralPath $previous
    }
}

function Test-ReleaseBundle {
    param([string]$NpxCommand)
    $checkDir = Join-Path $mobileRoot '.prumo-bundle-check'
    if (Test-Path -LiteralPath $checkDir) { Remove-Item -LiteralPath $checkDir -Recurse -Force -ErrorAction SilentlyContinue }
    try {
        Invoke-Native 'Preflight Metro/Expo do bundle release' $NpxCommand @('expo','export','--platform','android','--output-dir','.prumo-bundle-check') $mobileRoot
        Write-Host '[OK] Bundle JavaScript/Expo validado.' -ForegroundColor Green
    } finally {
        if (Test-Path -LiteralPath $checkDir) { Remove-Item -LiteralPath $checkDir -Recurse -Force -ErrorAction SilentlyContinue }
    }
}

function Prepare-AndroidProject {
    param([string]$NodeCommand, [string]$NpxCommand, [switch]$ReleaseSigning)
    if ($ReleaseSigning) {
        $env:NODE_ENV = 'production'
        Write-Host '[OK] NODE_ENV=production definido para Expo/Metro no build release.' -ForegroundColor Green
    }

    if (Test-NativeProjectCurrent) {
        Write-Host '[FAST] Projeto Android nativo inalterado; expo prebuild foi dispensado.' -ForegroundColor Green
    } else {
        # O Expo autolinking precisa encontrar package.json subindo a arvore real do
        # projeto. Quando o cwd e a raiz de uma unidade SUBST (ex.: P:\), o
        # expo-modules-autolinking pode parar na raiz logica do drive e falhar com
        # "Couldn't find package.json up from path P:\". O limite de 260 caracteres
        # existe no CMake/Ninja, nao no prebuild; por isso prebuild roda pelo caminho
        # fisico e somente Gradle/CMake/Ninja usam o alias curto.
        Invoke-Native '[1/2] Gerando/atualizando o projeto Android nativo' $NpxCommand @('expo', 'prebuild', '--platform', 'android', '--no-install') $mobileRoot
        Write-Host ("[OK] Expo prebuild executado pelo caminho real; Gradle usara o alias curto {0}." -f $script:androidBuildDrive) -ForegroundColor Green
        Save-NativeProjectFingerprint
    }

    $prepareArgs = @((Join-Path $projectRoot 'scripts\prepare_android_local_build.mjs'))
    if ($ReleaseSigning) { $prepareArgs += '--release-signing' }
    Invoke-Native '[2/2] Aplicando configuracao incremental do Gradle' $NodeCommand $prepareArgs $mobileRoot
    Save-NativeProjectFingerprint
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
        Assert-AndroidSdkIntegrity $androidSdk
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
        Initialize-ShortAndroidBuildPath
        Prepare-AndroidProject $nodeCommand $npxCommand
        $javaRuntime = Resolve-JavaHome
        $androidSdk = Resolve-AndroidSdk
        $env:JAVA_HOME = $javaRuntime.Home
        $env:ANDROID_HOME = $androidSdk
        $env:ANDROID_SDK_ROOT = $androidSdk
        Write-AndroidLocalProperties $androidSdk
        Write-Step '[3/3] Compilando APK debug local'
        $gradle = Join-Path $script:androidBuildDir 'gradlew.bat'
        if (-not (Test-Path -LiteralPath $gradle)) { throw 'gradlew.bat nao foi gerado pelo Expo prebuild.' }
        [void](Invoke-GradleDetailed 'Gradle assembleDebug' $gradle @('assembleDebug','--build-cache','--parallel','--no-configuration-cache','--console=plain','--stacktrace') $script:androidBuildDir)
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

        $deepPreflight = ($env:PRUMO_MOBILE_DEEP_PREFLIGHT -eq '1')
        if ($deepPreflight) {
            Write-Step '[6/8] Diagnostico profundo do bundle JavaScript/Expo'
            Test-ReleaseBundle $npxCommand
        } else {
            Write-Host ''
            Write-Host '[FAST] Bundle Expo separado dispensado; assembleRelease fara o bundle uma unica vez.' -ForegroundColor Green
        }

        Write-Step '[6/8] Preparando projeto Android para release local'
        Initialize-ShortAndroidBuildPath
        Prepare-AndroidProject $nodeCommand $npxCommand -ReleaseSigning
        $javaRuntime = Resolve-JavaHome
        $androidSdk = Resolve-AndroidSdk
        $env:JAVA_HOME = $javaRuntime.Home
        $env:ANDROID_HOME = $androidSdk
        $env:ANDROID_SDK_ROOT = $androidSdk
        Write-AndroidLocalProperties $androidSdk

        $gradle = Join-Path $script:androidBuildDir 'gradlew.bat'
        if (-not (Test-Path -LiteralPath $gradle)) { throw 'gradlew.bat nao foi gerado pelo Expo prebuild.' }

        if ($deepPreflight) {
            Write-Step '[7/8] Diagnostico profundo do compilador Android'
            $compileResults = @(Invoke-GradleDetailed 'Gradle compileReleaseJavaWithJavac' $gradle @(':app:compileReleaseJavaWithJavac','--build-cache','--parallel','--no-configuration-cache','--console=plain','--stacktrace') $script:androidBuildDir -AllowFailure)
            $compileCheck = $compileResults | Where-Object { $_ -and (Find-PSObjectProperty $_ 'Success') -and (Find-PSObjectProperty $_ 'Log') } | Select-Object -Last 1
            if ($null -eq $compileCheck) {
                throw 'O executor Gradle nao retornou um resultado estruturado para o preflight Java.'
            }
            if (-not [bool]$compileCheck.Success) {
                $compileText = (Get-Content -LiteralPath ([string]$compileCheck.Log) -Raw -ErrorAction SilentlyContinue)
                if ($compileText -match 'MissingValueException|Cannot query the value of this provider') {
                    Write-Warning 'MissingValueException detectado. Confira Android SDK Command-line Tools (latest) e JDK 17.'
                }
                throw ("Diagnostico do compilador Android falhou. Consulte: {0}" -f $compileCheck.Log)
            }
        } else {
            Write-Host '[FAST] Preflight Java separado dispensado; tarefas serao executadas uma unica vez no assembleRelease.' -ForegroundColor Green
        }

        Write-Step '[7/8] Compilando APK release assinado - modo incremental'
        [void](Invoke-GradleDetailed 'Gradle assembleRelease' $gradle @('assembleRelease','--build-cache','--parallel','--no-configuration-cache','--console=plain','--stacktrace') $script:androidBuildDir)
        $artifact = Copy-ReleaseArtifact $version
        Write-Host ("[OK] APK release: {0}" -f $artifact) -ForegroundColor Green

        if ($BuildType -eq 'publish') {
            Write-Step '[PUBLICAR] Preparando canal de atualizacao na Hostinger'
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
        Initialize-ShortAndroidBuildPath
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
            Start-Process -FilePath $studio -ArgumentList ('"{0}"' -f $script:androidBuildDir)
            Write-Host '[OK] Android Studio iniciado.' -ForegroundColor Green
        } else {
            Write-Warning 'Android Studio nao foi localizado automaticamente. A pasta Android sera aberta no Explorer.'
            Start-Process explorer.exe -ArgumentList ('"{0}"' -f $script:androidBuildDir)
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
