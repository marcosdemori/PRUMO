param(
    [ValidateSet('configure', 'test', 'stage', 'activate', 'publish', 'list')]
    [string]$Action = 'test'
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $root '.env'
$distDir = Join-Path $root 'dist\mobile'
$logDir = Join-Path $root 'storage\logs'
$logFile = Join-Path $logDir 'hostinger-upload.log'
$script:ftpCredential = $null

New-Item -ItemType Directory -Path $logDir -Force | Out-Null

function Write-Log {
    param([string]$Level, [string]$Message)
    $line = '[{0}] [{1}] {2}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $Level, $Message
    Add-Content -LiteralPath $logFile -Value $line -Encoding UTF8
    if ($Level -eq 'ERRO') { Write-Host $line -ForegroundColor Red }
    elseif ($Level -eq 'ATENCAO') { Write-Host $line -ForegroundColor Yellow }
    elseif ($Level -eq 'OK') { Write-Host $line -ForegroundColor Green }
    else { Write-Host $line }
}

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
            $value = $value.Substring(1, $value.Length - 2)
        }
        $result[$name] = $value
    }
    return $result
}

function Load-Config {
    $merged = Read-EnvFile $envFile
    foreach ($entry in [Environment]::GetEnvironmentVariables().GetEnumerator()) {
        if ($entry.Key -is [string] -and $entry.Value -is [string] -and $entry.Value) {
            $merged[$entry.Key] = $entry.Value
        }
    }
    return $merged
}

function Get-ConfigValue {
    param([hashtable]$Config, [string]$Name, [string]$Default = '')
    if ($Config.ContainsKey($Name)) {
        $value = [string]$Config[$Name]
        if (-not [string]::IsNullOrWhiteSpace($value)) { return $value.Trim() }
    }
    return $Default
}

function Upsert-EnvValue {
    param([string]$Name, [string]$Value)
    $lines = New-Object 'System.Collections.Generic.List[string]'
    if (Test-Path -LiteralPath $envFile) {
        foreach ($existing in [IO.File]::ReadAllLines($envFile, [Text.Encoding]::UTF8)) { [void]$lines.Add([string]$existing) }
    } elseif (Test-Path -LiteralPath (Join-Path $root '.env.example')) {
        foreach ($existing in [IO.File]::ReadAllLines((Join-Path $root '.env.example'), [Text.Encoding]::UTF8)) { [void]$lines.Add([string]$existing) }
    }
    $escaped = if ($Value -match '^[A-Za-z0-9_./:@,\-]+$') { $Value } else { '"' + $Value.Replace('"', '\"') + '"' }
    $replacement = "$Name=$escaped"
    $found = $false
    for ($index = 0; $index -lt $lines.Count; $index++) {
        if ($lines[$index] -match ('^\s*' + [regex]::Escape($Name) + '\s*=')) {
            $lines[$index] = $replacement
            $found = $true
            break
        }
    }
    if (-not $found) {
        if ($lines.Count -gt 0 -and $lines[$lines.Count - 1].Trim()) { $lines.Add('') }
        $lines.Add($replacement)
    }
    [IO.File]::WriteAllLines($envFile, $lines, (New-Object System.Text.UTF8Encoding($false)))
}

function Prompt-Value {
    param([string]$Label, [string]$Current = '')
    $suffix = if ($Current) { " [$Current]" } else { '' }
    $value = Read-Host "$Label$suffix"
    if ([string]::IsNullOrWhiteSpace($value)) { return $Current }
    return $value.Trim()
}

function Get-Protocol {
    param([hashtable]$Config)
    $value = (Get-ConfigValue $Config 'PRUMO_HOSTINGER_PROTOCOL').ToLowerInvariant()
    if (-not $value) { $value = (Get-ConfigValue $Config 'PRUMO_HOSTINGER_FTP_PROTOCOL' 'ftp').ToLowerInvariant() }
    if ($value -notin @('ftp', 'ftps', 'sftp')) { throw 'PRUMO_HOSTINGER_PROTOCOL deve ser ftp, ftps ou sftp.' }
    return $value
}

