# Secure local MySQL 8.0 provisioning for TapLoop SaaS
# Creates taploop_db and taploop_user (scoped strictly to taploop_db.*)
# Prompts securely for MySQL root password via masked local Windows dialog or hidden console input.
# Never echoes, logs, or commits any password.

param([switch]$Gui)

$ErrorActionPreference = 'Stop'

$mysqlExe = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe'
if (-not (Test-Path $mysqlExe)) {
    throw "MySQL 8.0 client not found at $mysqlExe"
}

$projectRoot = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectRoot '.env'
$envExamplePath = Join-Path $projectRoot '.env.example'

if (-not (Test-Path $envPath) -and (Test-Path $envExamplePath)) {
    Copy-Item $envExamplePath $envPath
}

function Show-PasswordDialog {
    param([string]$Message = "Enter your MySQL 8.0 'root' password to create 'taploop_db' and 'taploop_user':")

    Add-Type -AssemblyName System.Windows.Forms
    Add-Type -AssemblyName System.Drawing

    $form = New-Object System.Windows.Forms.Form
    $form.Text = "TapLoop — MySQL 8.0 Setup"
    $form.Size = New-Object System.Drawing.Size(440, 220)
    $form.StartPosition = "CenterScreen"
    $form.FormBorderStyle = "FixedDialog"
    $form.MaximizeBox = $false
    $form.MinimizeBox = $false
    $form.TopMost = $true

    $label = New-Object System.Windows.Forms.Label
    $label.Location = New-Object System.Drawing.Point(20, 18)
    $label.Size = New-Object System.Drawing.Size(385, 44)
    $label.Text = $Message
    $label.Font = New-Object System.Drawing.Font("Segoe UI", 9.5)
    $form.Controls.Add($label)

    $note = New-Object System.Windows.Forms.Label
    $note.Location = New-Object System.Drawing.Point(20, 62)
    $note.Size = New-Object System.Drawing.Size(385, 20)
    $note.Text = "Input is masked and never printed to chat, logs, or Git."
    $note.ForeColor = [System.Drawing.Color]::DimGray
    $note.Font = New-Object System.Drawing.Font("Segoe UI", 8.5)
    $form.Controls.Add($note)

    $textBox = New-Object System.Windows.Forms.TextBox
    $textBox.Location = New-Object System.Drawing.Point(20, 90)
    $textBox.Size = New-Object System.Drawing.Size(380, 26)
    $textBox.UseSystemPasswordChar = $true
    $textBox.Font = New-Object System.Drawing.Font("Segoe UI", 10)
    $form.Controls.Add($textBox)

    $okButton = New-Object System.Windows.Forms.Button
    $okButton.Location = New-Object System.Drawing.Point(225, 134)
    $okButton.Size = New-Object System.Drawing.Size(95, 32)
    $okButton.Text = "Connect"
    $okButton.DialogResult = [System.Windows.Forms.DialogResult]::OK
    $form.AcceptButton = $okButton
    $form.Controls.Add($okButton)

    $cancelButton = New-Object System.Windows.Forms.Button
    $cancelButton.Location = New-Object System.Drawing.Point(325, 134)
    $cancelButton.Size = New-Object System.Drawing.Size(75, 32)
    $cancelButton.Text = "Cancel"
    $cancelButton.DialogResult = [System.Windows.Forms.DialogResult]::Cancel
    $form.CancelButton = $cancelButton
    $form.Controls.Add($cancelButton)

    $form.Add_Shown({ $form.Activate(); $textBox.Focus() })
    $result = $form.ShowDialog()

    if ($result -ne [System.Windows.Forms.DialogResult]::OK) {
        $form.Dispose()
        return $null
    }

    $val = $textBox.Text
    $textBox.Text = ""
    $form.Dispose()
    return $val
}

# Check if .env already has a working taploop_user connection to taploop_db
$existingEnv = @{}
if (Test-Path $envPath) {
    foreach ($line in Get-Content $envPath) {
        if ($line -match '^\s*([A-Z0-9_]+)=(.*)$') {
            $k = $matches[1]
            $v = $matches[2].Trim().Trim('"')
            $existingEnv[$k] = $v
        }
    }
}

if ($existingEnv['DB_CONNECTION'] -eq 'mysql' -and $existingEnv['DB_DATABASE'] -eq 'taploop_db' -and $existingEnv['DB_USERNAME'] -eq 'taploop_user' -and $existingEnv['DB_PASSWORD']) {
    $tmpCheck = [System.IO.Path]::GetTempFileName()
    try {
        Set-Content -Path $tmpCheck -Value "[client]`r`nuser=taploop_user`r`npassword=$($existingEnv['DB_PASSWORD'])`r`nhost=127.0.0.1`r`nport=3306" -Encoding ASCII
        & $mysqlExe "--defaults-extra-file=$tmpCheck" taploop_db -e "SELECT 1;" 2>$null | Out-Null
        if ($LASTEXITCODE -eq 0) {
            Write-Host "Existing MySQL configuration for 'taploop_user'@'taploop_db' verified." -ForegroundColor Green
            exit 0
        }
    }
    finally {
        if (Test-Path $tmpCheck) { Remove-Item $tmpCheck -Force }
    }
}

