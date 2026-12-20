<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendancePermitAuditEvent;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Services\AttendancePermitService;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AttendancePermitPostgresTest extends TestCase
{
    private bool $safeSchema = false;

    private bool $auditTriggerWasPresent = false;

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<int> */
    private array $profileIds = [];

    /** @var list<int> */
    private array $permitIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.database') !== 'pkl_monitor_concurrency_test'
            || config('database.connections.pgsql.search_path') !== 'pkl_monitor_attendance_corrections_test') {
            $this->markTestSkipped('PostgreSQL permit tests require the isolated concurrency test database and schema.');
        }

        if (! Schema::hasTable('attendance_permit_requests')
            || ! Schema::hasTable('attendance_permit_audit_events')
            || ! Schema::hasTable('student_profiles')
            || ! Schema::hasTable('users')) {
            $this->markTestSkipped('Run normal migrations on the isolated PostgreSQL test schema before this suite.');
        }

        $this->safeSchema = true;
        $this->auditTriggerWasPresent = $this->auditTriggerExists();
    }

    protected function tearDown(): void
    {
        if ($this->safeSchema) {
            if ($this->auditTriggerWasPresent) {
                $this->dropAuditMutationTrigger();
            }

            if ($this->permitIds !== []) {
                DB::table('attendance_permit_audit_events')
                    ->whereIn('attendance_permit_request_id', $this->permitIds)
                    ->delete();
                DB::table('attendance_permit_requests')->whereIn('id', $this->permitIds)->delete();
            }

            if ($this->profileIds !== []) {
                DB::table('student_profiles')->whereIn('id', $this->profileIds)->delete();
            }

            if ($this->userIds !== []) {
                if (Schema::hasTable('user_roles')) {
                    DB::table('user_roles')->whereIn('user_id', $this->userIds)->delete();
                }

                DB::table('users')->whereIn('id', $this->userIds)->delete();
            }

            if ($this->auditTriggerWasPresent) {
                $this->createAuditMutationTrigger();
            }
        }

        parent::tearDown();
    }

    public function test_concurrent_reviewers_save_only_one_final_decision_and_audit(): void
    {
        [$student, $profile] = $this->student();
        $admin = $this->reviewer('admin');
        $wali = $this->reviewer('wali_kelas');
        $permit = app(AttendancePermitService::class)->submit($student, [
            'type' => AttendancePermitRequest::TYPE_IZIN,
            'start_date' => now(config('app.timezone'))->toDateString(),
            'end_date' => now(config('app.timezone'))->toDateString(),
            'reason' => 'Concurrent review test.',
        ]);
        $this->permitIds[] = $permit->getKey();

        $gateFile = tempnam(sys_get_temp_dir(), 'attendance-permit-review-gate-');
        if ($gateFile === false) {
            $this->fail('Unable to allocate a concurrency gate file.');
        }
        unlink($gateFile);

        $processes = [
            $this->reviewWorker($admin, $permit, 'approved', $gateFile),
            $this->reviewWorker($wali, $permit, 'rejected', $gateFile),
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
        $this->assertContains($permit->fresh()->status, [
            AttendancePermitRequest::STATUS_APPROVED,
            AttendancePermitRequest::STATUS_REJECTED,
        ]);
        $this->assertSame(2, AttendancePermitAuditEvent::query()
            ->where('attendance_permit_request_id', $permit->getKey())
            ->count());
    }

    public function test_postgres_rejects_direct_mutation_of_permit_audit_events(): void
    {
        if (! $this->auditTriggerWasPresent) {
            $this->markTestSkipped('The immutable audit trigger has not been applied to the isolated PostgreSQL schema.');
        }

        [$student] = $this->student();
        $permit = app(AttendancePermitService::class)->submit($student, [
            'type' => AttendancePermitRequest::TYPE_SAKIT,
            'start_date' => now(config('app.timezone'))->toDateString(),
            'end_date' => now(config('app.timezone'))->toDateString(),
            'reason' => 'Audit immutability test.',
        ]);
        $this->permitIds[] = $permit->getKey();
        $event = AttendancePermitAuditEvent::query()
            ->where('attendance_permit_request_id', $permit->getKey())
            ->firstOrFail();

        try {
            DB::table('attendance_permit_audit_events')
                ->where('id', $event->getKey())
                ->update(['reason' => 'tampered']);
            $this->fail('PostgreSQL should reject audit event updates.');
        } catch (QueryException) {
        }

        try {
            DB::table('attendance_permit_audit_events')
                ->where('id', $event->getKey())
                ->delete();
            $this->fail('PostgreSQL should reject audit event deletes.');
        } catch (QueryException) {
        }

        $this->assertSame('Audit immutability test.', $event->fresh()->reason);
    }

    private function student(): array
    {
        $user = User::factory()->create([
            'name' => 'Siswa izin PostgreSQL',
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $this->userIds[] = $user->getKey();

        $profile = StudentProfile::query()->create([
            'user_id' => $user->getKey(),
            'nis' => 'PGP-'.str_pad((string) $user->getKey(), 8, '0', STR_PAD_LEFT),
            'full_name' => 'Siswa izin PostgreSQL',
        ]);
        $this->profileIds[] = $profile->getKey();

        return [$user, $profile];
    }

    private function reviewer(string $role): User
    {
        $user = User::factory()->create([
            'name' => 'Reviewer '.$role.' PostgreSQL',
            'role' => $role,
            'is_active' => true,
        ]);
        $this->userIds[] = $user->getKey();

        return $user;
    }

    private function reviewWorker(
        User $reviewer,
        AttendancePermitRequest $permit,
        string $decision,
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
            base_path('tests/Fixtures/attendance-permit-review-worker.php'),
            (string) $reviewer->getKey(),
            (string) $permit->getKey(),
            $decision,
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

    private function auditTriggerExists(): bool
    {
        $result = DB::selectOne(
            "SELECT EXISTS (SELECT 1 FROM pg_trigger WHERE tgname = 'attendance_permit_audit_events_are_immutable' AND tgrelid = 'attendance_permit_audit_events'::regclass AND NOT tgisinternal) AS present",
        );

        return (bool) $result->present;
    }

    private function dropAuditMutationTrigger(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS attendance_permit_audit_events_are_immutable ON attendance_permit_audit_events');
        DB::unprepared('DROP FUNCTION IF EXISTS prevent_attendance_permit_audit_event_mutation()');
    }

    private function createAuditMutationTrigger(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_attendance_permit_audit_event_mutation()
            RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Attendance permit audit events are append-only.';
            END;
            $$ LANGUAGE plpgsql
            SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER attendance_permit_audit_events_are_immutable
            BEFORE UPDATE OR DELETE ON attendance_permit_audit_events
            FOR EACH ROW EXECUTE FUNCTION prevent_attendance_permit_audit_event_mutation()
            SQL);
    }
}
