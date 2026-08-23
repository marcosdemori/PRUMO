param(
    [ValidateSet('configure', 'test', 'generate', 'ensure')]
    [string]$Action = 'test'
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$persistentDir = Join-Path $env:USERPROFILE '.prumo\android'
$persistentEnv = Join-Path $persistentDir 'signing.env'
$defaultKeyFile = Join-Path $persistentDir 'prumo-release.jks'

function Read-EnvFile {
    param([string]$Path)
    $result = @{}
    if (-not (Test-Path -LiteralPath $Path)) { return $result }
    foreach ($raw in [IO.File]::ReadAllLines($Path, [Text.Encoding]::UTF8)) {
        $line = $raw.Trim()
        if (-not $line -or $line.StartsWith('#')) { continue }
        if ($line -notmatch '^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$') { continue }
        $name = $Matches[1]
        $value = $Matches[2].Trim()
        if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
            $value = $value.Substring(1, $value.Length - 2).Replace('\"', '"')
        }
        $result[$name] = $value
    }
    return $result
}

function Get-Value {
    param([hashtable]$Config, [string]$Name, [string]$Default = '')
    if ($Config.ContainsKey($Name)) {
        $value = [string]$Config[$Name]
        if (-not [string]::IsNullOrWhiteSpace($value)) { return $value.Trim() }
    }
    return $Default
}

function Escape-EnvValue {
    param([string]$Value)
    if ($Value -match '^[A-Za-z0-9_./:\\@,+\-=]+$') { return $Value }
    return '"' + $Value.Replace('"', '\"') + '"'
}

function Save-Config {
    param([string]$File, [string]$StorePassword, [string]$Alias, [string]$KeyPassword)
    New-Item -ItemType Directory -Path $persistentDir -Force | Out-Null
    $lines = @(
        '# PRUMO Android signing - keep this file private and backed up.',
        ('PRUMO_MOBILE_KEYSTORE_FILE=' + (Escape-EnvValue $File)),
        ('PRUMO_MOBILE_KEYSTORE_PASSWORD=' + (Escape-EnvValue $StorePassword)),
        ('PRUMO_MOBILE_KEY_ALIAS=' + (Escape-EnvValue $Alias)),
        ('PRUMO_MOBILE_KEY_PASSWORD=' + (Escape-EnvValue $KeyPassword))
    )
    [IO.File]::WriteAllLines($persistentEnv, $lines, (New-Object System.Text.UTF8Encoding($false)))
    try {
        & icacls.exe $persistentEnv /inheritance:r /grant:r ("{0}:(R,W)" -f $env:USERNAME) *> $null
    } catch { }
}

function Read-SecretText {
    param([string]$Prompt, [string]$Existing = '', [switch]$AllowEmpty)
    $label = if ($Existing) { "$Prompt (Enter mantem a senha ja configurada)" } else { $Prompt }
    $secure = Read-Host $label -AsSecureString
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try {
        $plain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
    } finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
    }
    if ([string]::IsNullOrEmpty($plain) -and $Existing) { return $Existing }
    if (-not $AllowEmpty -and [string]::IsNullOrEmpty($plain)) { throw "$Prompt nao pode ficar vazio." }
    return $plain
}

function Prompt-Value {
    param([string]$Prompt, [string]$Existing = '')
    $suffix = if ($Existing) { " [$Existing]" } else { '' }
    $value = Read-Host "$Prompt$suffix"
    if ([string]::IsNullOrWhiteSpace($value)) { return $Existing }
    return $value.Trim()
}

function Resolve-KeystorePath {
    param([string]$Path)
    if ([string]::IsNullOrWhiteSpace($Path)) { return '' }
    $expanded = [Environment]::ExpandEnvironmentVariables($Path.Trim().Trim('"'))
    if ([IO.Path]::IsPathRooted($expanded)) { return [IO.Path]::GetFullPath($expanded) }
    return [IO.Path]::GetFullPath((Join-Path $root $expanded))
}

