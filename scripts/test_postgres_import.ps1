param(
    [string]$SqlFile = (Join-Path $PSScriptRoot '..\storage\backups\legacy_mysql\pre_live_multitenant_20260407_024249.postgres.sql'),
    [string]$Database = $env:POSTGRES_DB,
    [string]$Host = $env:POSTGRES_HOST,
    [string]$User = $env:POSTGRES_USER,
    [string]$Password = $env:POSTGRES_PASSWORD,
    [int]$Port = $(if ($env:POSTGRES_PORT) { [int]$env:POSTGRES_PORT } else { 5432 })
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $SqlFile)) {
    Write-Error "SQL file not found: $SqlFile"
    exit 1
}

$psql = Get-Command psql -ErrorAction SilentlyContinue
if (-not $psql) {
    Write-Host "psql was not found on this machine."
    Write-Host "Install PostgreSQL client tools, then run this script again."
    exit 2
}

if ([string]::IsNullOrWhiteSpace($Database)) {
    Write-Error "POSTGRES_DB is not set. Pass -Database or set the environment variable."
    exit 1
}

$envArgs = @{}
if (-not [string]::IsNullOrWhiteSpace($Host)) {
    $envArgs.PGHOST = $Host
}
if (-not [string]::IsNullOrWhiteSpace($User)) {
    $envArgs.PGUSER = $User
}
if (-not [string]::IsNullOrWhiteSpace($Password)) {
    $envArgs.PGPASSWORD = $Password
}
if ($Port -gt 0) {
    $envArgs.PGPORT = "$Port"
}

foreach ($entry in $envArgs.GetEnumerator()) {
    Set-Item -Path "Env:$($entry.Key)" -Value $entry.Value
}

Write-Host "Running PostgreSQL import check against database: $Database"
Write-Host "SQL file: $SqlFile"

& $psql.Path -d $Database -v ON_ERROR_STOP=1 -f $SqlFile
$exitCode = $LASTEXITCODE

if ($exitCode -ne 0) {
    Write-Error "PostgreSQL import check failed with exit code $exitCode."
    exit $exitCode
}

Write-Host "PostgreSQL import check completed successfully."
