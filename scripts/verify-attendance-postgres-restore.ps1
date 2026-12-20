[CmdletBinding()]
param(
    [string] $BackupPath = (Join-Path $env:LOCALAPPDATA 'PKLBEDEH\backups\postgresql\pkl_monitor_operational_20261219T110134Z_96a31153.dump'),
    [string] $EvidencePath
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$ExpectedSha256 = '23286511A4DED334D8E280EE3C01EB730F8C7B26AB45970855A541919B25748C'
$BackupNameTimestampPattern = '_(\d{8}T\d{6}Z)_'
$PostgresUser = 'pkl_monitor'
$OperationalDatabase = 'pkl_monitor'
$ConcurrencyTestDatabase = 'pkl_monitor_concurrency_test'
$Timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
$TargetDatabase = "pkl_monitor_restore_verify_${Timestamp}_$([guid]::NewGuid().ToString('N').Substring(0, 8))"
$ContainerBackupPath = "/tmp/attendance_restore_verify_$TargetDatabase.dump"
$PostgresContainer = $null
$DatabaseCreated = $false
$script:EvidenceStarted = $false
$script:EvidenceLines = New-Object 'System.Collections.Generic.List[string]'
$script:EvidencePath = $EvidencePath
$script:AllChecksPassed = $true

if ([string]::IsNullOrWhiteSpace($script:EvidencePath)) {
    $script:EvidencePath = Join-Path $ProjectRoot "docs\operations\attendance-restore-verification-evidence-$Timestamp.txt"
}

function Write-Evidence {
    param([Parameter(Mandatory = $true)][string] $Line)

    $script:EvidenceStarted = $true
    $script:EvidenceLines.Add($Line)
    Set-Content -LiteralPath $script:EvidencePath -Value $script:EvidenceLines -Encoding UTF8
}

function Invoke-DockerCli {
    param(
        [Parameter(Mandatory = $true)][string[]] $Arguments,
        [Parameter(Mandatory = $true)][string] $Description
    )

    $output = & docker @Arguments 2>&1
    $exitCode = $LASTEXITCODE

    if ($exitCode -ne 0) {
        $details = ($output | ForEach-Object { "$_".Trim() }) -join "`n"
        throw "$Description failed with exit code $exitCode. $details"
    }

    return @($output | ForEach-Object { "$_".TrimEnd() })
}

function Invoke-DockerCommand {
    param(
        [Parameter(Mandatory = $true)][string[]] $Arguments,
        [Parameter(Mandatory = $true)][string] $Description
    )

    $dockerArguments = @('compose') + $Arguments
    $output = & docker @dockerArguments 2>&1
    $exitCode = $LASTEXITCODE

    if ($exitCode -ne 0) {
        $details = ($output | ForEach-Object { "$_".Trim() }) -join "`n"
        throw "$Description failed with exit code $exitCode. $details"
    }

    return @($output | ForEach-Object { "$_".TrimEnd() })
}

function Invoke-PostgresQuery {
    param(
        [Parameter(Mandatory = $true)][string] $Database,
        [Parameter(Mandatory = $true)][string] $Query
    )

    $output = Invoke-DockerCommand -Arguments @(
        'exec', '-T', 'postgres', 'psql', '-X', '-q', '-A', '-t', '-F', '|',
        '-v', 'ON_ERROR_STOP=1', '-U', $PostgresUser, '-d', $Database, '-c', $Query
    ) -Description "Read-only PostgreSQL query on $Database"

    return @($output | Where-Object { -not [string]::IsNullOrWhiteSpace($_) })
}

function Compare-Manifest {
    param(
        [Parameter(Mandatory = $true)][string] $Name,
        [Parameter(Mandatory = $true)][string[]] $Source,
        [Parameter(Mandatory = $true)][string[]] $Restored
    )

    $differences = @(Compare-Object -ReferenceObject $Source -DifferenceObject $Restored)
    $matches = $differences.Count -eq 0
    if ($matches) {
        Write-Evidence "$Name`: PASS ($($Source.Count) entries match)"
    } else {
        $script:AllChecksPassed = $false
        Write-Evidence "$Name`: FAIL (source=$($Source.Count), restored=$($Restored.Count))"
        foreach ($difference in ($differences | Select-Object -First 20)) {
            Write-Evidence "  $($difference.SideIndicator) $($difference.InputObject)"
        }
    }

    return $matches
}

function Get-DatabaseManifest {
    param([Parameter(Mandatory = $true)][string] $Database)

    $schemas = Invoke-PostgresQuery -Database $Database -Query @'
SELECT nspname
FROM pg_namespace
WHERE nspname !~ '^pg_' AND nspname <> 'information_schema'
ORDER BY nspname;
'@

    $tables = Invoke-PostgresQuery -Database $Database -Query @'
SELECT json_build_array(n.nspname, c.relname, c.relkind)::text
FROM pg_class c
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
  AND c.relkind IN ('r', 'p')
ORDER BY n.nspname, c.relname;
'@

    $columns = Invoke-PostgresQuery -Database $Database -Query @'
SELECT json_build_array(
    n.nspname, c.relname, a.attnum, a.attname,
    format_type(a.atttypid, a.atttypmod), a.attnotnull,
    COALESCE(pg_get_expr(d.adbin, d.adrelid), ''),
    a.attidentity, a.attgenerated
)::text
FROM pg_attribute a
JOIN pg_class c ON c.oid = a.attrelid
JOIN pg_namespace n ON n.oid = c.relnamespace
LEFT JOIN pg_attrdef d ON d.adrelid = a.attrelid AND d.adnum = a.attnum
WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
  AND c.relkind IN ('r', 'p') AND a.attnum > 0 AND NOT a.attisdropped
ORDER BY n.nspname, c.relname, a.attnum;
'@

    $constraints = Invoke-PostgresQuery -Database $Database -Query @'
SELECT json_build_array(
    n.nspname, c.relname, k.conname, k.contype,
    k.condeferrable, k.condeferred, k.convalidated,
    pg_get_constraintdef(k.oid, true)
)::text
FROM pg_constraint k
JOIN pg_class c ON c.oid = k.conrelid
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
ORDER BY n.nspname, c.relname, k.conname;
'@

    $indexes = Invoke-PostgresQuery -Database $Database -Query @'
SELECT json_build_array(schemaname, tablename, indexname, indexdef)::text
FROM pg_indexes
WHERE schemaname !~ '^pg_' AND schemaname <> 'information_schema'
ORDER BY schemaname, tablename, indexname;
'@

    $triggers = Invoke-PostgresQuery -Database $Database -Query @'
SELECT json_build_array(
    n.nspname, c.relname, t.tgname, t.tgenabled,
    pg_get_triggerdef(t.oid, true)
)::text
FROM pg_trigger t
JOIN pg_class c ON c.oid = t.tgrelid
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE NOT t.tgisinternal
  AND n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
ORDER BY n.nspname, c.relname, t.tgname;
'@

    $functions = Invoke-PostgresQuery -Database $Database -Query @'
SELECT json_build_array(
    n.nspname, p.proname, pg_get_function_identity_arguments(p.oid),
    l.lanname, p.prosecdef, COALESCE(p.proconfig::text, ''),
    md5(pg_get_functiondef(p.oid))
)::text
FROM pg_proc p
JOIN pg_namespace n ON n.oid = p.pronamespace
JOIN pg_language l ON l.oid = p.prolang
WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
ORDER BY n.nspname, p.proname, pg_get_function_identity_arguments(p.oid);
'@

    $sequences = Invoke-PostgresQuery -Database $Database -Query @'
SELECT json_build_array(
    schemaname, sequencename, data_type::text, start_value, min_value,
    max_value, increment_by, cycle, cache_size, last_value
)::text
FROM pg_sequences
WHERE schemaname !~ '^pg_' AND schemaname <> 'information_schema'
ORDER BY schemaname, sequencename;
'@

    return @{
        Schemas = @($schemas)
        Tables = @($tables)
        Columns = @($columns)
        Constraints = @($constraints)
        Indexes = @($indexes)
        Triggers = @($triggers)
        Functions = @($functions)
        Sequences = @($sequences)
    }
}

function Get-TableDataSignatures {
    param([Parameter(Mandatory = $true)][string] $Database)

    $statements = Invoke-PostgresQuery -Database $Database -Query @'
SELECT format(
    'SELECT %L, count(*)::text, md5(COALESCE(string_agg(to_jsonb(t)::text, chr(10) ORDER BY to_jsonb(t)::text), json_build_array()::text)) FROM %I.%I AS t',
    n.nspname || '.' || c.relname, n.nspname, c.relname
)
FROM pg_class c
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
  AND c.relkind IN ('r', 'p')
ORDER BY n.nspname, c.relname;
'@

    if ($statements.Count -eq 0) {
        return @()
    }

    $tableQueries = $statements -join "`nUNION ALL`n"
    $readOnlySnapshot = "BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY;`n$tableQueries;`nCOMMIT;"
    return @(Invoke-PostgresQuery -Database $Database -Query $readOnlySnapshot)
}

function Convert-DataSignatures {
    param([Parameter(Mandatory = $true)][string[]] $Rows)

    $signatures = @{}
    foreach ($row in $Rows) {
        $parts = $row -split '\|', 3
        if ($parts.Count -ne 3) {
            throw 'Unexpected per-table data signature result format.'
        }
        $signatures[$parts[0]] = @{
            Count = $parts[1]
            Hash = $parts[2]
        }
    }
    return $signatures
}

Push-Location $ProjectRoot
try {
    if (-not (Test-Path -LiteralPath $BackupPath -PathType Leaf)) {
        throw "Backup file not found: $BackupPath"
    }
    if (Test-Path -LiteralPath $script:EvidencePath) {
        throw "Evidence output already exists; refusing to overwrite: $script:EvidencePath"
    }
    New-Item -ItemType Directory -Force -Path (Split-Path -Parent $script:EvidencePath) | Out-Null

    Write-Evidence "Verification started (local time): $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz')"
    Write-Evidence "Backup source: $((Get-Item -LiteralPath $BackupPath).FullName)"
    $backupHash = (Get-FileHash -LiteralPath $BackupPath -Algorithm SHA256).Hash
    $backupSize = (Get-Item -LiteralPath $BackupPath).Length
    Write-Evidence "Backup size bytes: $backupSize"
    Write-Evidence "Backup SHA-256: $backupHash"
    if ($backupHash -ne $ExpectedSha256) {
        throw 'Backup checksum does not match the recorded Milestone 4.5 checksum.'
    }
    Write-Evidence 'Backup checksum comparison: PASS'
    $snapshotMatch = [regex]::Match((Split-Path -Leaf $BackupPath), $BackupNameTimestampPattern)
    if (-not $snapshotMatch.Success) {
        throw 'Backup filename does not contain the expected UTC capture timestamp.'
    }
    $snapshotUtc = [DateTimeOffset]::ParseExact(
        $snapshotMatch.Groups[1].Value,
        "yyyyMMdd'T'HHmmss'Z'",
        [Globalization.CultureInfo]::InvariantCulture,
        [Globalization.DateTimeStyles]::AssumeUniversal
    )
    $snapshotUnix = $snapshotUtc.ToUnixTimeSeconds()
    Write-Evidence "Backup capture timestamp UTC: $($snapshotUtc.ToString('yyyy-MM-dd HH:mm:ssZ'))"

    if (-not (Test-Path -LiteralPath (Join-Path $ProjectRoot 'docker-compose.yml'))) {
        throw 'Run this script from the project checkout containing docker-compose.yml.'
    }
    $containerOutput = Invoke-DockerCommand -Arguments @('ps', '-q', 'postgres') -Description 'Locate PostgreSQL service container'
    $PostgresContainer = ($containerOutput | Select-Object -First 1).Trim()
    if ([string]::IsNullOrWhiteSpace($PostgresContainer)) {
        throw 'The PostgreSQL Compose service is not running.'
    }

    $copyOutput = Invoke-DockerCli -Arguments @('cp', $BackupPath, "${PostgresContainer}:$ContainerBackupPath") -Description 'Copy verified archive into PostgreSQL container'
    Write-Evidence "Temporary archive copy: $ContainerBackupPath"

    $archiveListing = Invoke-DockerCommand -Arguments @(
        'exec', '-T', 'postgres', 'pg_restore', '-l', $ContainerBackupPath
    ) -Description 'Read custom-format archive listing'
    $tocEntries = @($archiveListing | Where-Object { $_ -match '^\s*\d+;' }).Count
    if ($tocEntries -eq 0) {
        throw 'The archive listing contained no table-of-contents entries.'
    }
    Write-Evidence "pg_restore -l: PASS ($tocEntries TOC entries)"

    $sourceIdentity = Invoke-PostgresQuery -Database $OperationalDatabase -Query @'
SELECT current_database() || '|' || current_user || '|' ||
       current_schema() || '|' || current_setting('search_path');
'@
    Write-Evidence "Current database before restore: $($sourceIdentity -join '')"

    $existingDatabases = Invoke-PostgresQuery -Database 'postgres' -Query 'SELECT datname FROM pg_database ORDER BY datname;'
    Write-Evidence "Existing databases before create: $($existingDatabases -join ', ')"
    if ($TargetDatabase -eq $OperationalDatabase -or $TargetDatabase -eq $ConcurrencyTestDatabase) {
        throw 'Generated target name conflicts with a protected database name.'
    }
    if ($existingDatabases -contains $TargetDatabase) {
        throw 'Generated disposable database name already exists; refusing to reuse it.'
    }
    Write-Evidence "Disposable target: $TargetDatabase (confirmed absent before create)"

    $createOutput = Invoke-DockerCommand -Arguments @(
        'exec', '-T', 'postgres', 'createdb', '-U', $PostgresUser, '-T', 'template0', $TargetDatabase
    ) -Description "Create disposable database $TargetDatabase"
    $DatabaseCreated = $true
    Write-Evidence 'Disposable database creation: PASS (template0)'

    $restoreOutput = Invoke-DockerCommand -Arguments @(
        'exec', '-T', 'postgres', 'pg_restore',
        '--exit-on-error', '--single-transaction', '--no-owner', '--no-acl',
        '-U', $PostgresUser, '--dbname', $TargetDatabase, $ContainerBackupPath
    ) -Description "Restore archive into $TargetDatabase"
    Write-Evidence 'Restore command: pg_restore --exit-on-error --single-transaction --no-owner --no-acl'
    Write-Evidence 'Restore result: PASS (process exit code 0)'

    $restoredIdentity = Invoke-PostgresQuery -Database $TargetDatabase -Query @'
SELECT current_database() || '|' || current_user || '|' ||
       current_schema() || '|' || current_setting('search_path');
'@
    Write-Evidence "Restored database identity: $($restoredIdentity -join '')"

    $sourceManifest = Get-DatabaseManifest -Database $OperationalDatabase
    $restoredManifest = Get-DatabaseManifest -Database $TargetDatabase
    $manifestResults = @(
        (Compare-Manifest -Name 'Schemas' -Source $sourceManifest.Schemas -Restored $restoredManifest.Schemas),
        (Compare-Manifest -Name 'Tables' -Source $sourceManifest.Tables -Restored $restoredManifest.Tables),
        (Compare-Manifest -Name 'Columns and defaults' -Source $sourceManifest.Columns -Restored $restoredManifest.Columns),
        (Compare-Manifest -Name 'Constraints' -Source $sourceManifest.Constraints -Restored $restoredManifest.Constraints),
        (Compare-Manifest -Name 'Indexes' -Source $sourceManifest.Indexes -Restored $restoredManifest.Indexes),
        (Compare-Manifest -Name 'Triggers' -Source $sourceManifest.Triggers -Restored $restoredManifest.Triggers),
        (Compare-Manifest -Name 'Function definitions and security attributes' -Source $sourceManifest.Functions -Restored $restoredManifest.Functions),
        (Compare-Manifest -Name 'Sequence options and state' -Source $sourceManifest.Sequences -Restored $restoredManifest.Sequences)
    )

    if ($manifestResults -contains $false) {
        $script:AllChecksPassed = $false
    }

    $sourceDataRows = Get-TableDataSignatures -Database $OperationalDatabase
    $restoredDataRows = Get-TableDataSignatures -Database $TargetDatabase
    $sourceData = Convert-DataSignatures -Rows $sourceDataRows
    $restoredData = Convert-DataSignatures -Rows $restoredDataRows
    $dataMatches = $sourceData.Count -eq $restoredData.Count
    $sessionDriftExplained = $false
    Write-Evidence "Per-table data signatures: source=$($sourceData.Count), restored=$($restoredData.Count)"

    foreach ($table in ($sourceData.Keys | Sort-Object)) {
        if (-not $restoredData.ContainsKey($table)) {
            $dataMatches = $false
            Write-Evidence "DATA FAIL $table (missing from restored database)"
            continue
        }
        $sourceEntry = $sourceData[$table]
        $restoredEntry = $restoredData[$table]
        $matches = $sourceEntry.Count -eq $restoredEntry.Count -and $sourceEntry.Hash -eq $restoredEntry.Hash
        if ($matches) {
            Write-Evidence "DATA PASS $table source_rows=$($sourceEntry.Count) restored_rows=$($restoredEntry.Count) source_rowset_md5=$($sourceEntry.Hash) restored_rowset_md5=$($restoredEntry.Hash)"
            continue
        }

        if ($table -eq 'public.sessions' -and $sourceEntry.Count -eq $restoredEntry.Count) {
            $sessionActivityQuery = @"
SELECT count(*)::text || '|' ||
       COALESCE(max(last_activity)::text, '') || '|' ||
       count(*) FILTER (WHERE last_activity > $snapshotUnix)::text
FROM public.sessions;
"@
            $sourceActivity = ((Invoke-PostgresQuery -Database $OperationalDatabase -Query $sessionActivityQuery) -join '') -split '\|'
            $restoredActivity = ((Invoke-PostgresQuery -Database $TargetDatabase -Query $sessionActivityQuery) -join '') -split '\|'
            $sourceUpdatedAfterSnapshot = [int64] $sourceActivity[2]
            $sourceMaxActivity = if ($sourceActivity[1]) { [int64] $sourceActivity[1] } else { 0 }
            $restoredMaxActivity = if ($restoredActivity[1]) { [int64] $restoredActivity[1] } else { 0 }

            if ($sourceUpdatedAfterSnapshot -gt 0 -and $sourceMaxActivity -gt $snapshotUnix -and $restoredMaxActivity -le $snapshotUnix) {
                $sessionDriftExplained = $true
                Write-Evidence "DATA DRIFT public.sessions source_rows=$($sourceEntry.Count) restored_rows=$($restoredEntry.Count) source_rowset_md5=$($sourceEntry.Hash) restored_rowset_md5=$($restoredEntry.Hash)"
                Write-Evidence "  Explained by volatile session activity after backup: source_rows_after_snapshot=$sourceUpdatedAfterSnapshot source_max_epoch=$sourceMaxActivity restored_max_epoch=$restoredMaxActivity"
                continue
            }
        }

        if (-not $matches) {
            $dataMatches = $false
            Write-Evidence "DATA FAIL $table source_rows=$($sourceEntry.Count) restored_rows=$($restoredEntry.Count) source_rowset_md5=$($sourceEntry.Hash) restored_rowset_md5=$($restoredEntry.Hash)"
        }
    }

    foreach ($table in @(
        'public.attendance_records',
        'public.attendance_correction_requests',
        'public.attendance_audit_events'
    )) {
        if ($sourceData.ContainsKey($table) -and $restoredData.ContainsKey($table)) {
            Write-Evidence "ATTENDANCE TABLE $table source_rows=$($sourceData[$table].Count) restored_rows=$($restoredData[$table].Count)"
        } else {
            $dataMatches = $false
            Write-Evidence "ATTENDANCE TABLE $table`: FAIL (missing in source or restored database)"
        }
    }

    if ($dataMatches) {
        if ($sessionDriftExplained) {
            Write-Evidence 'Per-table data comparison: PASS with explicitly explained post-snapshot volatile sessions drift; all other table counts and content hashes match.'
        } else {
            Write-Evidence 'All per-table row counts and deterministic row-content hashes: PASS'
        }
    } else {
        $script:AllChecksPassed = $false
        Write-Evidence 'All per-table row counts and deterministic row-content hashes: FAIL'
    }

    $databaseOverride = "DB_DATABASE=$TargetDatabase"
    $laravelOutput = Invoke-DockerCommand -Arguments @(
        'exec', '-T',
        '-e', 'DB_CONNECTION=pgsql',
        '-e', 'DB_URL=',
        '-e', 'DB_HOST=postgres',
        '-e', 'DB_PORT=5432',
        '-e', $databaseOverride,
        '-e', "DB_USERNAME=$PostgresUser",
        '-e', 'DB_SCHEMA=public',
        'app', 'php', 'artisan', 'db:show', '--database=pgsql', '--json'
    ) -Description 'Read-only Laravel connection probe against disposable database'
    $laravelText = $laravelOutput -join "`n"
    if ($laravelText.Contains($TargetDatabase)) {
        Write-Evidence 'Laravel read-only db:show probe with one-process disposable DB overrides: PASS'
    } else {
        $script:AllChecksPassed = $false
        Write-Evidence 'Laravel read-only db:show probe: FAIL (target database name not present in command output)'
    }

    if ($script:AllChecksPassed) {
        if ($sessionDriftExplained) {
            Write-Evidence 'RESTORE VERIFICATION STATUS: PASS WITH EXPLAINED VOLATILE SESSION DRIFT'
        } else {
            Write-Evidence 'RESTORE VERIFICATION STATUS: PASS'
        }
    } else {
        Write-Evidence 'RESTORE VERIFICATION STATUS: FAIL'
    }
    Write-Evidence "Disposable database retained for review: $TargetDatabase"
    Write-Evidence 'No drop, cleanup, migration, seeder, or application configuration change was issued.'
} catch {
    if ($script:EvidenceStarted) {
        Write-Evidence "RUN ERROR: $($_.Exception.Message)"
        if ($DatabaseCreated) {
            Write-Evidence "Disposable database retained after incomplete verification: $TargetDatabase"
        }
    }
    throw
} finally {
    if (-not [string]::IsNullOrWhiteSpace($PostgresContainer)) {
        $cleanup = & docker compose exec -T postgres rm -f -- $ContainerBackupPath 2>&1
        if ($LASTEXITCODE -eq 0) {
            Write-Evidence "Removed only the named temporary archive copy: $ContainerBackupPath"
        } else {
            Write-Evidence "WARNING: could not remove named temporary archive copy: $ContainerBackupPath"
        }
    }
    Pop-Location
}

if (-not $script:AllChecksPassed) {
    throw "Restore verification did not pass. Inspect evidence: $script:EvidencePath"
}

Write-Host "Restore verification passed. Disposable database retained: $TargetDatabase"
Write-Host "Evidence: $script:EvidencePath"