function Resolve-Keytool {
    $candidates = New-Object System.Collections.Generic.List[string]
    $command = Get-Command 'keytool.exe' -ErrorAction SilentlyContinue
    if ($command) { $candidates.Add($command.Source) }
    if ($env:JAVA_HOME) { $candidates.Add((Join-Path $env:JAVA_HOME 'bin\keytool.exe')) }
    foreach ($base in @($env:ProgramFiles, ${env:ProgramFiles(x86)}, $env:LOCALAPPDATA)) {
        if (-not $base) { continue }
        $candidates.Add((Join-Path $base 'Android\Android Studio\jbr\bin\keytool.exe'))
        $candidates.Add((Join-Path $base 'Programs\Android Studio\jbr\bin\keytool.exe'))
    }
    foreach ($candidate in ($candidates | Select-Object -Unique)) {
        if ($candidate -and (Test-Path -LiteralPath $candidate -PathType Leaf)) { return $candidate }
    }
    throw 'keytool.exe nao encontrado. Instale/configure um JDK 17 ou superior ou o Android Studio.'
}

function New-RandomPassword {
    $bytes = New-Object byte[] 24
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $rng.GetBytes($bytes)
    } finally {
        $rng.Dispose()
    }
    return ([BitConverter]::ToString($bytes)).Replace('-', '').ToLowerInvariant()
}

function Invoke-KeytoolCaptured {
    param([string]$Keytool, [string[]]$Arguments)
    $previousPreference = $ErrorActionPreference
    try {
        # Windows PowerShell 5.1 transforma stderr de executaveis nativos em ErrorRecord.
        # Durante o keytool, capturamos stdout/stderr e decidimos pelo exit code para evitar
        # excecoes vazias ou pouco uteis no assistente de assinatura.
        $ErrorActionPreference = 'Continue'
        $output = @(& $Keytool @Arguments 2>&1 | ForEach-Object { [string]$_ })
        $exitCode = $LASTEXITCODE
    } finally {
        $ErrorActionPreference = $previousPreference
    }
    return [pscustomobject]@{
        ExitCode = [int]$exitCode
        Output = (($output | Where-Object { -not [string]::IsNullOrWhiteSpace($_) }) -join [Environment]::NewLine).Trim()
    }
}

function Format-KeytoolDetail {
    param([string]$Output)
    if ([string]::IsNullOrWhiteSpace($Output)) { return '' }
    $lines = @($Output -split "`r?`n" | Where-Object { -not [string]::IsNullOrWhiteSpace($_) } | Select-Object -First 4)
    if ($lines.Count -eq 0) { return '' }
    return ' Detalhe: ' + ($lines -join ' | ')
}

