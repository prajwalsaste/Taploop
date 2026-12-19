# Automated MySQL backup for TapLoop SaaS (uses --defaults-extra-file safely)
param([string]$OutputDir = "")

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $projectRoot
try {
    if ($OutputDir) {
        & "P:\Development\php84\php.exe" artisan taploop:backup-db --path="$OutputDir"
    } else {
        & "P:\Development\php84\php.exe" artisan taploop:backup-db
    }
    if ($LASTEXITCODE -ne 0) {
        throw "Backup command exited with code $LASTEXITCODE"
    }
}
finally {
    Pop-Location
}

