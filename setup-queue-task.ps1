<#
.SYNOPSIS
    setup-queue-task.ps1 - automatic Windows Server setup for the LMS background processes.

.DESCRIPTION
    The Windows equivalent of setup-queue-cron.sh. Installs and starts:

      1. A queue worker as a Windows Service (via NSSM)  -> php artisan queue:work ...
         (NSSM plays the role Supervisor plays on Linux: auto-start + auto-restart.)
      2. A "run schedule:run every minute" Task Scheduler task
         (Task Scheduler plays the role cron plays on Linux.)

    Safe to re-run: every step is idempotent (existing service/task are replaced).

    Run from an ELEVATED (Administrator) PowerShell, from inside the project folder:

        powershell -ExecutionPolicy Bypass -File .\setup-queue-task.ps1 [options]

.PARAMETER Php
    PHP binary to use. Default: auto-detected `php` on PATH.

.PARAMETER Nssm
    Path to nssm.exe. Default: auto-detected on PATH. Get it from https://nssm.cc/.

.PARAMETER Connection
    Queue connection the worker processes. Default: redis.
    On Windows without Memurai/Redis, use: -Connection database
    (after `php artisan queue:table && php artisan migrate`).

.PARAMETER Queue
    Queue name to process. Default: default.

.PARAMETER Timeout
    Worker --timeout in seconds. Default: 1800 (must be >= the longest job).

.PARAMETER Workers
    Number of parallel worker services. Default: 1.

.PARAMETER RunAsUser
    Windows account to run the worker service and scheduler task.
    Default: LocalSystem / SYSTEM. If set, also pass -RunAsPassword.

.PARAMETER RunAsPassword
    Password for -RunAsUser.

.PARAMETER LogFile
    Save a transcript of all output. Default: .\setup-queue-task.txt

.PARAMETER NoWorker
    Skip the NSSM worker service setup.

.PARAMETER NoScheduler
    Skip the Task Scheduler setup.

.EXAMPLE
    .\setup-queue-task.ps1

.EXAMPLE
    .\setup-queue-task.ps1 -Connection database -Workers 2 -Php "C:\php\php.exe"
#>

[CmdletBinding()]
param(
    [string]$Php,
    [string]$Nssm,
    [string]$Connection = 'redis',
    [string]$Queue = 'default',
    [int]$Timeout = 1800,
    [int]$Workers = 1,
    [string]$RunAsUser,
    [string]$RunAsPassword,
    [string]$LogFile,
    [switch]$NoWorker,
    [switch]$NoScheduler,
    [switch]$Help
)

# ---------------------------------------------------------------------------
# Constants & output helpers
# ---------------------------------------------------------------------------
$ServiceName = 'lms-worker'
$TaskName    = 'LMS Scheduler'
$AppDir      = $PSScriptRoot

function Info($m) { Write-Host "==> $m"  -ForegroundColor Blue }
function Ok($m)   { Write-Host "  + $m"  -ForegroundColor Green }
function Warn($m) { Write-Host "  ! $m"  -ForegroundColor Yellow }
function Die($m)  { throw $m }

if ($Help) {
    Get-Help -Detailed $PSCommandPath
    return
}

# ---------------------------------------------------------------------------
# Logging - mirror all output to a transcript file (like the bash tee/sed).
# ---------------------------------------------------------------------------
if (-not $LogFile) { $LogFile = Join-Path $AppDir 'setup-queue-task.txt' }
$logDir = Split-Path -Parent $LogFile
if ($logDir -and -not (Test-Path $logDir)) { New-Item -ItemType Directory -Force -Path $logDir | Out-Null }

$transcriptStarted = $false
try { Start-Transcript -Path $LogFile -Append | Out-Null; $transcriptStarted = $true } catch { }