function Test-Values {
    param([string]$File, [string]$StorePassword, [string]$Alias, [string]$KeyPassword)
    $keytool = Resolve-Keytool
    if (-not (Test-Path -LiteralPath $File -PathType Leaf)) { throw "Keystore nao encontrado: $File" }
    if ([string]::IsNullOrWhiteSpace($Alias)) { throw 'Alias da chave nao informado.' }
    if ([string]::IsNullOrEmpty($StorePassword)) { throw 'Senha do keystore nao informada.' }
    if ([string]::IsNullOrEmpty($KeyPassword)) { throw 'Senha da chave nao informada.' }

    $oldStore = [Environment]::GetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', 'Process')
    $oldKey = [Environment]::GetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', 'Process')
    $oldDest = [Environment]::GetEnvironmentVariable('PRUMO_ANDROID_DESTPASS_TEMP', 'Process')
    $testFile = Join-Path ([IO.Path]::GetTempPath()) ("prumo-signing-test-{0}.p12" -f [Guid]::NewGuid().ToString('N'))
    try {
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', $StorePassword, 'Process')
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', $KeyPassword, 'Process')

        # 1. Valida arquivo + senha do keystore sem depender do alias.
        $storeCheck = Invoke-KeytoolCaptured $keytool @(
            '-list', '-keystore', $File,
            '-storepass:env', 'PRUMO_ANDROID_STOREPASS_TEMP'
        )
        if ($storeCheck.ExitCode -ne 0) {
            throw ('Nao foi possivel abrir a keystore com a senha informada. Confira a SENHA DO KEYSTORE.' + (Format-KeytoolDetail $storeCheck.Output))
        }

        # 2. Valida o alias separadamente para a mensagem apontar o campo correto.
        $aliasCheck = Invoke-KeytoolCaptured $keytool @(
            '-list', '-keystore', $File,
            '-alias', $Alias,
            '-storepass:env', 'PRUMO_ANDROID_STOREPASS_TEMP'
        )
        if ($aliasCheck.ExitCode -ne 0) {
            throw ("O alias '$Alias' nao foi encontrado ou nao pode ser lido nessa keystore. Confira o KEY ALIAS exibido pelo EAS." + (Format-KeytoolDetail $aliasCheck.Output))
        }

        # 3. Importa apenas a chave selecionada para um PKCS12 temporario. Isso nao altera
        # a keystore original e confirma de verdade a senha privada da chave/alias.
        $destPassword = New-RandomPassword
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_DESTPASS_TEMP', $destPassword, 'Process')
        $keyCheck = Invoke-KeytoolCaptured $keytool @(
            '-importkeystore',
            '-srckeystore', $File,
            '-srcalias', $Alias,
            '-srcstorepass:env', 'PRUMO_ANDROID_STOREPASS_TEMP',
            '-srckeypass:env', 'PRUMO_ANDROID_KEYPASS_TEMP',
            '-destkeystore', $testFile,
            '-deststoretype', 'PKCS12',
            '-deststorepass:env', 'PRUMO_ANDROID_DESTPASS_TEMP',
            '-destkeypass:env', 'PRUMO_ANDROID_DESTPASS_TEMP',
            '-noprompt'
        )
        if ($keyCheck.ExitCode -ne 0) {
            throw ('A keystore e o alias foram encontrados, mas a SENHA DA CHAVE/ALIAS nao foi aceita.' + (Format-KeytoolDetail $keyCheck.Output))
        }
    } finally {
        Remove-Item -LiteralPath $testFile -Force -ErrorAction SilentlyContinue
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', $oldStore, 'Process')
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', $oldKey, 'Process')
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_DESTPASS_TEMP', $oldDest, 'Process')
    }
}

function Copy-KeystoreToPersistentStorage {
    param([string]$SourceFile)
    New-Item -ItemType Directory -Path $persistentDir -Force | Out-Null
    $source = [IO.Path]::GetFullPath($SourceFile)
    $default = [IO.Path]::GetFullPath($defaultKeyFile)
    if ([string]::Equals($source, $default, [StringComparison]::OrdinalIgnoreCase)) { return $default }

    $destination = $default
    if (Test-Path -LiteralPath $destination -PathType Leaf) {
        $sourceHash = (Get-FileHash -LiteralPath $source -Algorithm SHA256).Hash
        $destHash = (Get-FileHash -LiteralPath $destination -Algorithm SHA256).Hash
        if ($sourceHash -eq $destHash) { return $destination }
        $destination = Join-Path $persistentDir ("prumo-release-imported-{0}.jks" -f (Get-Date -Format 'yyyyMMdd-HHmmss'))
    }

    Copy-Item -LiteralPath $source -Destination $destination -Force
    try {
        & icacls.exe $destination /inheritance:r /grant:r ("{0}:(R,W)" -f $env:USERNAME) *> $null
    } catch { }
    Write-Host ("[OK] Keystore preservada fora do projeto em {0}." -f $destination) -ForegroundColor Green
    return $destination
}

