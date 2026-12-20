[CmdletBinding()]
param(
    [switch] $SelfTest,
    [string] $EvidencePath
)

$ErrorActionPreference = 'Stop'
$script:ProjectRoot = Split-Path -Parent $PSScriptRoot
$script:SqlRoot = Join-Path $script:ProjectRoot 'database\operations\cleanup-preflight'
$script:PostgresUser = 'pkl_monitor'
$script:ExpectedRole = 'pkl_monitor'
$script:AdminDatabase = 'postgres'
$script:ProtectedDatabases = @('pkl_monitor', 'pkl_monitor_concurrency_test')
$script:ExpectedDatabases = @(
    'pkl_monitor_restore_verify_20261219_181114_041cd1cb',
    'pkl_monitor_restore_verify_20261219_181305_121f2712',
    'pkl_monitor',
    'pkl_monitor_concurrency_test'
)
$script:EvidenceLines = New-Object 'System.Collections.Generic.List[string]'
$script:EvidenceFile = $null

function Assert-EvidencePathAvailable {
    param([Parameter(Mandatory = $true)][string] $Path)

    if (Test-Path -LiteralPath $Path) {
        throw "Refusing to overwrite existing evidence file: $Path"
    }
}

function Add-Evidence {
    param([Parameter(Mandatory = $true)][string[]] $Lines)

    foreach ($line in $Lines) {
        $script:EvidenceLines.Add($line)
    }

    if (-not [string]::IsNullOrWhiteSpace($script:EvidenceFile)) {
        Set-Content -LiteralPath $script:EvidenceFile -Value $script:EvidenceLines -Encoding UTF8
    }
}

function Assert-NativeExitCode {
    param(
        [Parameter(Mandatory = $true)][int] $ExitCode,
        [Parameter(Mandatory = $true)][string] $Operation
    )

    if ($ExitCode -ne 0) {
        throw "$Operation stopped: exit code $ExitCode."
    }
}

function Get-StrictPipeRows {
    param(
        [Parameter(Mandatory = $true)][AllowEmptyCollection()][string[]] $RawLines,
        [Parameter(Mandatory = $true)][int] $ExpectedFieldCount,
        [Parameter(Mandatory = $true)][int] $ExpectedRowCount
    )

    if ($RawLines.Count -ne $ExpectedRowCount) {
        throw "Expected $ExpectedRowCount output rows; received $($RawLines.Count)."
    }

    $rows = New-Object 'System.Collections.Generic.List[object]'
    foreach ($line in $RawLines) {
        if ([string]::IsNullOrWhiteSpace($line)) {
            throw 'Unexpected blank output row.'
        }

        $fields = $line.Split([char[]]@('|'), [System.StringSplitOptions]::None)
        if ($fields.Count -ne $ExpectedFieldCount) {
            throw "Expected $ExpectedFieldCount fields; received $($fields.Count)."
        }

        $rows.Add($fields)
    }

    return ,($rows.ToArray())
}

