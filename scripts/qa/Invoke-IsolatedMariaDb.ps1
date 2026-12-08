[CmdletBinding()]
param(
    [ValidateSet('Start', 'Status', 'Stop')]
    [string] $Action = 'Status',
    [string] $MariaDbRoot,
    [string] $Root,
    [int] $ProcessId
)

$ErrorActionPreference = 'Stop'
$tempRoot = (Get-Item -LiteralPath ([IO.Path]::GetTempPath())).FullName.TrimEnd('\')

function Get-QaDirectory {
    param([string] $Path, [string] $Pattern)

    $item = Get-Item -LiteralPath $Path
    if (-not $item.PSIsContainer -or $item.Parent.FullName.TrimEnd('\') -ne $tempRoot -or
        $item.Name -notmatch $Pattern -or ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
        throw 'Expected a dedicated QA directory directly under TEMP.'
    }
    $item
}

function Get-QaInstance {
    param([string] $Path)

    $item = Get-QaDirectory $Path '^technology_cell_ventas_pipe_[a-f0-9]{32}$'
    $id = $item.Name.Substring('technology_cell_ventas_pipe_'.Length)
    $data = Get-Item -LiteralPath (Join-Path $item.FullName 'datos')
    if (-not $data.PSIsContainer -or ($data.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
        throw 'Invalid QA data directory.'
    }
    [pscustomobject]@{
        Root = $item.FullName
        Data = $data.FullName
        Pipe = "tc_ventas_$id"
        Database = "tc_ventas_laravel_qa$id"
    }
}

function Get-QaProcesses {
    param($Instance)

    $dataArg = [regex]::Escape(('--datadir="{0}"' -f $Instance.Data))
    $pipeArg = [regex]::Escape("--socket=$($Instance.Pipe)")
    Get-CimInstance Win32_Process -Filter "Name = 'mysqld.exe'" | Where-Object {
        $_.ExecutablePath -and
        $_.ExecutablePath -match ('^' + [regex]::Escape($tempRoot) + '\\technology_cell_mariadb_10432_[a-f0-9]{32}\\bin\\mysqld\.exe$') -and
        $_.CommandLine -match "\s--no-defaults\s" -and
        $_.CommandLine -match "\s$dataArg(?:\s|$)" -and
        $_.CommandLine -match "\s$pipeArg(?:\s|$)" -and
        $_.CommandLine -match "\s--skip-networking(?:\s|$)"
    }
}

if ($Action -eq 'Start') {
    if (-not $MariaDbRoot) {
        throw 'Specify the disposable MariaDB 10.4.32 distribution with -MariaDbRoot.'
    }
    $distribution = Get-QaDirectory $MariaDbRoot '^technology_cell_mariadb_10432_[a-f0-9]{32}$'
    $bin = Get-Item -LiteralPath (Join-Path $distribution.FullName 'bin')
    $server = Get-Item -LiteralPath (Join-Path $bin.FullName 'mysqld.exe')
    $client = Get-Item -LiteralPath (Join-Path $bin.FullName 'mysql.exe')
    $initializer = Get-Item -LiteralPath (Join-Path $bin.FullName 'mariadb-install-db.exe') -ErrorAction SilentlyContinue
    if (-not $initializer) {
        $initializer = Get-Item -LiteralPath (Join-Path $bin.FullName 'mysql_install_db.exe')
    }
    foreach ($item in @($bin, $server, $client, $initializer)) {
        if ($item.Attributes -band [IO.FileAttributes]::ReparsePoint) {
            throw 'The QA bin directory and executables cannot be links.'
        }
    }

    $Root = Join-Path $tempRoot ('technology_cell_ventas_pipe_' + [Guid]::NewGuid().ToString('N'))
    New-Item -ItemType Directory -Path $Root | Out-Null
    New-Item -ItemType Directory -Path (Join-Path $Root 'datos') | Out-Null
    $instance = Get-QaInstance $Root
    $data = $instance.Data
    $pipe = $instance.Pipe
    & $initializer.FullName "--datadir=$data" '--skip-networking' "--socket=$pipe" | Out-Host
    if ($LASTEXITCODE -ne 0) {
        throw "MariaDB QA initialization failed ($LASTEXITCODE) in $Root."
    }

    $serverArgs = @('--no-defaults', ('--basedir="{0}"' -f $distribution.FullName),
        ('--datadir="{0}"' -f $data), "--socket=$pipe", '--skip-networking', '--enable-named-pipe',
        '--skip-name-resolve', '--local-infile=0', '--event-scheduler=OFF', '--console')
    $process = Start-Process -FilePath $server.FullName -ArgumentList $serverArgs -PassThru -WindowStyle Hidden -RedirectStandardOutput (Join-Path $Root 'server.out') -RedirectStandardError (Join-Path $Root 'server.err')
    try {
        $timer = [Diagnostics.Stopwatch]::StartNew()
        while ($timer.Elapsed.TotalSeconds -lt 20 -and -not $process.HasExited) {
            $probe = Start-Process -FilePath $client.FullName -ArgumentList @('--no-defaults', '--protocol=pipe',
                "--socket=$pipe", '-uroot', '--connect-timeout=1', '--batch', '--raw', '--skip-column-names',
                '-e', '"SELECT @@version, @@datadir, @@skip_networking + 0, @@socket"') -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $Root 'probe.out') -RedirectStandardError (Join-Path $Root 'probe.err')
            $null = $probe.Handle
            if (-not $probe.WaitForExit(2000)) {
                $probe.Kill()
                $probe.WaitForExit()
            }
            if ($probe.ExitCode -eq 0) {
                $version, $actualData, $noTcp, $actualPipe = (Get-Content -LiteralPath (Join-Path $Root 'probe.out') -Raw).Trim() -split "\t"
                if ($version -ne '10.4.32-MariaDB' -or $actualData.TrimEnd('\', '/').Replace('/', '\') -ne $data -or
                    $noTcp -ne '1' -or $actualPipe -ne $pipe) {
                    throw 'The pipe does not identify the new isolated MariaDB.'
                }
                $instance | Add-Member -NotePropertyName ProcessId -NotePropertyValue $process.Id
                $instance | Add-Member -NotePropertyName Server -NotePropertyValue $server.FullName
                $instance | ConvertTo-Json -Compress
                return
            }
            Start-Sleep -Milliseconds 200
        }
        throw "MariaDB QA was not ready. Review server.err and probe.err in $Root."
    } catch {
        if (-not $process.HasExited) {
            $process.Kill()
        }
        throw
    }
}

if (-not $Root) {
    throw 'Specify -Root with the QA directory returned by Start.'
}

$instance = Get-QaInstance $Root
$running = @(Get-QaProcesses $instance)
if ($Action -eq 'Status') {
    [pscustomobject]@{ Root = $instance.Root; Running = $running.Count -gt 0; ProcessIds = @($running | ForEach-Object ProcessId) } | ConvertTo-Json -Compress
    return
}

if ($ProcessId) {
    $running = @($running | Where-Object ProcessId -eq $ProcessId)
    if ($running.Count -ne 1) {
        throw 'The given PID does not belong to this QA directory and pipe.'
    }
}
if ($running.Count -gt 1) {
    throw 'Multiple processes match the QA identity.'
}
if ($running.Count -eq 1) {
    $process = Get-Process -Id $running[0].ProcessId
    if ($process.Path -ne $running[0].ExecutablePath -or [math]::Abs(($process.StartTime - $running[0].CreationDate).TotalMilliseconds) -ge 1) {
        throw 'The identity of the QA process changed.'
    }
    Stop-Process -InputObject $process
    if (-not $process.WaitForExit(10000)) {
        throw 'MariaDB QA did not stop within 10 seconds.'
    }
}