function Write-BackupNote {
    param([string]$File, [string]$Alias)
    $backupNote = Join-Path $persistentDir 'LEIA-ME-BACKUP-ASSINATURA.txt'
    @(
        'PRUMO - CHAVE DE ASSINATURA ANDROID',
        '',
        'Faca backup seguro de TODO o diretorio .prumo\android, principalmente:',
        ('- ' + $File),
        ('- ' + $persistentEnv),
        '',
        'Sem a mesma chave e as senhas nao sera possivel publicar atualizacoes compativeis com APKs ja instalados.',
        'Nao copie estes arquivos para o projeto, Git, e-mail ou armazenamento publico.',
        '',
        ('Alias: ' + $Alias)
    ) | Set-Content -LiteralPath $backupNote -Encoding UTF8
    Write-Host ("[IMPORTANTE] Faca backup seguro de {0}." -f $persistentDir) -ForegroundColor Yellow
    Write-Host ("Instrucoes: {0}" -f $backupNote) -ForegroundColor DarkGray
}

function Test-PersistedConfig {
    if (-not (Test-Path -LiteralPath $persistentEnv)) {
        throw "Assinatura Android ainda nao configurada. Arquivo esperado: $persistentEnv"
    }
    $config = Read-EnvFile $persistentEnv
    $file = Resolve-KeystorePath (Get-Value $config 'PRUMO_MOBILE_KEYSTORE_FILE')
    $storePassword = Get-Value $config 'PRUMO_MOBILE_KEYSTORE_PASSWORD'
    $alias = Get-Value $config 'PRUMO_MOBILE_KEY_ALIAS'
    $keyPassword = Get-Value $config 'PRUMO_MOBILE_KEY_PASSWORD'
    Test-Values $file $storePassword $alias $keyPassword
    Write-Host '[OK] Assinatura Android valida e reutilizavel.' -ForegroundColor Green
    Write-Host ("Arquivo : {0}" -f $file)
    Write-Host ("Alias   : {0}" -f $alias)
    Write-Host ("Config  : {0}" -f $persistentEnv)
}

function Configure-ExistingKey {
    [void](Resolve-Keytool)
    $current = Read-EnvFile $persistentEnv
    Write-Host 'CONFIGURAR ASSINATURA ANDROID EXISTENTE' -ForegroundColor Cyan
    Write-Host 'Use a MESMA chave que assinou qualquer APK que precisa receber atualizacao sem desinstalar.' -ForegroundColor Yellow
    Write-Host 'Se o APK anterior foi assinado pelo EAS, exporte a keystore do EAS e informe-a aqui.' -ForegroundColor Yellow
    Write-Host ''
    $file = Resolve-KeystorePath (Prompt-Value 'Caminho completo do .jks/.keystore' (Get-Value $current 'PRUMO_MOBILE_KEYSTORE_FILE'))
    if (-not $file -or -not (Test-Path -LiteralPath $file -PathType Leaf)) { throw "Keystore nao encontrado: $file" }
    $alias = Prompt-Value 'Alias da chave' (Get-Value $current 'PRUMO_MOBILE_KEY_ALIAS')
    $storePassword = Read-SecretText 'Senha do keystore' (Get-Value $current 'PRUMO_MOBILE_KEYSTORE_PASSWORD')
    $keyPassword = Read-SecretText 'Senha da chave/alias' (Get-Value $current 'PRUMO_MOBILE_KEY_PASSWORD')
    Write-Host ''
    Write-Host '[INFO] Validando arquivo, senha do keystore, alias e senha da chave...' -ForegroundColor DarkGray
    Test-Values $file $storePassword $alias $keyPassword
    $persistentFile = Copy-KeystoreToPersistentStorage $file
    Save-Config $persistentFile $storePassword $alias $keyPassword
    Write-Host ("[OK] Assinatura salva fora do projeto em {0}." -f $persistentEnv) -ForegroundColor Green
    Write-BackupNote $persistentFile $alias
    Test-PersistedConfig
}

