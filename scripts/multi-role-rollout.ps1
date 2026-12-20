[CmdletBinding()]
[CmdletBinding()]
param(
    [switch] $ApplyMigration
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$MigrationFile = '2026_12_19_133426_create_roles_and_user_roles_tables.php'
$MigrationPath = "database/migrations/$MigrationFile"
$Timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$BackupRoot = Join-Path $ProjectRoot "backups\multi-role-rollout-$Timestamp"
$ValidationPassed = $true

$SourceFiles = @(
    'app\Models\Role.php'
    'app\Models\User.php'
    "database\migrations\$MigrationFile"
    'app\Modules\Authorization\Http\Middleware\EnsureRole.php'
    'app\Modules\Auth\Http\Controllers\LoginController.php'
    'app\Modules\Students\Http\Controllers\AcademicClassController.php'
    'app\Modules\Authorization\Http\Controllers\AdminUserController.php'
    'app\Modules\Authorization\Http\Controllers\AdminDashboardController.php'
    'app\Modules\Authorization\Http\Controllers\AdminActivationController.php'
    'app\Modules\Auth\Services\AccountActivationService.php'
    'app\Modules\Students\Services\OfficialStudentImportService.php'
    'app\Console\Commands\ResetAdminPasswords.php'
    'resources\views\auth\admin-users.blade.php'
    'tests\Feature\UserRoleMigrationTest.php'
    'tests\Feature\MultiRoleAuthorizationTest.php'
    'tests\Feature\ClassCodeGenerationTest.php'
)

function Invoke-ValidationStep {
    param(
        [Parameter(Mandatory = $true)]
        [string] $Name,
        [Parameter(Mandatory = $true)]
        [scriptblock] $Command
    )

    Write-Host "`n=== $Name ===" -ForegroundColor Cyan
    & $Command
    if ($LASTEXITCODE -ne 0) {
        Write-Host "$Name gagal (exit code $LASTEXITCODE)." -ForegroundColor Red
        $script:ValidationPassed = $false
        return $false
    }

    Write-Host "$Name berhasil." -ForegroundColor Green
    return $true
}

function Get-PostgresSetting {
    param([Parameter(Mandatory = $true)][string] $Name)

    $value = docker compose exec -T postgres printenv $Name
    if ($LASTEXITCODE -ne 0 -or [string]::IsNullOrWhiteSpace(($value -join '').Trim())) {
        throw "Tidak dapat membaca konfigurasi PostgreSQL container: $Name"
    }

    return ($value -join '').Trim()
}

function Invoke-PostgresQuery {
    param([Parameter(Mandatory = $true)][string] $Query)

    $result = docker compose exec -T postgres psql `
        -U $script:PostgresUser `
        -d $script:PostgresDatabase `
        -v ON_ERROR_STOP=1 `
        -At `
        -c $Query

    if ($LASTEXITCODE -ne 0) {
        throw 'Query audit PostgreSQL gagal.'
    }

    return @($result | ForEach-Object { "$_".Trim() } | Where-Object { $_ -ne '' })
}

function Get-LegacyRoleCounts {
    $lines = Invoke-PostgresQuery 'SELECT role || chr(9) || count(*) FROM users WHERE role IS NOT NULL GROUP BY role ORDER BY role;'
    $counts = @{}

    foreach ($line in $lines) {
        $parts = $line -split "`t"
        if ($parts.Count -eq 2) {
            $counts[$parts[0]] = [int] $parts[1]
        }
    }

    return $counts
}

Set-Location $ProjectRoot

Write-Host '=== Audit lingkungan dan source ===' -ForegroundColor Cyan
Write-Host "Project: $ProjectRoot"
Write-Host "Migration: $MigrationPath"

if (-not (Test-Path (Join-Path $ProjectRoot 'docker-compose.yml'))) {
    throw 'docker-compose.yml tidak ditemukan pada root project.'
}

foreach ($file in $SourceFiles) {
    if (-not (Test-Path (Join-Path $ProjectRoot $file))) {
        throw "File implementasi yang diperlukan tidak ditemukan: $file"
    }
}

docker compose ps
if ($LASTEXITCODE -ne 0) {
    throw 'Docker Compose tidak dapat membaca status service.'
}

