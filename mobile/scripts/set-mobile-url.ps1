param(
    [Parameter(Mandatory=$true)][string]$Url,
    [switch]$Cleartext
)
$ErrorActionPreference = 'Stop'
$configPath = Join-Path $PSScriptRoot '..\capacitor.config.json'
$config = Get-Content -Raw -Encoding UTF8 $configPath | ConvertFrom-Json
$config.server.url = $Url
$config.server.cleartext = [bool]$Cleartext
$config.android.allowMixedContent = [bool]$Cleartext
$json = $config | ConvertTo-Json -Depth 10
[System.IO.File]::WriteAllText($configPath, $json, (New-Object System.Text.UTF8Encoding($false)))
Write-Host "[OK] URL mobile: $Url"
