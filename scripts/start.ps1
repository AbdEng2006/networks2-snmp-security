param(
    [ValidateRange(1024, 65535)][int]$Port = 8080,
    [string]$PhpPath = ''
)
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$portable = Join-Path $root 'tools/php/php.exe'
$phpArguments = @()
if ($PhpPath) {
    $executable = (Resolve-Path -LiteralPath $PhpPath).Path
} elseif (Test-Path -LiteralPath $portable) {
    $executable = $portable
    $ini = Join-Path $root 'tools/php/php.ini'
    if (!(Test-Path -LiteralPath $ini)) { throw 'Missing tools/php/php.ini. See docs/teammate-setup.md.' }
    $phpArguments = @('-c', 'tools/php/php.ini')
} else {
    $command = Get-Command php -CommandType Application -ErrorAction SilentlyContinue
    if (!$command) { throw 'PHP was not found. Install PHP with SNMP or pass -PhpPath. See docs/teammate-setup.md.' }
    $executable = $command.Source
}

$oldMibs = $env:MIBS
$oldMibdirs = $env:MIBDIRS
Push-Location -LiteralPath $root
try {
    $mibDirectory = Join-Path $root 'tmp/mibs'
    New-Item -ItemType Directory -Force -Path $mibDirectory | Out-Null
    $env:MIBS = 'ALL'
    $env:MIBDIRS = $mibDirectory
    & $executable @phpArguments scripts/check-environment.php
    if ($LASTEXITCODE -ne 0) { throw 'PHP 8+ with the SNMP extension is required. Check the loaded php.ini; see docs/teammate-setup.md.' }
    if (!(Test-Path -LiteralPath (Join-Path $root 'config/local.php'))) {
        throw 'Run scripts/configure-snmp.ps1 to save your own agent community first. See docs/teammate-setup.md.'
    }
    & $executable @phpArguments scripts/check-part1.php
    if ($LASTEXITCODE -ne 0) { throw 'Agent verification failed. Check service, community, allowed manager and supported OIDs before starting.' }
    Write-Host "Open http://127.0.0.1:$Port/ (System) or http://127.0.0.1:$Port/tcp.php (TCP)."
    Write-Host 'Keep this terminal open. Press Ctrl+C to stop.'
    & $executable @phpArguments -d display_errors=0 -S "127.0.0.1:$Port" -t public
    if ($LASTEXITCODE -ne 0) { throw 'PHP server stopped with an error. Check whether the selected port is already in use.' }
} finally {
    Pop-Location
    $env:MIBS = $oldMibs
    $env:MIBDIRS = $oldMibdirs
}
