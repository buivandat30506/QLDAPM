param(
    [ValidateSet('start', 'stop', 'status')][string]$Action = 'start',
    [string]$Xampp = 'E:\xampp'
)
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$backend = Join-Path $projectRoot 'backend'
$php = Join-Path $Xampp 'php\php.exe'
$stateFile = Join-Path $backend 'storage\app\private\xampp-runtime.json'
$state = @()
if (Test-Path -LiteralPath $stateFile) {
    $state = ConvertFrom-Json -InputObject (Get-Content -LiteralPath $stateFile -Raw)
}
function Get-OwnedProcess($record) {
    $process = Get-Process -Id $record.pid -ErrorAction SilentlyContinue
    if ($process -and $process.Path -eq $php -and $process.StartTime.ToUniversalTime().ToString('o') -eq $record.started) { return $process }
    return $null
}
if ($Action -eq 'status') {
    foreach ($record in $state) {
        $running = [bool](Get-OwnedProcess $record)
        Write-Output "$($record.name): running=$running pid=$($record.pid)"
    }
    exit
}
if ($Action -eq 'stop') {
    foreach ($record in $state) {
        $process = Get-OwnedProcess $record
        if ($process) { Stop-Process -Id $process.Id }
    }
    if (Test-Path -LiteralPath $stateFile) { Remove-Item -LiteralPath $stateFile }
    Write-Output 'Local PHP processes stopped. XAMPP MySQL remains running.'
    exit
}
if (!(Test-Path -LiteralPath $php)) { throw "PHP not found: $php" }
if (!(Get-Command git.exe -ErrorAction SilentlyContinue)) {
    # Codex may provide Git without adding it to the inherited PATH.
    $bundledGitDirectory = Join-Path $env:LOCALAPPDATA 'Codex\Tools\MinGit\cmd'
    if (Test-Path -LiteralPath (Join-Path $bundledGitDirectory 'git.exe')) {
        $env:Path = $bundledGitDirectory + [IO.Path]::PathSeparator + $env:Path
    }
}
if (!(Test-NetConnection 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue)) { throw 'Start MySQL in XAMPP first.' }
$services = @(
    @{name='web'; args=@('-S', '127.0.0.1:8000', '../server.php')},
    @{name='worker'; args=@('artisan', 'airline:work')},
    @{name='mail-worker'; args=@('artisan', 'queue:work', 'database', '--queue=mail', '--sleep=2', '--tries=5', '--timeout=30')}
)
$records = @()
foreach ($service in $services) {
    $old = $state | Where-Object { $_.name -eq $service.name } | Select-Object -First 1
    if ($old -and (Get-OwnedProcess $old)) { $records += $old; continue }
    if ($service.name -eq 'web' -and (Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue)) { throw 'Port 8000 is occupied by another process.' }
    $serviceDirectory = $backend
    if ($service.name -eq 'web') { $serviceDirectory = Join-Path $backend 'public' }
    $process = Start-Process -FilePath $php -ArgumentList $service.args -WorkingDirectory $serviceDirectory -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $backend "storage\logs\xampp-$($service.name).log") -RedirectStandardError (Join-Path $backend "storage\logs\xampp-$($service.name)-error.log")
    $records += @{name=$service.name; pid=$process.Id; started=$process.StartTime.ToUniversalTime().ToString('o')}
    # Save after each launch so a subsequent failure still allows safe cleanup.
    ConvertTo-Json -InputObject @($records) | Set-Content -LiteralPath $stateFile -Encoding UTF8
}
Write-Output 'Local runtime started: http://localhost:8000 (MySQL: XAMPP 3306)'