function New-AutomaticOfficialKey {
    $keytool = Resolve-Keytool
    New-Item -ItemType Directory -Path $persistentDir -Force | Out-Null
    if (Test-Path -LiteralPath $persistentEnv) {
        throw "Ja existe configuracao de assinatura em $persistentEnv. Ela nao sera substituida automaticamente."
    }
    if (Test-Path -LiteralPath $defaultKeyFile) {
        throw "Ja existe uma keystore em $defaultKeyFile sem configuracao correspondente. Por seguranca ela nao sera sobrescrita. Use PRUMO.bat mobile signing para recupera-la."
    }

    $alias = 'prumo'
    $password = New-RandomPassword
    $oldStore = [Environment]::GetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', 'Process')
    $oldKey = [Environment]::GetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', 'Process')
    try {
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', $password, 'Process')
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', $password, 'Process')
        & $keytool -genkeypair -v -keystore $defaultKeyFile -alias $alias -storetype JKS -keyalg RSA -keysize 4096 -validity 10000 -dname 'CN=PRUMO, O=PRUMO, C=BR' -storepass:env PRUMO_ANDROID_STOREPASS_TEMP -keypass:env PRUMO_ANDROID_KEYPASS_TEMP
        if ($LASTEXITCODE -ne 0) { throw "keytool falhou com codigo $LASTEXITCODE." }
    } finally {
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', $oldStore, 'Process')
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', $oldKey, 'Process')
    }

    Test-Values $defaultKeyFile $password $alias $password
    Save-Config $defaultKeyFile $password $alias $password
    Write-Host ''
    Write-Host '[OK] Primeira chave oficial do PRUMO criada automaticamente.' -ForegroundColor Green
    Write-Host ("Arquivo : {0}" -f $defaultKeyFile)
    Write-Host ("Config  : {0}" -f $persistentEnv)
    Write-Host '[SEGURANCA] As senhas foram geradas automaticamente e nao sao exibidas no console.' -ForegroundColor DarkGray
    Write-BackupNote $defaultKeyFile $alias
    Test-PersistedConfig
}

function New-InteractiveKey {
    $keytool = Resolve-Keytool
    Write-Host 'CRIAR NOVA CHAVE DE ASSINATURA ANDROID' -ForegroundColor Yellow
    Write-Host 'ATENCAO: use isto somente se NAO existir uma chave anterior.' -ForegroundColor Yellow
    Write-Host 'Trocar a chave impede instalar a nova versao por cima de um APK assinado por outra chave.' -ForegroundColor Yellow
    Write-Host ''
    $confirmation = Read-Host 'Digite CRIAR CHAVE NOVA para continuar'
    if ($confirmation -cne 'CRIAR CHAVE NOVA') {
        Write-Host 'Operacao cancelada.'
        exit 2
    }

    New-Item -ItemType Directory -Path $persistentDir -Force | Out-Null
    $file = Resolve-KeystorePath (Prompt-Value 'Caminho da nova chave' $defaultKeyFile)
    if (Test-Path -LiteralPath $file) { throw "O arquivo ja existe e nao sera sobrescrito: $file" }
    $alias = Prompt-Value 'Alias da chave' 'prumo'
    $storePassword = Read-SecretText 'Crie a senha do keystore'
    if ($storePassword.Length -lt 8) { throw 'Use uma senha do keystore com pelo menos 8 caracteres.' }
    $keyPassword = Read-SecretText 'Crie a senha da chave/alias (Enter = mesma senha)' -AllowEmpty
    if ([string]::IsNullOrEmpty($keyPassword)) { $keyPassword = $storePassword }
    if ($keyPassword.Length -lt 8) { throw 'Use uma senha da chave com pelo menos 8 caracteres.' }

    $oldStore = [Environment]::GetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', 'Process')
    $oldKey = [Environment]::GetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', 'Process')
    try {
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', $storePassword, 'Process')
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', $keyPassword, 'Process')
        & $keytool -genkeypair -v -keystore $file -alias $alias -storetype JKS -keyalg RSA -keysize 4096 -validity 10000 -dname 'CN=PRUMO, O=PRUMO, C=BR' -storepass:env PRUMO_ANDROID_STOREPASS_TEMP -keypass:env PRUMO_ANDROID_KEYPASS_TEMP
        if ($LASTEXITCODE -ne 0) { throw "keytool falhou com codigo $LASTEXITCODE." }
    } finally {
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_STOREPASS_TEMP', $oldStore, 'Process')
        [Environment]::SetEnvironmentVariable('PRUMO_ANDROID_KEYPASS_TEMP', $oldKey, 'Process')
    }

    Test-Values $file $storePassword $alias $keyPassword
    Save-Config $file $storePassword $alias $keyPassword
    Write-Host ("[OK] Nova chave criada: {0}" -f $file) -ForegroundColor Green
    Write-BackupNote $file $alias
    Test-PersistedConfig
}

