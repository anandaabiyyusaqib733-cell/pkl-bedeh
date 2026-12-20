<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Companies\Models\Company;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolAdvisor;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class AdminPklReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_overview_summarizes_the_active_academic_year(): void
    {
        $dataset = $this->dataset();

        $response = $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewIs('admin.reports.index')
            ->assertSee('Laporan PKL')
            ->assertSee('Laporan Individual')
            ->assertSee('Rekapitulasi Seluruh Siswa');

        $response->assertViewHas('summary', fn (array $summary): bool => $summary['total_students'] === 4
            && $summary['active_placement_students'] === 1
            && $summary['placements_by_status'] === [
                'active' => 1,
                'completed' => 1,
                'cancelled' => 1,
            ]
            && $summary['total_journals'] === 6
            && $summary['total_attendance'] === 2);
        $response->assertViewHas('academicYear', fn (?AcademicYear $year): bool => $year?->is($dataset['year']) ?? false);
    }

    public function test_individual_student_search_and_filters_use_existing_student_and_placement_data(): void
    {
        $dataset = $this->dataset();

        $response = $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.individual.index', [
                'q' => 'DEMO-1001',
                'academic_year_id' => $dataset['year']->getKey(),
                'class_id' => $dataset['class']->getKey(),
                'company_id' => $dataset['company']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Siswa Alfa Demo')
            ->assertDontSee('Siswa Gamma Demo')
            ->assertViewHas('students', fn ($students): bool => $students->total() === 1
                && $students->getCollection()->first()->is($dataset['alpha']));

        $response->assertSee(route('admin.reports.individual.show', [
            'student' => $dataset['alpha']->getKey(),
            'academic_year_id' => $dataset['year']->getKey(),
            'company_id' => $dataset['company']->getKey(),
        ]), false);

        $this->get(route('admin.reports.individual.index', [
            'q' => 'Nama yang tidak ada',
            'academic_year_id' => $dataset['year']->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Tidak ada siswa yang cocok dengan filter.');
    }

    public function test_individual_report_summarizes_real_attendance_and_journal_statuses(): void
    {
        $dataset = $this->dataset();

        $response = $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.individual.show', [
                'student' => $dataset['alpha']->getKey(),
                'academic_year_id' => $dataset['year']->getKey(),
            ]))
            ->assertOk()
            ->assertViewIs('admin.reports.individual.show')
            ->assertSee('Siswa Alfa Demo')
            ->assertSee('DEMO-1001')
            ->assertSee('XII BD 1')
            ->assertSee('2026/2027')
            ->assertSee('PT Demo Teknologi')
            ->assertSee('Guru Pembimbing Demo')
            ->assertSee('Pembimbing Industri Demo')
            ->assertSee('Program keahlian tidak tersedia')
            ->assertSee('Data tersedia')
            ->assertSee(route('monitoring.journals.show', $dataset['journals'][0]), false);

        $response->assertViewHas('report', function (array $report): bool {
            return $report['attendance_summary'] === [
                'total_days' => 2,
                'checked_in' => 1,
                'completed' => 1,
                'check_ins' => 2,
                'check_outs' => 1,
                'pending_corrections' => 1,
                'permit_izin' => 0,
                'permit_sakit' => 0,
            ] && $report['journal_summary'] === [
                'total' => 5,
                'draft' => 1,
                'submitted' => 1,
                'under_review' => 1,
                'revision_required' => 1,
                'approved' => 1,
            ];
        });
    }

    public function test_individual_report_uses_postgresql_compatible_aggregate_queries(): void
    {
        $dataset = $this->dataset();
        $connection = DB::connection();
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            $response = $this->actingAs($dataset['admin'])
                ->get(route('admin.reports.individual.show', [
                    'student' => $dataset['alpha']->getKey(),
                    'academic_year_id' => $dataset['year']->getKey(),
                ]));
            $queries = $connection->getQueryLog();
        } finally {
            $connection->disableQueryLog();
        }

        $attendanceAggregateQueries = array_values(array_filter(
            array_column($queries, 'query'),
            fn (string $query): bool => str_contains($query, 'total_days'),
        ));
        $journalAggregateQueries = array_values(array_filter(
            array_column($queries, 'query'),
            fn (string $query): bool => str_contains(strtolower($query), 'count(*) as total')
                && str_contains(strtolower($query), 'group by'),
        ));

        $response->assertOk();

        $this->assertCount(1, $attendanceAggregateQueries);
        [$selectClause] = explode(' from ', strtolower($attendanceAggregateQueries[0]), 2);
        $this->assertStringNotContainsString('attendance_records', $selectClause);
        $this->assertStringNotContainsString('pending_correction_requests_count', $selectClause);
        $this->assertStringNotContainsString('order by', strtolower($attendanceAggregateQueries[0]));
        $this->assertCount(1, $journalAggregateQueries);
        $this->assertStringNotContainsString('order by', strtolower($journalAggregateQueries[0]));
    }

    public function test_individual_report_shows_missing_records_without_claiming_formal_completion(): void
    {
        $dataset = $this->dataset();

        $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.individual.show', [
                'student' => $dataset['beta']->getKey(),
                'academic_year_id' => $dataset['year']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Belum tersedia')
            ->assertSee('Indikator ini hanya menunjukkan ketersediaan data')
            ->assertSee('Belum ada penempatan');
    }

    public function test_master_recap_filters_and_statistics_share_the_same_student_scope(): void
    {
        $dataset = $this->dataset();

        $response = $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.recap.index', [
                'academic_year_id' => $dataset['year']->getKey(),
                'class_id' => $dataset['class']->getKey(),
                'company_id' => $dataset['completedCompany']->getKey(),
                'placement_status' => 'completed',
                'q' => 'Gamma Demo',
            ]))
            ->assertOk()
            ->assertViewIs('admin.reports.recap.index')
            ->assertSee('Siswa Gamma Demo')
            ->assertSee('01-12-2026 s.d. 31-03-2027')
            ->assertDontSee('Siswa Alfa Demo')
            ->assertDontSee('Siswa Tahun Lalu Demo');

        $response->assertViewHas('students', fn ($students): bool => $students->total() === 1
            && $students->getCollection()->first()->is($dataset['gamma']));
        $response->assertViewHas('filters', fn (array $filters): bool => $filters['q'] === 'Gamma Demo'
            && $filters['placement_status_label'] === 'Selesai');
        $response->assertViewHas('stats', fn (array $stats): bool => $stats === [
            'total_students' => 1,
            'active_placement_students' => 0,
            'total_journals' => 1,
            'approved_journals' => 1,
            'total_attendance' => 0,
        ]);
    }

    public function test_master_recap_paginates_and_preserves_filters(): void
    {
        $dataset = $this->dataset();

        foreach (range(1, 22) as $number) {
            $this->student(
                'Siswa Rekap '.$number,
                'REKAP-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                $dataset['class'],
            );
        }

        $response = $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.recap.index', [
                'academic_year_id' => $dataset['year']->getKey(),
                'class_id' => $dataset['class']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('class_id='.$dataset['class']->getKey(), false)
            ->assertSee('academic_year_id='.$dataset['year']->getKey(), false);

        $response->assertViewHas('students', fn ($students): bool => $students->total() === 26
            && $students->perPage() === 25
            && $students->lastPage() === 2);
    }

    public function test_master_recap_shows_an_empty_state_for_a_filter_without_matches(): void
    {
        $dataset = $this->dataset();

        $response = $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.recap.index', [
                'academic_year_id' => $dataset['year']->getKey(),
                'class_id' => $dataset['oldClass']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Tidak ada data siswa untuk filter ini.');

        $response->assertViewHas('students', fn ($students): bool => $students->total() === 0);
        $response->assertViewHas('stats', fn (array $stats): bool => $stats['total_students'] === 0
            && $stats['total_attendance'] === 0
            && $stats['total_journals'] === 0);
    }

    public function test_individual_and_master_excel_exports_are_readable_and_keep_filters(): void
    {
        $dataset = $this->dataset();
        $formulaProfile = $this->student('=HYPERLINK("https://example.test","Click")', 'DEMO-FORMULA', $dataset['class']);

        $individualResponse = $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.individual.excel', [
                'student' => $formulaProfile->getKey(),
                'academic_year_id' => $dataset['year']->getKey(),
            ]))
            ->assertOk()
            ->assertDownload();

        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $individualResponse->headers->get('content-type'),
        );
        $individualBook = $this->readWorkbook($individualResponse->streamedContent());
        $this->assertSame([
            'Identitas Siswa',
            'Rekap Presensi',
            'Riwayat Jurnal',
            'Informasi Penempatan',
        ], $individualBook->getSheetNames());
        $this->assertSame('=HYPERLINK("https://example.test","Click")', $individualBook
            ->getSheetByName('Identitas Siswa')
            ->getCell('B2')
            ->getValue());
        $this->assertSame(DataType::TYPE_STRING, $individualBook
            ->getSheetByName('Identitas Siswa')
            ->getCell('B2')
            ->getDataType());
        $individualBook->disconnectWorksheets();

        $attendanceBook = $this->readWorkbook($this->get(route('admin.reports.individual.excel', [
            'student' => $dataset['alpha']->getKey(),
            'academic_year_id' => $dataset['year']->getKey(),
        ]))->assertOk()->streamedContent());
        $attendanceSheet = $attendanceBook->getSheetByName('Rekap Presensi');
        $journalSheet = $attendanceBook->getSheetByName('Riwayat Jurnal');
        $this->assertSame('A11', $attendanceSheet->getFreezePane());
        $this->assertSame('A10:E12', $attendanceSheet->getAutoFilter()->getRange());
        $this->assertSame('A10', $journalSheet->getFreezePane());
        $this->assertSame('A9:D14', $journalSheet->getAutoFilter()->getRange());
        $this->assertSame('05-12-2026', $journalSheet->getCell('A10')->getValue());
        $attendanceBook->disconnectWorksheets();

        $recapResponse = $this->get(route('admin.reports.recap.excel', [
            'academic_year_id' => $dataset['year']->getKey(),
            'company_id' => $dataset['completedCompany']->getKey(),
            'placement_status' => 'completed',
            'q' => 'Gamma Demo',
        ]))
            ->assertOk()
            ->assertDownload();

        $recapBook = $this->readWorkbook($recapResponse->streamedContent());
        $this->assertSame([
            'Ringkasan',
            'Rekapitulasi Siswa',
            'Rekap Presensi',
            'Rekap Jurnal',
        ], $recapBook->getSheetNames());
        $this->assertSame(
            'Siswa Gamma Demo',
            $recapBook->getSheetByName('Rekapitulasi Siswa')->getCell('B2')->getValue(),
        );
        $this->assertNotSame(
            'Siswa Alfa Demo',
            $recapBook->getSheetByName('Rekapitulasi Siswa')->getCell('B2')->getValue(),
        );
        $summarySheet = $recapBook->getSheetByName('Ringkasan');
        $this->assertSame('Selesai', $summarySheet->getCell('B5')->getValue());
        $this->assertSame('Gamma Demo', $summarySheet->getCell('B6')->getValue());
        $this->assertSame(1, $summarySheet->getCell('B7')->getValue());
        $this->assertSame(1, $summarySheet->getCell('B9')->getValue());
        $this->assertSame(0, $summarySheet->getCell('B11')->getValue());
        $studentSheet = $recapBook->getSheetByName('Rekapitulasi Siswa');
        $this->assertSame('A2', $studentSheet->getFreezePane());
        $this->assertSame('A1:K2', $studentSheet->getAutoFilter()->getRange());
        $this->assertSame(2, $studentSheet->getHighestRow());
        $recapBook->disconnectWorksheets();
    }

    public function test_individual_and_master_pdf_exports_return_pdf_attachments(): void
    {
        $dataset = $this->dataset();

        $individual = $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.individual.pdf', [
                'student' => $dataset['alpha']->getKey(),
                'academic_year_id' => $dataset['year']->getKey(),
            ]))
            ->assertOk()
            ->assertDownload();

        $this->assertSame('application/pdf', $individual->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $individual->streamedContent());

        $recap = $this->get(route('admin.reports.recap.pdf', [
            'academic_year_id' => $dataset['year']->getKey(),
            'company_id' => $dataset['completedCompany']->getKey(),
            'placement_status' => 'completed',
        ]))
            ->assertOk()
            ->assertDownload();

        $this->assertSame('application/pdf', $recap->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $recap->streamedContent());
    }

    public function test_report_routes_and_exports_are_forbidden_to_students_and_homeroom_teachers(): void
    {
        $dataset = $this->dataset();
        $studentUser = $dataset['alpha']->user;
        $yearId = $dataset['year']->getKey();
        $routes = [
            route('admin.reports.index'),
            route('admin.reports.individual.index'),
            route('admin.reports.individual.show', ['student' => $dataset['alpha']->getKey(), 'academic_year_id' => $yearId]),
            route('admin.reports.individual.excel', ['student' => $dataset['alpha']->getKey(), 'academic_year_id' => $yearId]),
            route('admin.reports.individual.pdf', ['student' => $dataset['alpha']->getKey(), 'academic_year_id' => $yearId]),
            route('admin.reports.recap.index'),
            route('admin.reports.recap.excel'),
            route('admin.reports.recap.pdf'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        foreach ($routes as $url) {
            $this->actingAs($studentUser)->get($url)->assertForbidden();
            $this->actingAs($dataset['wali'])->get($url)->assertForbidden();
        }
    }

    public function test_report_pages_do_not_mutate_attendance_or_journal_records(): void
    {
        $dataset = $this->dataset();
        $journalStatuses = $dataset['alpha']->journals()->orderBy('id')->pluck('status')->all();
        $attendanceStatuses = $dataset['alpha']->attendanceRecords()->orderBy('id')->pluck('status')->all();
        $attendanceCount = AttendanceRecord::query()->count();
        $journalCount = StudentJournal::query()->count();

        $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.individual.show', [
                'student' => $dataset['alpha']->getKey(),
                'academic_year_id' => $dataset['year']->getKey(),
            ]))
            ->assertOk();
        $this->get(route('admin.reports.individual.excel', [
            'student' => $dataset['alpha']->getKey(),
            'academic_year_id' => $dataset['year']->getKey(),
        ]))->assertOk();

        $this->assertSame($attendanceCount, AttendanceRecord::query()->count());
        $this->assertSame($journalCount, StudentJournal::query()->count());
        $this->assertSame($attendanceStatuses, $dataset['alpha']->attendanceRecords()->orderBy('id')->pluck('status')->all());
        $this->assertSame($journalStatuses, $dataset['alpha']->journals()->orderBy('id')->pluck('status')->all());
    }

    public function test_individual_report_escapes_student_supplied_markup(): void
    {
        $dataset = $this->dataset();
        $dataset['alpha']->update(['full_name' => '<script>alert(1)</script>']);
        $dataset['alpha']->user->update(['name' => '<script>alert(1)</script>']);

        $this->actingAs($dataset['admin'])
            ->get(route('admin.reports.individual.show', [
                'student' => $dataset['alpha']->getKey(),
                'academic_year_id' => $dataset['year']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    /**
     * @return array{
     *     admin: User,
     *     wali: User,
     *     year: AcademicYear,
     *     oldYear: AcademicYear,
     *     class: SchoolClass,
     *     oldClass: SchoolClass,
     *     company: Company,
     *     completedCompany: Company,
     *     otherCompany: Company,
     *     advisor: SchoolAdvisor,
     *     alpha: StudentProfile,
     *     beta: StudentProfile,
     *     gamma: StudentProfile,
     *     delta: StudentProfile,
     *     outsider: StudentProfile,
     *     placement: StudentPlacement,
     *     attendance: list<AttendanceRecord>,
     *     journals: list<StudentJournal>
     * }
     */
    private function dataset(): array
    {
        $admin = User::factory()->create([
            'name' => 'Admin Demo',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $wali = User::factory()->create([
            'name' => 'Wali Demo',
            'role' => 'wali_kelas',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $year = AcademicYear::query()->create([
            'name' => '2026/2027',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);
        $oldYear = AcademicYear::query()->create([
            'name' => '2025/2026',
            'starts_on' => '2025-07-01',
            'ends_on' => '2026-06-30',
            'is_active' => false,
        ]);
        $class = SchoolClass::query()->create([
            'name' => 'XII BD 1',
            'code' => 'XII-BD-REPORT',
            'academic_year_id' => $year->getKey(),
            'wali_user_id' => $wali->getKey(),
        ]);
        $oldClass = SchoolClass::query()->create([
            'name' => 'XI BD 1',
            'code' => 'XI-BD-REPORT',
            'academic_year_id' => $oldYear->getKey(),
        ]);
        $company = Company::query()->create([
            'name' => 'PT Demo Teknologi',
            'code' => 'CMP-REPORT-1',
            'address' => 'Jl. Sintetis No. 20 Jakarta',
        ]);
        $completedCompany = Company::query()->create([
            'name' => 'PT Demo Selesai',
            'code' => 'CMP-REPORT-2',
        ]);
        $otherCompany = Company::query()->create([
            'name' => 'PT Demo Lain',
            'code' => 'CMP-REPORT-3',
        ]);
        $advisor = SchoolAdvisor::query()->create(['full_name' => 'Guru Pembimbing Demo']);

        $alpha = $this->student('Siswa Alfa Demo', 'DEMO-1001', $class);
        $beta = $this->student('Siswa Beta Demo', 'DEMO-1002', $class);
        $gamma = $this->student('Siswa Gamma Demo', 'DEMO-1003', $class);
        $delta = $this->student('Siswa Delta Demo', 'DEMO-1004', $class);
        $outsider = $this->student('Siswa Tahun Lalu Demo', 'DEMO-2001', $oldClass);

        $placement = $this->placement($alpha, $company, $year, $advisor, 'active');
        $this->placement($gamma, $completedCompany, $year, $advisor, 'completed');
        $this->placement($delta, $otherCompany, $year, $advisor, 'cancelled');
        $oldPlacement = $this->placement($outsider, $otherCompany, $oldYear, $advisor, 'completed');

        $attendance = [
            $this->attendance($alpha, $placement, '2026-12-01', 'completed', '2026-12-01 09:00:00', '2026-12-01 16:00:00'),
            $this->attendance($alpha, $placement, '2026-12-02', 'checked_in', '2026-12-02 09:10:00'),
        ];
        AttendanceCorrectionRequest::query()->forceCreate([
            'reference' => (string) Str::uuid(),
            'attendance_record_id' => $attendance[1]->getKey(),
            'requester_user_id' => $alpha->user_id,
            'correction_field' => AttendanceCorrectionRequest::FIELD_CHECKED_IN_AT,
            'reason' => 'Permintaan koreksi sintetis.',
            'requested_changes' => ['checked_in_at' => '2026-12-02T09:00:00+07:00'],
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
            'submitted_at' => '2026-12-02 10:00:00',
            'base_record_updated_at' => $attendance[1]->updated_at,
        ]);

        $journals = [
            $this->journal($alpha, StudentJournal::STATUS_DRAFT, '2026-12-01', 'Jurnal Draft Demo'),
            $this->journal($alpha, StudentJournal::STATUS_SUBMITTED, '2026-12-02', 'Jurnal Submitted Demo'),
            $this->journal($alpha, StudentJournal::STATUS_UNDER_REVIEW, '2026-12-03', 'Jurnal Under Review Demo'),
            $this->journal($alpha, StudentJournal::STATUS_REVISION_REQUIRED, '2026-12-04', 'Jurnal Revision Demo'),
            $this->journal($alpha, StudentJournal::STATUS_APPROVED, '2026-12-05', 'Jurnal Approved Demo'),
        ];
        $this->journal($gamma, StudentJournal::STATUS_APPROVED, '2026-12-06', 'Jurnal Gamma Approved Demo');
        $this->journal($outsider, StudentJournal::STATUS_APPROVED, '2026-01-03', 'Jurnal Tahun Lalu Demo');

        return compact(
            'admin',
            'wali',
            'year',
            'oldYear',
            'class',
            'oldClass',
            'company',
            'completedCompany',
            'otherCompany',
            'advisor',
            'alpha',
            'beta',
            'gamma',
            'delta',
            'outsider',
            'placement',
            'attendance',
            'journals',
        );
    }

    private function student(string $name, string $nis, SchoolClass $class): StudentProfile
    {
        $user = User::factory()->create([
            'name' => $name,
            'nis' => $nis,
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        return StudentProfile::query()->create([
            'user_id' => $user->getKey(),
            'nis' => $nis,
            'nisn' => str_pad((string) preg_replace('/\D/', '', $nis), 10, '0', STR_PAD_LEFT),
            'full_name' => $name,
            'school_class_id' => $class->getKey(),
            'academic_status' => 'active',
        ]);
    }

    private function placement(
        StudentProfile $student,
        Company $company,
        AcademicYear $year,
        SchoolAdvisor $advisor,
        string $status,
    ): StudentPlacement {
        return StudentPlacement::query()->create([
            'student_profile_id' => $student->getKey(),
            'company_id' => $company->getKey(),
            'academic_year_id' => $year->getKey(),
            'school_advisor_id' => $advisor->getKey(),
            'starts_on' => '2026-12-01',
            'ends_on' => '2027-03-31',
            'status' => $status,
            'industrial_supervisor_name' => 'Pembimbing Industri Demo',
            'industrial_supervisor_position' => 'Koordinator Demo',
            'industrial_supervisor_phone' => '02100000000',
            'industrial_supervisor_email' => 'pembimbing@example.test',
        ]);
    }

    private function attendance(
        StudentProfile $student,
        StudentPlacement $placement,
        string $date,
        string $status,
        string $checkedInAt,
        ?string $checkedOutAt = null,
    ): AttendanceRecord {
        return AttendanceRecord::query()->create([
            'student_profile_id' => $student->getKey(),
            'student_placement_id' => $placement->getKey(),
            'attendance_date' => $date,
            'checked_in_at' => $checkedInAt,
            'checked_out_at' => $checkedOutAt,
            'status' => $status,
        ]);
    }

    private function journal(
        StudentProfile $student,
        string $status,
        string $date,
        string $title,
    ): StudentJournal {
        $journal = $student->journals()->create([
            'activity_date' => $date,
            'title' => $title,
            'description' => 'Deskripsi sintetis.',
        ]);
        $journal->forceFill(['status' => $status])->save();

        return $journal->fresh();
    }

    private function readWorkbook(string $contents): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'pkl-report-');

        if (! is_string($path)) {
            $this->fail('Unable to allocate a temporary workbook for the export test.');
        }

        try {
            file_put_contents($path, $contents);

            return IOFactory::load($path);
        } finally {
            unlink($path);
        }
    }
}
