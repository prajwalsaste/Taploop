# Secure provisioning for isolated MySQL 8.0 test database (taploop_test_db)
# Never modifies or deletes taploop_db or any unrelated databases.
# Prompts securely for MySQL root password via masked local Windows dialog if needed.

param([switch]$Gui)

$ErrorActionPreference = 'Stop'

$mysqlExe = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe'
if (-not (Test-Path $mysqlExe)) {
    throw "MySQL 8.0 client not found at $mysqlExe"
}

$projectRoot = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectRoot '.env'
if (-not (Test-Path $envPath)) {
    throw ".env file not found at $envPath"
}

$existingEnv = @{}
foreach ($line in Get-Content $envPath) {
    if ($line -match '^\s*([A-Z0-9_]+)=(.*)$') {
        $k = $matches[1]
        $v = $matches[2].Trim().Trim('"')
        $existingEnv[$k] = $v
    }
}

$appUser = $existingEnv['DB_USERNAME']
$appPass = $existingEnv['DB_PASSWORD']
if (-not $appUser -or -not $appPass) {
    throw "DB_USERNAME / DB_PASSWORD missing in .env"
}

# 1. Check if taploop_test_db already exists and is accessible by taploop_user
$tmpCheck = [System.IO.Path]::GetTempFileName()
try {
    Set-Content -Path $tmpCheck -Value "[client]`r`nuser=$appUser`r`npassword=$appPass`r`nhost=127.0.0.1`r`nport=3306" -Encoding ASCII
    $prevPref = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    & $mysqlExe "--defaults-extra-file=$tmpCheck" taploop_test_db -e "SELECT 1;" 2>&1 | Out-Null
    $checkCode = $LASTEXITCODE
    $ErrorActionPreference = $prevPref
    if ($checkCode -eq 0) {
        Write-Host "Isolated test database 'taploop_test_db' already verified for '$appUser'." -ForegroundColor Green
        exit 0
    }
}
finally {
    if (Test-Path $tmpCheck) { Remove-Item $tmpCheck -Force }
}

function Show-PasswordDialog {
    param([string]$Message = "Enter your MySQL 8.0 'root' password to create 'taploop_test_db' (taploop_db will NOT be touched):")

    Add-Type -AssemblyName System.Windows.Forms
    Add-Type -AssemblyName System.Drawing

    $form = New-Object System.Windows.Forms.Form
    $form.Text = "TapLoop — Isolated Test DB Setup"
    $form.Size = New-Object System.Drawing.Size(440, 225)
    $form.StartPosition = "CenterScreen"
    $form.FormBorderStyle = "FixedDialog"
    $form.MaximizeBox = $false
    $form.MinimizeBox = $false
    $form.TopMost = $true

    $label = New-Object System.Windows.Forms.Label
    $label.Location = New-Object System.Drawing.Point(20, 18)
    $label.Size = New-Object System.Drawing.Size(390, 44)
    $label.Text = $Message
    $label.Font = New-Object System.Drawing.Font("Segoe UI", 9.5)
    $form.Controls.Add($label)

    $note = New-Object System.Windows.Forms.Label
    $note.Location = New-Object System.Drawing.Point(20, 64)
    $note.Size = New-Object System.Drawing.Size(390, 20)
    $note.Text = "Input is masked and never printed to chat, logs, or Git."
    $note.ForeColor = [System.Drawing.Color]::DimGray
    $note.Font = New-Object System.Drawing.Font("Segoe UI", 8.5)
    $form.Controls.Add($note)

    $textBox = New-Object System.Windows.Forms.TextBox
    $textBox.Location = New-Object System.Drawing.Point(20, 92)
    $textBox.Size = New-Object System.Drawing.Size(380, 26)
    $textBox.UseSystemPasswordChar = $true
    $textBox.Font = New-Object System.Drawing.Font("Segoe UI", 10)
    $form.Controls.Add($textBox)

    $okButton = New-Object System.Windows.Forms.Button
    $okButton.Location = New-Object System.Drawing.Point(225, 136)
    $okButton.Size = New-Object System.Drawing.Size(95, 32)
    $okButton.Text = "Create Test DB"
    $okButton.DialogResult = [System.Windows.Forms.DialogResult]::OK
    $form.AcceptButton = $okButton
    $form.Controls.Add($okButton)

    $cancelButton = New-Object System.Windows.Forms.Button
    $cancelButton.Location = New-Object System.Drawing.Point(325, 136)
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

$sql = @"
CREATE DATABASE IF NOT EXISTS ``taploop_test_db`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON ``taploop_test_db``.* TO '$appUser'@'localhost';
GRANT ALL PRIVILEGES ON ``taploop_test_db``.* TO '$appUser'@'127.0.0.1';
FLUSH PRIVILEGES;
"@

$tmpSql = [System.IO.Path]::GetTempFileName()
$tmpDefaults = [System.IO.Path]::GetTempFileName()

try {
    Set-Content -Path $tmpSql -Value $sql -Encoding UTF8
    $promptMsg = "Enter your MySQL 8.0 'root' password to create isolated 'taploop_test_db':"
    $provisioned = $false

    while (-not $provisioned) {
        if ($Gui -or ([Environment]::UserInteractive -and [Console]::IsInputRedirected)) {
            $rootPlain = Show-PasswordDialog -Message $promptMsg
            if ($null -eq $rootPlain) {
                throw "MySQL test DB setup cancelled by user."
            }
        } else {
            $rootSecure = Read-Host -Prompt $promptMsg -AsSecureString
            $bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($rootSecure)
            $rootPlain = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($bstr)
            [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
        }

        Set-Content -Path $tmpDefaults -Value "[client]`r`nuser=root`r`npassword=$rootPlain`r`nhost=127.0.0.1`r`nport=3306" -Encoding ASCII
        $rootPlain = $null

        $prevPref = $ErrorActionPreference
        $ErrorActionPreference = 'Continue'
        & $mysqlExe "--defaults-extra-file=$tmpDefaults" -e "SOURCE $($tmpSql -replace '\\','/');" 2>&1 | Out-Null
        $execCode = $LASTEXITCODE
        $ErrorActionPreference = $prevPref
        if ($execCode -eq 0) {
            $provisioned = $true
        } else {
            $promptMsg = "Authentication failed. Re-enter MySQL 8.0 'root' password (or click Cancel):"
            if (-not ($Gui -or ([Environment]::UserInteractive -and [Console]::IsInputRedirected))) {
                throw "MySQL root authentication failed."
            }
        }
    }

    Set-Content -Path $tmpDefaults -Value "[client]`r`nuser=$appUser`r`npassword=$appPass`r`nhost=127.0.0.1`r`nport=3306" -Encoding ASCII
    & $mysqlExe "--defaults-extra-file=$tmpDefaults" taploop_test_db -e "SELECT 'Connected to taploop_test_db' AS status;" | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw "Verification connection as $appUser to taploop_test_db failed."
    }

    Write-Host "Successfully created isolated 'taploop_test_db' and granted access to '$appUser'." -ForegroundColor Green
}
finally {
    if (Test-Path $tmpSql) { Remove-Item $tmpSql -Force }
    if (Test-Path $tmpDefaults) { Remove-Item $tmpDefaults -Force }
}
