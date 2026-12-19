# Safe MySQL restore script for TapLoop SaaS (restores .sql dump into target database)
param(
    [Parameter(Mandatory = $true)][string]$SqlFile,
    [string]$TargetDatabase = ""
)

$ErrorActionPreference = 'Stop'
$mysqlExe = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe'
if (-not (Test-Path $mysqlExe)) {
    throw "MySQL client not found at $mysqlExe"
}
if (-not (Test-Path $SqlFile)) {
    throw "SQL backup file not found: $SqlFile"
}

$projectRoot = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectRoot '.env'
$envMap = @{}
foreach ($line in Get-Content $envPath) {
    if ($line -match '^\s*([A-Z0-9_]+)=(.*)$') {
        $envMap[$matches[1]] = $matches[2].Trim().Trim('"')
    }
}

$db = if ($TargetDatabase) { $TargetDatabase } else { $envMap['DB_DATABASE'] }
$user = $envMap['DB_USERNAME']
$pass = $envMap['DB_PASSWORD']
$dbHost = $envMap['DB_HOST']
$dbPort = $envMap['DB_PORT']

$tmpDefaults = [System.IO.Path]::GetTempFileName()
try {
    Set-Content -Path $tmpDefaults -Value "[client]`r`nuser=$user`r`npassword=`"$pass`"`r`nhost=$dbHost`r`nport=$dbPort" -Encoding ASCII
    & $mysqlExe "--defaults-extra-file=$tmpDefaults" $db -e "SOURCE $($SqlFile -replace '\\','/');"
    if ($LASTEXITCODE -ne 0) {
        throw "MySQL restore failed with code $LASTEXITCODE"
    }
    Write-Host "Restored backup '$SqlFile' into '$db' cleanly." -ForegroundColor Green
}
finally {
    if (Test-Path $tmpDefaults) { Remove-Item $tmpDefaults -Force }
}

