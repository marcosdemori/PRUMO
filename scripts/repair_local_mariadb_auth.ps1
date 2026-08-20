param(
    [string]$EnvFile = (Join-Path (Split-Path -Parent $PSScriptRoot) '.env')
)

$ErrorActionPreference = 'Stop'

function Read-DotEnv {
    param([string]$Path)
    $map = @{}
    foreach ($raw in Get-Content -LiteralPath $Path -ErrorAction Stop) {
        $line = $raw.Trim()
        if ([string]::IsNullOrWhiteSpace($line) -or $line.StartsWith('#') -or -not $line.Contains('=')) { continue }
        $parts = $line.Split('=', 2)
        $key = $parts[0].Trim()
        $value = $parts[1].Trim().Trim('"').Trim("'")
        $map[$key] = $value
    }
    return $map
}

function Get-EnvValue {
    param([hashtable]$Map, [string]$Key, [string]$DefaultValue)
    if ($Map.ContainsKey($Key)) { return [string]$Map[$Key] }
    return $DefaultValue
}

function Set-DotEnvValue {
    param([string]$Path, [string]$Key, [string]$Value)
    $lines = @(Get-Content -LiteralPath $Path -ErrorAction Stop)
    $found = $false
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match ('^' + [regex]::Escape($Key) + '=')) {
            $lines[$i] = "$Key=$Value"
            $found = $true
            break
        }
    }
    if (-not $found) { $lines += "$Key=$Value" }
    [System.IO.File]::WriteAllLines($Path, [string[]]$lines, (New-Object System.Text.UTF8Encoding($false)))
}

function Find-MariaDbClient {
    $cmd = Get-Command 'mariadb.exe' -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }

    $roots = @($env:ProgramFiles, ${env:ProgramFiles(x86)}) | Where-Object { $_ -and (Test-Path -LiteralPath $_) }
    foreach ($root in $roots) {
        foreach ($pattern in @('MariaDB*\bin\mariadb.exe', 'MariaDB*\bin\mysql.exe')) {
            $match = Get-ChildItem -Path (Join-Path $root $pattern) -File -ErrorAction SilentlyContinue |
                Sort-Object FullName -Descending |
                Select-Object -First 1
            if ($match) { return $match.FullName }
        }
    }

    try {
        $service = Get-CimInstance Win32_Service -ErrorAction Stop |
            Where-Object { $_.Name -match 'MariaDB' -or $_.DisplayName -match 'MariaDB' } |
            Select-Object -First 1
        if ($service -and $service.PathName) {
            $exe = [regex]::Match($service.PathName, '^(?:"([^"]+)"|([^ ]+))').Groups
            $serverExe = if ($exe[1].Value) { $exe[1].Value } else { $exe[2].Value }
            $bin = Split-Path -Parent $serverExe
            foreach ($name in @('mariadb.exe', 'mysql.exe')) {
                $candidate = Join-Path $bin $name
                if (Test-Path -LiteralPath $candidate) { return $candidate }
            }
        }
    } catch {
        # Busca por servico e apenas um fallback; falha aqui nao impede os demais caminhos.
    }

    $cmd = Get-Command 'mysql.exe' -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    return $null
}

function Escape-SqlLiteral {
    param([string]$Value)
    return $Value.Replace("'", "''")
}

function ConvertFrom-SecureStringPlain {
    param([Security.SecureString]$Secure)
    if ($null -eq $Secure) { return '' }
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($Secure)
    try {
        return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
    }
    finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
    }
}

function Read-ProcessTextFile {
    param([string]$Path)

    if ([string]::IsNullOrWhiteSpace($Path) -or -not (Test-Path -LiteralPath $Path)) { return '' }
    try {
        $content = Get-Content -LiteralPath $Path -Raw -ErrorAction SilentlyContinue
        if ($null -eq $content) { return '' }
        return ([string]$content).Trim()
    }
    catch {
        return ''
    }
}

function ConvertTo-NativeArgument {
    param([string]$Argument)

    if ($null -eq $Argument -or $Argument.Length -eq 0) { return '""' }
    if ($Argument -notmatch '[\s"]') { return $Argument }

    # ProcessStartInfo.Arguments usa a linha de comando nativa do Windows.
    # Cotamos argumentos com espacos (ex.: Program Files e nomes Windows) para
    # impedir que o cliente MariaDB receba opcoes truncadas como D:\\Program.
    return '"' + $Argument.Replace('"', '\"') + '"'
}

