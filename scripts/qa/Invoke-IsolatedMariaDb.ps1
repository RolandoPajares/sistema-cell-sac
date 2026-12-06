[CmdletBinding()]
param(
    [ValidateSet('Start', 'Status', 'Stop')]
    [string] $Action = 'Status',
    [string] $MariaDbRoot,
    [string] $Root,
    [int] $ProcessId
)

$ErrorActionPreference = 'Stop'

function Assert-IsolatedPath {
    param([Parameter(Mandatory)][string] $Path)

    $resolved = [System.IO.Path]::GetFullPath($Path)
    $tempRoot = [System.IO.Path]::GetFullPath([System.IO.Path]::GetTempPath()).TrimEnd('\')

    if (-not $resolved.StartsWith($tempRoot, [System.StringComparison]::OrdinalIgnoreCase)) {
        throw "El directorio MariaDB QA debe estar dentro de TEMP: $resolved"
    }

    if ($resolved -match '(?i)(xampp|htdocs|sistema-cell-sac)') {
        throw "Se rechazó una ruta potencialmente real: $resolved"
    }

    return $resolved
}

function Get-ServerExecutable {
    param([Parameter(Mandatory)][string] $BasePath)

    $candidate = Join-Path $BasePath 'bin\mysqld.exe'
    if (-not (Test-Path -LiteralPath $candidate -PathType Leaf)) {
        throw "No se encontró mysqld.exe en $candidate"
    }

    return (Resolve-Path -LiteralPath $candidate).Path
}

if ($Action -eq 'Start') {
    if ([string]::IsNullOrWhiteSpace($MariaDbRoot)) {
        throw 'Indique -MariaDbRoot apuntando a una distribución MariaDB QA ya descargada.'
    }

    $MariaDbRoot = (Resolve-Path -LiteralPath $MariaDbRoot).Path
    if ($MariaDbRoot -match '(?i)(xampp|htdocs|sistema-cell-sac)') {
        throw "Se rechazó una distribución MariaDB potencialmente real: $MariaDbRoot"
    }

    $server = Get-ServerExecutable -BasePath $MariaDbRoot
    $existingXampp = Get-Process -Name 'mysqld' -ErrorAction SilentlyContinue | Where-Object {
        $_.Path -match '(?i)(xampp|htdocs|sistema-cell-sac)'
    }
    if ($existingXampp) {
        throw 'Se detectó mysqld.exe de XAMPP; no se inicia QA mientras exista un riesgo de selección incorrecta.'
    }

    $id = [Guid]::NewGuid().ToString('N')
    $Root = Assert-IsolatedPath -Path (Join-Path ([System.IO.Path]::GetTempPath()) "technology_cell_ventas_pipe_$id")
    $data = Join-Path $Root 'datos'
    $pipe = "tc_ventas_$id"
    $database = "tc_ventas_laravel_qa$id"
    New-Item -ItemType Directory -Path $data -Force | Out-Null

    $initializer = Join-Path $MariaDbRoot 'bin\mariadb-install-db.exe'
    if (-not (Test-Path -LiteralPath $initializer -PathType Leaf)) {
        $initializer = Join-Path $MariaDbRoot 'bin\mysql_install_db.exe'
    }
    if (-not (Test-Path -LiteralPath $initializer -PathType Leaf)) {
        throw "No se encontró un inicializador de sistema MariaDB en $MariaDbRoot"
    }

    & $initializer "--datadir=$data" '--password=' '--skip-networking' "--socket=$pipe" 2>&1 | Out-Host
    if ($LASTEXITCODE -ne 0) {
        throw "La inicialización MariaDB falló con código $LASTEXITCODE"
    }

    $config = Join-Path $Root 'my.ini'
    @("[mysqld]", "basedir=$MariaDbRoot", "datadir=$data", 'skip_networking=1', "socket=$pipe", 'bind-address=127.0.0.1', 'skip-name-resolve', 'innodb_flush_log_at_trx_commit=1', 'sync_binlog=1') | Set-Content -LiteralPath $config -Encoding UTF8

    $process = Start-Process -FilePath $server -ArgumentList "--defaults-file=$config", '--console' -PassThru -WindowStyle Hidden
    [pscustomobject]@{ Root = $Root; Config = $config; Data = $data; Pipe = $pipe; Database = $database; ProcessId = $process.Id; Server = $server } | ConvertTo-Json -Compress
    exit 0
}

if ([string]::IsNullOrWhiteSpace($Root)) {
    throw 'Indique -Root con el directorio de la instancia QA.'
}

$Root = Assert-IsolatedPath -Path $Root

if ($Action -eq 'Status') {
    $config = Join-Path $Root 'my.ini'
    if (-not (Test-Path -LiteralPath $config -PathType Leaf)) {
        throw "No se encontró la configuración QA: $config"
    }

    $running = Get-CimInstance Win32_Process -Filter "Name = 'mysqld.exe'" | Where-Object { $_.CommandLine -like "*--defaults-file=$config*" }
    [pscustomobject]@{ Root = $Root; Running = [bool] $running; ProcessIds = @($running.ProcessId) } | ConvertTo-Json -Compress
    exit 0
}

if ($ProcessId -le 0) {
    $config = Join-Path $Root 'my.ini'
    $process = Get-CimInstance Win32_Process -Filter "Name = 'mysqld.exe'" | Where-Object { $_.CommandLine -like "*--defaults-file=$config*" } | Select-Object -First 1
    if ($process) {
        $ProcessId = [int] $process.ProcessId
    }
}

if ($ProcessId -le 0) {
    Write-Output 'No hay una instancia QA activa.'
    exit 0
}

$target = Get-Process -Id $ProcessId -ErrorAction Stop
$executable = $target.Path
if ($executable -match '(?i)(xampp|htdocs|sistema-cell-sac)' -or $executable -notmatch '(?i)mysqld\.exe$') {
    throw "Se rechazó detener un proceso no aislado: $executable"
}

Stop-Process -Id $ProcessId -Force
Write-Output "Instancia QA detenida: $ProcessId"