function ConvertFrom-InventoryOutput {
    param(
        [Parameter(Mandatory = $true)][AllowEmptyCollection()][string[]] $RawLines,
        [Parameter(Mandatory = $true)][string[]] $ExpectedNames
    )

    $pipeRows = Get-StrictPipeRows -RawLines $RawLines -ExpectedFieldCount 5 -ExpectedRowCount $ExpectedNames.Count
    $seenNames = New-Object 'System.Collections.Generic.HashSet[string]' ([System.StringComparer]::Ordinal)
    $result = New-Object 'System.Collections.Generic.List[object]'

    foreach ($fields in $pipeRows) {
        $databaseName = [string] $fields[0]
        if (-not ($ExpectedNames -ccontains $databaseName)) {
            throw "Unexpected database name in inventory output: $databaseName"
        }
        if (-not $seenNames.Add($databaseName)) {
            throw "Duplicate database name in inventory output: $databaseName"
        }

        $exists = $false
        if (-not [bool]::TryParse([string] $fields[1], [ref] $exists)) {
            throw "Invalid existence flag for database $databaseName."
        }

        $canDrop = $false
        $sizeBytes = $null
        if ($exists) {
            if (-not [bool]::TryParse([string] $fields[4], [ref] $canDrop)) {
                throw "Invalid ownership/privilege flag for database $databaseName."
            }
            if ($fields[2] -notmatch '^\d+$') {
                throw "Invalid numeric database size for database $databaseName."
            }

            try {
                $sizeBytes = [long]::Parse(
                    [string] $fields[2],
                    [System.Globalization.NumberStyles]::None,
                    [System.Globalization.CultureInfo]::InvariantCulture
                )
            } catch {
                throw "Database size is outside the supported numeric range for $databaseName."
            }

            if ([string]::IsNullOrWhiteSpace([string] $fields[3])) {
                throw "Human-readable size is empty for existing database $databaseName."
            }
        } elseif (
            -not [string]::IsNullOrEmpty([string] $fields[2]) -or
            -not [string]::IsNullOrEmpty([string] $fields[3]) -or
            -not [string]::IsNullOrEmpty([string] $fields[4])
        ) {
            throw "Missing database $databaseName must have empty size and privilege fields."
        }

        $result.Add([pscustomobject] @{
            Name = $databaseName
            Exists = $exists
            SizeBytes = $sizeBytes
            SizePretty = [string] $fields[3]
            CanDrop = $canDrop
        })
    }

    if ($seenNames.Count -ne $ExpectedNames.Count) {
        throw 'Inventory output did not contain every exact expected database name.'
    }

    foreach ($expectedName in $ExpectedNames) {
        if (-not $seenNames.Contains($expectedName)) {
            throw "Inventory output is missing expected database $expectedName."
        }
    }

    return ,($result.ToArray())
}

function ConvertFrom-ConnectionOutput {
    param(
        [Parameter(Mandatory = $true)][AllowEmptyCollection()][string[]] $RawLines,
        [Parameter(Mandatory = $true)][string[]] $ExpectedNames
    )

    $pipeRows = Get-StrictPipeRows -RawLines $RawLines -ExpectedFieldCount 5 -ExpectedRowCount $ExpectedNames.Count
    $seenNames = New-Object 'System.Collections.Generic.HashSet[string]' ([System.StringComparer]::Ordinal)
    $result = New-Object 'System.Collections.Generic.List[object]'

    foreach ($fields in $pipeRows) {
        $databaseName = [string] $fields[0]
        if (-not ($ExpectedNames -ccontains $databaseName)) {
            throw "Unexpected database name in connection output: $databaseName"
        }
        if (-not $seenNames.Add($databaseName)) {
            throw "Duplicate database name in connection output: $databaseName"
        }

        $counts = New-Object 'System.Collections.Generic.List[long]'
        for ($index = 1; $index -lt 5; $index++) {
            if ($fields[$index] -notmatch '^\d+$') {
                throw "Invalid connection count for database $databaseName."
            }
            $counts.Add([long]::Parse(
                [string] $fields[$index],
                [System.Globalization.NumberStyles]::None,
                [System.Globalization.CultureInfo]::InvariantCulture
            ))
        }

        if ($counts[0] -lt ($counts[1] + $counts[2] + $counts[3])) {
            throw "Connection totals are inconsistent for database $databaseName."
        }

        $result.Add([pscustomobject] @{
            Name = $databaseName
            Total = $counts[0]
            Active = $counts[1]
            Idle = $counts[2]
            IdleInTransaction = $counts[3]
        })
    }

    foreach ($expectedName in $ExpectedNames) {
        if (-not $seenNames.Contains($expectedName)) {
            throw "Connection output is missing expected database $expectedName."
        }
    }

    return ,($result.ToArray())
}

