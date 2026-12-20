[CmdletBinding()]
param(
    [string] $EvidencePath
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$CollectorPath = Join-Path $PSScriptRoot 'collect-postgres-cleanup-preflight.ps1'
$timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
if ([string]::IsNullOrWhiteSpace($EvidencePath)) {
    $EvidencePath = Join-Path $ProjectRoot "docs\operations\postgres-cleanup-collector-tests-$timestamp.txt"
} else {
    $EvidencePath = [System.IO.Path]::GetFullPath($EvidencePath)
}

if (Test-Path -LiteralPath $EvidencePath) {
    throw "Refusing to overwrite existing test evidence: $EvidencePath"
}
if (-not (Test-Path -LiteralPath $CollectorPath -PathType Leaf)) {
    throw "Collector script is missing: $CollectorPath"
}

$evidenceLines = New-Object 'System.Collections.Generic.List[string]'
$evidenceLines.Add('PKL Monitor PostgreSQL cleanup collector self-test')
$evidenceLines.Add("Timestamp: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz')")
$evidenceLines.Add('Execution scope: local parser/validator tests only; no Docker or database access.')

$global:LASTEXITCODE = 1
$selfTestOutput = @()
$selfTestFailure = $null
try {
    $selfTestOutput = @(& $CollectorPath -SelfTest 2>&1 | ForEach-Object { [string] $_ })
    $selfTestExitCode = $global:LASTEXITCODE
} catch {
    $selfTestFailure = $_.Exception.Message
    $selfTestExitCode = 1
}

$evidenceLines.Add("Collector self-test exit code: $selfTestExitCode")
if ($selfTestOutput.Count -gt 0) {
    foreach ($line in $selfTestOutput) {
        $evidenceLines.Add($line)
    }
}
if (-not [string]::IsNullOrWhiteSpace($selfTestFailure)) {
    $evidenceLines.Add("Runner failure: $selfTestFailure")
}
if ($selfTestExitCode -eq 0 -and
    ($selfTestOutput -match '^SELFTEST SUMMARY: PASS \(').Count -gt 0) {
    $evidenceLines.Add('TEST EVIDENCE STATUS: PASS')
} else {
    $evidenceLines.Add('TEST EVIDENCE STATUS: FAIL')
}

$evidenceDirectory = Split-Path -Parent $EvidencePath
if (-not (Test-Path -LiteralPath $evidenceDirectory -PathType Container)) {
    New-Item -ItemType Directory -Path $evidenceDirectory | Out-Null
}
Set-Content -LiteralPath $EvidencePath -Value $evidenceLines -Encoding UTF8

$readBack = Get-Content -LiteralPath $EvidencePath -Raw
if ([string]::IsNullOrWhiteSpace($readBack) -or
    -not $readBack.Contains("TEST EVIDENCE STATUS: $(if ($selfTestExitCode -eq 0) { 'PASS' } else { 'FAIL' })")) {
    throw 'Test evidence read-back validation failed.'
}

Write-Output "Collector self-test exit code: $selfTestExitCode"
Write-Output "Test evidence: $EvidencePath"
if ($selfTestExitCode -ne 0) {
    exit 1
}
