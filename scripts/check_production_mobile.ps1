param(
    [string]$BaseUrl = 'https://noprumo.megaonline.app.br',
    [string]$ExpectedVersion = '',
    [int]$ExpectedBuild = 0,
    [string]$ReleaseBaseUrl = 'https://updates.megaonline.app.br/android/prumo-app'
)

$ErrorActionPreference = 'Stop'
$BaseUrl = $BaseUrl.TrimEnd('/')

function Write-Status([string]$kind, [string]$message) {
    Write-Host ('[{0}] {1}' -f $kind, $message)
}

function Invoke-JsonGet([string]$Url) {
    $separator = if ($Url.Contains('?')) { '&' } else { '?' }
    $nonce = '{0}-{1}' -f ([DateTimeOffset]::UtcNow.ToUnixTimeMilliseconds()), ([Guid]::NewGuid().ToString('N'))
    return Invoke-RestMethod -Uri ($Url + $separator + 't=' + $nonce) -Method Get -Headers @{ Accept = 'application/json'; 'Cache-Control' = 'no-cache, no-store, max-age=0'; Pragma = 'no-cache' } -TimeoutSec 15
}

function Get-HttpStatus([string]$Url, [string]$Method = 'GET', [string]$Body = '') {
    try {
        $params = @{
            Uri = $Url
            Method = $Method
            Headers = @{ Accept = 'application/json' }
            TimeoutSec = 15
            UseBasicParsing = $true
        }
        if ($Method -ne 'GET') {
            $params['ContentType'] = 'application/json'
            $params['Body'] = $Body
        }
        $response = Invoke-WebRequest @params
        return [int]$response.StatusCode
    }
    catch {
        if ($_.Exception.Response -and $_.Exception.Response.StatusCode) {
            return [int]$_.Exception.Response.StatusCode
        }
        throw
    }
}

$failed = $false
Write-Host 'DIAGNOSTICO DA API MOBILE EM PRODUCAO'
Write-Host ('Servidor: {0}' -f $BaseUrl)
if ($ExpectedVersion) { Write-Host ('Versao local esperada: {0}' -f $ExpectedVersion) }
if ($ExpectedBuild -gt 0) { Write-Host ('Build local esperado: {0}' -f $ExpectedBuild) }
Write-Host ''

try {
    $ready = Invoke-JsonGet "$BaseUrl/health/ready"
    if ($ready.ok -eq $true) {
        Write-Status 'OK' ('Health pronto. Versao remota: {0}' -f $ready.version)
    }
    else {
        Write-Status 'ERRO' 'O health respondeu, mas o ambiente nao esta pronto.'
        $failed = $true
    }

    if ($ExpectedVersion -and [string]$ready.version -ne $ExpectedVersion) {
        Write-Status 'ERRO' ('Backend desatualizado: servidor {0}; projeto local {1}.' -f $ready.version, $ExpectedVersion)
        $failed = $true
    }
}
catch {
    Write-Status 'ERRO' ('Falha ao consultar /health/ready: {0}' -f $_.Exception.Message)
    $failed = $true
}

try {
    $status = Invoke-JsonGet "$BaseUrl/api/v1/mobile/status"
    if ($status.ok -eq $true -and $status.api -eq 'v1/mobile') {
        Write-Status 'OK' ('API Mobile publicada. Versao: {0}; revisao: {1}' -f $status.version, $status.api_revision)
        if ([int]$status.api_revision -ge 2 -and $null -ne $status.features -and $null -ne $status.features.google_login) {
            if ($status.features.google_login.enabled -eq $true) {
                Write-Status 'OK' 'Acesso com Google liberado para o aplicativo.'
            }
            else {
                Write-Status 'AVISO' 'Acesso com Google esta desativado ou incompleto no servidor; o aplicativo ocultara essa opcao.'
            }
        }
        else {
            Write-Status 'AVISO' 'Servidor ainda nao informa a disponibilidade do Google ao aplicativo (API Mobile anterior a revisao 2).'
        }
    }
    else {
        Write-Status 'ERRO' 'A rota /api/v1/mobile/status respondeu com formato inesperado.'
        $failed = $true
    }
}
catch {
    Write-Status 'ERRO' 'A rota /api/v1/mobile/status nao esta disponivel. O Laravel publicado provavelmente esta atrasado ou com cache de rotas antigo.'
    $failed = $true
}

try {
    $companiesCode = Get-HttpStatus "$BaseUrl/api/v1/mobile/companies"
    if ($companiesCode -eq 200) { Write-Status 'OK' 'Catalogo Mobile acessivel.' }
    else { Write-Status 'ERRO' ("Catalogo Mobile respondeu HTTP $companiesCode."); $failed = $true }
}
catch {
    Write-Status 'ERRO' ('Falha ao consultar catalogo Mobile: {0}' -f $_.Exception.Message)
    $failed = $true
}

$authRoutes = @(
    '/api/v1/mobile/auth/register',
    '/api/v1/mobile/auth/login',
    '/api/v1/mobile/staff/auth/login'
)
foreach ($route in $authRoutes) {
    try {
        $code = Get-HttpStatus "$BaseUrl$route" 'POST' '{}'
        if ($code -eq 404) {
            Write-Status 'ERRO' ("Rota ausente em producao: $route")
            $failed = $true
        }
        else {
            Write-Status 'OK' ("Rota registrada: $route (HTTP $code com payload vazio)")
        }
    }
    catch {
        Write-Status 'ERRO' ("Nao foi possivel testar ${route}: $($_.Exception.Message)")
        $failed = $true
    }
}


try {
    $releaseBase = $ReleaseBaseUrl.TrimEnd('/')
    $manifest = Invoke-JsonGet "$releaseBase/latest.json"
    $manifestVersion = [string]$manifest.version
    $manifestBuild = [string]$manifest.versionCode
    if ($manifestVersion) {
        Write-Status 'INFO' ("Canal Android ativo: versao {0}; build {1}." -f $manifestVersion, $manifestBuild)
        $versionMismatch = $ExpectedVersion -and $manifestVersion -ne $ExpectedVersion
        $buildMismatch = $ExpectedBuild -gt 0 -and [int]$manifest.version_code -ne $ExpectedBuild
        if ($versionMismatch -or $buildMismatch) {
            $expectedLabel = if ($ExpectedBuild -gt 0) { ('{0} ({1})' -f $ExpectedVersion, $ExpectedBuild) } else { $ExpectedVersion }
            Write-Status 'AVISO' ("O canal Android ainda anuncia {0} ({1}); projeto esperado {2}." -f $manifestVersion, $manifestBuild, $expectedLabel)
        }
    }
    else {
        Write-Status 'AVISO' 'latest.json respondeu sem versao valida.'
    }
}
catch {
    Write-Status 'AVISO' ('Nao foi possivel consultar o canal Android latest.json: {0}' -f $_.Exception.Message)
}

Write-Host ''
if ($failed) {
    Write-Status 'ACAO' 'Publique a mesma versao do projeto Laravel no servidor e execute: php artisan migrate --force; php artisan optimize:clear; php artisan config:cache; php artisan route:cache; php artisan view:cache.'
    exit 1
}

Write-Status 'OK' 'Web/API de producao compativeis com esta base.'
exit 0
