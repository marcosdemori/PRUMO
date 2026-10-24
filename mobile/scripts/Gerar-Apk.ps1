param(
    [ValidateSet('prepare', 'check', 'start', 'debug', 'release', 'publish', 'studio', 'eas-apk', 'aab', 'clean')]
    [string]$BuildType = 'check',
    [string]$ApiUrl = ''
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$sourceMobileRoot = Split-Path -Parent $PSScriptRoot
$mobileRoot = $sourceMobileRoot
$projectRoot = Split-Path -Parent $sourceMobileRoot
$androidDir = Join-Path $mobileRoot 'android'
$distDir = Join-Path $sourceMobileRoot 'dist'
$logDir = Join-Path $sourceMobileRoot 'logs'
$timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$logFile = Join-Path $logDir ("prumo-mobile-{0}-{1}.log" -f $BuildType, $timestamp)
$dependencyMarker = Join-Path $mobileRoot 'node_modules\.prumo-dependencies-v2.sha256'
$nativeMarker = Join-Path $mobileRoot '.prumo-native.sha256'
$signingEnvFile = Join-Path $env:USERPROFILE '.prumo\android\signing.env'
$gradleUserHome = '' # definido pelo workspace fisico Android local
$gradleToolchainMarker = ''
$expectedGradleToolchain = 'react-native=0.86.2;gradle=9.3.1;foojay=1.0.0;jdk=17-preferred;schema=7'
$shortBuildStateDir = Join-Path $env:USERPROFILE '.prumo\android'
$shortBuildDriveMarker = Join-Path $shortBuildStateDir 'build-drive.txt' # legado SUBST
$shortBuildJunctionMarker = Join-Path $shortBuildStateDir 'build-junction.txt' # legado junction
$shortBuildSchemaMarker = Join-Path $shortBuildStateDir 'build-path-schema.txt' # legado junction
$androidSdkPathMarker = Join-Path $shortBuildStateDir 'android-sdk.path'
$script:androidBuildMobileRoot = $mobileRoot
$script:androidBuildDir = $androidDir
$script:physicalBuildBase = ''
$script:physicalBuildRoot = ''
$script:physicalCacheRoot = ''
$script:physicalRunTemp = ''
$script:ninjaReplacement = $null
$script:dependenciesChanged = $false
$script:physicalWorkspaceMaxBytes = [int64](8GB)
$script:physicalWorkspaceQuotaHours = 24
$script:physicalWorkspaceQuotaBudgetSeconds = 3
$script:physicalWorkspaceMinFreeBytes = [int64](6GB)
$script:dependencyTreeValidationHours = 24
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
    $pluginText = New-Object Text.StringBuilder
    $pluginsDir = Join-Path $mobileRoot 'plugins'
    if (Test-Path -LiteralPath $pluginsDir -PathType Container) {
        Get-ChildItem -LiteralPath $pluginsDir -File -Recurse | Sort-Object -Property FullName | ForEach-Object {
            [void]$pluginText.AppendLine($_.FullName.Substring($pluginsDir.Length).TrimStart('\'))
            [void]$pluginText.AppendLine((Get-Content -LiteralPath $_.FullName -Raw))
        }
    }
    return Get-StringSha256 ($normalizedApp + "`n" + $configText + "`nplugins:`n" + $pluginText.ToString() + "`nshort-build-path=physical-workspace-v1`n" + (Get-DependencyFingerprint))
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

function Get-DependencyTreeValidationMarker {
    return (Join-Path $mobileRoot 'node_modules\.prumo-npm-tree-check.txt')
}

function Test-DependencyTreeValidationFresh {
    $marker = Get-DependencyTreeValidationMarker
    if (-not (Test-Path -LiteralPath $marker -PathType Leaf)) { return $false }
    try {
        $lastCheck = [DateTimeOffset]::Parse((Get-Content -LiteralPath $marker -Raw -ErrorAction Stop).Trim(), [Globalization.CultureInfo]::InvariantCulture)
        return (([DateTimeOffset]::UtcNow - $lastCheck).TotalHours -lt $script:dependencyTreeValidationHours)
    } catch {
        return $false
    }
}

function Save-DependencyTreeValidationTimestamp {
    $marker = Get-DependencyTreeValidationMarker
    Set-Content -LiteralPath $marker -Value ([DateTimeOffset]::UtcNow.ToString('o')) -Encoding ASCII
}

function Ensure-MobileDependencies {
    param([string]$NpmCommand)

    $script:dependenciesChanged = $false

    $hasExpo = Test-Path -LiteralPath (Join-Path $mobileRoot 'node_modules\expo\package.json') -PathType Leaf
    $current = Test-DependencyInstallCurrent
    if ($current) {
        Assert-MobileRuntimeDependencies
        if (Test-DependencyTreeValidationFresh) {
            Write-Step '[2/5] Dependencias Mobile ja instaladas e sincronizadas'
            Write-Host ("[FAST] npm ls completo dispensado; arvore validada nas ultimas {0} hora(s)." -f $script:dependencyTreeValidationHours) -ForegroundColor DarkGray
            return
        }
        Push-Location $mobileRoot
        try {
            Write-Host '[FAST] Validacao periodica da arvore npm...' -ForegroundColor DarkGray
            & $NpmCommand ls --depth=0 --silent *> $null
            if ($LASTEXITCODE -eq 0) {
                Save-DependencyTreeValidationTimestamp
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
                Save-DependencyTreeValidationTimestamp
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
        Save-DependencyTreeValidationTimestamp
    } finally {
        Pop-Location
    }
    Save-DependencyInstallFingerprint
    $script:dependenciesChanged = $true
}


function Format-ByteSize {
    param([long]$Bytes)
    if ($Bytes -ge 1GB) { return ('{0:N2} GB' -f ($Bytes / 1GB)) }
    if ($Bytes -ge 1MB) { return ('{0:N2} MB' -f ($Bytes / 1MB)) }
    if ($Bytes -ge 1KB) { return ('{0:N2} KB' -f ($Bytes / 1KB)) }
    return ("{0} B" -f $Bytes)
}

function Get-DirectorySizeBytesBudgeted {
    param(
        [string]$Path,
        [int]$BudgetSeconds = 3,
        [int64]$StopAfterBytes = [int64]::MaxValue
    )

    if (-not (Test-Path -LiteralPath $Path -PathType Container)) {
        return [pscustomobject]@{ Bytes = [int64]0; Complete = $true; ElapsedMs = 0; LimitReached = $false }
    }

    [int64]$total = 0
    $watch = [Diagnostics.Stopwatch]::StartNew()
    $pending = New-Object 'System.Collections.Generic.Stack[string]'
    $pending.Push([IO.Path]::GetFullPath($Path))
    $visited = 0

    while ($pending.Count -gt 0) {
        $current = $pending.Pop()
        try {
            foreach ($file in [IO.Directory]::EnumerateFiles($current)) {
                try { $total += [int64]([IO.FileInfo]::new($file)).Length } catch { }
                $visited++
                if ($total -gt $StopAfterBytes) {
                    $watch.Stop()
                    return [pscustomobject]@{ Bytes = $total; Complete = $false; ElapsedMs = $watch.ElapsedMilliseconds; LimitReached = $true }
                }
                if (($visited % 256) -eq 0 -and $watch.Elapsed.TotalSeconds -ge $BudgetSeconds) {
                    $watch.Stop()
                    return [pscustomobject]@{ Bytes = $total; Complete = $false; ElapsedMs = $watch.ElapsedMilliseconds; LimitReached = $false }
                }
            }
            foreach ($directory in [IO.Directory]::EnumerateDirectories($current)) {
                try {
                    $attributes = [IO.File]::GetAttributes($directory)
                    if (($attributes -band [IO.FileAttributes]::ReparsePoint) -ne 0) { continue }
                    $pending.Push($directory)
                } catch { }
                $visited++
                if (($visited % 256) -eq 0 -and $watch.Elapsed.TotalSeconds -ge $BudgetSeconds) {
                    $watch.Stop()
                    return [pscustomobject]@{ Bytes = $total; Complete = $false; ElapsedMs = $watch.ElapsedMilliseconds; LimitReached = $false }
                }
            }
        } catch { }
    }

    $watch.Stop()
    return [pscustomobject]@{ Bytes = $total; Complete = $true; ElapsedMs = $watch.ElapsedMilliseconds; LimitReached = $false }
}

function Reset-PhysicalWorkspaceSafely {
    param([string]$Base, [string]$Reason)
    $resolvedBase = [IO.Path]::GetFullPath($Base).TrimEnd('\')
    if ((Split-Path -Leaf $resolvedBase) -ne 'PRUMO' -or (Split-Path -Leaf (Split-Path -Parent $resolvedBase)) -ne 'MobileApp') {
        throw ("Protecao de limpeza recusou caminho inesperado: {0}" -f $resolvedBase)
    }
    Write-Warning ("{0} O ambiente dedicado sera recriado com seguranca." -f $Reason)
    if (Test-Path -LiteralPath $resolvedBase) {
        Remove-Item -LiteralPath $resolvedBase -Recurse -Force -ErrorAction Stop
    }
}

function Enforce-PhysicalWorkspaceQuota {
    param([object]$Paths)

    $quotaMarker = Join-Path $Paths.Base '.prumo-quota-check.txt'
    $now = [DateTimeOffset]::UtcNow
    $mustMeasure = $true
    [int64]$lastKnownSize = 0

    if (Test-Path -LiteralPath $quotaMarker -PathType Leaf) {
        try {
            $lines = @(Get-Content -LiteralPath $quotaMarker -ErrorAction Stop)
            if ($lines.Count -ge 2) { [void][int64]::TryParse([string]$lines[1], [ref]$lastKnownSize) }
            if ($lines.Count -ge 1 -and -not [string]::IsNullOrWhiteSpace([string]$lines[0])) {
                $lastCheck = [DateTimeOffset]::Parse([string]$lines[0], [Globalization.CultureInfo]::InvariantCulture)
                if (($now - $lastCheck).TotalHours -lt $script:physicalWorkspaceQuotaHours) {
                    $mustMeasure = $false
                }
            }
        } catch {
            $mustMeasure = $true
        }
    }

    $driveRoot = [IO.Path]::GetPathRoot([IO.Path]::GetFullPath($Paths.Base))
    try {
        $drive = [IO.DriveInfo]::new($driveRoot)
        if ($drive.IsReady -and $drive.AvailableFreeSpace -lt $script:physicalWorkspaceMinFreeBytes) {
            Reset-PhysicalWorkspaceSafely $Paths.Base ("Espaco livre baixo em {0}: {1}; minimo operacional: {2}." -f $driveRoot, (Format-ByteSize $drive.AvailableFreeSpace), (Format-ByteSize $script:physicalWorkspaceMinFreeBytes))
            $mustMeasure = $false
            $lastKnownSize = 0
        }
    } catch {
        Write-Host '[INFO] Nao foi possivel consultar o espaco livre do drive; a quota por pasta continua ativa.' -ForegroundColor DarkGray
    }

    if (-not $mustMeasure) {
        Write-Host ("[FAST] Quota do workspace reutilizada; nova medicao em ate {0} hora(s)." -f $script:physicalWorkspaceQuotaHours) -ForegroundColor DarkGray
        return
    }

    Write-Host ("[FAST] Conferindo quota de {0} com limite de {1}s; a compilacao nao ficara presa nessa varredura." -f (Format-ByteSize $script:physicalWorkspaceMaxBytes), $script:physicalWorkspaceQuotaBudgetSeconds) -ForegroundColor DarkGray
    $measurement = Get-DirectorySizeBytesBudgeted -Path $Paths.Base -BudgetSeconds $script:physicalWorkspaceQuotaBudgetSeconds -StopAfterBytes $script:physicalWorkspaceMaxBytes
    [int64]$size = $measurement.Bytes

    if ($measurement.LimitReached -or ($measurement.Complete -and $size -gt $script:physicalWorkspaceMaxBytes)) {
        Reset-PhysicalWorkspaceSafely $Paths.Base ("O workspace ultrapassou o limite de {0}." -f (Format-ByteSize $script:physicalWorkspaceMaxBytes))
        $size = 0
        $status = 'reset'
    } elseif ($measurement.Complete) {
        Write-Host ("[FAST] Workspace medido em {0:N1}s: {1}." -f ($measurement.ElapsedMs / 1000.0), (Format-ByteSize $size)) -ForegroundColor DarkGray
        $status = 'complete'
    } else {
        Write-Host ("[FAST] Medicao profunda interrompida apos {0:N1}s para nao atrasar o publish; {1} ja enumerados." -f ($measurement.ElapsedMs / 1000.0), (Format-ByteSize $size)) -ForegroundColor DarkGray
        Write-Host '[INFO] A protecao por espaco livre permanece ativa; a medicao completa sera tentada novamente no proximo ciclo de quota.' -ForegroundColor DarkGray
        $status = 'partial'
    }

    New-Item -ItemType Directory -Force -Path $Paths.Base | Out-Null
    Set-Content -LiteralPath $quotaMarker -Value @($now.ToString('o'), [string]$size, $status) -Encoding ASCII
}

function Remove-PhysicalRunTemp {
    if ([string]::IsNullOrWhiteSpace($script:physicalRunTemp)) { return }
    if (-not (Test-Path -LiteralPath $script:physicalRunTemp -PathType Container)) { return }
    Remove-Item -LiteralPath $script:physicalRunTemp -Recurse -Force -ErrorAction SilentlyContinue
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

function Remove-LegacyPrumoSubstMappings {
    # 2.7.15/2.7.16 usavam SUBST. Removemos somente aliases que apontam
    # para esta instalacao do PRUMO; qualquer outro SUBST do usuario e preservado.
    $substCommand = Get-Command 'subst.exe' -ErrorAction SilentlyContinue
    if (-not $substCommand) { return }
    $projectTarget = (Resolve-Path -LiteralPath $projectRoot).Path.TrimEnd('\\')
    $mobileTarget = (Resolve-Path -LiteralPath $sourceMobileRoot).Path.TrimEnd('\\')
    $mappings = Get-SubstMappings
    foreach ($letter in @($mappings.Keys)) {
        $mapped = [string]$mappings[$letter]
        $isPrumoProject = [string]::Equals($mapped, $projectTarget, [StringComparison]::OrdinalIgnoreCase)
        $isPrumoMobile = [string]::Equals($mapped, $mobileTarget, [StringComparison]::OrdinalIgnoreCase)
        if (-not ($isPrumoProject -or $isPrumoMobile)) { continue }
        & $substCommand ("{0}:" -f $letter) /d | Out-Null
        if ($LASTEXITCODE -eq 0) {
            Write-Host ("[INFO] Alias SUBST legado {0}: removido; o PRUMO agora usa ambiente fisico em MobileApp." -f $letter) -ForegroundColor Yellow
        }
    }
    if (Test-Path -LiteralPath $shortBuildDriveMarker -PathType Leaf) {
        Remove-Item -LiteralPath $shortBuildDriveMarker -Force -ErrorAction SilentlyContinue
    }
}

function Test-LegacyPrumoJunction {
    param([string]$Path, [string]$ExpectedTarget)
    if ([string]::IsNullOrWhiteSpace($Path) -or [string]::IsNullOrWhiteSpace($ExpectedTarget)) { return $false }
    if (-not (Test-Path -LiteralPath $Path -PathType Container)) { return $false }
    $item = Get-Item -LiteralPath $Path -Force -ErrorAction SilentlyContinue
    if ($null -eq $item) { return $false }
    if (-not (($item.Attributes -band [IO.FileAttributes]::ReparsePoint) -eq [IO.FileAttributes]::ReparsePoint)) { return $false }

    $targetProperty = Find-PSObjectProperty $item 'Target'
    if ($null -ne $targetProperty -and $null -ne $targetProperty.Value) {
        $rawTarget = @($targetProperty.Value) | Select-Object -First 1
        if ($rawTarget) {
            $actualTarget = [string]$rawTarget
            if (-not [IO.Path]::IsPathRooted($actualTarget)) {
                $actualTarget = [IO.Path]::GetFullPath((Join-Path (Split-Path -Parent $Path) $actualTarget))
            }
            return [string]::Equals($actualTarget.TrimEnd('\\'), $ExpectedTarget.TrimEnd('\\'), [StringComparison]::OrdinalIgnoreCase)
        }
    }

    # Em algumas versoes do Windows PowerShell a propriedade Target nao e exposta.
    # Nesse caso so aceitamos remover o link persistido se a raiz dele identificar
    # exatamente o Mobile atual por package.json + app.json.
    return (Test-Path -LiteralPath (Join-Path $Path 'package.json') -PathType Leaf) -and
           (Test-Path -LiteralPath (Join-Path $Path 'app.json') -PathType Leaf)
}

function Remove-LegacyPrumoBuildJunction {
    if (-not (Test-Path -LiteralPath $shortBuildJunctionMarker -PathType Leaf)) { return }
    $savedLine = (Get-Content -LiteralPath $shortBuildJunctionMarker -Raw -ErrorAction SilentlyContinue).Trim()
    $parts = @($savedLine -split '\|', 2)
    $linkPath = if ($parts.Count -gt 0) { [string]$parts[0] } else { '' }
    $savedTarget = if ($parts.Count -gt 1) { [string]$parts[1] } else { '' }
    $currentTarget = (Resolve-Path -LiteralPath $sourceMobileRoot).Path.TrimEnd('\\')
    $belongsToCurrentProject = $savedTarget -and [string]::Equals($savedTarget.TrimEnd('\\'), $currentTarget, [StringComparison]::OrdinalIgnoreCase)

    # Um marcador de outra copia do PRUMO nao deve ser alterado por esta instalacao.
    if (-not $belongsToCurrentProject) { return }

    if (-not $linkPath -or -not (Test-Path -LiteralPath $linkPath)) {
        Remove-Item -LiteralPath $shortBuildJunctionMarker -Force -ErrorAction SilentlyContinue
        Remove-Item -LiteralPath $shortBuildSchemaMarker -Force -ErrorAction SilentlyContinue
        return
    }

    if (-not (Test-LegacyPrumoJunction $linkPath $currentTarget)) {
        Write-Warning ("O marcador legado aponta para {0}, mas o caminho nao foi reconhecido como junction seguro. Nada foi removido." -f $linkPath)
        return
    }

    # RMDIR remove somente o junction, nunca o conteudo do destino.
    $commandLine = ('rmdir "{0}"' -f $linkPath)
    & $env:ComSpec /d /s /c $commandLine *> $null
    if ($LASTEXITCODE -eq 0 -and -not (Test-Path -LiteralPath $linkPath)) {
        Write-Host ("[INFO] Junction legado removido: {0}." -f $linkPath) -ForegroundColor Yellow
        Remove-Item -LiteralPath $shortBuildJunctionMarker -Force -ErrorAction SilentlyContinue
        Remove-Item -LiteralPath $shortBuildSchemaMarker -Force -ErrorAction SilentlyContinue
    } else {
        Write-Warning ("Nao foi possivel remover o junction legado {0}; o marcador foi preservado para nova tentativa." -f $linkPath)
    }
}

function Get-PhysicalAndroidBuildPaths {
    $source = (Resolve-Path -LiteralPath $sourceMobileRoot).Path
    $driveRoot = [IO.Path]::GetPathRoot($source)
    if ([string]::IsNullOrWhiteSpace($driveRoot)) {
        throw ("Nao foi possivel identificar o drive do Mobile: {0}" -f $source)
    }
    $base = Join-Path $driveRoot 'MobileApp\PRUMO'
    return [pscustomobject]@{
        Base = $base
        Build = Join-Path $base 'build'
        Cache = Join-Path $base 'cache'
        Gradle = Join-Path $base 'cache\gradle'
        Npm = Join-Path $base 'cache\npm'
        Expo = Join-Path $base 'cache\expo'
        GradleTemp = Join-Path $base 'cache\gradle-runtime-temp'
        RunTemp = Join-Path $base ("cache\temp\{0}" -f $timestamp)
        Tools = Join-Path $base 'tools'
    }
}

function Sync-MobileProjectToPhysicalBuild {
    param([string]$Source, [string]$Destination)
    $robocopy = Require-Command 'robocopy.exe' 'O Robocopy faz parte do Windows 10/11.'
    New-Item -ItemType Directory -Force -Path $Destination | Out-Null

    Write-Step 'Sincronizando projeto em ambiente fisico de caminho curto'
    Write-Host ("Projeto original          : {0}" -f $Source)
    Write-Host ("Ambiente fisico de build  : {0}" -f $Destination)
    Write-Host ("Arquivos externos         : {0}" -f $script:physicalBuildBase)
    Write-Host '[INFO] Nenhuma junction ou unidade virtual e usada; Expo, Codegen, Gradle, CMake e Ninja trabalham na mesma raiz curta.' -ForegroundColor DarkGray

    $arguments = @(
        $Source,
        $Destination,
        '/MIR',
        '/R:2',
        '/W:1',
        '/NFL',
        '/NDL',
        '/NJH',
        '/NJS',
        '/NP',
        '/MT:8',
        '/XD',
        (Join-Path $Source 'node_modules'),
        (Join-Path $Source 'android'),
        (Join-Path $Source 'dist'),
        (Join-Path $Source 'logs'),
        (Join-Path $Source '.expo'),
        (Join-Path $Source '.git'),
        (Join-Path $Source '.prumo-bundle-check'),
        '/XF',
        '.prumo-native.sha256',
        '.prumo-workspace-source.txt'
    )
    & $robocopy @arguments | Out-Null
    $code = $LASTEXITCODE
    if ($null -eq $code) { $code = 0 }
    # Robocopy 0..7 sao codigos de sucesso/alteracoes; 8+ sao falhas.
    if ($code -ge 8) {
        throw ("Falha ao sincronizar o Mobile para {0}. Robocopy retornou codigo {1}." -f $Destination, $code)
    }
    Set-Content -LiteralPath (Join-Path $Destination '.prumo-workspace-source.txt') -Value ((Resolve-Path -LiteralPath $Source).Path + "`r`n") -Encoding UTF8
}

function Initialize-PhysicalAndroidBuildWorkspace {
    Remove-LegacyPrumoSubstMappings
    Remove-LegacyPrumoBuildJunction

    $paths = Get-PhysicalAndroidBuildPaths
    $script:physicalBuildBase = $paths.Base
    $script:physicalBuildRoot = $paths.Build
    $script:physicalCacheRoot = $paths.Cache
    $script:physicalRunTemp = $paths.RunTemp

    Enforce-PhysicalWorkspaceQuota $paths

    foreach ($folder in @($paths.Base,$paths.Build,$paths.Cache,$paths.Gradle,$paths.Npm,$paths.Expo,$paths.GradleTemp,$paths.RunTemp,$paths.Tools)) {
        New-Item -ItemType Directory -Force -Path $folder | Out-Null
    }

    Sync-MobileProjectToPhysicalBuild $sourceMobileRoot $paths.Build

    # A partir daqui todas as ferramentas nativas usam a copia fisica curta.
    $script:androidBuildMobileRoot = $paths.Build
    $script:androidBuildDir = Join-Path $paths.Build 'android'
    $script:androidBuildJunction = ''
    $script:physicalBuildRoot = $paths.Build
    $script:physicalCacheRoot = $paths.Cache

    Set-Variable -Name mobileRoot -Scope Script -Value $paths.Build
    Set-Variable -Name androidDir -Scope Script -Value (Join-Path $paths.Build 'android')
    Set-Variable -Name dependencyMarker -Scope Script -Value (Join-Path $paths.Build 'node_modules\.prumo-dependencies-v2.sha256')
    Set-Variable -Name nativeMarker -Scope Script -Value (Join-Path $paths.Build '.prumo-native.sha256')
    Set-Variable -Name gradleUserHome -Scope Script -Value $paths.Gradle
    Set-Variable -Name gradleToolchainMarker -Scope Script -Value (Join-Path $paths.Gradle '.prumo-toolchain.txt')

    $env:npm_config_cache = $paths.Npm
    $env:EXPO_HOME = $paths.Expo
    $env:TEMP = $paths.GradleTemp
    $env:TMP = $paths.GradleTemp

    Write-Host ("[OK] Pasta base dos arquivos gerados: {0}" -f $paths.Base) -ForegroundColor Green
    Write-Host ("Cache Gradle : {0}" -f $paths.Gradle)
    Write-Host ("Cache npm    : {0}" -f $paths.Npm)
    Write-Host ("Cache Expo   : {0}" -f $paths.Expo)
    Write-Host ("Temp. Gradle : {0}" -f $paths.GradleTemp)
    Write-Host ("Temp. execucao: {0}" -f $paths.RunTemp)
    Write-Host ("Limite cache : {0}; medicao a cada {1} hora(s)" -f (Format-ByteSize $script:physicalWorkspaceMaxBytes), $script:physicalWorkspaceQuotaHours)
}

function Sync-BuildLockfileBackToSource {
    if ([string]::Equals($mobileRoot, $sourceMobileRoot, [StringComparison]::OrdinalIgnoreCase)) { return }
    $buildLock = Join-Path $mobileRoot 'package-lock.json'
    $sourceLock = Join-Path $sourceMobileRoot 'package-lock.json'
    if (-not (Test-Path -LiteralPath $buildLock -PathType Leaf)) { return }
    $buildHash = (Get-FileHash -LiteralPath $buildLock -Algorithm SHA256).Hash
    $sourceHash = if (Test-Path -LiteralPath $sourceLock -PathType Leaf) { (Get-FileHash -LiteralPath $sourceLock -Algorithm SHA256).Hash } else { '' }
    if ($buildHash -eq $sourceHash) { return }
    Copy-Item -LiteralPath $buildLock -Destination $sourceLock -Force
    Write-Host ("[OK] package-lock.json sincronizado de volta para o projeto original: {0}" -f $sourceLock) -ForegroundColor Green
}


function Clear-NativeCxxCaches {
    param([string]$Reason = 'manutencao do workspace')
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
    if ($removed -gt 0) {
        Write-Host ("[INFO] Residuos nativos CMake removidos apos {0}: {1} pasta(s)." -f $Reason, $removed) -ForegroundColor Yellow
    }
    return $removed
}

function Reset-NativeCxxCachesForPhysicalWorkspace {
    $marker = Join-Path $script:physicalBuildBase 'build-path-schema.txt'
    $schema = 'physical-workspace-v1'
    $current = if (Test-Path -LiteralPath $marker -PathType Leaf) { (Get-Content -LiteralPath $marker -Raw -ErrorAction SilentlyContinue).Trim() } else { '' }
    if ($current -eq $schema) { return }

    [void](Clear-NativeCxxCaches 'migrar para o workspace fisico')
    Set-Content -LiteralPath $marker -Value ($schema + "`r`n") -Encoding ASCII
}

function Ensure-ModernNinja {
    param([string]$AndroidSdk)

    $expectedVersion = '1.13.2'
    $expectedSha256 = '07fc8261b42b20e71d1720b39068c2e14ffcee6396b76fb7a795fb460b78dc65'
    $downloadUrl = 'https://github.com/ninja-build/ninja/releases/download/v1.13.2/ninja-win.zip'
    $toolDir = Join-Path $script:physicalBuildBase 'tools\ninja\1.13.2'
    $modernNinja = Join-Path $toolDir 'ninja.exe'

    if (-not (Test-Path -LiteralPath $modernNinja -PathType Leaf)) {
        New-Item -ItemType Directory -Force -Path $toolDir | Out-Null
        $zip = Join-Path $script:physicalRunTemp 'ninja-win-1.13.2.zip'
        Write-Host '[INFO] Ninja 1.13.2 ainda nao esta no cache dedicado; baixando uma unica vez...' -ForegroundColor Yellow
        $previousProtocol = [Net.ServicePointManager]::SecurityProtocol
        try {
            [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
            Invoke-WebRequest -UseBasicParsing -Uri $downloadUrl -OutFile $zip
        } finally {
            [Net.ServicePointManager]::SecurityProtocol = $previousProtocol
        }
        $hash = (Get-FileHash -LiteralPath $zip -Algorithm SHA256).Hash.ToLowerInvariant()
        if ($hash -ne $expectedSha256) {
            Remove-Item -LiteralPath $zip -Force -ErrorAction SilentlyContinue
            throw ("Checksum do Ninja 1.13.2 invalido. Esperado {0}; recebido {1}." -f $expectedSha256, $hash)
        }
        Expand-Archive -LiteralPath $zip -DestinationPath $toolDir -Force
        Remove-Item -LiteralPath $zip -Force -ErrorAction SilentlyContinue
    }

    if (-not (Test-Path -LiteralPath $modernNinja -PathType Leaf)) { throw 'Ninja 1.13.2 nao foi preparado corretamente.' }
    $modernVersion = (& $modernNinja --version 2>$null | Select-Object -First 1).Trim()
    if ($modernVersion -ne $expectedVersion) { throw ("Ninja dedicado invalido: versao {0}." -f $modernVersion) }
    Write-Host ("[OK] Ninja moderno reutilizado: {0} ({1})" -f $modernNinja, $modernVersion) -ForegroundColor Green

    $sdkNinja = Join-Path $AndroidSdk 'cmake\3.22.1\bin\ninja.exe'
    if (-not (Test-Path -LiteralPath $sdkNinja -PathType Leaf)) {
        $sdkNinja = Get-ChildItem -LiteralPath (Join-Path $AndroidSdk 'cmake') -Filter 'ninja.exe' -File -Recurse -ErrorAction SilentlyContinue |
            Sort-Object FullName -Descending | Select-Object -ExpandProperty FullName -First 1
    }
    if (-not $sdkNinja -or -not (Test-Path -LiteralPath $sdkNinja -PathType Leaf)) {
        throw 'Ninja do CMake do Android SDK nao foi encontrado.'
    }

    $sdkVersion = (& $sdkNinja --version 2>$null | Select-Object -First 1).Trim()
    if ($sdkVersion -eq $expectedVersion) {
        Write-Host ("[OK] Ninja do Android SDK ja esta em {0}." -f $expectedVersion) -ForegroundColor Green
        return
    }

    $backup = Join-Path $script:physicalRunTemp 'ninja-sdk-original.exe'
    Copy-Item -LiteralPath $sdkNinja -Destination $backup -Force
    Copy-Item -LiteralPath $modernNinja -Destination $sdkNinja -Force
    $appliedVersion = (& $sdkNinja --version 2>$null | Select-Object -First 1).Trim()
    if ($appliedVersion -ne $expectedVersion) {
        Copy-Item -LiteralPath $backup -Destination $sdkNinja -Force -ErrorAction SilentlyContinue
        throw 'Nao foi possivel ativar o Ninja moderno no CMake do Android SDK.'
    }
    $script:ninjaReplacement = [pscustomobject]@{ Target = $sdkNinja; Backup = $backup; OriginalVersion = $sdkVersion }
    Write-Host ("[INFO] Ninja do Android SDK atualizado temporariamente: {0} -> {1}" -f $sdkVersion, $expectedVersion) -ForegroundColor Yellow
}

function Restore-AndroidSdkNinja {
    if ($null -eq $script:ninjaReplacement) { return }
    $targetProperty = Find-PSObjectProperty $script:ninjaReplacement 'Target'
    $backupProperty = Find-PSObjectProperty $script:ninjaReplacement 'Backup'
    if ($null -eq $targetProperty -or $null -eq $backupProperty) { return }
    $target = [string]$targetProperty.Value
    $backup = [string]$backupProperty.Value
    if ($target -and $backup -and (Test-Path -LiteralPath $backup -PathType Leaf)) {
        Copy-Item -LiteralPath $backup -Destination $target -Force -ErrorAction SilentlyContinue
        if (Test-Path -LiteralPath $target -PathType Leaf) {
            Write-Host ("[INFO] Ninja original do Android SDK restaurado: {0}" -f $target) -ForegroundColor DarkGray
        }
    }
    $script:ninjaReplacement = $null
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

function Convert-AndroidSdkLocalPropertyValue {
    param([string]$Value)
    if ([string]::IsNullOrWhiteSpace($Value)) { return '' }
    $normalized = $Value.Trim().Trim('"').Trim("'")
    $normalized = $normalized.Replace('\:', ':').Replace('\\', '\')
    return [Environment]::ExpandEnvironmentVariables($normalized)
}

function Get-AndroidSdkFromLocalProperties {
    param([string]$FilePath)
    if ([string]::IsNullOrWhiteSpace($FilePath) -or -not (Test-Path -LiteralPath $FilePath -PathType Leaf)) { return '' }
    foreach ($line in @(Get-Content -LiteralPath $FilePath -ErrorAction SilentlyContinue)) {
        if ($line -match '^\s*sdk\.dir\s*=\s*(.+?)\s*$') {
            return (Convert-AndroidSdkLocalPropertyValue $Matches[1])
        }
    }
    return ''
}

function Test-AndroidSdkRoot {
    param([string]$Path)
    if ([string]::IsNullOrWhiteSpace($Path) -or -not (Test-Path -LiteralPath $Path -PathType Container)) { return $false }
    foreach ($marker in @('platforms','build-tools','platform-tools','cmdline-tools','ndk')) {
        if (Test-Path -LiteralPath (Join-Path $Path $marker) -PathType Container) { return $true }
    }
    return $false
}

function Resolve-AndroidSdk {
    $candidates = @()
    $candidates += [pscustomobject]@{ Path = $env:ANDROID_HOME; Source = 'ANDROID_HOME da sessao' }
    $candidates += [pscustomobject]@{ Path = $env:ANDROID_SDK_ROOT; Source = 'ANDROID_SDK_ROOT da sessao' }
    $candidates += [pscustomobject]@{ Path = [Environment]::GetEnvironmentVariable('ANDROID_HOME', 'User'); Source = 'ANDROID_HOME do usuario' }
    $candidates += [pscustomobject]@{ Path = [Environment]::GetEnvironmentVariable('ANDROID_SDK_ROOT', 'User'); Source = 'ANDROID_SDK_ROOT do usuario' }
    $candidates += [pscustomobject]@{ Path = [Environment]::GetEnvironmentVariable('ANDROID_HOME', 'Machine'); Source = 'ANDROID_HOME do Windows' }
    $candidates += [pscustomobject]@{ Path = [Environment]::GetEnvironmentVariable('ANDROID_SDK_ROOT', 'Machine'); Source = 'ANDROID_SDK_ROOT do Windows' }

    if (Test-Path -LiteralPath $androidSdkPathMarker -PathType Leaf) {
        $candidates += [pscustomobject]@{ Path = (Get-Content -LiteralPath $androidSdkPathMarker -Raw -ErrorAction SilentlyContinue).Trim(); Source = 'ultimo SDK aprovado pelo PRUMO' }
    }

    foreach ($propertiesFile in @(
        (Join-Path $sourceMobileRoot 'android\local.properties'),
        (Join-Path $script:androidBuildDir 'local.properties')
    )) {
        $fromProperties = Get-AndroidSdkFromLocalProperties $propertiesFile
        if ($fromProperties) {
            $candidates += [pscustomobject]@{ Path = $fromProperties; Source = ('local.properties em {0}' -f $propertiesFile) }
        }
    }

    $adbCommand = Get-Command 'adb.exe' -ErrorAction SilentlyContinue
    if ($adbCommand -and $adbCommand.Source) {
        $platformTools = Split-Path -Parent $adbCommand.Source
        $candidates += [pscustomobject]@{ Path = (Split-Path -Parent $platformTools); Source = 'adb encontrado no PATH' }
    }

    if ($env:LOCALAPPDATA) {
        $candidates += [pscustomobject]@{ Path = (Join-Path $env:LOCALAPPDATA 'Android\Sdk'); Source = 'pasta padrao do Android Studio' }
    }
    if ($env:USERPROFILE) {
        $candidates += [pscustomobject]@{ Path = (Join-Path $env:USERPROFILE 'AppData\Local\Android\Sdk'); Source = 'perfil do Windows' }
        $candidates += [pscustomobject]@{ Path = (Join-Path $env:USERPROFILE 'Android\Sdk'); Source = 'Android\Sdk no perfil do Windows' }
    }

    try {
        foreach ($drive in @([System.IO.DriveInfo]::GetDrives() | Where-Object { $_.DriveType -eq [System.IO.DriveType]::Fixed -and $_.IsReady })) {
            foreach ($relative in @(
                'Android\Sdk',
                'AndroidSDK',
                'Sdk',
                'DadosDesenvolvimento\Android\Sdk',
                'DadosDesenvolvimento\Sdk',
                'Desenvolvimento\Android\Sdk',
                'MobileApp\Android\Sdk'
            )) {
                $candidates += [pscustomobject]@{ Path = (Join-Path $drive.RootDirectory.FullName $relative); Source = ('caminho comum em {0}' -f $drive.Name) }
            }
        }
    } catch {
        Write-Host ('[INFO] Nao foi possivel enumerar todos os discos para procurar o Android SDK: {0}' -f $_.Exception.Message) -ForegroundColor DarkGray
    }

    $seen = @{}
    $checked = New-Object System.Collections.Generic.List[string]
    foreach ($entry in $candidates) {
        $candidate = [string]$entry.Path
        if ([string]::IsNullOrWhiteSpace($candidate)) { continue }
        $candidate = [Environment]::ExpandEnvironmentVariables($candidate.Trim().Trim('"'))
        $key = $candidate.TrimEnd('\').ToLowerInvariant()
        if ($seen.ContainsKey($key)) { continue }
        $seen[$key] = $true
        $checked.Add($candidate)

        if (Test-AndroidSdkRoot $candidate) {
            $resolved = (Resolve-Path -LiteralPath $candidate).Path
            New-Item -ItemType Directory -Force -Path $shortBuildStateDir | Out-Null
            Set-Content -LiteralPath $androidSdkPathMarker -Value ($resolved + "`r`n") -Encoding ASCII
            Write-Host ('[OK] Android SDK localizado: {0} ({1})' -f $resolved, $entry.Source) -ForegroundColor Green
            return $resolved
        }
    }

    $summary = if ($checked.Count -gt 0) { ($checked | Select-Object -First 12) -join '; ' } else { 'nenhum caminho candidato disponivel' }
    throw ("Android SDK nao localizado. Caminhos verificados: {0}. Abra Android Studio > SDK Manager uma vez ou informe ANDROID_HOME; o PRUMO lembrara automaticamente o caminho aprovado nas proximas publicacoes." -f $summary)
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
        # Expo, Codegen, Gradle, CMake e Ninja trabalham sobre a mesma copia fisica
        # curta em <drive>:\MobileApp\PRUMO\build. Nao existe junction nem SUBST.
        Invoke-Native '[1/2] Gerando/atualizando o projeto Android nativo' $NpxCommand @('expo', 'prebuild', '--clean', '--platform', 'android', '--no-install') $script:androidBuildMobileRoot
        Write-Host ("[OK] Expo prebuild e Gradle alinhados no workspace fisico: {0}." -f $script:androidBuildMobileRoot) -ForegroundColor Green
        Save-NativeProjectFingerprint
    }

    $prepareArgs = @((Join-Path $projectRoot 'scripts\prepare_android_local_build.mjs'), '--mobile-root', $mobileRoot)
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

    # Remove aliases antigos com seguranca antes da limpeza externa.
    Remove-LegacyPrumoSubstMappings
    Remove-LegacyPrumoBuildJunction

    $paths = Get-PhysicalAndroidBuildPaths
    $sourcePaths = @(
        (Join-Path $sourceMobileRoot '.expo'),
        $distDir,
        (Join-Path $sourceMobileRoot 'android\.gradle'),
        (Join-Path $sourceMobileRoot 'android\build'),
        (Join-Path $sourceMobileRoot 'android\app\build')
    )
    foreach ($path in $sourcePaths) {
        if (Test-Path -LiteralPath $path) {
            Remove-Item -LiteralPath $path -Recurse -Force
            Write-Host ("Removido: {0}" -f $path)
        }
    }

    if (Test-Path -LiteralPath $paths.Base -PathType Container) {
        Remove-Item -LiteralPath $paths.Base -Recurse -Force
        Write-Host ("Removido ambiente fisico Android: {0}" -f $paths.Base)
    }

    if (Test-Path -LiteralPath $logDir) {
        Get-ChildItem -LiteralPath $logDir -Filter '*.log' -File -ErrorAction SilentlyContinue |
            Where-Object { $_.FullName -ne $logFile } |
            Remove-Item -Force -ErrorAction SilentlyContinue
    }
    Write-Host 'Preservados: codigo-fonte, package-lock.json, node_modules do projeto, .env, assinatura Android e configuracoes.' -ForegroundColor Green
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
    $sourcePackageConfig = Get-Content -LiteralPath (Join-Path $sourceMobileRoot 'package.json') -Raw | ConvertFrom-Json
    $sourceAppConfig = Get-Content -LiteralPath (Join-Path $sourceMobileRoot 'app.json') -Raw | ConvertFrom-Json
    $mobilePackageVersion = [string]$sourcePackageConfig.version
    $mobileAppVersion = [string]$sourceAppConfig.expo.version
    $versionCode = [int]$sourceAppConfig.expo.android.versionCode
    $iosBuildNumber = [string]$sourceAppConfig.expo.ios.buildNumber
    if ($mobilePackageVersion -ne $version -or $mobileAppVersion -ne $version) {
        throw ("Versoes inconsistentes antes do build: VERSION={0}, package.json={1}, app.json={2}. Atualize a base por completo antes de compilar." -f $version, $mobilePackageVersion, $mobileAppVersion)
    }
    if ($versionCode -lt 1 -or $iosBuildNumber -ne [string]$versionCode) {
        throw ("Build Mobile inconsistente antes do build: Android={0}, iOS={1}." -f $versionCode, $iosBuildNumber)
    }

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

    $usesPhysicalAndroidWorkspace = ($BuildType -in @('check','debug','release','publish','studio'))
    if ($usesPhysicalAndroidWorkspace) {
        Write-Host '[FAST] Preparando workspace Android curto; verificacoes pesadas possuem limite de tempo.' -ForegroundColor DarkGray
        Initialize-PhysicalAndroidBuildWorkspace
    }

    Ensure-MobileDependencies $npmCommand
    Sync-BuildLockfileBackToSource
    if ($usesPhysicalAndroidWorkspace) {
        if ($script:dependenciesChanged) { [void](Clear-NativeCxxCaches 'atualizar dependencias') }
        Reset-NativeCxxCachesForPhysicalWorkspace
    }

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
        if ($usesPhysicalAndroidWorkspace) { Ensure-ModernNinja $androidSdk }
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
                & powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File $diag -BaseUrl 'https://noprumo.megaonline.app.br' -ExpectedVersion $version -ExpectedBuild $versionCode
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
            Invoke-Native 'Preparar pacote de atualizacao' $nodeCommand @((Join-Path $projectRoot 'scripts\prepare_mobile_distribution.mjs'), $artifact, $version, [string]$versionCode) $projectRoot
            $publisher = Join-Path $projectRoot 'scripts\publish-mobile-hostinger.ps1'
            if (-not (Test-Path -LiteralPath $publisher)) { throw 'Publicador Hostinger nao encontrado.' }

            $publishAction = if ($apiAligned) { 'publish' } else { 'stage' }
            & powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File $publisher -Action $publishAction
            if ($LASTEXITCODE -ne 0) {
                Write-Host ''
                Write-Host '[INFO] O APK e o pacote em dist\mobile foram preservados.' -ForegroundColor Yellow
                Write-Host '[INFO] Corrija/teste o canal Hostinger e publique novamente SEM recompilar:' -ForegroundColor Yellow
                Write-Host '  PRUMO.bat mobile hostinger-test' -ForegroundColor Cyan
                Write-Host '  PRUMO.bat mobile hostinger-publish' -ForegroundColor Cyan
                throw ("Publicacao Hostinger falhou com codigo {0}." -f $LASTEXITCODE)
            }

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
    try { Restore-AndroidSdkNinja } catch { Write-Warning ("Falha ao restaurar Ninja original: {0}" -f $_.Exception.Message) }
    try { Remove-PhysicalRunTemp } catch { Write-Warning ("Falha ao limpar temporarios descartaveis: {0}" -f $_.Exception.Message) }
    if ($transcriptStarted) {
        try { Stop-Transcript | Out-Null } catch { }
    }
}