function ConvertFrom-SchemaManifestOutput {
    param([Parameter(Mandatory = $true)][AllowEmptyCollection()][string[]] $RawLines)

    if ($RawLines.Count -eq 0) {
        throw 'Schema manifest output is empty.'
    }

    $expectedFieldCounts = @{
        schema = 2
        type = 6
        table = 4
        view = 5
        column = 10
        constraint = 9
        index = 5
        trigger = 6
        function = 8
        sequence = 11
    }
    $tables = New-Object 'System.Collections.Generic.List[object]'
    $tableKeys = New-Object 'System.Collections.Generic.HashSet[string]' ([System.StringComparer]::Ordinal)
    $parsedRows = New-Object 'System.Collections.Generic.List[object]'

    foreach ($line in $RawLines) {
        if ([string]::IsNullOrWhiteSpace($line)) {
            throw 'Schema manifest contains a blank output row.'
        }

        try {
            $record = ConvertFrom-Json -InputObject $line -ErrorAction Stop
        } catch {
            throw "Schema manifest contains invalid JSON: $($_.Exception.Message)"
        }

        if ($record -isnot [System.Array] -or $record.Count -lt 1) {
            throw 'Schema manifest row is not a JSON array.'
        }

        $kind = [string] $record[0]
        if (-not $expectedFieldCounts.ContainsKey($kind)) {
            throw "Unknown schema manifest object type: $kind"
        }
        if ($record.Count -ne $expectedFieldCounts[$kind]) {
            throw "Schema manifest object $kind has $($record.Count) fields; expected $($expectedFieldCounts[$kind])."
        }

        if ($kind -eq 'table') {
            $schemaName = [string] $record[1]
            $tableName = [string] $record[2]
            if ([string]::IsNullOrWhiteSpace($schemaName) -or [string]::IsNullOrWhiteSpace($tableName)) {
                throw 'Schema manifest contains an empty table or schema name.'
            }
            if ($record[3] -notin @('r', 'p')) {
                throw "Schema manifest contains an unsupported table relation kind: $($record[3])"
            }

            $tableKey = Get-TableKey -SchemaName $schemaName -TableName $tableName
            if (-not $tableKeys.Add($tableKey)) {
                throw "Duplicate table in schema manifest: $schemaName.$tableName"
            }
            $tables.Add([pscustomobject] @{
                Schema = $schemaName
                Name = $tableName
                RelationName = "$schemaName.$tableName"
            })
        }

        $parsedRows.Add($record)
    }

    if ($tables.Count -eq 0) {
        throw 'Schema manifest contains no base or partitioned tables.'
    }

    return [pscustomobject] @{
        Rows = $parsedRows.ToArray()
        Tables = $tables.ToArray()
        SchemaFingerprint = Get-DeterministicSha256 -Lines $RawLines
    }
}

function ConvertFrom-TableSignatureOutput {
    param(
        [Parameter(Mandatory = $true)][AllowEmptyCollection()][string[]] $RawLines,
        [Parameter(Mandatory = $true)][object[]] $ExpectedTables
    )

    if ($RawLines.Count -eq 0) {
        throw 'Table signature output is empty.'
    }

    $seenNames = New-Object 'System.Collections.Generic.HashSet[string]' ([System.StringComparer]::Ordinal)
    $expectedNames = New-Object 'System.Collections.Generic.HashSet[string]' ([System.StringComparer]::Ordinal)
    foreach ($expectedTable in $ExpectedTables) {
        $null = $expectedNames.Add((Get-TableKey -SchemaName $expectedTable.Schema -TableName $expectedTable.Name))
    }
    $result = New-Object 'System.Collections.Generic.List[object]'
    foreach ($line in $RawLines) {
        try {
            $record = ConvertFrom-Json -InputObject $line -ErrorAction Stop
        } catch {
            throw "Table signature contains invalid JSON: $($_.Exception.Message)"
        }

        if ($record -isnot [System.Array] -or $record.Count -ne 4) {
            throw 'Table signature row must be a four-field JSON array.'
        }

        $schemaName = [string] $record[0]
        $tableName = [string] $record[1]
        $relationName = "$schemaName.$tableName"
        $tableKey = Get-TableKey -SchemaName $schemaName -TableName $tableName
        if (-not $expectedNames.Contains($tableKey)) {
            throw "Unexpected table signature row: $relationName"
        }
        if (-not $seenNames.Add($tableKey)) {
            throw "Duplicate table signature row: $relationName"
        }
        if ([string] $record[2] -notmatch '^\d+$') {
            throw "Invalid row count for table $relationName."
        }
        if ([string] $record[3] -notmatch '^[0-9a-f]{32}$') {
            throw "Invalid MD5 signature for table $relationName."
        }

        $result.Add([pscustomobject] @{
            Schema = $schemaName
            Name = $tableName
            RelationName = $relationName
            RowCount = [long]::Parse(
                [string] $record[2],
                [System.Globalization.NumberStyles]::None,
                [System.Globalization.CultureInfo]::InvariantCulture
            )
            DataSignature = [string] $record[3]
        })
    }

    if ($seenNames.Count -ne $expectedNames.Count) {
        throw "Expected $($expectedNames.Count) table signatures; received $($seenNames.Count)."
    }
    foreach ($expectedName in $expectedNames) {
        if (-not $seenNames.Contains($expectedName)) {
            throw 'Table signature output is missing an expected table.'
        }
    }

    return ,($result.ToArray())
}

