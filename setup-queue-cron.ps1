<#
.SYNOPSIS
    Provision the LMS background pipeline on Windows Server -- the PowerShell
    counterpart of setup-queue-cron.sh (which is Linux-only: Supervisor + cron).

.DESCRIPTION
    Sets up the two processes the app needs, the Windows way:

      1. Queue worker  -> a Windows Service (NSSM) running `php artisan queue:work`,
         which processes the video-watch flush (SyncWatchHistoryJob) and the
         PDF->flipbook rasterizer (needs --timeout >= 1800). Falls back to a
         Task Scheduler "at startup" task if NSSM is not installed.
      2. Scheduler     -> a Task Scheduler task running `php artisan schedule:run`
         every minute (the cron equivalent), which fires SyncWatchHistoryJob
         (every minute) and watch:health (every 5 min).

    Idempotent and safe to re-run. Needs an elevated (Administrator) PowerShell
    for the service + scheduled task; a transcript is saved to
    .\setup-queue-cron.txt.

.PARAMETER PhpPath   PHP executable. Auto-detected if omitted (falls back to a wamp path).
.PARAMETER AppDir    App root. Defaults to the script's folder.
.PARAMETER Queue     Queue to process. Default: default
.PARAMETER Timeout   Worker job timeout (seconds). Default: 1800 (for the PDF job)
.PARAMETER ServiceName  Worker service name. Default: LmsQueueWorker
.PARAMETER TaskName  Scheduler task name. Default: LMS Scheduler
.PARAMETER Horizon   Run `artisan horizon` instead of `queue:work`.
.PARAMETER NoService Skip the worker service.
.PARAMETER NoTask    Skip the scheduler task.
.PARAMETER Dev       Just launch worker + scheduler now in two windows (local test); no install.

.EXAMPLE
    # Run in an ADMIN PowerShell:
    .\setup-queue-cron.ps1

.EXAMPLE
    .\setup-queue-cron.ps1 -PhpPath "C:\wamp64\bin\php\php8.5\php.exe" -AppDir "C:\wamp64\www\lms"

.EXAMPLE
    .\setup-queue-cron.ps1 -Dev
#>

#Requires -Version 5.1
[CmdletBinding()]
param(
    [string]$PhpPath,
    [string]$AppDir = $PSScriptRoot,
    [string]$Queue = 'default',
    [int]$Timeout = 1800,
    [string]$ServiceName = 'LmsQueueWorker',
    [string]$TaskName = 'LMS Scheduler',
    [switch]$Horizon,
    [switch]$NoService,
    [switch]$NoTask,
    [switch]$Dev
)

$ErrorActionPreference = 'Stop'

function Info($m) { Write-Host "==> $m" -ForegroundColor Cyan }
function Ok($m)   { Write-Host "  [OK] $m" -ForegroundColor Green }
function Warn($m) { Write-Host "  [!]  $m" -ForegroundColor Yellow }
function Fail($m) { Write-Host "  [X]  $m" -ForegroundColor Red; exit 1 }

# Wrap a path in double quotes for building an argument string.
function Quote($p) { '"' + $p + '"' }

# $PSScriptRoot is empty when the script is pasted/dot-sourced; fall back to CWD.
if (-not $AppDir) { $AppDir = (Get-Location).Path }

# --- Resolve paths ----------------------------------------------------
if (-not $PhpPath) {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) { $PhpPath = $cmd.Source }
    elseif (Test-Path 'C:\wamp64\bin\php\php8.5\php.exe') { $PhpPath = 'C:\wamp64\bin\php\php8.5\php.exe' }
}
if (-not $PhpPath -or -not (Test-Path $PhpPath)) { Fail "PHP not found. Pass -PhpPath 'C:\path\to\php.exe'." }

$Artisan = Join-Path $AppDir 'artisan'
if (-not (Test-Path $Artisan)) { Fail "artisan not found at $Artisan. Pass -AppDir 'C:\path\to\lms'." }

$WorkerLog = Join-Path $AppDir 'storage\logs\worker.log'

# Worker + scheduler argument strings (quoted artisan path + command).
if ($Horizon) { $WorkerArgs = 'horizon' }
else { $WorkerArgs = "queue:work redis --queue=$Queue --tries=3 --timeout=$Timeout --sleep=3 --max-time=3600" }

$WorkerArgLine = (Quote $Artisan) + ' ' + $WorkerArgs
$SchedArgLine  = (Quote $Artisan) + ' schedule:run'

# --- Dev runner: two windows, no install ------------------------------
if ($Dev) {
    Info "Dev mode -- launching scheduler + worker in separate windows"
    Start-Process -FilePath $PhpPath -ArgumentList ((Quote $Artisan) + ' schedule:work') -WorkingDirectory $AppDir
    Ok "Scheduler window started (schedule:work)"
    Start-Process -FilePath $PhpPath -ArgumentList $WorkerArgLine -WorkingDirectory $AppDir
    Ok "Worker window started ($WorkerArgs)"
    Write-Host "Close those two windows to stop. SyncWatchHistoryJob flushes to MySQL every minute." -ForegroundColor Green
    return
}