function Get-ReleaseBaseUrl {
    param([hashtable]$Config)
    $value = Get-ConfigValue $Config 'PRUMO_MOBILE_RELEASE_BASE_URL' 'https://updates.prumo.example.com/android/prumo-app'
    $uri = [Uri]$value.TrimEnd('/')
    if ($uri.Scheme -ne 'https') { throw 'PRUMO_MOBILE_RELEASE_BASE_URL deve usar HTTPS.' }
    return $uri.AbsoluteUri.TrimEnd('/')
}

function Get-RemoteDir {
    param([hashtable]$Config)
    if ((Get-Protocol $Config) -eq 'sftp') {
        return (Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_REMOTE_DIR' '/android/prumo-app').TrimEnd('/')
    }
    return (Get-ConfigValue $Config 'PRUMO_HOSTINGER_FTP_REMOTE_DIR' '/android/prumo-app').TrimEnd('/')
}

function Validate-Config {
    param([hashtable]$Config)
    [void](Get-ReleaseBaseUrl $Config)
    $protocol = Get-Protocol $Config
    if ($protocol -eq 'sftp') {
        foreach ($name in @('PRUMO_HOSTINGER_SSH_HOST', 'PRUMO_HOSTINGER_SSH_USER', 'PRUMO_HOSTINGER_SSH_REMOTE_DIR')) {
            if (-not (Get-ConfigValue $Config $name)) { throw "$name nao configurada." }
        }
        $port = [int](Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_PORT' '65002')
        if ($port -lt 1 -or $port -gt 65535) { throw 'Porta SSH invalida.' }
    } else {
        foreach ($name in @('PRUMO_HOSTINGER_FTP_HOST', 'PRUMO_HOSTINGER_FTP_USER', 'PRUMO_HOSTINGER_FTP_REMOTE_DIR')) {
            if (-not (Get-ConfigValue $Config $name)) { throw "$name nao configurada." }
        }
        $port = [int](Get-ConfigValue $Config 'PRUMO_HOSTINGER_FTP_PORT' '21')
        if ($port -lt 1 -or $port -gt 65535) { throw 'Porta FTP invalida.' }
    }
    $remote = Get-RemoteDir $Config
    if (-not $remote.StartsWith('/') -or $remote -eq '/' -or $remote.Contains('..') -or $remote -notmatch '^/[A-Za-z0-9._/-]+$') {
        throw 'Diretorio remoto invalido. Use uma pasta dedicada sem espacos, por exemplo /android/prumo-app.'
    }
}

function Configure-Channel {
    $config = Load-Config
    Write-Host ''
    Write-Host 'CONFIGURAR CANAL HOSTINGER' -ForegroundColor Cyan
    Write-Host 'A senha nunca sera gravada no .env.' -ForegroundColor DarkGray
    $protocol = Prompt-Value 'Protocolo (ftp/ftps/sftp)' (Get-Protocol $config)
    $protocol = $protocol.ToLowerInvariant()
    if ($protocol -notin @('ftp', 'ftps', 'sftp')) { throw 'Protocolo invalido.' }
    Upsert-EnvValue 'PRUMO_HOSTINGER_PROTOCOL' $protocol
    $baseUrl = Prompt-Value 'URL publica do canal' (Get-ReleaseBaseUrl $config)
    Upsert-EnvValue 'PRUMO_MOBILE_RELEASE_BASE_URL' $baseUrl.TrimEnd('/')

    if ($protocol -eq 'sftp') {
        Upsert-EnvValue 'PRUMO_HOSTINGER_SSH_HOST' (Prompt-Value 'Host SSH/SFTP' (Get-ConfigValue $config 'PRUMO_HOSTINGER_SSH_HOST'))
        Upsert-EnvValue 'PRUMO_HOSTINGER_SSH_PORT' (Prompt-Value 'Porta SSH/SFTP' (Get-ConfigValue $config 'PRUMO_HOSTINGER_SSH_PORT' '65002'))
        Upsert-EnvValue 'PRUMO_HOSTINGER_SSH_USER' (Prompt-Value 'Usuario SSH/SFTP' (Get-ConfigValue $config 'PRUMO_HOSTINGER_SSH_USER'))
        Upsert-EnvValue 'PRUMO_HOSTINGER_SSH_REMOTE_DIR' (Prompt-Value 'Diretorio remoto' (Get-ConfigValue $config 'PRUMO_HOSTINGER_SSH_REMOTE_DIR' '/android/prumo-app'))
        Upsert-EnvValue 'PRUMO_HOSTINGER_SSH_KEY' (Prompt-Value 'Chave SSH opcional' (Get-ConfigValue $config 'PRUMO_HOSTINGER_SSH_KEY'))
    } else {
        Upsert-EnvValue 'PRUMO_HOSTINGER_FTP_HOST' (Prompt-Value 'Host/IP FTP/FTPS do hPanel' (Get-ConfigValue $config 'PRUMO_HOSTINGER_FTP_HOST'))
        Upsert-EnvValue 'PRUMO_HOSTINGER_FTP_PORT' (Prompt-Value 'Porta FTP/FTPS' (Get-ConfigValue $config 'PRUMO_HOSTINGER_FTP_PORT' '21'))
        Upsert-EnvValue 'PRUMO_HOSTINGER_FTP_USER' (Prompt-Value 'Usuario FTP/FTPS' (Get-ConfigValue $config 'PRUMO_HOSTINGER_FTP_USER'))
        Upsert-EnvValue 'PRUMO_HOSTINGER_FTP_REMOTE_DIR' (Prompt-Value 'Diretorio remoto' (Get-ConfigValue $config 'PRUMO_HOSTINGER_FTP_REMOTE_DIR' '/android/prumo-app'))
    }
    $updated = Load-Config
    Validate-Config $updated
    Write-Log 'OK' 'Configuracao Hostinger salva no .env principal. Senha nao armazenada.'
}

function Get-FtpCredential {
    param([hashtable]$Config)
    if ($null -ne $script:ftpCredential) { return $script:ftpCredential }
    $user = Get-ConfigValue $Config 'PRUMO_HOSTINGER_FTP_USER'
    $password = [Environment]::GetEnvironmentVariable('PRUMO_HOSTINGER_FTP_PASSWORD', 'Process')
    if ($password) {
        $script:ftpCredential = New-Object System.Net.NetworkCredential($user, $password)
        return $script:ftpCredential
    }
    Write-Host 'A senha FTP/FTPS nao e salva no projeto.' -ForegroundColor DarkGray
    $secure = Read-Host ("Senha de {0}" -f $user) -AsSecureString
    if ($secure.Length -eq 0) { throw 'Senha nao informada.' }
    $script:ftpCredential = New-Object System.Net.NetworkCredential($user, $secure)
    return $script:ftpCredential
}

function Get-FtpUri {
    param([hashtable]$Config, [string]$RemotePath)
    $serverHost = Get-ConfigValue $Config 'PRUMO_HOSTINGER_FTP_HOST'
    $port = [int](Get-ConfigValue $Config 'PRUMO_HOSTINGER_FTP_PORT' '21')
    $clean = '/' + $RemotePath.TrimStart('/')
    return [Uri]("ftp://{0}:{1}{2}" -f $serverHost, $port, $clean)
}

function New-FtpRequest {
    param([hashtable]$Config, [string]$RemotePath, [string]$Method)
    $request = [System.Net.FtpWebRequest]::Create((Get-FtpUri $Config $RemotePath))
    $request.Method = $Method
    $request.Credentials = Get-FtpCredential $Config
    $request.UseBinary = $true
    $request.UsePassive = $true
    $request.KeepAlive = $false
    $request.Timeout = 30000
    $request.ReadWriteTimeout = 30000
    $request.EnableSsl = (Get-Protocol $Config) -eq 'ftps'
    return $request
}

function Assert-FtpAuthentication {
    param([hashtable]$Config)
    try {
        $request = New-FtpRequest $Config '/' ([System.Net.WebRequestMethods+Ftp]::ListDirectory)
        $response = $request.GetResponse()
        $response.Close()
    } catch [System.Net.WebException] {
        $status = 0
        $description = ''
        $response = $_.Exception.Response
        if ($response) {
            try {
                $status = [int]$response.StatusCode
                $description = [string]$response.StatusDescription
            } finally {
                $response.Close()
            }
        }
        if ($status -eq 530 -or $_.Exception.Message -match '\b530\b') {
            $serverHost = Get-ConfigValue $Config 'PRUMO_HOSTINGER_FTP_HOST'
            $user = Get-ConfigValue $Config 'PRUMO_HOSTINGER_FTP_USER'
            throw ("Hostinger recusou o login FTP (530). Host configurado: {0}; usuario: {1}. No hPanel, confirme Sites > Dashboard > Contas FTP e use o IP FTP/servidor do mesmo plano, o usuario FTP exato e a senha FTP (nao a senha do painel/SSH). Se houver duvida, redefina a senha FTP e teste o canal antes de recompilar. {2}" -f $serverHost, $user, $description.Trim())
        }
        throw
    }
}

function Ensure-FtpDirectory {
    param([hashtable]$Config, [string]$RemoteDir)
    $current = ''
    foreach ($segment in $RemoteDir.Trim('/').Split('/')) {
        if (-not $segment) { continue }
        $current += '/' + $segment
        try {
            $request = New-FtpRequest $Config $current ([System.Net.WebRequestMethods+Ftp]::MakeDirectory)
            $response = $request.GetResponse()
            $response.Close()
        } catch [System.Net.WebException] {
            $response = $_.Exception.Response
            if ($response) {
                try { $status = [int]$response.StatusCode } finally { $response.Close() }
                if ($status -eq 550) { continue }
            }
            throw
        }
    }
}

function Send-FtpFile {
    param([hashtable]$Config, [string]$LocalPath, [string]$RemotePath)
    $request = New-FtpRequest $Config $RemotePath ([System.Net.WebRequestMethods+Ftp]::UploadFile)
    $bytes = [IO.File]::ReadAllBytes($LocalPath)
    $request.ContentLength = $bytes.Length
    $stream = $request.GetRequestStream()
    try { $stream.Write($bytes, 0, $bytes.Length) } finally { $stream.Dispose() }
    $response = $request.GetResponse()
    $response.Close()
}

function Remove-FtpFile {
    param([hashtable]$Config, [string]$RemotePath)
    try {
        $request = New-FtpRequest $Config $RemotePath ([System.Net.WebRequestMethods+Ftp]::DeleteFile)
        $response = $request.GetResponse()
        $response.Close()
    } catch { }
}

function Get-FtpFileSize {
    param([hashtable]$Config, [string]$RemotePath)
    $request = New-FtpRequest $Config $RemotePath ([System.Net.WebRequestMethods+Ftp]::GetFileSize)
    $response = $request.GetResponse()
    try { return [int64]$response.ContentLength } finally { $response.Close() }
}

function Get-FtpFileSha256 {
    param([hashtable]$Config, [string]$RemotePath)
    $request = New-FtpRequest $Config $RemotePath ([System.Net.WebRequestMethods+Ftp]::DownloadFile)
    $response = $request.GetResponse()
    $stream = $null
    $sha256 = $null
    try {
        $stream = $response.GetResponseStream()
        $sha256 = [System.Security.Cryptography.SHA256]::Create()
        $hashBytes = $sha256.ComputeHash($stream)
        return ([BitConverter]::ToString($hashBytes)).Replace('-', '').ToLowerInvariant()
    } finally {
        if ($sha256) { $sha256.Dispose() }
        if ($stream) { $stream.Dispose() }
        $response.Close()
    }
}

function Assert-FtpRemoteFileMatches {
    param(
        [hashtable]$Config,
        [string]$LocalPath,
        [string]$RemotePath,
        [string]$DisplayName
    )

    $localSize = (Get-Item -LiteralPath $LocalPath).Length
    $sizeUnavailable = $false
    try {
        $remoteSize = Get-FtpFileSize $Config $RemotePath
        if ($remoteSize -ge 0) {
            if ($localSize -ne $remoteSize) {
                throw ("{0} remoto nao corresponde ao pacote local: local {1}, remoto {2}." -f $DisplayName, $localSize, $remoteSize)
            }
            return
        }
        $sizeUnavailable = $true
    } catch [System.Net.WebException] {
        $status = 0
        $ftpResponse = $_.Exception.Response
        if ($ftpResponse) {
            try { $status = [int]$ftpResponse.StatusCode } finally { $ftpResponse.Close() }
        }
        if ($status -eq 550 -or $_.Exception.Message -match '\b550\b') {
            $sizeUnavailable = $true
        } else {
            throw
        }
    }

    if (-not $sizeUnavailable) { return }

    Write-Log 'ATENCAO' ("Servidor FTP nao disponibilizou SIZE para {0}; validando integridade por SHA-256 via download FTP." -f $DisplayName)
    $localHash = (Get-FileHash -LiteralPath $LocalPath -Algorithm SHA256).Hash.ToLowerInvariant()
    $remoteHash = Get-FtpFileSha256 $Config $RemotePath
    if ($localHash -ne $remoteHash) {
        throw ("SHA-256 remoto divergente em {0}: local {1}, remoto {2}." -f $DisplayName, $localHash, $remoteHash)
    }
    Write-Log 'OK' ("Integridade remota validada por SHA-256: {0}." -f $DisplayName)
}

function Get-FtpList {
    param([hashtable]$Config, [string]$RemoteDir)
    $request = New-FtpRequest $Config $RemoteDir ([System.Net.WebRequestMethods+Ftp]::ListDirectoryDetails)
    $response = $request.GetResponse()
    try {
        $reader = New-Object IO.StreamReader($response.GetResponseStream())
        try { return $reader.ReadToEnd() } finally { $reader.Dispose() }
    } finally { $response.Close() }
}

function Get-SshArgs {
    param([hashtable]$Config)
    $serverHost = Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_HOST'
    $user = Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_USER'
    $port = Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_PORT' '65002'
    $args = @('-p', $port, '-o', 'StrictHostKeyChecking=accept-new', '-o', 'ServerAliveInterval=15')
    $key = Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_KEY'
    if ($key) {
        if (-not (Test-Path -LiteralPath $key)) { throw ("Chave SSH nao encontrada: {0}" -f $key) }
        $args += @('-i', $key)
    }
    $args += ("{0}@{1}" -f $user, $serverHost)
    return $args
}

function Invoke-Ssh {
    param([hashtable]$Config, [string]$Command)
    $ssh = Get-Command 'ssh.exe' -ErrorAction Stop
    $args = @(Get-SshArgs $Config)
    $args += $Command
    & $ssh.Source @args
    if ($LASTEXITCODE -ne 0) { throw ("SSH falhou com codigo {0}." -f $LASTEXITCODE) }
}

function Send-SftpFile {
    param([hashtable]$Config, [string]$LocalPath, [string]$RemotePath)
    $scp = Get-Command 'scp.exe' -ErrorAction Stop
    $serverHost = Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_HOST'
    $user = Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_USER'
    $port = Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_PORT' '65002'
    $args = @('-P', $port, '-o', 'StrictHostKeyChecking=accept-new')
    $key = Get-ConfigValue $Config 'PRUMO_HOSTINGER_SSH_KEY'
    if ($key) { $args += @('-i', $key) }
    $args += @($LocalPath, ("{0}@{1}:{2}" -f $user, $serverHost, $RemotePath))
    & $scp.Source @args
    if ($LASTEXITCODE -ne 0) { throw ("SFTP/SCP falhou com codigo {0}." -f $LASTEXITCODE) }
}

function Get-CandidateRemoteDirs {
    param([hashtable]$Config)
    $configured = Get-RemoteDir $Config
    $items = New-Object System.Collections.Generic.List[string]
    foreach ($candidate in @($configured, '/android/prumo-app', '/updates/android/prumo-app', '/public_html/updates/android/prumo-app')) {
        if ($candidate -and -not $items.Contains($candidate)) { $items.Add($candidate) }
    }
    return $items.ToArray()
}

function Verify-PublicTestFile {
    param([string]$BaseUrl, [string]$FileName, [string]$Expected)
    try {
        $url = "{0}/{1}?t={2}" -f $BaseUrl.TrimEnd('/'), $FileName, ([DateTimeOffset]::UtcNow.ToUnixTimeSeconds())
        $response = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 20
        return $response.StatusCode -eq 200 -and $response.Content.Trim() -eq $Expected.Trim()
    } catch {
        return $false
    }
}

function Test-Channel {
    $config = Load-Config
    Validate-Config $config
    $protocol = Get-Protocol $config
    $baseUrl = Get-ReleaseBaseUrl $config
    $name = 'prumo-channel-test-{0}.txt' -f ([Guid]::NewGuid().ToString('N'))
    $content = 'PRUMO-' + ([Guid]::NewGuid().ToString('N'))
    $temp = Join-Path ([IO.Path]::GetTempPath()) $name
    if ($protocol -ne 'sftp') {
        Write-Log 'INFO' 'Validando autenticacao FTP antes de testar diretorios/remessa.'
        Assert-FtpAuthentication $config
        Write-Log 'OK' 'Autenticacao FTP aceita pelo servidor.'
    }
    [IO.File]::WriteAllText($temp, $content, (New-Object Text.UTF8Encoding($false)))
    try {
        foreach ($remoteDir in (Get-CandidateRemoteDirs $config)) {
            Write-Log 'INFO' ("Testando {0} em {1}" -f $protocol.ToUpperInvariant(), $remoteDir)
            $remotePath = $remoteDir.TrimEnd('/') + '/' + $name
            try {
                if ($protocol -eq 'sftp') {
                    Invoke-Ssh $config ("mkdir -p '{0}'" -f $remoteDir)
                    Send-SftpFile $config $temp $remotePath
                } else {
                    Ensure-FtpDirectory $config $remoteDir
                    Send-FtpFile $config $temp $remotePath
                }
                if (Verify-PublicTestFile $baseUrl $name $content) {
                    if ($protocol -eq 'sftp') { Upsert-EnvValue 'PRUMO_HOSTINGER_SSH_REMOTE_DIR' $remoteDir }
                    else { Upsert-EnvValue 'PRUMO_HOSTINGER_FTP_REMOTE_DIR' $remoteDir }
                    Write-Log 'OK' ("Canal Hostinger validado ponta a ponta. Diretorio remoto: {0}" -f $remoteDir)
                    return
                }
                Write-Log 'ATENCAO' ("Upload funcionou em {0}, mas o arquivo nao apareceu em {1}." -f $remoteDir, $baseUrl)
            } finally {
                if ($protocol -eq 'sftp') {
                    try { Invoke-Ssh $config ("rm -f '{0}'" -f $remotePath) } catch { }
                } else {
                    Remove-FtpFile $config $remotePath
                }
            }
        }
        throw 'Nenhum diretorio remoto testado correspondeu a URL publica. Revise a raiz FTP/SFTP do subdominio.'
    } finally {
        Remove-Item -LiteralPath $temp -Force -ErrorAction SilentlyContinue
    }
}

function Assert-DistributionPackage {
    foreach ($required in @('PRUMO.apk', 'latest.json', 'index.html', '.htaccess')) {
        if (-not (Test-Path -LiteralPath (Join-Path $distDir $required))) {
            throw ("Arquivo obrigatorio ausente em dist/mobile: {0}" -f $required)
        }
    }

    $manifest = Read-DistributionManifest
    $projectVersion = (Get-Content -LiteralPath (Join-Path $root 'VERSION') -Raw -Encoding UTF8).Trim()
    $appConfig = Get-Content -LiteralPath (Join-Path $root 'mobile\app.json') -Raw -Encoding UTF8 | ConvertFrom-Json
    $projectBuild = [int]$appConfig.expo.android.versionCode
    $packageVersion = [string]$manifest.version
    $packageBuild = [int]$manifest.version_code

    if ($packageVersion -ne $projectVersion -or $packageBuild -ne $projectBuild) {
        throw ("O pacote preparado esta desatualizado: dist/mobile anuncia {0} ({1}), mas o projeto atual e {2} ({3}). Execute 'PRUMO.bat mobile publish' para gerar o APK atual antes de ativar o canal." -f $packageVersion, $packageBuild, $projectVersion, $projectBuild)
    }

    $apkPath = Join-Path $distDir 'PRUMO.apk'
    $apkHash = (Get-FileHash -LiteralPath $apkPath -Algorithm SHA256).Hash.ToLowerInvariant()
    $manifestHash = ([string]$manifest.sha256).ToLowerInvariant()
    if ($apkHash -ne $manifestHash) {
        throw ("O PRUMO.apk local nao corresponde ao latest.json preparado. APK {0}; manifesto {1}. Gere novamente o pacote antes de publicar." -f $apkHash, $manifestHash)
    }
}

function Assert-RemoteApkMatches {
    param([hashtable]$Config, [string]$RemoteDir)
    $localApk = Join-Path $distDir 'PRUMO.apk'
    $localSize = (Get-Item -LiteralPath $localApk).Length
    $protocol = Get-Protocol $Config

    if ($protocol -eq 'sftp') {
        $command = "test -s '{0}/PRUMO.apk' && test `$(wc -c < '{0}/PRUMO.apk') -eq {1}" -f $RemoteDir, $localSize
        Invoke-Ssh $Config $command
        return
    }

    Assert-FtpRemoteFileMatches $Config $localApk ($RemoteDir.TrimEnd('/') + '/PRUMO.apk') 'PRUMO.apk'
}

function Read-DistributionManifest {
    $path = Join-Path $distDir 'latest.json'
    if (-not (Test-Path -LiteralPath $path)) { throw 'dist/mobile/latest.json nao foi encontrado.' }
    try {
        $manifest = Get-Content -LiteralPath $path -Raw -Encoding UTF8 | ConvertFrom-Json
    } catch {
        throw ("latest.json local e invalido: {0}" -f $_.Exception.Message)
    }
    $version = [string]$manifest.version
    $build = [int]$manifest.version_code
    $hash = [string]$manifest.sha256
    if ([string]::IsNullOrWhiteSpace($version) -or $build -lt 1 -or [string]::IsNullOrWhiteSpace($hash)) {
        throw 'latest.json local nao possui versao, build e SHA-256 validos.'
    }
    return $manifest
}

function Get-PublicManifest {
    param([string]$BaseUrl)
    $nonce = '{0}-{1}' -f ([DateTimeOffset]::UtcNow.ToUnixTimeMilliseconds()), ([Guid]::NewGuid().ToString('N'))
    $url = $BaseUrl.TrimEnd('/') + '/latest.json?t=' + $nonce
    $headers = @{
        Accept = 'application/json'
        'Cache-Control' = 'no-cache, no-store, max-age=0'
        Pragma = 'no-cache'
    }
    $response = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 20 -Headers $headers
    if ($response.StatusCode -ne 200) { throw ("latest.json publico respondeu HTTP {0}." -f $response.StatusCode) }
    try {
        return ($response.Content | ConvertFrom-Json)
    } catch {
        throw ("latest.json publico retornou JSON invalido: {0}" -f $_.Exception.Message)
    }
}

function Assert-PublicManifestMatches {
    param([string]$BaseUrl)
    $expected = Read-DistributionManifest
    $expectedVersion = [string]$expected.version
    $expectedBuild = [int]$expected.version_code
    $expectedHash = ([string]$expected.sha256).ToLowerInvariant()
    $lastSeen = 'sem resposta valida'
    $attempts = 6

    for ($attempt = 1; $attempt -le $attempts; $attempt++) {
        try {
            $published = Get-PublicManifest $BaseUrl
            $publishedVersion = [string]$published.version
            $publishedBuild = [int]$published.version_code
            $publishedHash = ([string]$published.sha256).ToLowerInvariant()
            $lastSeen = ('versao {0}; build {1}' -f $publishedVersion, $publishedBuild)

            if ($publishedVersion -eq $expectedVersion -and $publishedBuild -eq $expectedBuild -and $publishedHash -eq $expectedHash) {
                Write-Log 'OK' ("Canal publico confirmado: versao {0}; build {1}." -f $expectedVersion, $expectedBuild)
                return
            }

            Write-Log 'ATENCAO' ("Canal ainda nao refletiu a nova publicacao. Esperado {0} ({1}); recebido {2} ({3}). Tentativa {4}/{5}." -f $expectedVersion, $expectedBuild, $publishedVersion, $publishedBuild, $attempt, $attempts)
        } catch {
            $lastSeen = $_.Exception.Message
            Write-Log 'ATENCAO' ("Nao foi possivel confirmar latest.json publico na tentativa {0}/{1}: {2}" -f $attempt, $attempts, $_.Exception.Message)
        }

        if ($attempt -lt $attempts) { Start-Sleep -Seconds ([Math]::Min(2 * $attempt, 8)) }
    }

    throw ("latest.json foi enviado, mas o canal publico NAO confirmou a versao esperada {0} ({1}). Ultimo resultado: {2}. A atualizacao nao sera considerada concluida. Execute novamente 'PRUMO.bat mobile hostinger-activate' depois de conferir cache/diretorio remoto." -f $expectedVersion, $expectedBuild, $lastSeen)
}

function Stage-Package {
    Assert-DistributionPackage
    $config = Load-Config
    Validate-Config $config
    $protocol = Get-Protocol $config
    $remoteDir = Get-RemoteDir $config
    $baseUrl = Get-ReleaseBaseUrl $config
    if ($protocol -ne 'sftp') {
        Write-Log 'INFO' 'Validando autenticacao FTP antes do upload do APK.'
        Assert-FtpAuthentication $config
        Write-Log 'OK' 'Autenticacao FTP aceita pelo servidor.'
    }
    Write-Log 'INFO' ("Preparando APK no canal por {0} em {1}, sem ativar latest.json" -f $protocol.ToUpperInvariant(), $remoteDir)
    $order = @('PRUMO.apk', 'index.html', '.htaccess')

    if ($protocol -eq 'sftp') {
        Invoke-Ssh $config ("mkdir -p '{0}'" -f $remoteDir)
        foreach ($name in $order) {
            Send-SftpFile $config (Join-Path $distDir $name) ($remoteDir.TrimEnd('/') + '/' + $name)
            Write-Log 'INFO' ("Enviado: {0}" -f $name)
        }
    } else {
        Ensure-FtpDirectory $config $remoteDir
        foreach ($name in $order) {
            Send-FtpFile $config (Join-Path $distDir $name) ($remoteDir.TrimEnd('/') + '/' + $name)
            Write-Log 'INFO' ("Enviado: {0}" -f $name)
        }
    }

    Assert-RemoteApkMatches $config $remoteDir
    Write-Log 'OK' 'APK enviado e validado. latest.json foi preservado; a atualizacao ainda nao foi ativada para os usuarios.'
    Write-Log 'OK' ($baseUrl + '/PRUMO.apk')
}

function Activate-Package {
    Assert-DistributionPackage
    $config = Load-Config
    Validate-Config $config
    $protocol = Get-Protocol $config
    $remoteDir = Get-RemoteDir $config
    $baseUrl = Get-ReleaseBaseUrl $config

    Assert-RemoteApkMatches $config $remoteDir
    Write-Log 'INFO' 'APK remoto confere com o pacote local. Ativando latest.json.'

    if ($protocol -eq 'sftp') {
        Send-SftpFile $config (Join-Path $distDir 'latest.json') ($remoteDir.TrimEnd('/') + '/latest.json')
    } else {
        $localLatest = Join-Path $distDir 'latest.json'
        $remoteLatest = $remoteDir.TrimEnd('/') + '/latest.json'
        Send-FtpFile $config $localLatest $remoteLatest
        Assert-FtpRemoteFileMatches $config $localLatest $remoteLatest 'latest.json'
    }

    Assert-PublicManifestMatches $baseUrl

    Write-Log 'OK' 'Atualizacao ativada e validada para os usuarios.'
    Write-Log 'OK' ($baseUrl + '/latest.json')
}

function Publish-Package {
    Stage-Package
    Activate-Package
    Write-Log 'OK' 'Publicacao completa concluida e validada.'
}

function List-Remote {
    $config = Load-Config
    Validate-Config $config
    $protocol = Get-Protocol $config
    $remoteDir = Get-RemoteDir $config
    Write-Host ''
    Write-Host ("Arquivos em {0}:" -f $remoteDir) -ForegroundColor Cyan
    if ($protocol -eq 'sftp') {
        Invoke-Ssh $config ("ls -lah '{0}'" -f $remoteDir)
    } else {
        Write-Host (Get-FtpList $config $remoteDir)
    }
}

try {
    switch ($Action) {
        'configure' { Configure-Channel }
        'test' { Test-Channel }
        'stage' { Stage-Package }
        'activate' { Activate-Package }
        'publish' { Publish-Package }
        'list' { List-Remote }
    }
    exit 0
} catch {
    Write-Log 'ERRO' $_.Exception.Message
    Write-Log 'INFO' ("Log: {0}" -f $logFile)
    exit 1
}