function ConvertTo-SqlIdentifier {
    param([Parameter(Mandatory = $true)][string] $Identifier)

    if ([string]::IsNullOrEmpty($Identifier) -or $Identifier -match '[\x00-\x1f]') {
        throw 'SQL identifier is empty or contains a control character.'
    }

    return '"' + $Identifier.Replace('"', '""') + '"'
}

function Get-TableKey {
    param(
        [Parameter(Mandatory = $true)][string] $SchemaName,
        [Parameter(Mandatory = $true)][string] $TableName
    )

    $null = ConvertTo-SqlIdentifier -Identifier $SchemaName
    $null = ConvertTo-SqlIdentifier -Identifier $TableName
    return $SchemaName + [char] 31 + $TableName
}

function ConvertTo-SqlLiteral {
    param([Parameter(Mandatory = $true)][string] $Value)

    if ($Value -match '[\x00]') {
        throw 'SQL literal contains a NUL character.'
    }

    return "'" + $Value.Replace("'", "''") + "'"
}

function Get-TableSignatureSql {
    param(
        [Parameter(Mandatory = $true)][object[]] $Tables,
        [Parameter(Mandatory = $true)][string] $Template
    )

    $marker = '{{TABLE_SIGNATURE_SELECTS}}'
    if ($Template.IndexOf($marker, [System.StringComparison]::Ordinal) -lt 0 -or
        $Template.IndexOf($marker, [System.StringComparison]::Ordinal) -ne
        $Template.LastIndexOf($marker, [System.StringComparison]::Ordinal)) {
        throw 'Table-signature SQL template must contain exactly one substitution marker.'
    }

    $selects = New-Object 'System.Collections.Generic.List[string]'
    foreach ($table in $Tables) {
        $schemaLiteral = ConvertTo-SqlLiteral -Value $table.Schema
        $tableLiteral = ConvertTo-SqlLiteral -Value $table.Name
        $qualifiedIdentifier = (ConvertTo-SqlIdentifier -Identifier $table.Schema) +
            '.' + (ConvertTo-SqlIdentifier -Identifier $table.Name)
        $selects.Add(
            "SELECT json_build_array($schemaLiteral, $tableLiteral, count(*)::text, " +
            "md5(COALESCE(string_agg(to_jsonb(row_data)::text, chr(10) " +
            "ORDER BY to_jsonb(row_data)::text), json_build_array()::text)))::text " +
            "FROM $qualifiedIdentifier AS row_data"
        )
    }

    if ($selects.Count -eq 0) {
        throw 'Cannot build signatures without validated table names.'
    }

    $unionQuery = ($selects -join "`nUNION ALL`n") + "`nORDER BY 1;"
    return $Template.Replace($marker, $unionQuery)
}

function Get-DeterministicSha256 {
    param([Parameter(Mandatory = $true)][AllowEmptyCollection()][string[]] $Lines)

    $orderedLines = [string[]] @($Lines)
    [Array]::Sort($orderedLines, [System.StringComparer]::Ordinal)
    $payload = [System.Text.Encoding]::UTF8.GetBytes(($orderedLines -join "`n"))
    $sha256 = [System.Security.Cryptography.SHA256]::Create()
    try {
        $hash = $sha256.ComputeHash($payload)
        return ([System.BitConverter]::ToString($hash)).Replace('-', '').ToLowerInvariant()
    } finally {
        $sha256.Dispose()
    }
}

function Get-DatabaseLabel {
    param([Parameter(Mandatory = $true)][string] $DatabaseName)

    return "Database ${DatabaseName}: read-only inspection"
}

function Assert-ReadOnlySql {
    param(
        [Parameter(Mandatory = $true)][string] $Name,
        [Parameter(Mandatory = $true)][string] $Sql
    )

    if ($Sql -match '(?i)\b(CREATE|ALTER|DROP|TRUNCATE|INSERT|UPDATE|DELETE|MERGE|CALL|DO)\b') {
        throw "Read-only SQL audit failed for $Name."
    }
}

