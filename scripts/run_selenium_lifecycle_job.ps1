param(
    [string]$ProjectRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

function Resolve-Python {
    try {
        $pyCmd = Get-Command py -ErrorAction Stop
        if ($pyCmd) {
            return @("py", "-3")
        }
    } catch {}

    try {
        $pythonCmd = Get-Command python -ErrorAction Stop
        if ($pythonCmd) {
            return @("python")
        }
    } catch {}

    throw "Python runtime was not found (tried: py -3, python)."
}

function Get-LatestLifecycleMeta([string]$basePath) {
    $files = Get-ChildItem -Path $basePath -Filter "*_lifecycle_meta.json" -ErrorAction SilentlyContinue |
        Sort-Object LastWriteTime -Descending
    if ($files -and $files.Count -gt 0) {
        return $files[0]
    }
    return $null
}

function New-FailureAlert {
    param(
        [string]$alertsDir,
        [string]$tag,
        [int]$exitCode,
        [hashtable]$verifyJson,
        [array]$failedSteps
    )

    if (-not (Test-Path $alertsDir)) {
        New-Item -ItemType Directory -Path $alertsDir -Force | Out-Null
    }

    $failedChecks = @()
    $errorsProp = Get-JsonProperty -Object $verifyJson -Name "errors"
    if ($errorsProp) {
        $failedChecks = @($errorsProp)
    }

    $alertPath = Join-Path $alertsDir ("failure_{0}_{1}.md" -f $tag, (Get-Date -Format "yyyyMMdd_HHmmss"))
    $latestPath = Join-Path $alertsDir "latest_failure.md"

    $lines = @()
    $lines += "# Selenium Lifecycle Failure Alert"
    $lines += ""
    $lines += "- Time: $(Get-Date -Format "yyyy-MM-dd HH:mm:ss")"
    $lines += "- Tag: $tag"
    $lines += "- Exit Code: $exitCode"
    $summaryProp = Get-JsonProperty -Object $verifyJson -Name "summary"
    if ($summaryProp) {
        $s = $summaryProp
        $lines += "- Verification: total=$($s.total) passed=$($s.passed) failed=$($s.failed)"
    }
    $lines += ""
    $lines += "## Failed Selenium Steps"
    if ($failedSteps.Count -eq 0) {
        $lines += "- None"
    } else {
        foreach ($step in $failedSteps) {
            $lines += "- $($step.step): $($step.details)"
        }
    }
    $lines += ""
    $lines += "## Failed Verification Checks"
    if ($failedChecks.Count -eq 0) {
        $lines += "- None"
    } else {
        foreach ($check in $failedChecks) {
            $lines += "- $($check.name): expected=$($check.expected) actual=$($check.actual) details=$($check.details)"
        }
    }

    $content = $lines -join [Environment]::NewLine
    Set-Content -Path $alertPath -Value $content -Encoding UTF8
    Set-Content -Path $latestPath -Value $content -Encoding UTF8

    return $alertPath
}

function Get-JsonProperty {
    param(
        [Parameter(Mandatory = $false)]$Object,
        [Parameter(Mandatory = $true)][string]$Name
    )

    if ($null -eq $Object) {
        return $null
    }

    if ($Object -is [hashtable]) {
        if ($Object.ContainsKey($Name)) {
            return $Object[$Name]
        }
        return $null
    }

    $prop = $Object.PSObject.Properties[$Name]
    if ($null -ne $prop) {
        return $prop.Value
    }

    return $null
}

$storageDir = Join-Path $ProjectRoot "storage\selenium"
$logsDir = Join-Path $storageDir "job_logs"
$alertsDir = Join-Path $storageDir "alerts"

if (-not (Test-Path $logsDir)) {
    New-Item -ItemType Directory -Path $logsDir -Force | Out-Null
}

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$jobLogPath = Join-Path $logsDir ("lifecycle_job_{0}.log" -f $timestamp)

$pythonParts = Resolve-Python
$pythonExe = $pythonParts[0]
$pythonArgs = @()
if ($pythonParts.Count -gt 1) {
    $pythonArgs += $pythonParts[1..($pythonParts.Count - 1)]
}

$scriptPath = Join-Path $ProjectRoot "scripts\selenium_full_lifecycle.py"

Push-Location $ProjectRoot
try {
    $allArgs = @()
    $allArgs += $pythonArgs
    $allArgs += $scriptPath

    & $pythonExe @allArgs 2>&1 | Tee-Object -FilePath $jobLogPath
    $runnerExitCode = $LASTEXITCODE
} finally {
    Pop-Location
}

$metaFile = Get-LatestLifecycleMeta -basePath $storageDir
$tag = "unknown"
$verifyJson = $null
$failedSteps = @()

if ($metaFile -ne $null) {
    $tag = $metaFile.Name -replace "_lifecycle_meta\.json$", ""
    $metaJson = Get-Content -Raw -Path $metaFile.FullName | ConvertFrom-Json
    if ($metaJson -and $metaJson.steps) {
        $failedSteps = @($metaJson.steps | Where-Object { $_.status -eq "FAIL" })
    }

    $verifyPath = Join-Path $storageDir ("{0}_verification.json" -f $tag)
    if (Test-Path $verifyPath) {
        $verifyJson = Get-Content -Raw -Path $verifyPath | ConvertFrom-Json
    }
}

$verificationPassed = $true
$passedProp = Get-JsonProperty -Object $verifyJson -Name "passed"
if ($null -ne $passedProp) {
    $verificationPassed = [bool]$passedProp
}

if ($runnerExitCode -ne 0 -or -not $verificationPassed) {
    $alertPath = New-FailureAlert -alertsDir $alertsDir -tag $tag -exitCode $runnerExitCode -verifyJson $verifyJson -failedSteps $failedSteps
    Write-Host "FAILURE ALERT GENERATED: $alertPath" -ForegroundColor Red
    exit 1
}

Write-Host "Lifecycle nightly job completed successfully. Tag=$tag" -ForegroundColor Green
Write-Host "Job log: $jobLogPath" -ForegroundColor Green
exit 0
