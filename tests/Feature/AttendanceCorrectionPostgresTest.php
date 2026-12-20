<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceAuditEvent;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendanceCorrectionService;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AttendanceCorrectionPostgresTest extends TestCase
{
    private bool $safeSchema = false;

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<int> */
    private array $profileIds = [];

    /** @var list<int> */
    private array $placementIds = [];

    /** @var list<int> */
    private array $companyIds = [];

    /** @var list<int> */
    private array $academicYearIds = [];

    /** @var list<int> */
    private array $recordIds = [];

    /** @var list<int> */
    private array $correctionIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.database') !== 'pkl_monitor_concurrency_test'
            || config('database.connections.pgsql.search_path') !== 'pkl_monitor_attendance_corrections_test') {
            $this->markTestSkipped('PostgreSQL workflow tests require the isolated attendance-corrections schema.');
        }

        if (! Schema::hasTable('attendance_records')
            || ! Schema::hasTable('attendance_correction_requests')
            || ! Schema::hasTable('attendance_audit_events')) {
            $this->markTestSkipped('Run normal migrations on the isolated PostgreSQL test schema before this suite.');
        }

        $this->safeSchema = true;
    }

    protected function tearDown(): void
    {
        if ($this->safeSchema) {
            $this->dropAuditFailureTrigger();
            $this->dropAuditMutationProtectionTriggers();

            if ($this->recordIds !== []) {
                DB::table('attendance_audit_events')->whereIn('attendance_record_id', $this->recordIds)->delete();
            }

            if ($this->correctionIds !== []) {
                DB::table('attendance_correction_requests')->whereIn('id', $this->correctionIds)->delete();
            }

            if ($this->recordIds !== []) {
                DB::table('attendance_records')->whereIn('id', $this->recordIds)->delete();
            }

            if ($this->placementIds !== [] && Schema::hasTable('placement_audits')) {
                DB::table('placement_audits')->whereIn('student_placement_id', $this->placementIds)->delete();
            }

            if ($this->placementIds !== []) {
                DB::table('student_placements')->whereIn('id', $this->placementIds)->delete();
            }

            if ($this->profileIds !== []) {
                DB::table('student_profiles')->whereIn('id', $this->profileIds)->delete();
            }

            if ($this->userIds !== [] && Schema::hasTable('user_roles')) {
                DB::table('user_roles')->whereIn('user_id', $this->userIds)->delete();
            }

            if ($this->userIds !== []) {
                DB::table('users')->whereIn('id', $this->userIds)->delete();
            }

            if ($this->companyIds !== []) {
                DB::table('companies')->whereIn('id', $this->companyIds)->delete();
            }

            if ($this->academicYearIds !== []) {
                DB::table('academic_years')->whereIn('id', $this->academicYearIds)->delete();
            }

            $this->createAuditMutationProtectionTriggers();
        }

        parent::tearDown();
    }

    public function test_concurrent_postgres_approvals_apply_once_and_append_one_audit_trail(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $reviewer = $this->userWithRole('admin');
        $correction = app(AttendanceCorrectionService::class)->submit(
            $student,
            $record,
            'checked_in_at',
            '2026-12-19T08:30:00',
            'Concurrency test request.',
        );
        $this->correctionIds[] = $correction->getKey();

        $gateFile = tempnam(sys_get_temp_dir(), 'attendance-correction-gate-');
        if ($gateFile === false) {
            $this->fail('Unable to allocate a concurrency gate file.');
        }
        unlink($gateFile);

        $processes = [
            $this->approvalWorker($reviewer, $correction, $gateFile),
            $this->approvalWorker($reviewer, $correction, $gateFile),
        ];

        try {
            foreach ($processes as $process) {
                $process->start();
            }

            file_put_contents($gateFile, 'start');

            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
            }
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
            if (is_file($gateFile)) {
                unlink($gateFile);
            }
        }

        $results = array_map(fn (Process $process): array => $this->workerResult($process), $processes);
        $this->assertSame(1, count(array_filter($results, fn (array $result): bool => ($result['ok'] ?? false) === true)));
        $this->assertSame(AttendanceCorrectionRequest::STATUS_APPROVED, $correction->fresh()->status);
        $this->assertDatabaseCount('attendance_audit_events', 3);
        $this->assertDatabaseHas('attendance_audit_events', [
            'correction_request_id' => $correction->getKey(),
            'action' => AttendanceAuditEvent::ACTION_APPLIED,
        ]);
        $this->assertSame(
            '2026-12-19 08:30:00',
            $record->fresh()->checked_in_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        );
    }

    public function test_postgres_audit_insert_failure_rolls_back_approval_and_record_update(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $reviewer = $this->userWithRole('wali_kelas');
        $correction = app(AttendanceCorrectionService::class)->submit(
            $student,
            $record,
            'checked_in_at',
            '2026-12-19T08:30:00',
            'Rollback test request.',
        );
        $this->correctionIds[] = $correction->getKey();
        $originalCheckIn = $record->fresh()->checked_in_at->toIso8601String();

        DB::unprepared(
            'CREATE FUNCTION fail_correction_applied_audit() RETURNS trigger LANGUAGE plpgsql AS $$ '.
            "BEGIN IF NEW.action = 'correction_applied' THEN RAISE EXCEPTION 'test audit failure'; END IF; ".
            'RETURN NEW; END; $$',
        );
        DB::unprepared(
            'CREATE TRIGGER fail_correction_applied_audit BEFORE INSERT ON attendance_audit_events '.
            'FOR EACH ROW EXECUTE FUNCTION fail_correction_applied_audit()',
        );

        try {
            app(AttendanceCorrectionService::class)->approve($reviewer, $correction);
            $this->fail('The audit trigger should reject the final audit event.');
        } catch (QueryException) {
        } finally {
            $this->dropAuditFailureTrigger();
        }

        $this->assertSame($originalCheckIn, $record->fresh()->checked_in_at->toIso8601String());
        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
            'reviewer_user_id' => null,
            'applied_at' => null,
        ]);
        $this->assertDatabaseCount('attendance_audit_events', 1);
    }

    public function test_postgres_audit_update_and_delete_are_rejected_by_database_trigger(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $reviewer = $this->userWithRole('wali_kelas');
        $correction = app(AttendanceCorrectionService::class)->submit(
            $student,
            $record,
            'checked_in_at',
            '2026-12-19T08:30:00',
            'Database audit protection test.',
        );
        $this->correctionIds[] = $correction->getKey();
        $event = AttendanceAuditEvent::query()
            ->where('correction_request_id', $correction->getKey())
            ->firstOrFail();

        try {
            DB::table('attendance_audit_events')
                ->where('id', $event->getKey())
                ->update(['reason' => 'database tamper']);
            $this->fail('PostgreSQL should reject audit event updates.');
        } catch (QueryException) {
        }

        try {
            DB::table('attendance_audit_events')
                ->where('id', $event->getKey())
                ->delete();
            $this->fail('PostgreSQL should reject audit event deletes.');
        } catch (QueryException) {
        }

        $this->assertSame(
            'Database audit protection test.',
            $event->fresh()->reason,
        );
    }

    public function test_concurrent_postgres_approval_and_rejection_apply_only_one_decision(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $reviewer = $this->userWithRole('admin');
        $rejecter = $this->userWithRole('wali_kelas');
        $correction = app(AttendanceCorrectionService::class)->submit(
            $student,
            $record,
            'checked_in_at',
            '2026-12-19T08:30:00',
            'Concurrent approve/reject test.',
        );
        $this->correctionIds[] = $correction->getKey();

        $gateFile = tempnam(sys_get_temp_dir(), 'attendance-correction-race-gate-');
        if ($gateFile === false) {
            $this->fail('Unable to allocate a concurrency gate file.');
        }
        unlink($gateFile);

        $processes = [
            $this->approvalWorker($reviewer, $correction, $gateFile),
            $this->rejectionWorker($rejecter, $correction, $gateFile),
        ];

        try {
            foreach ($processes as $process) {
                $process->start();
            }

            file_put_contents($gateFile, 'start');

            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
            }
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
            if (is_file($gateFile)) {
                unlink($gateFile);
            }
        }

        $results = array_map(fn (Process $process): array => $this->workerResult($process), $processes);
        $this->assertSame(1, count(array_filter($results, fn (array $result): bool => ($result['ok'] ?? false) === true)));
        $this->assertContains($correction->fresh()->status, [
            AttendanceCorrectionRequest::STATUS_APPROVED,
            AttendanceCorrectionRequest::STATUS_REJECTED,
        ]);

        if ($correction->fresh()->status === AttendanceCorrectionRequest::STATUS_APPROVED) {
            $this->assertSame(
                '2026-12-19 08:30:00',
                $record->fresh()->checked_in_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            );
        } else {
            $this->assertSame(
                '2026-12-19 08:00:00',
                $record->fresh()->checked_in_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            );
        }
    }

    private function approvalWorker(
        User $reviewer,
        AttendanceCorrectionRequest $correction,
        string $gateFile,
    ): Process {
        $connection = config('database.connections.pgsql');
        $environment = [
            'APP_ENV' => 'testing',
            'APP_KEY' => (string) config('app.key'),
            'APP_DEBUG' => 'false',
            'DB_CONNECTION' => 'pgsql',
            'DB_HOST' => (string) $connection['host'],
            'DB_PORT' => (string) $connection['port'],
            'DB_DATABASE' => (string) $connection['database'],
            'DB_USERNAME' => (string) $connection['username'],
            'DB_PASSWORD' => (string) $connection['password'],
            'DB_TIMEZONE' => (string) ($connection['timezone'] ?? 'Asia/Jakarta'),
            'DB_SCHEMA' => (string) $connection['search_path'],
            'DB_URL' => '',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ];

        return new Process([
            PHP_BINARY,
            base_path('tests/Fixtures/attendance-correction-approval-worker.php'),
            (string) $reviewer->getKey(),
            (string) $correction->getKey(),
            $gateFile,
        ], base_path(), $environment, timeout: 30);
    }

    private function rejectionWorker(
        User $reviewer,
        AttendanceCorrectionRequest $correction,
        string $gateFile,
    ): Process {
        $connection = config('database.connections.pgsql');
        $environment = [
            'APP_ENV' => 'testing',
            'APP_KEY' => (string) config('app.key'),
            'APP_DEBUG' => 'false',
            'DB_CONNECTION' => 'pgsql',
            'DB_HOST' => (string) $connection['host'],
            'DB_PORT' => (string) $connection['port'],
            'DB_DATABASE' => (string) $connection['database'],
            'DB_USERNAME' => (string) $connection['username'],
            'DB_PASSWORD' => (string) $connection['password'],
            'DB_TIMEZONE' => (string) ($connection['timezone'] ?? 'Asia/Jakarta'),
            'DB_SCHEMA' => (string) $connection['search_path'],
            'DB_URL' => '',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ];

        return new Process([
            PHP_BINARY,
            base_path('tests/Fixtures/attendance-correction-reject-worker.php'),
            (string) $reviewer->getKey(),
            (string) $correction->getKey(),
            $gateFile,
        ], base_path(), $environment, timeout: 30);
    }

    /**
     * @return array<string, mixed>
     */
    private function workerResult(Process $process): array
    {
        $lines = array_values(array_filter(explode("\n", trim($process->getOutput()))));
        $result = json_decode((string) end($lines), true);

        $this->assertIsArray($result, $process->getErrorOutput().$process->getOutput());

        return $result;
    }

    private function dropAuditFailureTrigger(): void
    {
        if (! $this->safeSchema || ! Schema::hasTable('attendance_audit_events')) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS fail_correction_applied_audit ON attendance_audit_events');
        DB::unprepared('DROP FUNCTION IF EXISTS fail_correction_applied_audit()');
    }

    private function dropAuditMutationProtectionTriggers(): void
    {
        if (! $this->safeSchema || ! Schema::hasTable('attendance_audit_events')) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS prevent_attendance_audit_update ON attendance_audit_events');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_attendance_audit_delete ON attendance_audit_events');
        DB::unprepared('DROP FUNCTION IF EXISTS prevent_attendance_audit_mutation()');
    }

    private function createAuditMutationProtectionTriggers(): void
    {
        if (! $this->safeSchema || ! Schema::hasTable('attendance_audit_events')) {
            return;
        }

        DB::unprepared(
            'CREATE FUNCTION prevent_attendance_audit_mutation() RETURNS trigger '.
            'LANGUAGE plpgsql AS $$ '.
            "BEGIN RAISE EXCEPTION 'attendance audit events are append-only'; END; $$",
        );
        DB::unprepared(
            'CREATE TRIGGER prevent_attendance_audit_update '.
            'BEFORE UPDATE ON attendance_audit_events '.
            'FOR EACH ROW EXECUTE FUNCTION prevent_attendance_audit_mutation()',
        );
        DB::unprepared(
            'CREATE TRIGGER prevent_attendance_audit_delete '.
            'BEFORE DELETE ON attendance_audit_events '.
            'FOR EACH ROW EXECUTE FUNCTION prevent_attendance_audit_mutation()',
        );
    }

    private function attendanceForStudent(): array
    {
        $student = $this->userWithRole('siswa');
        $profile = StudentProfile::query()->create([
            'user_id' => $student->getKey(),
            'nis' => fake()->unique()->numerify('########'),
            'full_name' => 'Siswa PostgreSQL',
        ]);
        $this->profileIds[] = $profile->getKey();

        $company = Company::query()->create([
            'code' => fake()->unique()->bothify('PG-###'),
            'name' => 'Perusahaan PostgreSQL Test',
        ]);
        $this->companyIds[] = $company->getKey();

        $academicYear = AcademicYear::query()->create([
            'name' => fake()->unique()->bothify('2026/2027-PG-###'),
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);
        $this->academicYearIds[] = $academicYear->getKey();

        $placement = StudentPlacement::query()->create([
            'student_profile_id' => $profile->getKey(),
            'company_id' => $company->getKey(),
            'academic_year_id' => $academicYear->getKey(),
            'starts_on' => '2026-01-01',
            'ends_on' => '2027-12-31',
            'status' => 'active',
        ]);
        $this->placementIds[] = $placement->getKey();

        $record = AttendanceRecord::query()->create([
            'student_profile_id' => $profile->getKey(),
            'student_placement_id' => $placement->getKey(),
            'attendance_date' => '2026-12-19',
            'checked_in_at' => '2026-12-19 08:00:00',
            'status' => 'checked_in',
            'check_in_location_status' => 'pending',
        ]);
        $this->recordIds[] = $record->getKey();

        return [$student, $record];
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->assignRole($role);
        $this->userIds[] = $user->getKey();

        return $user;
    }
}