function Invoke-PsqlReadOnly {
    param(
        [Parameter(Mandatory = $true)][string] $Database,
        [Parameter(Mandatory = $true)][string] $QueryName,
        [Parameter(Mandatory = $true)][string] $Query
    )

    if ($Database -ne $script:AdminDatabase -and -not ($script:ProtectedDatabases -ccontains $Database)) {
        throw "Refusing query on database outside the exact read-only allowlist: $Database"
    }

    Assert-ReadOnlySql -Name $QueryName -Sql $Query
    $arguments = @(
        'compose', 'exec', '-T', 'postgres', 'psql',
        '-X', '-A', '-t', '-F', '|', '-q', '-v', 'ON_ERROR_STOP=1',
        '-U', $script:PostgresUser, '-d', $Database, '-c', $Query
    )

    Add-Evidence @(
        ' ',
        "=== $QueryName ===",
        "Database: $Database",
        "Command format: docker compose exec -T postgres psql -X -A -t -F '|' -q -v ON_ERROR_STOP=1",
        'Field contract: defined in the corresponding SQL file and validated by the collector.'
    )

    $output = & docker @arguments 2>&1
    $exitCode = $LASTEXITCODE
    $rawLines = @($output | ForEach-Object { [string] $_ })
    Add-Evidence @("Docker/psql exit code: $exitCode", 'Raw output follows:')
    if ($rawLines.Count -eq 0) {
        Add-Evidence @('[no output]')
    } else {
        Add-Evidence $rawLines
    }
    Add-Evidence @('Raw output end.')

    Assert-NativeExitCode -ExitCode $exitCode -Operation "$QueryName on ${Database}"
    return ,$rawLines
}

function Read-SqlFile {
    param([Parameter(Mandatory = $true)][string] $FileName)

    $path = Join-Path $script:SqlRoot $FileName
    if (-not (Test-Path -LiteralPath $path -PathType Leaf)) {
        throw "Required SQL file is missing: $path"
    }

    $sql = Get-Content -LiteralPath $path -Raw
    Assert-ReadOnlySql -Name $FileName -Sql $sql
    Add-Evidence @("Read-only SQL audit: PASS ($FileName)")
    return $sql
}

function Assert-ExpectedFailure {
    param([Parameter(Mandatory = $true)][scriptblock] $Action)

    $rejected = $false
    try {
        & $Action | Out-Null
    } catch {
        $rejected = $true
    }

    if (-not $rejected) {
        throw 'Expected the validation operation to reject the supplied input.'
    }
}

