param(
    [string]$ProjectRoot = (Split-Path -Parent $PSScriptRoot),
    [ValidateSet('web','all')]
    [string]$Mode = 'all'
)

$ErrorActionPreference = 'SilentlyContinue'
$resolvedRoot = [System.IO.Path]::GetFullPath($ProjectRoot).TrimEnd('\')
$rootPattern = [regex]::Escape($resolvedRoot)
$artisanPattern = if ($Mode -eq 'web') { 'artisan\s+serve' } else { 'artisan\s+(serve|queue:work|schedule:work)' }
$stopped = 0

try {
    $processes = Get-CimInstance Win32_Process | Where-Object {
        $_.CommandLine -and
        $_.CommandLine -match $rootPattern -and
        $_.CommandLine -match $artisanPattern -and
        ($_.Name -ieq 'php.exe' -or $_.Name -ieq 'cmd.exe')
    }

    foreach ($process in $processes) {
        $result = Invoke-CimMethod -InputObject $process -MethodName Terminate
        if ($result.ReturnValue -eq 0) { $stopped++ }
    }
} catch {
    Write-Host '[AVISO] Nao foi possivel consultar processos antigos do PRUMO. O preflight do banco continuara normalmente.' -ForegroundColor Yellow
    exit 0
}

if ($stopped -gt 0) {
    Write-Host "[OK] $stopped processo(s) antigo(s) do PRUMO encerrado(s)."
} else {
    Write-Host '[OK] Nenhum processo antigo do PRUMO precisava ser encerrado.'
}

exit 0
