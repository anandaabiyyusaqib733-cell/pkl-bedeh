<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class AttendanceConcurrencyWorker extends Command
{
    protected $signature = 'attendance:concurrency-worker {user_id} {gate_file} {operation=check-in} {--hold-profile=0} {--rollback}';

    protected $description = 'Internal PostgreSQL concurrency test worker.';

    public function handle(AttendanceService $service): int
    {
        $gate = $this->argument('gate_file');
        while (! is_file($gate)) {
            usleep(10000);
        }

        try {
            $user = User::query()->findOrFail((int) $this->argument('user_id'));
            $payload = ['latitude' => -6.2, 'longitude' => 106.8, 'gps_accuracy' => 10];
            if ((int) $this->option('hold-profile') > 0) {
                DB::transaction(function () use ($user, $service, $payload): void {
                    StudentProfile::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
                    sleep((int) $this->option('hold-profile'));
                    $this->runOperation($service, $user, $payload);
                });

                return self::SUCCESS;
            }

            if ($this->option('rollback')) {
                DB::transaction(function () use ($user, $payload): void {
                    $profile = StudentProfile::query()->where('user_id', $user->id)->firstOrFail();
                    $placement = $profile->placements()->where('status', 'active')->firstOrFail();
                    $profile->attendanceRecords()->create([
                        'student_placement_id' => $placement->id,
                        'attendance_date' => now(config('app.timezone'))->toDateString(),
                        'checked_in_at' => now(config('app.timezone')),
                        'check_in_latitude' => $payload['latitude'],
                        'check_in_longitude' => $payload['longitude'],
                        'check_in_gps_accuracy' => $payload['gps_accuracy'],
                        'status' => 'checked_in',
                    ]);
                    throw new \RuntimeException('intentional PostgreSQL rollback');
                });
            }

            $record = $this->runOperation($service, $user, $payload);
            $this->line(json_encode(['ok' => true, 'id' => $record->id, 'checked_out_at' => $record->checked_out_at?->toIso8601String()]));
        } catch (Throwable $exception) {
            $this->line(json_encode(['ok' => false, 'class' => $exception::class, 'message' => $exception->getMessage()]));
        }

        return self::SUCCESS;
    }

    private function runOperation(AttendanceService $service, User $user, array $payload)
    {
        return $this->argument('operation') === 'check-out'
            ? $service->checkOut($user, $payload)
            : $service->checkIn($user, $payload);
    }
}