# Generate a strong random password for taploop_user (alphanumeric + safe symbols)
$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#%_-'
$bytes = New-Object byte[] 24
[System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
$appPass = -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })

$sql = @"
CREATE DATABASE IF NOT EXISTS ``taploop_db`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'taploop_user'@'localhost' IDENTIFIED BY '$appPass';
CREATE USER IF NOT EXISTS 'taploop_user'@'127.0.0.1' IDENTIFIED BY '$appPass';
ALTER USER 'taploop_user'@'localhost' IDENTIFIED BY '$appPass';
ALTER USER 'taploop_user'@'127.0.0.1' IDENTIFIED BY '$appPass';
GRANT ALL PRIVILEGES ON ``taploop_db``.* TO 'taploop_user'@'localhost';
GRANT ALL PRIVILEGES ON ``taploop_db``.* TO 'taploop_user'@'127.0.0.1';
FLUSH PRIVILEGES;
"@

$tmpSql = [System.IO.Path]::GetTempFileName()
$tmpDefaults = [System.IO.Path]::GetTempFileName()

try {
    Set-Content -Path $tmpSql -Value $sql -Encoding UTF8

    $promptMsg = "Enter your MySQL 8.0 'root' password to create 'taploop_db' and 'taploop_user':"
    $provisioned = $false

    while (-not $provisioned) {
        if ($Gui -or ([Environment]::UserInteractive -and [Console]::IsInputRedirected)) {
            $rootPlain = Show-PasswordDialog -Message $promptMsg
            if ($null -eq $rootPlain) {
                throw "MySQL setup cancelled by user."
            }
        } else {
            $rootSecure = Read-Host -Prompt $promptMsg -AsSecureString
            $bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($rootSecure)
            $rootPlain = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($bstr)
            [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
        }

        Set-Content -Path $tmpDefaults -Value "[client]`r`nuser=root`r`npassword=$rootPlain`r`nhost=127.0.0.1`r`nport=3306" -Encoding ASCII
        $rootPlain = $null

        & $mysqlExe "--defaults-extra-file=$tmpDefaults" -e "SOURCE $($tmpSql -replace '\\','/');" 2>$null
        if ($LASTEXITCODE -eq 0) {
            $provisioned = $true
        } else {
            $promptMsg = "Authentication failed. Re-enter your MySQL 8.0 'root' password (or click Cancel):"
            if (-not ($Gui -or ([Environment]::UserInteractive -and [Console]::IsInputRedirected))) {
                throw "MySQL root authentication failed."
            }
        }
    }

    # Verify connectivity as taploop_user
    Set-Content -Path $tmpDefaults -Value "[client]`r`nuser=taploop_user`r`npassword=$appPass`r`nhost=127.0.0.1`r`nport=3306" -Encoding ASCII
    & $mysqlExe "--defaults-extra-file=$tmpDefaults" taploop_db -e "SELECT 'Connected to taploop_db' AS status;" | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw "Verification connection as taploop_user failed."
    }

    # Update .env securely
    $envLines = Get-Content $envPath
    $updates = @{
        'APP_NAME'      = '"TapLoop"'
        'APP_URL'       = 'http://127.0.0.1:8000'
        'DB_CONNECTION' = 'mysql'
        'DB_HOST'       = '127.0.0.1'
        'DB_PORT'       = '3306'
        'DB_DATABASE'   = 'taploop_db'
        'DB_USERNAME'   = 'taploop_user'
        'DB_PASSWORD'   = "`"$appPass`""
    }

    $seen = @{}
    $newLines = foreach ($line in $envLines) {
        $matched = $false
        foreach ($key in $updates.Keys) {
            if ($line -match "^#?\s*$key=") {
                if (-not $seen.ContainsKey($key)) {
                    $seen[$key] = $true
                    "$key=$($updates[$key])"
                }
                $matched = $true
                break
            }
        }
        if (-not $matched) { $line }
    }

    foreach ($key in $updates.Keys) {
        if (-not $seen.ContainsKey($key)) {
            $newLines += "$key=$($updates[$key])"
        }
    }

    Set-Content -Path $envPath -Value $newLines -Encoding UTF8
    Write-Host "Success: 'taploop_db' and 'taploop_user' configured, and .env updated (no passwords printed)." -ForegroundColor Green
}
finally {
    $rootPlain = $null
    $appPass = $null
    if (Test-Path $tmpSql) { Remove-Item $tmpSql -Force }
    if (Test-Path $tmpDefaults) { Remove-Item $tmpDefaults -Force }
}