function Test-MariaDbUsageOutput {
    param([string]$Text)

    if ([string]::IsNullOrWhiteSpace($Text)) { return $false }
    return ($Text -match '(?im)^Usage:\s+.*mariadb\.exe\s+\[OPTIONS\]' -or $Text -match 'Variables \(--variable-name=value\)')
}

function Invoke-MariaDbSql {
    param(
        [string]$Client,
        [string[]]$BaseArgs,
        [string]$User,
        [string]$Password,
        [string]$SqlFile
    )

    $oldMysqlPwd = $env:MYSQL_PWD
    try {
        if ([string]::IsNullOrEmpty($Password)) {
            Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
        } else {
            $env:MYSQL_PWD = $Password
        }

        $args = @($BaseArgs) + @("--user=$User")
        try {
            $psi = New-Object System.Diagnostics.ProcessStartInfo
            $psi.FileName = $Client
            $psi.UseShellExecute = $false
            $psi.CreateNoWindow = $true
            $psi.RedirectStandardInput = $true
            $psi.RedirectStandardOutput = $true
            $psi.RedirectStandardError = $true
            $psi.Arguments = (($args | ForEach-Object { ConvertTo-NativeArgument -Argument ([string]$_) }) -join ' ')

            $process = New-Object System.Diagnostics.Process
            $process.StartInfo = $psi
            if (-not $process.Start()) {
                return [PSCustomObject]@{ ExitCode = 999; Detail = 'mariadb.exe nao iniciou.' }
            }

            $sqlText = Get-Content -LiteralPath $SqlFile -Raw -ErrorAction Stop
            $process.StandardInput.Write([string]$sqlText)
            $process.StandardInput.Close()

            # Inicia as duas leituras antes de aguardar o processo para evitar
            # deadlock se stdout/stderr crescerem (por exemplo, tela de Usage).
            $stdoutTask = $process.StandardOutput.ReadToEndAsync()
            $stderrTask = $process.StandardError.ReadToEndAsync()
            $process.WaitForExit()
            $stdout = [string]$stdoutTask.Result
            $stderr = [string]$stderrTask.Result

            $stderr = $stderr.Trim()
            $stdout = $stdout.Trim()
            $detail = if (-not [string]::IsNullOrWhiteSpace($stderr)) { $stderr } else { $stdout }
            return [PSCustomObject]@{
                ExitCode = [int]$process.ExitCode
                Detail = [string]$detail
            }
        }
        catch {
            return [PSCustomObject]@{
                ExitCode = 999
                Detail = [string]$_.Exception.Message
            }
        }
    }
    finally {
        if ($null -ne $oldMysqlPwd) { $env:MYSQL_PWD = $oldMysqlPwd } else { Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue }
    }
}

if (-not (Test-Path -LiteralPath $EnvFile)) {
    Write-Host '[ERRO] .env nao encontrado.' -ForegroundColor Red
    exit 1
}

$envMap = Read-DotEnv -Path $EnvFile
$appEnv = Get-EnvValue -Map $envMap -Key 'APP_ENV' -DefaultValue 'local'
if ($appEnv -ne 'local') {
    Write-Host '[INFO] Correcao automatica de autenticacao ignorada fora de APP_ENV=local.'
    exit 0
}

$driver = Get-EnvValue -Map $envMap -Key 'DB_CONNECTION' -DefaultValue 'mysql'
if ($driver -notin @('mysql', 'mariadb')) {
    Write-Host "[INFO] Driver $driver; correcao MariaDB ignorada."
    exit 0
}

$database = Get-EnvValue -Map $envMap -Key 'DB_DATABASE' -DefaultValue 'prumo'
if ($database -notmatch '^[A-Za-z0-9_]+$') {
    Write-Host '[ERRO] DB_DATABASE contem caracteres nao permitidos.' -ForegroundColor Red
    exit 1
}