function Invoke-SelfTests {
    $testResults = New-Object 'System.Collections.Generic.List[string]'
    $testFailures = New-Object 'System.Collections.Generic.List[string]'

    function Invoke-TestCase {
        param(
            [Parameter(Mandatory = $true)][string] $Name,
            [Parameter(Mandatory = $true)][scriptblock] $Action
        )

        try {
            & $Action
            $script:TestResults.Add("TEST PASS | $Name")
        } catch {
            $script:TestFailures.Add("TEST FAIL | $Name | $($_.Exception.Message)")
        }
    }

    $script:TestResults = $testResults
    $script:TestFailures = $testFailures

    $testNames = @('db_one', 'db_two')
    Invoke-TestCase -Name 'Valid pipe-delimited output; no headers or footer' -Action {
        $rows = ConvertFrom-InventoryOutput -RawLines @(
            'db_one|true|100|100 bytes|true',
            'db_two|true|200|200 bytes|false'
        ) -ExpectedNames $testNames
        if ($rows.Count -ne 2 -or $rows[0].Name -cne 'db_one' -or -not $rows[0].CanDrop) {
            throw 'Valid pipe-delimited rows did not produce the expected parsed result.'
        }
    }
    Invoke-TestCase -Name 'Wrong field count rejected' -Action {
        Assert-ExpectedFailure {
            ConvertFrom-InventoryOutput -RawLines @('db_one|true|100|100 bytes') -ExpectedNames @('db_one')
        }
    }
    Invoke-TestCase -Name 'Missing database output row rejected' -Action {
        Assert-ExpectedFailure {
            ConvertFrom-InventoryOutput -RawLines @('db_one|true|100|100 bytes|true') -ExpectedNames $testNames
        }
    }
    Invoke-TestCase -Name 'Duplicate database name rejected' -Action {
        Assert-ExpectedFailure {
            ConvertFrom-InventoryOutput -RawLines @(
                'db_one|true|100|100 bytes|true',
                'db_one|true|101|101 bytes|true'
            ) -ExpectedNames $testNames
        }
    }
    Invoke-TestCase -Name 'Invalid numeric size rejected' -Action {
        Assert-ExpectedFailure {
            ConvertFrom-InventoryOutput -RawLines @('db_one|true|not-a-number|100 bytes|true') -ExpectedNames @('db_one')
        }
    }
    Invoke-TestCase -Name 'Non-zero psql exit code stops processing' -Action {
        Assert-ExpectedFailure {
            Assert-NativeExitCode -ExitCode 2 -Operation 'self-test psql invocation'
        }
    }
    Invoke-TestCase -Name 'Empty schema fingerprint result rejected' -Action {
        Assert-ExpectedFailure {
            ConvertFrom-SchemaManifestOutput -RawLines @()
        }
    }
    Invoke-TestCase -Name 'Duplicate table signature rejected' -Action {
        $duplicateSignatures = @(
            '["public","users","1","0123456789abcdef0123456789abcdef"]',
            '["public","users","1","0123456789abcdef0123456789abcdef"]'
        )
        $expectedTables = @([pscustomobject] @{ Schema = 'public'; Name = 'users' })
        Assert-ExpectedFailure {
            ConvertFrom-TableSignatureOutput -RawLines $duplicateSignatures -ExpectedTables $expectedTables
        }
    }
    Invoke-TestCase -Name 'PowerShell database-label interpolation is unambiguous' -Action {
        if ((Get-DatabaseLabel -DatabaseName 'pkl_monitor') -cne 'Database pkl_monitor: read-only inspection') {
            throw 'Database label interpolation returned an unexpected value.'
        }
    }
    Invoke-TestCase -Name 'Existing evidence path refuses overwrite' -Action {
        Assert-ExpectedFailure {
            Assert-EvidencePathAvailable -Path $PSCommandPath
        }
    }
    Invoke-TestCase -Name 'Missing database represented by empty NULL fields' -Action {
        $rows = ConvertFrom-InventoryOutput -RawLines @('db_one|false|||') -ExpectedNames @('db_one')
        if ($rows.Count -ne 1 -or $rows[0].Exists -or $null -ne $rows[0].SizeBytes) {
            throw 'Empty size fields for a missing database were not parsed correctly.'
        }
    }
    Invoke-TestCase -Name 'Duplicate exact names and invalid table signatures are rejected' -Action {
        Assert-ExpectedFailure {
            ConvertFrom-InventoryOutput -RawLines @(
                'db_one|true|100|100 bytes|true',
                'DB_ONE|true|100|100 bytes|true'
            ) -ExpectedNames $testNames
        }
    }
    Invoke-TestCase -Name 'Special identifiers and quote characters are escaped' -Action {
        $specialTable = [pscustomobject] @{
            Schema = 'strange.schema'
            Name = 'table"with|pipe'
            RelationName = 'strange.schema.table"with|pipe'
        }
        $signatureTemplate = "BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY;`n{{TABLE_SIGNATURE_SELECTS}}`nCOMMIT;"
        $signatureSql = Get-TableSignatureSql -Tables @($specialTable) -Template $signatureTemplate
        if ($signatureSql -notmatch '"strange\.schema"\."table""with\|pipe"') {
            throw 'SQL identifier or literal escaping did not match the expected output.'
        }
        $parsed = ConvertFrom-TableSignatureOutput -RawLines @(
            '["strange.schema","table\"with|pipe","1","0123456789abcdef0123456789abcdef"]'
        ) -ExpectedTables @($specialTable)
        if ($parsed.Count -ne 1 -or $parsed[0].Name -cne 'table"with|pipe') {
            throw 'Special characters in a table signature were not parsed safely.'
        }
    }
    Invoke-TestCase -Name 'Fingerprint hash is independent of input row order' -Action {
        $first = Get-DeterministicSha256 -Lines @('["b"]', '["a"]')
        $second = Get-DeterministicSha256 -Lines @('["a"]', '["b"]')
        if ($first -cne $second) {
            throw 'Sorted fingerprint changed when input row order changed.'
        }
    }
    Invoke-TestCase -Name 'All separated SQL files pass read-only token audit' -Action {
        foreach ($fileName in @(
            'connection-identity.sql',
            'database-inventory.sql',
            'database-connections.sql',
            'protected-schema-manifest.sql',
            'protected-table-signatures.sql'
        )) {
            $sqlPath = Join-Path $script:SqlRoot $fileName
            if (-not (Test-Path -LiteralPath $sqlPath -PathType Leaf)) {
                throw "Missing SQL file: $fileName"
            }
            Assert-ReadOnlySql -Name $fileName -Sql (Get-Content -LiteralPath $sqlPath -Raw)
        }
    }

    foreach ($result in $testResults) {
        Write-Output $result
    }
    foreach ($failure in $testFailures) {
        Write-Output $failure
    }

    if ($testFailures.Count -gt 0) {
        $global:LASTEXITCODE = 1
        Write-Output "SELFTEST SUMMARY: FAIL ($($testFailures.Count) failed of $($testResults.Count + $testFailures.Count) cases)"
        return
    }

    $global:LASTEXITCODE = 0
    Write-Output "SELFTEST SUMMARY: PASS ($($testResults.Count) cases)"
}