function Ensure-Signing {
    if (Test-Path -LiteralPath $persistentEnv) {
        try {
            Test-PersistedConfig
            Write-Host '[OK] A assinatura permanente ja estava configurada; nenhuma acao adicional foi necessaria.' -ForegroundColor Green
            return
        } catch {
            Write-Host ''
            Write-Host '[ERRO] Existe uma configuracao de assinatura, mas ela esta invalida.' -ForegroundColor Red
            Write-Host '[SEGURANCA] O PRUMO nao vai substitui-la automaticamente.' -ForegroundColor Yellow
            throw
        }
    }

    Write-Host ''
    Write-Host 'PRIMEIRA CONFIGURACAO DA ASSINATURA ANDROID' -ForegroundColor Cyan
    Write-Host 'Isto acontece apenas uma vez neste computador.' -ForegroundColor DarkGray
    Write-Host ''
    Write-Host '[1] Ja existe uma chave anterior/EAS e preciso manter atualizacao sem desinstalar'
    Write-Host '[2] Ainda nao existe chave oficial - criar automaticamente e usar daqui em diante'
    Write-Host '[0] Cancelar'
    Write-Host ''
    $choice = Read-Host 'Escolha uma opcao'

    if ($choice -eq '1') {
        Configure-ExistingKey
        return
    }
    if ($choice -eq '2') {
        Write-Host ''
        Write-Host 'A nova chave sera permanente e ficara fora do projeto em:' -ForegroundColor Yellow
        Write-Host ("  {0}" -f $persistentDir)
        Write-Host 'Se existir um APK antigo assinado por outra chave, ele precisara ser desinstalado UMA VEZ.' -ForegroundColor Yellow
        $confirm = Read-Host 'Criar agora a primeira chave oficial do PRUMO? (S/N)'
        if ($confirm -notmatch '^[sS]$') {
            Write-Host 'Operacao cancelada.'
            exit 2
        }
        New-AutomaticOfficialKey
        return
    }

    Write-Host 'Operacao cancelada.'
    exit 2
}

try {
    if ($Action -eq 'test') {
        if (-not (Test-Path -LiteralPath $persistentEnv)) {
            Write-Host '[INFO] A assinatura Android ainda nao foi configurada neste computador.' -ForegroundColor Yellow
            Write-Host '[INFO] Abrindo o assistente de primeira configuracao para concluir a validacao.' -ForegroundColor DarkGray
            Ensure-Signing
        } else {
            Test-PersistedConfig
        }
        exit 0
    }

    if ($Action -eq 'configure') {
        Configure-ExistingKey
        exit 0
    }

    if ($Action -eq 'generate') {
        New-InteractiveKey
        exit 0
    }

    Ensure-Signing
    exit 0
} catch {
    Write-Host ''
    $message = ''
    if ($null -ne $_.Exception) { $message = [string]$_.Exception.Message }
    if ([string]::IsNullOrWhiteSpace($message)) { $message = [string]$_ }
    if ([string]::IsNullOrWhiteSpace($message)) { $message = 'Falha desconhecida ao validar a assinatura Android.' }
    Write-Host ('[ERRO] ' + $message.Trim()) -ForegroundColor Red
    Write-Host '[INFO] Nenhuma chave existente foi substituida automaticamente.' -ForegroundColor DarkGray
    exit 1
}