$hostName = Get-EnvValue -Map $envMap -Key 'DB_HOST' -DefaultValue '127.0.0.1'
$port = Get-EnvValue -Map $envMap -Key 'DB_PORT' -DefaultValue '3306'
$configuredUser = Get-EnvValue -Map $envMap -Key 'DB_USERNAME' -DefaultValue 'root'
$configuredPassword = Get-EnvValue -Map $envMap -Key 'DB_PASSWORD' -DefaultValue ''
$defaultAdminUser = if ($configuredUser -and $configuredUser -ne 'prumo_app') { $configuredUser } else { 'root' }

$client = Find-MariaDbClient
if (-not $client) {
    Write-Host '[ERRO] Cliente MariaDB (mariadb.exe/mysql.exe) nao encontrado.' -ForegroundColor Red
    Write-Host '[INFO] Instale/adicione o cliente MariaDB ao PATH ou consulte docs\TROUBLESHOOTING_MARIADB_WINDOWS.md.'
    exit 2
}

$pluginDir = $null
$clientBin = Split-Path -Parent $client
$clientRoot = Split-Path -Parent $clientBin
foreach ($candidate in @(
    (Join-Path $clientRoot 'lib\plugin'),
    (Join-Path $clientRoot 'lib\mariadb\plugin'),
    (Join-Path $clientBin 'plugin')
)) {
    if (Test-Path -LiteralPath (Join-Path $candidate 'auth_gssapi_client.dll')) {
        $pluginDir = $candidate
        break
    }
}
if (-not $pluginDir) {
    $pluginFile = Get-ChildItem -LiteralPath $clientRoot -Filter 'auth_gssapi_client.dll' -File -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($pluginFile) { $pluginDir = $pluginFile.DirectoryName }
}

$bytes = New-Object byte[] 24
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($bytes)
$rng.Dispose()
$appPassword = ([System.BitConverter]::ToString($bytes)).Replace('-', '').ToLowerInvariant()
$appUser = 'prumo_app'
$sqlPassword = Escape-SqlLiteral -Value $appPassword

