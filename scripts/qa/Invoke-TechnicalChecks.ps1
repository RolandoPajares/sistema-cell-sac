[CmdletBinding()]
param(
    [Parameter(Mandatory)]
    [ValidateSet('Performance', 'Concurrency', 'Recovery')]
    [string] $Action,
    [string] $BaseUrl,
    [ValidateRange(1, 1000)]
    [int] $Samples = 20,
    [int[]] $Stages = @(1, 2, 4),
    [string] $RequestPath = '/api/v1/catalogo?per_page=20',
    [string] $BackupFile,
    [string] $ExpectedSha256,
    [string] $SourceRoot,
    [string] $TargetRoot,
    [string] $TargetDatabase,
    [switch] $Execute
)

$ErrorActionPreference = 'Stop'

switch ($Action) {
    'Performance' {
        if (-not $Execute -or -not $BaseUrl) {
            throw 'Specify -Execute and -BaseUrl for an independently provisioned synthetic HTTP instance.'
        }
        & node (Join-Path $PSScriptRoot 'Measure-QaHttp.mjs') $BaseUrl $RequestPath $Samples ($Stages -join ',')
        if ($LASTEXITCODE -ne 0) {
            throw "HTTP measurement failed ($LASTEXITCODE)."
        }
    }
    'Concurrency' {
        throw 'The repository integration suite is sequential. No simultaneous MariaDB test runner is wired to this action.'
    }
    'Recovery' {
        if (-not $Execute) {
            if (-not $BackupFile -or -not (Test-Path -LiteralPath $BackupFile -PathType Leaf)) {
                throw 'Specify -BackupFile for read-only SHA-256 inspection.'
            }
            Get-FileHash -Algorithm SHA256 -LiteralPath $BackupFile | ConvertTo-Json
            return
        }
        if (-not $SourceRoot -or -not $TargetRoot -or -not $TargetDatabase -or
            ($BackupFile -and -not $ExpectedSha256) -or ($ExpectedSha256 -and -not $BackupFile)) {
            throw 'Specify distinct QA roots, a QA schema, and, for an existing trusted synthetic dump, its path and SHA-256.'
        }
        $recoveryArguments = @((Join-Path $PSScriptRoot 'MariaDbRecovery.php'), $SourceRoot, $TargetRoot, $TargetDatabase)
        if ($BackupFile) {
            $recoveryArguments += @($BackupFile, $ExpectedSha256)
        }
        & php @recoveryArguments
        if ($LASTEXITCODE -ne 0) {
            throw "Isolated recovery failed ($LASTEXITCODE). Discard the target and use a new instance for retries."
        }
    }
}