New-Item -ItemType Directory -Path $BackupRoot -Force | Out-Null
foreach ($file in $SourceFiles) {
    $sourcePath = Join-Path $ProjectRoot $file
    $destinationPath = Join-Path $BackupRoot $file
    $destinationDirectory = Split-Path -Parent $destinationPath
    New-Item -ItemType Directory -Path $destinationDirectory -Force | Out-Null
    Copy-Item -LiteralPath $sourcePath -Destination $destinationPath
}
Write-Host "Backup source dibuat: $BackupRoot" -ForegroundColor Green

Invoke-ValidationStep 'Versi PHP aplikasi' {
    docker compose exec -T app php -v
} | Out-Null
Invoke-ValidationStep 'Versi Laravel' {
    docker compose exec -T app php artisan --version
} | Out-Null
Invoke-ValidationStep 'Validasi Composer' {
    docker compose exec -T app composer validate --no-check-publish
} | Out-Null

$PostgresUser = Get-PostgresSetting 'POSTGRES_USER'
$PostgresDatabase = Get-PostgresSetting 'POSTGRES_DB'
$script:PostgresUser = $PostgresUser
$script:PostgresDatabase = $PostgresDatabase
$BeforeTotal = [int] (Invoke-PostgresQuery 'SELECT count(*) FROM users;')[0]
$BeforeRoleCounts = Get-LegacyRoleCounts

Write-Host "`nJumlah akun sebelum migrasi: $BeforeTotal"
Write-Host 'Distribusi users.role sebelum migrasi:'
foreach ($role in ($BeforeRoleCounts.Keys | Sort-Object)) {
    Write-Host "  ${role}: $($BeforeRoleCounts[$role])"
}

