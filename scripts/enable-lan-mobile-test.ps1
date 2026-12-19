# Development-only script to allow local Wi-Fi (LocalSubnet) mobile testing on port 8000.
# Must be run in an elevated (Administrator) PowerShell prompt.
# Switches Wi-Fi profile to Private (since Windows blocks PHP CLI on Public profile) and scopes port 8000 strictly to LocalSubnet.

param(
    [int]$Port = 8000,
    [switch]$Remove
)

$ErrorActionPreference = 'Stop'

$principal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    Write-Host "ERROR: This PowerShell window is NOT running as Administrator." -ForegroundColor Red
    Write-Host "Fix: Click Start -> type 'PowerShell' -> Right-click Windows PowerShell -> 'Run as administrator', then re-run this script." -ForegroundColor Yellow
    exit 1
}

$ruleName = "TapLoop Local WiFi Mobile Test (Port $Port)"

if ($Remove) {
    Remove-NetFirewallRule -DisplayName $ruleName -ErrorAction SilentlyContinue
    Write-Host "Removed firewall rule: $ruleName" -ForegroundColor Yellow
    exit 0
}

# Switch Wi-Fi from Public to Private if needed so Windows 'CLI' Public Block rule does not drop phone requests
$wifiProfile = Get-NetConnectionProfile -InterfaceAlias "Wi-Fi" -ErrorAction SilentlyContinue
if ($wifiProfile -and $wifiProfile.NetworkCategory -eq 'Public') {
    Set-NetConnectionProfile -InterfaceAlias "Wi-Fi" -NetworkCategory Private
    Write-Host "Changed Wi-Fi '$($wifiProfile.Name)' NetworkCategory from Public -> Private." -ForegroundColor Cyan
}

Remove-NetFirewallRule -DisplayName $ruleName -ErrorAction SilentlyContinue
New-NetFirewallRule `
    -DisplayName $ruleName `
    -Direction Inbound `
    -Action Allow `
    -Protocol TCP `
    -LocalPort $Port `
    -RemoteAddress LocalSubnet `
    -Profile Private | Out-Null

Write-Host "SUCCESS: Enabled LAN-only firewall rule '$ruleName' (Private / LocalSubnet only)." -ForegroundColor Green
Write-Host "Open http://192.168.1.3:$Port/b/verve-roasters on your Android phone." -ForegroundColor Green