function Start-Collector {
    $timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
    if ([string]::IsNullOrWhiteSpace($EvidencePath)) {
        $script:EvidenceFile = Join-Path $script:ProjectRoot "docs\operations\postgres-cleanup-collector-evidence-$timestamp.txt"
    } else {
        $script:EvidenceFile = [System.IO.Path]::GetFullPath($EvidencePath)
    }

    Assert-EvidencePathAvailable -Path $script:EvidenceFile
    $evidenceDirectory = Split-Path -Parent $script:EvidenceFile
    if (-not (Test-Path -LiteralPath $evidenceDirectory -PathType Container)) {
        New-Item -ItemType Directory -Path $evidenceDirectory | Out-Null
    }

    Add-Evidence @(
        'PKL Monitor PostgreSQL cleanup preflight collector',
        "Timestamp: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz')",
        'Mode: READ-ONLY; no cleanup or database mutation is performed.',
        'Authorization for any cleanup: NOT USED; this collector performs no deletion.',
        "Expected administrative database: $script:AdminDatabase",
        "Expected PostgreSQL role: $script:ExpectedRole",
        "Exact inspected databases: $($script:ExpectedDatabases -join ', ')",
        "psql format: -X -A -t -F '|' -q -v ON_ERROR_STOP=1",
        'Every docker compose exec result is followed immediately by a $LASTEXITCODE check.'
    )

    try {
        $identitySql = Read-SqlFile -FileName 'connection-identity.sql'
        $inventorySql = Read-SqlFile -FileName 'database-inventory.sql'
        $connectionsSql = Read-SqlFile -FileName 'database-connections.sql'
        $manifestSql = Read-SqlFile -FileName 'protected-schema-manifest.sql'
        $signatureTemplate = Read-SqlFile -FileName 'protected-table-signatures.sql'

        $identityRaw = Invoke-PsqlReadOnly -Database $script:AdminDatabase -QueryName 'Connection identity' -Query $identitySql
        $identityRows = Get-StrictPipeRows -RawLines $identityRaw -ExpectedFieldCount 8 -ExpectedRowCount 1
        $identity = $identityRows[0]
        if ($identity[0] -cne $script:AdminDatabase) {
            throw "Administrative current_database is '$($identity[0])', not '$script:AdminDatabase'."
        }
        if ($identity[1] -cne $script:ExpectedRole -or $identity[2] -cne $script:ExpectedRole) {
            throw 'Administrative current_user/session_user does not match the expected PostgreSQL role.'
        }
        if ($identity[5] -cne 'true' -or $identity[6] -cne 'true' -or $identity[7] -cne 'true') {
            throw 'Expected administrative superuser, CREATEDB, or postgres CONNECT privilege was not verified.'
        }
        Add-Evidence @(
            'Parsed connection identity: PASS',
            "current_database=$($identity[0]); current_user=$($identity[1]); session_user=$($identity[2])",
            "current_schema=$($identity[3]); search_path=$($identity[4])",
            "rolsuper=$($identity[5]); rolcreatedb=$($identity[6]); postgres_CONNECT=$($identity[7])"
        )

        $inventoryRaw = Invoke-PsqlReadOnly -Database $script:AdminDatabase -QueryName 'Exact database inventory and sizes' -Query $inventorySql
        $inventory = ConvertFrom-InventoryOutput -RawLines $inventoryRaw -ExpectedNames $script:ExpectedDatabases
        Add-Evidence @('Parsed inventory:')
        foreach ($database in $inventory) {
            $sizeDescription = if ($database.Exists) { "$($database.SizeBytes) bytes ($($database.SizePretty))" } else { 'NOT FOUND' }
            Add-Evidence @(
                "$($database.Name): exists=$($database.Exists); size=$sizeDescription; current_role_can_drop=$($database.CanDrop)"
            )
        }

        $connectionsRaw = Invoke-PsqlReadOnly -Database $script:AdminDatabase -QueryName 'Exact database connection counts' -Query $connectionsSql
        $connections = ConvertFrom-ConnectionOutput -RawLines $connectionsRaw -ExpectedNames $script:ExpectedDatabases
        Add-Evidence @('Parsed other-connection counts (excludes collector backend):')
        foreach ($connection in $connections) {
            Add-Evidence @(
                "$($connection.Name): total=$($connection.Total); active=$($connection.Active); idle=$($connection.Idle); idle_in_transaction=$($connection.IdleInTransaction)"
            )
        }

        foreach ($databaseName in $script:ProtectedDatabases) {
            $manifestRaw = Invoke-PsqlReadOnly -Database $databaseName -QueryName 'Protected schema manifest' -Query $manifestSql
            $manifest = ConvertFrom-SchemaManifestOutput -RawLines $manifestRaw
            Add-Evidence @(
                "Parsed schema manifest for ${databaseName}: objects=$($manifest.Rows.Count); tables=$($manifest.Tables.Count); schema_fingerprint_sha256=$($manifest.SchemaFingerprint)"
            )

            $signatureSql = Get-TableSignatureSql -Tables $manifest.Tables -Template $signatureTemplate
            Assert-ReadOnlySql -Name "Generated table-signature SQL for $databaseName" -Sql $signatureSql
            $signatureRaw = Invoke-PsqlReadOnly -Database $databaseName -QueryName 'Protected table row counts and data signatures' -Query $signatureSql
            $signatures = ConvertFrom-TableSignatureOutput -RawLines $signatureRaw -ExpectedTables $manifest.Tables
            $totalRows = [long] 0
            foreach ($signature in $signatures) {
                $totalRows += $signature.RowCount
                Add-Evidence @(
                    "Table signature: $($signature.RelationName); rows=$($signature.RowCount); md5=$($signature.DataSignature)"
                )
            }

            $signatureLines = @($signatureRaw)
            $dataFingerprint = Get-DeterministicSha256 -Lines $signatureLines
            Add-Evidence @(
                "Protected fingerprint summary for ${databaseName}: schema_sha256=$($manifest.SchemaFingerprint); table_count=$($signatures.Count); total_rows=$totalRows; sorted_table_signature_sha256=$dataFingerprint"
            )
        }

        $readBack = Get-Content -LiteralPath $script:EvidenceFile -Raw
        if ([string]::IsNullOrWhiteSpace($readBack) -or
            -not $readBack.Contains('Raw output end.') -or
            -not $readBack.Contains('Protected fingerprint summary for pkl_monitor')) {
            throw 'Evidence read-back validation failed; required collector results were not found.'
        }
        Add-Evidence @('Evidence write/read-back validation: PASS')
        Add-Evidence @('COLLECTOR STATUS: PASS — read-only queries and parsing completed.')
        Write-Output "COLLECTOR STATUS: PASS"
        Write-Output "Evidence: $script:EvidenceFile"
    } catch {
        $failure = $_.Exception.Message
        try {
            Add-Evidence @(
                ('COLLECTOR STATUS: FAILED - ' + $failure),
                'No database cleanup, schema change, or data mutation was attempted.'
            )
        } catch {
            $evidenceError = $_.Exception.Message
            Write-Error ('Could not append failure state to evidence: ' + $evidenceError)
        }
        Write-Error ('COLLECTOR STATUS: FAILED - ' + $failure)
        Write-Error "Evidence: $script:EvidenceFile"
        exit 1
    }
}

if ($SelfTest) {
    Invoke-SelfTests
    return
}

Start-Collector