$sql = @"
SET old_passwords=0;
CREATE DATABASE IF NOT EXISTS ``$database`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$appUser'@'localhost' IDENTIFIED BY '$sqlPassword';
ALTER USER '$appUser'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD('$sqlPassword');
GRANT ALL PRIVILEGES ON ``$database``.* TO '$appUser'@'localhost';
CREATE USER IF NOT EXISTS '$appUser'@'127.0.0.1' IDENTIFIED BY '$sqlPassword';
ALTER USER '$appUser'@'127.0.0.1' IDENTIFIED VIA mysql_native_password USING PASSWORD('$sqlPassword');
GRANT ALL PRIVILEGES ON ``$database``.* TO '$appUser'@'127.0.0.1';
FLUSH PRIVILEGES;
"@

$tempRoot = Join-Path ([System.IO.Path]::GetTempPath()) ('prumo-mariadb-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $tempRoot -Force | Out-Null
$sqlFile = Join-Path $tempRoot 'bootstrap.sql'
[System.IO.File]::WriteAllText($sqlFile, $sql, (New-Object System.Text.UTF8Encoding($false)))

$baseArgs = @(
    '--no-defaults',
    '--protocol=TCP',
    "--host=$hostName",
    "--port=$port",
    '--connect-timeout=5',
    '--default-character-set=utf8mb4',
    '--batch',
    '--skip-column-names'
)
if ($pluginDir) { $baseArgs += ("--plugin-dir=$pluginDir") }

try {
    Write-Host "[INFO] Usando cliente MariaDB: $client"
    if ($pluginDir) { Write-Host "[OK] Plugin GSSAPI nativo localizado em: $pluginDir" } else { Write-Host '[AVISO] auth_gssapi_client.dll nao foi localizado junto ao cliente. Se o root depender somente de GSSAPI, use outra conta administrativa com senha.' -ForegroundColor Yellow }

    $attempts = New-Object System.Collections.Generic.List[object]
    $attempts.Add([PSCustomObject]@{ User = $defaultAdminUser; Password = $configuredPassword; Label = 'credencial configurada' })
    if ($env:USERNAME -and $env:USERNAME -ne $defaultAdminUser) {
        $attempts.Add([PSCustomObject]@{ User = $env:USERNAME; Password = ''; Label = 'identidade Windows atual' })
    }

    foreach ($attempt in $attempts) {
        Write-Host "[INFO] Tentando bootstrap administrativo com $($attempt.Label) ('$($attempt.User)')..."
        $result = Invoke-MariaDbSql -Client $client -BaseArgs $baseArgs -User $attempt.User -Password $attempt.Password -SqlFile $sqlFile
        if (Test-MariaDbUsageOutput -Text $result.Detail) {
            Write-Host '[ERRO] O cliente MariaDB recebeu argumentos invalidos antes de autenticar.' -ForegroundColor Red
            Write-Host '[INFO] Verifique a instalacao do cliente e os caminhos de plugin. Nenhuma credencial foi alterada.'
            if ($result.Detail) { Write-Host $result.Detail }
            exit 4
        }
        if ($result.ExitCode -eq 0) {
            Set-DotEnvValue -Path $EnvFile -Key 'DB_URL' -Value ''
            Set-DotEnvValue -Path $EnvFile -Key 'DB_USERNAME' -Value $appUser
            Set-DotEnvValue -Path $EnvFile -Key 'DB_PASSWORD' -Value $appPassword
            Write-Host "[OK] Usuario local '$appUser' criado/atualizado com acesso somente ao banco '$database'." -ForegroundColor Green
            Write-Host '[OK] .env atualizado. A senha gerada nao foi exibida.' -ForegroundColor Green
            exit 0
        }
    }

    Write-Host ''
    Write-Host '[INFO] O MariaDB exige uma credencial administrativa para concluir o bootstrap.' -ForegroundColor Yellow
    Write-Host '[INFO] Informe a conta definida na instalacao do MariaDB. A senha sera digitada de forma oculta e NAO sera salva.'
    Write-Host '[INFO] Pressione Ctrl+C para cancelar sem alterar o usuario administrativo.'

    for ($try = 1; $try -le 3; $try++) {
        $enteredUser = Read-Host "Usuario administrador MariaDB [$defaultAdminUser]"
        if ([string]::IsNullOrWhiteSpace($enteredUser)) { $enteredUser = $defaultAdminUser }
        $securePassword = Read-Host "Senha de '$enteredUser' (oculta)" -AsSecureString
        $plainPassword = ConvertFrom-SecureStringPlain -Secure $securePassword
        try {
            Write-Host "[INFO] Validando credencial administrativa ($try/3)..."
            $result = Invoke-MariaDbSql -Client $client -BaseArgs $baseArgs -User $enteredUser -Password $plainPassword -SqlFile $sqlFile
        }
        finally {
            $plainPassword = $null
            $securePassword = $null
        }

        if (Test-MariaDbUsageOutput -Text $result.Detail) {
            Write-Host '[ERRO] O cliente MariaDB recebeu argumentos invalidos antes de autenticar.' -ForegroundColor Red
            Write-Host '[INFO] O problema e de invocacao do cliente, nao da senha informada. Nenhuma credencial foi alterada.'
            if ($result.Detail) { Write-Host $result.Detail }
            exit 4
        }

        if ($result.ExitCode -eq 0) {
            Set-DotEnvValue -Path $EnvFile -Key 'DB_URL' -Value ''
            Set-DotEnvValue -Path $EnvFile -Key 'DB_USERNAME' -Value $appUser
            Set-DotEnvValue -Path $EnvFile -Key 'DB_PASSWORD' -Value $appPassword
            Write-Host "[OK] Usuario local '$appUser' criado/atualizado com acesso somente ao banco '$database'." -ForegroundColor Green
            Write-Host '[OK] .env atualizado. A credencial administrativa nao foi armazenada.' -ForegroundColor Green
            exit 0
        }

        Write-Host '[ERRO] A credencial informada nao conseguiu executar o bootstrap.' -ForegroundColor Red
        if ($result.Detail) { Write-Host $result.Detail }
        if ($try -lt 3) { Write-Host '[INFO] Tente novamente com uma conta MariaDB que tenha CREATE USER/GRANT.' }
    }

    Write-Host '[ERRO] Nao foi possivel autenticar uma conta administrativa apos 3 tentativas.' -ForegroundColor Red
    Write-Host '[INFO] Consulte docs\TROUBLESHOOTING_MARIADB_WINDOWS.md. O root nao foi alterado.'
    exit 3
}
finally {
    Remove-Item -LiteralPath $tempRoot -Recurse -Force -ErrorAction SilentlyContinue
}
