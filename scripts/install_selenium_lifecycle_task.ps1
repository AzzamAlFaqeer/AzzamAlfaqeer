param(
    [string]$TaskName = "CarDetailing_Selenium_Lifecycle_Nightly",
    [string]$Time = "01:00",
    [string]$ProjectRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

if ($Time -notmatch "^(?:[01]\d|2[0-3]):[0-5]\d$") {
    throw "Time must be in HH:mm format (24h), for example 01:00"
}

$runnerPath = Join-Path $ProjectRoot "scripts\run_selenium_lifecycle_job.ps1"
if (-not (Test-Path $runnerPath)) {
    throw "Runner script was not found: $runnerPath"
}

$escapedRunnerPath = $runnerPath.Replace('"', '""')
$taskCommand = "powershell.exe -NoProfile -ExecutionPolicy Bypass -File `"$escapedRunnerPath`" -ProjectRoot `"$ProjectRoot`""

$createArgs = @(
    "/Create",
    "/SC", "DAILY",
    "/ST", $Time,
    "/TN", $TaskName,
    "/TR", $taskCommand,
    "/F"
)

Write-Host "Installing scheduled task..."
Write-Host "Name: $TaskName"
Write-Host "Time: $Time"
Write-Host "Command: $taskCommand"

& schtasks.exe @createArgs
if ($LASTEXITCODE -ne 0) {
    throw "Failed to create scheduled task. schtasks exit code: $LASTEXITCODE"
}

Write-Host ""
Write-Host "Task installed successfully." -ForegroundColor Green
Write-Host "To run now:" -ForegroundColor Cyan
Write-Host "schtasks /Run /TN `"$TaskName`""
Write-Host "To delete:" -ForegroundColor Cyan
Write-Host "schtasks /Delete /TN `"$TaskName`" /F"