# --- Install mode -----------------------------------------------------
Start-Transcript -Path (Join-Path $AppDir 'setup-queue-cron.txt') -Force | Out-Null
try {
    Info "LMS queue + scheduler setup (Windows)"
    Write-Host "    app dir : $AppDir"
    Write-Host "    php     : $PhpPath"
    Write-Host "    queue   : $Queue   timeout: $Timeout s   horizon: $($Horizon.IsPresent)"
    Write-Host ""

    $isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltinRole]::Administrator)
    if (-not $isAdmin) { Warn "Not running as Administrator -- the service + scheduled task will likely fail. Re-run in an elevated PowerShell." }

    # --- Pre-flight ---------------------------------------------------
    Info "Pre-flight checks"
    $envFile = Join-Path $AppDir '.env'
    if (-not (Test-Path $envFile)) { Fail ".env not found in $AppDir" }
    Ok ".env present"

    $qLine = Select-String -Path $envFile -Pattern '^\s*QUEUE_CONNECTION\s*=' | Select-Object -Last 1
    if ($qLine) {
        $qconn = ($qLine.Line -replace '^\s*QUEUE_CONNECTION\s*=\s*', '' -replace '["'']', '').Trim()
        if ($qconn -eq 'redis') { Ok "QUEUE_CONNECTION=redis" } else { Warn "QUEUE_CONNECTION=$qconn (expected redis for this pipeline)" }
    }

    $ping = $null
    foreach ($cli in @('redis-cli', 'memurai-cli')) {
        if (Get-Command $cli -ErrorAction SilentlyContinue) { $ping = (& $cli ping 2>$null); if ($ping) { break } }
    }
    if ($ping -match 'PONG') { Ok "Redis reachable (PONG)" }
    else { Warn "Could not confirm Redis is running (no redis-cli/memurai-cli PONG). Ensure Redis/Memurai is up." }

    Info "Ensuring failed_jobs table + migrations"
    & $PhpPath $Artisan migrate --force | Out-Null
    if ($LASTEXITCODE -eq 0) { Ok "Migrations up to date" } else { Warn "migrate --force returned non-zero" }

    New-Item -ItemType Directory -Force -Path (Split-Path $WorkerLog) | Out-Null

    # --- Worker service -----------------------------------------------
    if (-not $NoService) {
        Info "Queue worker service"
        $nssm = Get-Command nssm -ErrorAction SilentlyContinue

        if ($nssm) {
            if (Get-Service $ServiceName -ErrorAction SilentlyContinue) {
                & nssm stop $ServiceName confirm 2>$null | Out-Null
                & nssm remove $ServiceName confirm 2>$null | Out-Null
            }
            & nssm install $ServiceName $PhpPath | Out-Null
            & nssm set $ServiceName AppParameters $WorkerArgLine | Out-Null
            & nssm set $ServiceName AppDirectory $AppDir | Out-Null
            & nssm set $ServiceName AppStdout $WorkerLog | Out-Null
            & nssm set $ServiceName AppStderr $WorkerLog | Out-Null
            & nssm set $ServiceName AppExit Default Restart | Out-Null
            & nssm set $ServiceName Start SERVICE_AUTO_START | Out-Null
            & nssm start $ServiceName 2>$null | Out-Null
            Ok "NSSM service '$ServiceName' installed and started"
        }
        else {
            Warn "NSSM not found -- falling back to a Task Scheduler 'at startup' worker task."
            Warn "For crash-restart reliability, prefer NSSM: choco install nssm (or download from nssm.cc)."
            $wAction  = New-ScheduledTaskAction -Execute $PhpPath -Argument $WorkerArgLine -WorkingDirectory $AppDir
            $wTrigger = New-ScheduledTaskTrigger -AtStartup
            $wPrin    = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Highest
            $wSet     = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -RestartInterval (New-TimeSpan -Minutes 1) -RestartCount 999
            Register-ScheduledTask -TaskName $ServiceName -Action $wAction -Trigger $wTrigger -Principal $wPrin -Settings $wSet -Force | Out-Null
            Start-ScheduledTask -TaskName $ServiceName
            Ok "Worker task '$ServiceName' registered (at startup) and started"
        }
    }
    else { Warn "Skipping worker service (-NoService)" }

    # --- Scheduler task (every minute) --------------------------------
    if (-not $NoTask) {
        Info "Scheduler task (schedule:run every minute)"
        $sAction  = New-ScheduledTaskAction -Execute $PhpPath -Argument $SchedArgLine -WorkingDirectory $AppDir
        $sTrigger = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 1) -RepetitionDuration (New-TimeSpan -Days 3650)
        $sPrin    = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Highest
        $sSet     = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -MultipleInstances IgnoreNew
        Register-ScheduledTask -TaskName $TaskName -Action $sAction -Trigger $sTrigger -Principal $sPrin -Settings $sSet -Force | Out-Null
        Ok "Scheduled task '$TaskName' created (runs as SYSTEM, every minute)"
    }
    else { Warn "Skipping scheduler task (-NoTask)" }

    # --- Reload code + verify -----------------------------------------
    Info "Signalling workers to reload code (queue:restart)"
    & $PhpPath $Artisan queue:restart | Out-Null
    Ok "queue:restart sent"

    Write-Host ""
    Info "Verification"
    $sched = & $PhpPath $Artisan schedule:list 2>$null | Select-String -Pattern 'SyncWatchHistory|watch:health'
    if ($sched) { Ok "Watch jobs are scheduled"; $sched | ForEach-Object { Write-Host "     $($_.Line.Trim())" } }
    else { Warn "Watch jobs not found in schedule:list -- check routes/console.php" }

    Write-Host ""
    Write-Host "Done. Background pipeline provisioned." -ForegroundColor Green
    Write-Host "  * Worker log : $WorkerLog"
    Write-Host "  * Backlog    : php artisan watch:health"
    Write-Host "  * After deploy: php artisan queue:restart  (then restart the worker service)"
}
finally {
    Stop-Transcript | Out-Null
}
