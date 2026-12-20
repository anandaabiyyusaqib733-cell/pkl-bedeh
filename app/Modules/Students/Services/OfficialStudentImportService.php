<?php

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\Auth\Models\AccountActivationToken;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\PlacementAudit;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolAdvisor;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class OfficialStudentImportService
{
    public function prepare(
        string $attendancePath,
        string $placementPath,
        ?string $startsOn = null,
        ?string $endsOn = null,
        ?array $nisnMap = null,
    ): array {
        $students = $this->readAttendance($attendancePath);
        $sourceNis = array_column($students, 'nis');
        if ($nisnMap !== null) {
            $missingNis = array_values(array_diff($sourceNis, array_keys($nisnMap)));
            $unexpectedNis = array_values(array_diff(array_keys($nisnMap), $sourceNis));
            $invalidValues = [];

            foreach ($nisnMap as $nis => $nisn) {
                if (! is_string($nisn) || preg_match('/^[0-9]{10}$/', $nisn) !== 1) {
                    $invalidValues[] = (string) $nis;
                }
            }

            if ($missingNis !== [] || $unexpectedNis !== [] || $invalidValues !== []) {
                return [
                    'records' => ['ready' => false],
                    'report' => [
                        'mode' => 'dry-run',
                        'database_writes' => 0,
                        'nisn_mapping' => [
                            'source_students' => count($students),
                            'mapping_entries' => count($nisnMap),
                            'missing_source_nis' => $missingNis,
                            'nis_not_in_source' => $unexpectedNis,
                            'invalid_nisn_values' => $invalidValues,
                            'values_must_be_10_digit_strings' => true,
                        ],
                        'blockers' => ['Pemetaan NIS/NISN tidak tepat; dry-run dihentikan tanpa penulisan database.'],
                        'ready_for_permanent_import' => false,
                    ],
                ];
            }

            foreach ($students as &$student) {
                $student['source_nisn'] = $student['nisn'];
                $student['nisn'] = $nisnMap[$student['nis']];
            }
            unset($student);
        }

        $placementRows = $this->readPlacements($placementPath);
        $errors = [];
        $studentRows = [];
        $seenNis = [];
        $seenNisn = [];
        $placementByNis = [];
        $companyData = [];
        $advisorNames = [];
        $matchedNames = 0;
        $mismatchedNames = 0;
        $nisnOverrides = count(array_filter(
            $students,
            fn (array $student): bool => isset($student['source_nisn']) && $student['source_nisn'] !== $student['nisn'],
        ));
        $year = AcademicYear::query()->where('name', '2026/2027')->first();
        $class = $year === null
            ? null
            : SchoolClass::query()
                ->where('name', 'XII Bisnis Digital')
                ->where('academic_year_id', $year->id)
                ->first();

        foreach ($placementRows as $placement) {
            if ($placement['nis'] === '') {
                $errors[] = $this->rowIssue($placement, 'NIS penempatan kosong');

                continue;
            }

            if (isset($placementByNis[$placement['nis']])) {
                $errors[] = $this->rowIssue($placement, 'NIS duplikat pada file penempatan');
            }

            $placementByNis[$placement['nis']] = $placement;

            if ($placement['company'] === '' || $placement['address'] === '' || $placement['advisor'] === '') {
                $errors[] = $this->rowIssue($placement, 'Nama perusahaan, alamat, dan guru pembimbing wajib tersedia');
            }

            if ($placement['company'] !== '') {
                if (isset($companyData[$placement['company']])
                    && $companyData[$placement['company']]['address'] !== $placement['address']) {
                    $errors[] = $this->rowIssue($placement, 'Alamat perusahaan tidak konsisten dalam file sumber');
                }

                $companyData[$placement['company']] = [
                    'name' => $placement['company'],
                    'address' => $placement['address'],
                ];
            }

            if ($placement['advisor'] !== '') {
                $advisorNames[$placement['advisor']] = $placement['advisor'];
            }
        }

        foreach ($students as $student) {
            $student['errors'] = [];

            if ($student['nis'] === '' || ! preg_match('/^[0-9A-Za-z-]+$/', $student['nis'])) {
                $student['errors'][] = 'NIS kosong atau tidak valid';
            }
            if ($student['nisn'] === '' || ! preg_match('/^[0-9]{10}$/', $student['nisn'])) {
                $student['errors'][] = 'NISN harus terdiri dari 10 digit; nilai sumber tidak diubah';
            }
            if ($student['name'] === '') {
                $student['errors'][] = 'Nama siswa kosong';
            }
            if (isset($seenNis[$student['nis']])) {
                $student['errors'][] = 'NIS duplikat dalam file absensi';
            }
            if (isset($seenNisn[$student['nisn']])) {
                $student['errors'][] = 'NISN duplikat dalam file absensi';
            }

            $seenNis[$student['nis']] = true;
            $seenNisn[$student['nisn']] = true;

            if (! isset($placementByNis[$student['nis']])) {
                $student['errors'][] = 'Pasangan penempatan berdasarkan NIS tidak ditemukan';
            } elseif ($placementByNis[$student['nis']]['student_name'] !== $student['name']) {
                $mismatchedNames++;
                $errors[] = $this->rowIssue($placementByNis[$student['nis']], 'Nama berbeda untuk NIS yang sama pada kedua file');
            } else {
                $matchedNames++;
            }

            $existingUser = User::query()->where('nis', $student['nis'])->first();
            $existingProfile = StudentProfile::query()->where('nis', $student['nis'])->first();
            $existingNisnProfile = $student['nisn'] === ''
                ? null
                : StudentProfile::query()->where('nisn', $student['nisn'])->first();
            if ($existingUser !== null) {
                $profileMatches = $existingProfile !== null
                    && $existingProfile->user_id === $existingUser->id
                    && $existingProfile->nisn === $student['nisn']
                    && $existingProfile->full_name === $student['name']
                    && ($class === null || $existingProfile->school_class_id === $class->id);
                if ($existingUser->name !== $student['name'] || ! $existingUser->hasRole('siswa') || ! $profileMatches) {
                    $student['errors'][] = 'NIS sudah terdaftar dengan data berbeda pada database';
                }
            } elseif ($existingProfile !== null || $existingNisnProfile !== null) {
                $student['errors'][] = 'NIS atau NISN sudah terdaftar pada profil lain';
            }

            if ($student['errors'] !== []) {
                $errors[] = [
                    'source_row' => $student['source_row'],
                    'nis' => $student['nis'],
                    'name' => $student['name'],
                    'issues' => $student['errors'],
                ];
            }

            $studentRows[$student['nis']] = $student;
        }

        $studentNis = array_keys($studentRows);
        $placementNis = array_keys($placementByNis);
        $missingPlacements = array_values(array_diff($studentNis, $placementNis));
        $unexpectedPlacements = array_values(array_diff($placementNis, $studentNis));

        foreach ($unexpectedPlacements as $nis) {
            $errors[] = $this->rowIssue($placementByNis[$nis], 'NIS penempatan tidak ditemukan pada file absensi');
        }

        if (count($students) !== 35) {
            $errors[] = ['issues' => ['Jumlah siswa pada file absensi bukan 35']];
        }
        if (count($placementRows) !== 35) {
            $errors[] = ['issues' => ['Jumlah siswa pada sheet Guru Pembimbing BD bukan 35']];
        }
        if (count($companyData) !== 3) {
            $errors[] = ['issues' => ['Jumlah perusahaan unik bukan 3']];
        }

        if ($year === null) {
            $errors[] = ['issues' => ['Tahun ajaran 2026/2027 tidak ditemukan pada database']];
        }

        $dateErrors = $this->validateDates($startsOn, $endsOn);
        foreach ($dateErrors as $dateError) {
            $errors[] = ['issues' => [$dateError]];
        }

        foreach ($companyData as $company) {
            $existing = Company::query()->where('name', $company['name'])->first();
            if ($existing !== null && ($existing->address !== $company['address'] || $existing->status !== 'active')) {
                $errors[] = ['issues' => ["Alamat atau status perusahaan existing berbeda untuk {$company['name']}"]];
            }
            $generatedCode = 'SRC-'.strtoupper(substr(hash('sha256', $company['name']), 0, 12));
            $codeOwner = Company::query()->where('code', $generatedCode)->first();
            if ($codeOwner !== null && $codeOwner->name !== $company['name']) {
                $errors[] = ['issues' => ["Kode teknis perusahaan bentrok dengan {$codeOwner->name}"]];
            }
        }

        if ($year !== null && $startsOn !== null && $endsOn !== null) {
            foreach ($placementByNis as $placementData) {
                $student = $studentRows[$placementData['nis']] ?? null;
                $profile = $student === null
                    ? null
                    : StudentProfile::query()->where('nis', $student['nis'])->first();
                if ($profile === null) {
                    continue;
                }

                $activePlacement = StudentPlacement::query()
                    ->where('student_profile_id', $profile->id)
                    ->where('academic_year_id', $year->id)
                    ->where('status', 'active')
                    ->first();
                if ($activePlacement === null) {
                    continue;
                }

                $company = Company::query()->where('name', $placementData['company'])->first();
                $advisor = SchoolAdvisor::query()->where('full_name', $placementData['advisor'])->first();
                if ($company === null
                    || $advisor === null
                    || $activePlacement->company_id !== $company->id
                    || $activePlacement->school_advisor_id !== $advisor->id
                    || $activePlacement->starts_on->format('Y-m-d') !== $startsOn
                    || $activePlacement->ends_on->format('Y-m-d') !== $endsOn) {
                    $errors[] = $this->rowIssue($placementData, 'Siswa telah memiliki penempatan aktif yang berbeda');
                }
            }
        }

        $companyCounts = [];
        foreach ($placementByNis as $placement) {
            $companyCounts[$placement['company']] = ($companyCounts[$placement['company']] ?? 0) + 1;
        }
        ksort($companyCounts);

        $validNisnCount = count(array_filter(
            $students,
            fn (array $student): bool => preg_match('/^[0-9]{10}$/', $student['nisn']) === 1,
        ));
        $uniqueNisnCount = count(array_unique(array_column($students, 'nisn')));
        $validNisCount = count(array_filter(
            $students,
            fn (array $student): bool => preg_match('/^[0-9A-Za-z-]+$/', $student['nis']) === 1,
        ));
        $advisorsToCreate = count(array_filter(
            $advisorNames,
            fn (string $name): bool => ! SchoolAdvisor::query()->where('full_name', $name)->exists(),
        ));
        $companiesToCreate = count(array_filter(
            $companyData,
            fn (array $company): bool => ! Company::query()->where('name', $company['name'])->exists(),
        ));
        $userCount = count(array_filter(
            $students,
            fn (array $student): bool => ! User::query()->where('nis', $student['nis'])->exists(),
        ));
        $profileCount = count(array_filter(
            $students,
            fn (array $student): bool => ! StudentProfile::query()->where('nis', $student['nis'])->exists(),
        ));
        $placementCount = count(array_filter($placementByNis, function (array $placement) use ($studentRows, $year): bool {
            $student = $studentRows[$placement['nis']] ?? null;
            $profile = $student === null
                ? null
                : StudentProfile::query()->where('nis', $student['nis'])->first();

            return $profile === null || $year === null || ! StudentPlacement::query()
                ->where('student_profile_id', $profile->id)
                ->where('academic_year_id', $year->id)
                ->where('status', 'active')
                ->exists();
        }));

        return [
            'records' => [
                'students' => array_values($studentRows),
                'placements' => $placementByNis,
                'companies' => $companyData,
                'advisors' => array_values($advisorNames),
                'academic_year_id' => $year?->id,
                'school_class_id' => $class?->id,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'ready' => $errors === [],
            ],
            'report' => [
                'mode' => 'dry-run',
                'database_writes' => 0,
                'read_sources' => [
                    'attendance_sheet' => 'Table 1',
                    'placement_sheet' => 'Guru Pembimbing BD',
                    'excluded_sheet' => 'Guru Pembimbing BR',
                ],
                'students' => [
                    'rows' => count($students),
                    'nis_valid_count' => $validNisCount,
                    'nis_valid_and_unique' => $validNisCount === count($students) && count($seenNis) === count($students),
                    'nisn_valid_10_digits' => $validNisnCount,
                    'nisn_unique' => $uniqueNisnCount === count($students),
                    'matched_by_nis' => count($students) - count($missingPlacements),
                    'names_matching_after_nis_join' => $matchedNames,
                    'missing_placement_matches' => $missingPlacements,
                    'unexpected_placement_matches' => $unexpectedPlacements,
                ],
                'nisn_mapping' => [
                    'user_supplied_map_used' => $nisnMap !== null,
                    'mapping_entries_applied' => $nisnMap === null ? 0 : count($nisnMap),
                    'source_values_replaced_by_user_update' => $nisnOverrides,
                    'values_preserved_as_strings' => $nisnMap !== null,
                ],
                'placement_period' => [
                    'starts_on' => $startsOn,
                    'ends_on' => $endsOn,
                    'mapped_placements' => count($placementByNis),
                    'valid_for_all_mapped_placements' => $dateErrors === [] && count($placementByNis) === 35,
                ],
                'integrity_conflicts' => [
                    'duplicate_nis_in_attendance' => count($students) - count(array_unique(array_column($students, 'nis'))),
                    'duplicate_nisn_in_attendance' => count($students) - $uniqueNisnCount,
                    'duplicate_nis_in_placements' => count($placementRows) - count($placementByNis),
                    'cross_file_name_mismatches' => $mismatchedNames,
                    'database_conflicts' => count(array_filter($errors, fn (array $error): bool => collect($error['issues'] ?? [])
                        ->contains(fn (string $issue): bool => str_contains($issue, 'database')
                            || str_contains($issue, 'existing')
                            || str_contains($issue, 'bentrok')))),
                ],
                'companies' => [
                    'count' => count($companyData),
                    'distribution' => $companyCounts,
                ],
                'school_advisors' => [
                    'unique_names' => count($advisorNames),
                    'already_in_database' => count($advisorNames) - $advisorsToCreate,
                    'mapped_to_placements' => count(array_filter(
                        $placementByNis,
                        fn (array $placement): bool => $placement['advisor'] !== '',
                    )),
                ],
                'existing_records' => [
                    'academic_year_2026_2027' => $year !== null,
                    'class_xii_bisnis_digital' => $class !== null,
                    'users' => User::query()->count(),
                    'student_profiles' => StudentProfile::query()->count(),
                    'companies' => Company::query()->count(),
                    'company_schedules' => DB::table('company_schedules')->count(),
                    'placements' => StudentPlacement::query()->count(),
                    'placement_audits' => PlacementAudit::query()->count(),
                    'activation_tokens' => AccountActivationToken::query()->count(),
                ],
                'candidate_records_if_blockers_are_resolved' => [
                    'academic_years' => 0,
                    'school_classes' => $class === null && $year !== null ? 1 : 0,
                    'school_advisors' => $advisorsToCreate,
                    'companies' => $companiesToCreate,
                    'company_schedules' => 0,
                    'users' => $userCount,
                    'student_profiles' => $profileCount,
                    'student_placements' => $placementCount,
                    'placement_audits' => $placementCount,
                    'activation_tokens' => 0,
                ],
                'unavailable_source_fields' => [
                    'placement_start_and_end_dates' => $startsOn === null || $endsOn === null,
                    'company_operating_days_and_times' => true,
                    'company_pic_and_contact' => true,
                    'industrial_supervisors' => true,
                    'student_gender_and_contact_data' => true,
                ],
                'generated_technical_values' => [
                    'company_code' => 'Deterministic code derived from exact company name; not company source data',
                    'student_account_status' => 'Inactive until the existing admin activation flow is used',
                    'activation_tokens' => 'Not created during import; issue through existing admin flow after approval',
                ],
                'blockers' => $errors,
                'ready_for_permanent_import' => $errors === [],
            ],
        ];
    }

    public function commit(array $records): array
    {
        if (! $records['ready'] || $records['students'] === [] || $records['starts_on'] === null || $records['ends_on'] === null) {
            throw new RuntimeException('Import dibatalkan: data wajib atau tanggal penempatan belum lengkap.');
        }

        return DB::transaction(function () use ($records): array {
            $year = AcademicYear::query()->findOrFail($records['academic_year_id']);
            $class = SchoolClass::query()->firstOrCreate(
                ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year->id],
            );
            $companies = [];
            foreach ($records['companies'] as $companyData) {
                $code = 'SRC-'.strtoupper(substr(hash('sha256', $companyData['name']), 0, 12));
                $companies[$companyData['name']] = Company::query()->firstOrCreate(
                    ['name' => $companyData['name']],
                    ['code' => $code, 'address' => $companyData['address'], 'status' => 'active'],
                );
            }

            $advisors = [];
            foreach ($records['advisors'] as $name) {
                $advisors[$name] = SchoolAdvisor::query()->firstOrCreate(['full_name' => $name]);
            }

            $counts = ['users' => 0, 'student_profiles' => 0, 'student_placements' => 0, 'placement_audits' => 0];
            foreach ($records['students'] as $student) {
                $existingUser = User::query()->where('nis', $student['nis'])->first();
                if ($existingUser !== null) {
                    $profile = StudentProfile::query()->where('user_id', $existingUser->id)->first();
                    if ($existingUser->name !== $student['name']
                        || ! $existingUser->hasRole('siswa')
                        || $profile === null
                        || $profile->nisn !== $student['nisn']
                        || $profile->full_name !== $student['name']
                        || $profile->school_class_id !== $class->id) {
                        throw new RuntimeException("Konflik data existing untuk NIS {$student['nis']}; transaksi dibatalkan.");
                    }
                    $user = $existingUser;
                } else {
                    $user = User::query()->create([
                        'name' => $student['name'],
                        'nis' => $student['nis'],
                        'password' => null,
                        'role' => 'siswa',
                        'is_active' => false,
                        'activated_at' => null,
                    ]);
                    $counts['users']++;
                }

                $profile = StudentProfile::query()->where('user_id', $user->id)->first();
                if ($profile === null) {
                    $profile = StudentProfile::query()->create([
                        'user_id' => $user->id,
                        'nis' => $student['nis'],
                        'nisn' => $student['nisn'],
                        'full_name' => $student['name'],
                        'school_class_id' => $class->id,
                        'academic_status' => 'active',
                    ]);
                    $counts['student_profiles']++;
                }

                $placementData = $records['placements'][$student['nis']];
                $company = $companies[$placementData['company']];
                $advisor = $advisors[$placementData['advisor']];
                $placement = StudentPlacement::query()
                    ->where('student_profile_id', $profile->id)
                    ->where('academic_year_id', $year->id)
                    ->where('status', 'active')
                    ->first();

                if ($placement !== null) {
                    if ($placement->company_id !== $company->id
                        || $placement->school_advisor_id !== $advisor->id
                        || $placement->starts_on->format('Y-m-d') !== $records['starts_on']
                        || $placement->ends_on->format('Y-m-d') !== $records['ends_on']) {
                        throw new RuntimeException("Penempatan aktif berbeda untuk NIS {$student['nis']}; transaksi dibatalkan.");
                    }

                    continue;
                }

                $placement = StudentPlacement::query()->create([
                    'student_profile_id' => $profile->id,
                    'company_id' => $company->id,
                    'academic_year_id' => $year->id,
                    'school_advisor_id' => $advisor->id,
                    'starts_on' => $records['starts_on'],
                    'ends_on' => $records['ends_on'],
                    'status' => 'active',
                ]);
                PlacementAudit::query()->create([
                    'student_placement_id' => $placement->id,
                    'action' => 'created',
                    'new_values' => $placement->getAttributes(),
                ]);
                $counts['student_placements']++;
                $counts['placement_audits']++;
            }

            return $counts;
        });
    }

    private function readAttendance(string $path): array
    {
        $sheet = IOFactory::load($path)->getSheetByName('Table 1');
        if ($sheet === null) {
            throw new RuntimeException('Sheet Table 1 tidak ditemukan pada file absensi.');
        }

        $header = $this->findHeader($sheet, ['NO', 'NAMA', 'NIS', 'NISN']);
        $columns = $this->headerColumns($sheet, $header);
        $students = [];
        for ($row = $header + 1; $row <= $sheet->getHighestRow(); $row++) {
            $nis = $this->cellString($sheet, $columns['NIS'], $row);
            $nisn = $this->cellString($sheet, $columns['NISN'], $row);
            $name = $this->cellString($sheet, $columns['NAMA'], $row);
            if (in_array($this->normalizeHeader($nis), ['nis', 'jumlah peserta'], true)
                || in_array($this->normalizeHeader($name), ['nama', 'jumlah peserta'], true)) {
                continue;
            }
            if ($nis === '' && $nisn === '' && $name === '') {
                continue;
            }

            $students[] = [
                'source_row' => $row,
                'nis' => $nis,
                'nisn' => $nisn,
                'name' => $name,
            ];
        }

        return $students;
    }

    private function readPlacements(string $path): array
    {
        $sheet = IOFactory::load($path)->getSheetByName('Guru Pembimbing BD');
        if ($sheet === null) {
            throw new RuntimeException('Sheet Guru Pembimbing BD tidak ditemukan.');
        }

        $header = $this->findHeader($sheet, ['Nama Peserta', 'NIS', 'Tempat PKL', 'Alamat Tempat PKL', 'Nama Guru Pembimbing']);
        $columns = $this->headerColumns($sheet, ['Nama Peserta', 'NIS', 'Tempat PKL', 'Alamat Tempat PKL', 'Nama Guru Pembimbing'], $header);
        $placements = [];
        for ($row = $header + 1; $row <= $sheet->getHighestRow(); $row++) {
            $name = $this->cellString($sheet, $columns['Nama Peserta'], $row);
            $nis = $this->cellString($sheet, $columns['NIS'], $row);
            $company = $this->cellString($sheet, $columns['Tempat PKL'], $row);
            $address = $this->cellString($sheet, $columns['Alamat Tempat PKL'], $row);
            $advisor = $this->cellString($sheet, $columns['Nama Guru Pembimbing'], $row);
            if (in_array($this->normalizeHeader($nis), ['nis', 'jumlah peserta'], true)
                || in_array($this->normalizeHeader($name), ['nama peserta', 'jumlah peserta'], true)) {
                continue;
            }
            if ($name === '' && $nis === '') {
                continue;
            }

            $placements[] = [
                'source_row' => $row,
                'student_name' => $name,
                'nis' => $nis,
                'company' => $company,
                'address' => $address,
                'advisor' => $advisor,
            ];
        }

        return $placements;
    }

    private function findHeader($sheet, array $expected): int
    {
        for ($row = 1; $row <= min(20, $sheet->getHighestRow()); $row++) {
            $values = [];
            $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestColumn());
            for ($column = 1; $column <= $lastColumn; $column++) {
                $values[] = $this->normalizeHeader($this->cellString($sheet, $column, $row));
            }

            if (count(array_diff(array_map($this->normalizeHeader(...), $expected), $values)) === 0) {
                return $row;
            }
        }

        throw new RuntimeException('Header kolom wajib tidak ditemukan pada sheet sumber.');
    }

    private function headerColumns($sheet, int|array $headerOrExpected, ?int $headerRow = null): array
    {
        if (is_array($headerOrExpected)) {
            $expected = $headerOrExpected;
            $header = $headerRow;
        } else {
            $header = $headerOrExpected;
            $expected = ['NO', 'NAMA', 'NIS', 'NISN'];
        }

        $columns = [];
        $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($column = 1; $column <= $lastColumn; $column++) {
            $value = $this->cellString($sheet, $column, $header);
            foreach ($expected as $label) {
                if ($this->normalizeHeader($value) === $this->normalizeHeader($label)) {
                    $columns[$label] = $column;
                }
            }
        }

        foreach ($expected as $label) {
            if (! isset($columns[$label])) {
                throw new RuntimeException("Kolom {$label} tidak ditemukan pada header.");
            }
        }

        return $columns;
    }

    private function cellString($sheet, int $column, int $row): string
    {
        $coordinate = Coordinate::stringFromColumnIndex($column).$row;
        $value = $sheet->getCell($coordinate)->getValue();

        if ($value === null) {
            foreach ($sheet->getMergeCells() as $range) {
                [$start, $end] = Coordinate::rangeBoundaries($range);
                if ($column >= $start[0] && $column <= $end[0] && $row >= $start[1] && $row <= $end[1]) {
                    $value = $sheet->getCell(Coordinate::stringFromColumnIndex($start[0]).$start[1])->getValue();
                    break;
                }
            }
        }

        if (is_int($value) || is_float($value)) {
            return sprintf('%.0f', $value);
        }

        return trim((string) $value);
    }

    private function normalizeHeader(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $value) ?? ''));
    }

    private function validateDates(?string $startsOn, ?string $endsOn): array
    {
        if ($startsOn === null || $endsOn === null) {
            return ['Tanggal mulai dan selesai PKL tidak tersedia pada sumber dan belum diberikan; tidak akan ditebak.'];
        }

        $start = \DateTimeImmutable::createFromFormat('!Y-m-d', $startsOn);
        $end = \DateTimeImmutable::createFromFormat('!Y-m-d', $endsOn);
        if ($start === false || $start->format('Y-m-d') !== $startsOn || $end === false || $end->format('Y-m-d') !== $endsOn) {
            return ['Tanggal mulai/selesai harus diberikan dalam format YYYY-MM-DD.'];
        }
        if ($end < $start) {
            return ['Tanggal selesai PKL tidak boleh sebelum tanggal mulai.'];
        }

        return [];
    }

    private function rowIssue(array $row, string $issue): array
    {
        return [
            'source_row' => $row['source_row'],
            'nis' => $row['nis'],
            'name' => $row['student_name'],
            'issues' => [$issue],
        ];
    }
}
