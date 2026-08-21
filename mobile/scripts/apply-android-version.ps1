$ErrorActionPreference = 'Stop'
$root = Resolve-Path (Join-Path $PSScriptRoot '..')
$versionName = '1.2.5'
$versionCode = 25
$candidates = @(
    (Join-Path $root 'android\app\build.gradle'),
    (Join-Path $root 'android\app\build.gradle.kts')
)
$target = $candidates | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $target) {
    throw 'Arquivo Gradle do Android não encontrado. Execute cap add android primeiro.'
}
$text = [System.IO.File]::ReadAllText($target)
if ($target.ToString().EndsWith('.kts')) {
    $text = [regex]::Replace($text, 'versionCode\s*=\s*\d+', "versionCode = $versionCode")
    $text = [regex]::Replace($text, 'versionName\s*=\s*"[^"]+"', "versionName = `"$versionName`"")
} else {
    $text = [regex]::Replace($text, 'versionCode\s+\d+', "versionCode $versionCode")
    $text = [regex]::Replace($text, 'versionName\s+"[^"]+"', "versionName `"$versionName`"")
}
[System.IO.File]::WriteAllText($target, $text, (New-Object System.Text.UTF8Encoding($false)))
Write-Host "[OK] Android versionName $versionName / versionCode $versionCode"