$exitCode = 0
try {
    Write-Host ""
    Write-Host "===== setup-queue-task.ps1 - run at $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') ====="
    Write-Host "Log file: $LogFile"

    # -----------------------------------------------------------------------
    # Must be elevated
    # -----------------------------------------------------------------------
    $identity  = [Security.Principal.WindowsIdentity]::GetCurrent()
    $principal = New-Object Security.Principal.WindowsPrincipal($identity)
    if (-not $principal.IsInRole([Security.Principal.WindowsBuiltinRole]::Administrator)) {
        Die "This script must run in an elevated (Administrator) PowerShell."
    }

    if ($RunAsUser -and -not $RunAsPassword) {
        Die "-RunAsUser was set but -RunAsPassword is missing."
    }

    # -----------------------------------------------------------------------
    # Resolve defaults
    # -----------------------------------------------------------------------
    if (-not $Php) {
        $cmd = Get-Command php -ErrorAction SilentlyContinue
        if ($cmd) { $Php = $cmd.Source }
    }
    if (-not $Php) {
        # Common Windows stacks (WAMP/XAMPP/Laragon/standalone) - pick the newest.
        $found = @()
        foreach ($glob in @(
            'C:\wamp64\bin\php\php*\php.exe',
            'C:\wamp\bin\php\php*\php.exe',
            'C:\laragon\bin\php\php*\php.exe',
            'C:\xampp\php\php.exe',
            'C:\php\php.exe'
        )) { $found += Get-ChildItem $glob -ErrorAction SilentlyContinue }
        if ($found) {
            $Php = ($found | Sort-Object FullName -Descending | Select-Object -First 1).FullName
            Warn "PHP auto-detected at $Php (pass -Php to override)."
        }
    }
    if (-not $Php -or -not (Test-Path $Php)) {
        Die "PHP not found. Install PHP or pass -Php C:\path\to\php.exe."
    }

    $artisan = Join-Path $AppDir 'artisan'
    if (-not (Test-Path $artisan)) {
        Die "artisan not found at $artisan - run this from inside the project."
    }

    $phpVersion = (& $Php -r "echo PHP_VERSION;" 2>$null)
    $workerLog  = Join-Path $AppDir 'storage\logs\worker.log'

    Info "Configuration"
    Write-Host "    App dir    : $AppDir"
    Write-Host "    PHP        : $Php ($phpVersion)"
    Write-Host "    Run user   : $(if ($RunAsUser) { $RunAsUser } else { 'LocalSystem / SYSTEM' })"
    Write-Host "    Connection : $Connection   Queue: $Queue   Timeout: ${Timeout}s   Workers: $Workers"

    # -----------------------------------------------------------------------
    # Pre-flight checks
    # -----------------------------------------------------------------------
    Info "Pre-flight checks"

    # Read a couple of .env values for best-effort checks.
    $envPath = Join-Path $AppDir '.env'
    $envMap  = @{}
    if (Test-Path $envPath) {
        foreach ($line in Get-Content $envPath) {
            if ($line -match '^\s*([A-Z0-9_]+)\s*=\s*(.*)\s*$') {
                $envMap[$matches[1]] = $matches[2].Trim('"').Trim("'")
            }
        }
    }

    if ($Connection -eq 'redis') {
        $redisHost = if ($envMap.ContainsKey('REDIS_HOST')) { $envMap['REDIS_HOST'] } else { '127.0.0.1' }
        $redisPort = if ($envMap.ContainsKey('REDIS_PORT')) { [int]$envMap['REDIS_PORT'] } else { 6379 }
        $tcp = New-Object System.Net.Sockets.TcpClient
        try {
            $async = $tcp.BeginConnect($redisHost, $redisPort, $null, $null)
            if ($async.AsyncWaitHandle.WaitOne(1500) -and $tcp.Connected) {
                Ok "Redis reachable at ${redisHost}:${redisPort}"
            } else {
                Warn "Cannot reach Redis at ${redisHost}:${redisPort}. Install Memurai/Redis, or use -Connection database."
            }
        } catch {
            Warn "Cannot reach Redis at ${redisHost}:${redisPort}. Install Memurai/Redis, or use -Connection database."
        } finally { $tcp.Close() }
    }

    if ($envMap.ContainsKey('QUEUE_CONNECTION') -and $envMap['QUEUE_CONNECTION'] -ne $Connection) {
        Warn ".env QUEUE_CONNECTION is '$($envMap['QUEUE_CONNECTION'])' but the worker targets '$Connection'."
    } else {
        Ok ".env QUEUE_CONNECTION matches '$Connection'"
    }

    # failed_jobs may live in its own migration (older Laravel) or inside the
    # combined create_jobs_table migration (Laravel 11+). Detect either.
    $hasFailedJobs = Get-ChildItem "$AppDir\database\migrations\*.php" -ErrorAction SilentlyContinue |
                     Select-String -Pattern 'failed_jobs' -List -Quiet
    if ($hasFailedJobs) {
        Ok "failed_jobs table migration present"
    } else {
        Warn "No failed_jobs migration found. Create + migrate it:"
        Warn "    $Php artisan queue:failed-table ; $Php artisan migrate"
    }

    # Worker command shared by every service instance.
    $workerArgs = "artisan queue:work $Connection --queue=$Queue --tries=3 --timeout=$Timeout --sleep=3 --max-time=3600"
    $stopWaitMs = ($Timeout + 30) * 1000

    # -----------------------------------------------------------------------
    # 1) Queue worker (NSSM Windows service)
    # -----------------------------------------------------------------------
    if (-not $NoWorker) {
        Info "Queue worker (NSSM Windows service)"

        if (-not $Nssm) {
            $cmd = Get-Command nssm -ErrorAction SilentlyContinue
            if ($cmd) { $Nssm = $cmd.Source }
        }
        if (-not $Nssm) {
            foreach ($p in @('C:\nssm\nssm.exe', 'C:\ProgramData\chocolatey\bin\nssm.exe')) {
                if (Test-Path $p) { $Nssm = $p; break }
            }
        }
        if (-not $Nssm -or -not (Test-Path $Nssm)) {
            Warn "NSSM not found. Download it from https://nssm.cc/ and either add it to PATH"
            Warn "or pass -Nssm C:\path\to\nssm.exe. Or re-run with -NoWorker to skip."
            Die  "NSSM missing."
        }

        # Idempotent: remove any existing lms-worker* services first.
        $existing = Get-Service -Name "$ServiceName*" -ErrorAction SilentlyContinue
        foreach ($svc in $existing) {
            & $Nssm stop   $svc.Name        2>$null | Out-Null
            & $Nssm remove $svc.Name confirm 2>$null | Out-Null
            Ok "Removed existing service $($svc.Name)"
        }

        for ($i = 0; $i -lt $Workers; $i++) {
            $name = if ($Workers -eq 1) { $ServiceName } else { '{0}-{1:D2}' -f $ServiceName, $i }
            $log  = if ($Workers -eq 1) { $workerLog }   else { Join-Path $AppDir ("storage\logs\worker-{0:D2}.log" -f $i) }

            & $Nssm install $name $Php                    | Out-Null
            & $Nssm set $name AppDirectory $AppDir        | Out-Null
            & $Nssm set $name AppParameters $workerArgs   | Out-Null
            & $Nssm set $name AppStdout $log              | Out-Null
            & $Nssm set $name AppStderr $log              | Out-Null
            & $Nssm set $name AppRotateFiles 1            | Out-Null
            & $Nssm set $name AppRotateOnline 1           | Out-Null
            & $Nssm set $name AppRotateBytes 10485760     | Out-Null
            & $Nssm set $name Start SERVICE_AUTO_START    | Out-Null
            # Give a running job time to finish on stop (Supervisor stopwaitsecs equivalent).
            & $Nssm set $name AppStopMethodConsole $stopWaitMs | Out-Null
            & $Nssm set $name AppThrottle 10000           | Out-Null
            & $Nssm set $name AppRestartDelay 5000        | Out-Null
            if ($RunAsUser) {
                & $Nssm set $name ObjectName $RunAsUser $RunAsPassword | Out-Null
            }

            & $Nssm start $name 2>$null | Out-Null
            Ok "Installed and started service '$name'"
        }

        Get-Service -Name "$ServiceName*" | Select-Object Name, Status | Format-Table -AutoSize
    } else {
        Warn "Skipping worker setup (-NoWorker)."
    }

    # -----------------------------------------------------------------------
    # 2) Scheduler (Task Scheduler, every minute)
    # -----------------------------------------------------------------------
    if (-not $NoScheduler) {
        Info "Scheduler (Task Scheduler)"

        $action = New-ScheduledTaskAction -Execute $Php -Argument 'artisan schedule:run' -WorkingDirectory $AppDir

        # Trigger: fire now, then repeat every minute (effectively) forever.
        $trigger = New-ScheduledTaskTrigger -Once -At (Get-Date)
        $rep = New-ScheduledTaskTrigger -Once -At (Get-Date) `
                 -RepetitionInterval (New-TimeSpan -Minutes 1) `
                 -RepetitionDuration (New-TimeSpan -Days 3650)
        $trigger.Repetition = $rep.Repetition

        $settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -StartWhenAvailable `
                        -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries

        if ($RunAsUser) {
            Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger `
                -Settings $settings -RunLevel Highest -User $RunAsUser -Password $RunAsPassword -Force | Out-Null
        } else {
            $taskPrincipal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Highest
            Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger `
                -Settings $settings -Principal $taskPrincipal -Force | Out-Null
        }
        Ok "Scheduler task '$TaskName' installed (runs every minute)"
    } else {
        Warn "Skipping scheduler setup (-NoScheduler)."
    }

    # -----------------------------------------------------------------------
    # Done
    # -----------------------------------------------------------------------
    Info "Done. Verify with:"
    Write-Host "    Get-Service -Name '$ServiceName*'"
    Write-Host "    Get-ScheduledTask -TaskName '$TaskName'"
    Write-Host "    $Php artisan schedule:list"
    Write-Host ""
    Write-Host "Reminder: after each deploy run  $Php artisan queue:restart"
}
catch {
    Write-Host "  x $($_.Exception.Message)" -ForegroundColor Red
    $exitCode = 1
}
finally {
    if ($transcriptStarted) { try { Stop-Transcript | Out-Null } catch { } }
}

exit $exitCode
