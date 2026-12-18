param([string] $PhpPath = 'C:\xampp\php\php.exe')

$ErrorActionPreference = 'Stop'
$phpExecutable = (Get-Command $PhpPath -CommandType Application).Source
$webRoot = Join-Path $PSScriptRoot 'public'
$runtimeDirectory = Join-Path ([IO.Path]::GetTempPath()) 'hoan-my-demo-local'
$launchId = Get-Date -Format 'yyyyMMdd-HHmmss-fff'
$previousPortal = $env:HOANMY_PORTAL
$processes = @()

function Get-AppDatabaseVersion {
    $check = 'try { require ''app/appointments.php''; echo db()->getAttribute(PDO::ATTR_SERVER_VERSION); } catch (PDOException $exception) { exit(1); }'
    Push-Location -LiteralPath $PSScriptRoot
    try {
        & $phpExecutable -r $check
    } finally {
        Pop-Location
    }
}

$mysqlVersion = Get-AppDatabaseVersion
if (!$mysqlVersion) {
    $mysqlRuntime = Join-Path $PSScriptRoot '.local-mysql'
    $mysqlConfig = Join-Path $mysqlRuntime 'mysql.ini'
    if (Test-Path -LiteralPath $mysqlConfig) {
        $mysqlInstall = Get-ChildItem -LiteralPath $mysqlRuntime -Directory -Filter 'mysql-*-winx64' |
            Sort-Object Name -Descending | Select-Object -First 1
        if (!$mysqlInstall) { throw "MySQL binaries are missing from $mysqlRuntime." }
        $mysqlExecutable = Join-Path $mysqlInstall.FullName 'bin\mysqld.exe'
        $mysqlProcess = Start-Process -FilePath $mysqlExecutable -ArgumentList ('--defaults-file="{0}" --console' -f $mysqlConfig) `
            -WorkingDirectory $mysqlInstall.FullName -WindowStyle Hidden -PassThru `
            -RedirectStandardOutput (Join-Path $mysqlRuntime "mysql-$launchId.out.log") `
            -RedirectStandardError (Join-Path $mysqlRuntime "mysql-$launchId.err.log")
        for ($attempt = 0; $attempt -lt 30 -and !$mysqlProcess.WaitForExit(300); $attempt++) {
            $mysqlVersion = Get-AppDatabaseVersion
            if ($mysqlVersion) { break }
        }
    }
    if (!$mysqlVersion) { throw 'Could not connect to MySQL. Check the database settings in README.md.' }
}

$portals = @(
    @{ Name = 'patient'; Address = '127.0.0.1:8000'; Sessions = 'sessions' }
    @{ Name = 'staff'; Address = '127.0.0.1:8001'; Sessions = 'staff-sessions' }
)

try {
    foreach ($portal in $portals) {
        $sessionDirectory = Join-Path $runtimeDirectory $portal.Sessions
        New-Item -ItemType Directory -Path $sessionDirectory -Force | Out-Null
        $logName = "$($portal.Name)-$launchId"
        $env:HOANMY_PORTAL = $portal.Name
        $phpArguments = @('-d', ('"session.save_path={0}"' -f $sessionDirectory), '-S', $portal.Address)
        $phpProcess = Start-Process -FilePath $phpExecutable -ArgumentList $phpArguments `
            -WorkingDirectory $webRoot -WindowStyle Hidden -PassThru `
            -RedirectStandardOutput (Join-Path $runtimeDirectory "$logName.out.log") `
            -RedirectStandardError (Join-Path $runtimeDirectory "$logName.err.log")
        $processes += $phpProcess
        $started = $false
        for ($attempt = 0; $attempt -lt 5 -and !$phpProcess.WaitForExit(200); $attempt++) {
            try {
                $response = Invoke-WebRequest -Uri "http://$($portal.Address)/" -UseBasicParsing -TimeoutSec 2
                $started = $response.StatusCode -eq 200 -and !$phpProcess.HasExited
                if ($started) { break }
            } catch [System.Net.WebException] {
                # Retry while PHP is starting.
            }
        }
        if (!$started) {
            throw "PHP server at $($portal.Address) failed to start. See $runtimeDirectory."
        }
    }

    $workerScript = Join-Path $PSScriptRoot 'bin\process-reminders.php'
    $worker = Start-Process -FilePath $phpExecutable -ArgumentList ('"{0}" --watch' -f $workerScript) `
        -WorkingDirectory $PSScriptRoot -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput (Join-Path $runtimeDirectory "reminders-$launchId.out.log") `
        -RedirectStandardError (Join-Path $runtimeDirectory "reminders-$launchId.err.log")
    $processes += $worker
    if ($worker.WaitForExit(200)) {
        throw "Reminder worker failed to start. See $runtimeDirectory."
    }

    Write-Output "MySQL server     $mysqlVersion"
    Write-Output 'Patient website  http://127.0.0.1:8000/'
    Write-Output 'Staff portal     http://127.0.0.1:8001/'
    Write-Output 'Simulated reminder worker started.'
} catch {
    foreach ($phpProcess in $processes) {
        if (!$phpProcess.HasExited) {
            Stop-Process -InputObject $phpProcess -ErrorAction SilentlyContinue
        }
    }
    throw
} finally {
    $env:HOANMY_PORTAL = $previousPortal
}