Invoke-ValidationStep 'Laravel Pint pada file PHP terkait' {
    docker compose exec -T app vendor/bin/pint --format agent `
        app/Models/Role.php `
        app/Models/User.php `
        "database/migrations/$MigrationFile" `
        app/Modules/Authorization/Http/Middleware/EnsureRole.php `
        app/Modules/Auth/Http/Controllers/LoginController.php `
        app/Modules/Students/Http/Controllers/AcademicClassController.php `
        app/Modules/Authorization/Http/Controllers/AdminUserController.php `
        app/Modules/Authorization/Http/Controllers/AdminDashboardController.php `
        app/Modules/Authorization/Http/Controllers/AdminActivationController.php `
        app/Modules/Auth/Services/AccountActivationService.php `
        app/Modules/Students/Services/OfficialStudentImportService.php `
        app/Console/Commands/ResetAdminPasswords.php `
        tests/Feature/UserRoleMigrationTest.php `
        tests/Feature/MultiRoleAuthorizationTest.php `
        tests/Feature/ClassCodeGenerationTest.php
} | Out-Null
Invoke-ValidationStep 'Automated test suite' {
    docker compose exec -T app php artisan test --compact
} | Out-Null
Invoke-ValidationStep 'Frontend production build' {
    npm run build
} | Out-Null
Invoke-ValidationStep 'Pemeriksaan route Admin' {
    docker compose exec -T app php artisan route:list --path=admin -v
} | Out-Null
Invoke-ValidationStep 'Pemeriksaan route Wali Kelas' {
    docker compose exec -T app php artisan route:list --path=wali-kelas -v
} | Out-Null
Invoke-ValidationStep 'Pemeriksaan route Siswa' {
    docker compose exec -T app php artisan route:list --path=student -v
} | Out-Null

Write-Host "`n=== Rencana migrasi operasional ===" -ForegroundColor Yellow
Write-Host "Nama: $MigrationFile"
Write-Host 'Dampak: Membuat tabel roles dan user_roles, menyalin users.role ke relasi, serta mempertahankan kolom users.role dan seluruh data akun.'
Write-Host "Perintah: docker compose exec -T app php artisan migrate --path=$MigrationPath --force"
Write-Host 'Backup PostgreSQL custom-format akan dibuat sebelum migrasi jika penerapan disetujui.'

if (-not $ValidationPassed) {
    Write-Host 'Migrasi TIDAK dijalankan karena ada validasi yang gagal.' -ForegroundColor Red
    exit 1
}

if (-not $ApplyMigration) {
    Write-Host 'Audit selesai. Migrasi belum dijalankan. Gunakan -ApplyMigration dan konfirmasi eksplisit untuk menerapkannya.' -ForegroundColor Yellow
    exit 0
}

$confirmation = Read-Host "Ketik APPLY $MigrationFile untuk membuat backup PostgreSQL dan menerapkan migrasi"
if ($confirmation -cne "APPLY $MigrationFile") {
    Write-Host 'Konfirmasi tidak cocok. Migrasi tidak dijalankan.' -ForegroundColor Yellow
    exit 0
}

$DatabaseBackupDirectory = Join-Path $ProjectRoot "backups\postgresql"
New-Item -ItemType Directory -Path $DatabaseBackupDirectory -Force | Out-Null
$DatabaseBackupPath = Join-Path $DatabaseBackupDirectory "pkl-monitor-pre-multirole-$Timestamp.dump"
$ContainerBackupPath = "/tmp/pkl-monitor-pre-multirole-$Timestamp.dump"

Write-Host "`nMembuat backup PostgreSQL sebelum migrasi..." -ForegroundColor Cyan
docker compose exec -T postgres pg_dump `
    -U $PostgresUser `
    -d $PostgresDatabase `
    --format=custom `
    --no-owner `
    --no-privileges `
    -f $ContainerBackupPath
if ($LASTEXITCODE -ne 0) {
    throw 'pg_dump gagal. Migrasi tidak dijalankan.'
}

docker compose cp "postgres:$ContainerBackupPath" $DatabaseBackupPath
if ($LASTEXITCODE -ne 0 -or -not (Test-Path $DatabaseBackupPath) -or (Get-Item $DatabaseBackupPath).Length -le 0) {
    throw 'Backup PostgreSQL tidak berhasil diverifikasi. Migrasi tidak dijalankan.'
}
Write-Host "Backup PostgreSQL diverifikasi: $DatabaseBackupPath" -ForegroundColor Green

docker compose exec -T postgres rm -f -- $ContainerBackupPath
if ($LASTEXITCODE -ne 0) {
    throw "Backup telah dibuat di $DatabaseBackupPath, tetapi file sementara di container gagal dibersihkan. Migrasi dihentikan."
}

docker compose exec -T app php artisan migrate --path=$MigrationPath --force
if ($LASTEXITCODE -ne 0) {
    throw "Migrasi gagal. Backup PostgreSQL tersedia di $DatabaseBackupPath."
}

$AfterTotal = [int] (Invoke-PostgresQuery 'SELECT count(*) FROM users;')[0]
$AfterRoleCounts = Get-LegacyRoleCounts
$MissingLegacyRoleAssignments = [int] (Invoke-PostgresQuery @'
SELECT count(*)
FROM users AS u
WHERE u.role IS NOT NULL
  AND NOT EXISTS (
      SELECT 1
      FROM user_roles AS ur
      WHERE ur.user_id = u.id
        AND ur.role = u.role
  );
'@)[0]
$UsersWithoutRoles = [int] (Invoke-PostgresQuery @'
SELECT count(*)
FROM users AS u
WHERE NOT EXISTS (
    SELECT 1
    FROM user_roles AS ur
    WHERE ur.user_id = u.id
);
'@)[0]
$DuplicateUserRoles = [int] (Invoke-PostgresQuery @'
SELECT count(*)
FROM (
    SELECT user_id, role
    FROM user_roles
    GROUP BY user_id, role
    HAVING count(*) > 1
) AS duplicates;
'@)[0]

Write-Host "`nAkun sesudah migrasi: $AfterTotal"
Write-Host "Legacy role tanpa relasi: $MissingLegacyRoleAssignments"
Write-Host "Akun tanpa role: $UsersWithoutRoles"
Write-Host "Pasangan user-role duplikat: $DuplicateUserRoles"

$CountsMatch = $BeforeRoleCounts.Count -eq $AfterRoleCounts.Count
foreach ($role in $BeforeRoleCounts.Keys) {
    if (-not $AfterRoleCounts.ContainsKey($role) -or $BeforeRoleCounts[$role] -ne $AfterRoleCounts[$role]) {
        $CountsMatch = $false
    }
}

if ($BeforeTotal -ne $AfterTotal -or -not $CountsMatch -or $MissingLegacyRoleAssignments -ne 0 -or $UsersWithoutRoles -ne 0 -or $DuplicateUserRoles -ne 0) {
    throw "Verifikasi migrasi gagal. Jangan hapus backup PostgreSQL: $DatabaseBackupPath"
}

Write-Host 'Migrasi dan verifikasi data berhasil.' -ForegroundColor Green
