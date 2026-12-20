<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\DailyMotivationService;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\StudentProfile;
use Carbon\Carbon;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function student(string $name = 'Student'): array
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'siswa']);
        $user->assignRole('siswa');
        $profile = StudentProfile::create(['user_id' => $user->id, 'nis' => fake()->unique()->numerify('########'), 'full_name' => $name]);
        $year = AcademicYear::create(['name' => '2026/2027'.fake()->unique()->numerify('##'), 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => true]);
        $company = Company::create(['code' => fake()->unique()->bothify('CMP-###'), 'name' => 'Company']);
        $company->latitude = -6.272895;
        $company->longitude = 106.821045;
        $company->attendance_radius_meters = 100;
        $company->save();
        $placement = StudentPlacement::create(['student_profile_id' => $profile->id, 'company_id' => $company->id, 'academic_year_id' => $year->id, 'starts_on' => '2026-01-01', 'ends_on' => '2027-12-31', 'status' => 'active']);

        return [$user, $profile, $placement];
    }

    private function payload(): array
    {
        return ['latitude' => -6.272895, 'longitude' => 106.821045, 'gps_accuracy' => 10];
    }

    public function test_check_in_and_check_out_use_one_daily_record(): void
    {
        Carbon::setTestNow('2026-12-19 08:00:00', 'Asia/Jakarta');
        [$user, $profile, $placement] = $this->student();
        $checkInResponse = $this->actingAs($user)->postJson('/student/attendance/check-in', $this->payload())
            ->assertCreated()
            ->assertJsonPath('motivation.title', 'Check-in Berhasil')
            ->assertJsonPath('motivation.button_label', 'Lanjutkan')
            ->assertJsonStructure(['motivation' => ['title', 'message', 'button_label']]);
        $checkOutResponse = $this->actingAs($user)->postJson('/student/attendance/check-out', $this->payload())
            ->assertOk()
            ->assertJsonPath('motivation.title', 'Check-out Berhasil')
            ->assertJsonPath('motivation.button_label', 'Selesai')
            ->assertJsonStructure(['motivation' => ['title', 'message', 'button_label']]);
        $this->assertNotSame(
            $checkInResponse->json('motivation.message'),
            $checkOutResponse->json('motivation.message'),
        );
        $this->assertDatabaseCount('attendance_records', 1);
        $record = AttendanceRecord::first();
        $this->assertTrue($record->studentProfile->is($profile));
        $this->assertTrue($record->studentPlacement->is($placement));
        $this->assertSame('2026-12-19 08:00:00', $record->checked_in_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
        $this->assertNotNull($record->checked_out_at);
        Carbon::setTestNow();
    }

    public function test_daily_motivation_advances_by_active_attendance_dates_not_calendar_days(): void
    {
        Carbon::setTestNow('2026-12-19 08:00:00', 'Asia/Jakarta');

        try {
            [$user, $profile] = $this->student();
            $dailyMotivation = app(DailyMotivationService::class);
            $firstMessage = $this->actingAs($user)
                ->postJson('/student/attendance/check-in', $this->payload())
                ->assertCreated()
                ->json('motivation.message');

            Carbon::setTestNow('2026-12-22 08:00:00', 'Asia/Jakarta');
            $secondMessage = $this->actingAs($user)
                ->postJson('/student/attendance/check-in', $this->payload())
                ->assertCreated()
                ->json('motivation.message');

            $this->assertNotSame($firstMessage, $secondMessage);
            $this->assertSame(
                $dailyMotivation->forAttendance($profile->id, 'check_in', 2)['message'],
                $secondMessage,
            );
            $this->assertDatabaseCount('attendance_records', 2);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_client_location_status_is_ignored_and_backend_persists_pending(): void
    {
        [$user] = $this->student();

        $this->actingAs($user)->postJson('/student/attendance/check-in', [
            ...$this->payload(),
            'location_status' => 'valid',
        ])->assertCreated()
            ->assertJsonPath('data.check_in_location_status', 'pending');

        $this->actingAs($user)->postJson('/student/attendance/check-out', [
            ...$this->payload(),
            'location_status' => 'valid',
        ])->assertOk()
            ->assertJsonPath('data.check_out_location_status', 'pending');

        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertDatabaseHas('attendance_records', [
            'student_profile_id' => $user->studentProfile->id,
            'check_in_latitude' => -6.272895,
            'check_in_longitude' => 106.821045,
            'check_in_gps_accuracy' => 10,
            'check_in_location_status' => 'pending',
            'check_out_location_status' => 'pending',
        ]);
    }

    public function test_photo_storage_failure_does_not_call_attendance_service_or_create_a_record(): void
    {
        [$user] = $this->student();
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFile')->once()->andReturn(false);
        $disk->shouldReceive('delete')->once()->andReturn(true);
        Storage::shouldReceive('disk')->twice()->with('local')->andReturn($disk);

        $service = Mockery::mock(AttendanceService::class);
        $service->shouldNotReceive('checkIn');
        $this->app->instance(AttendanceService::class, $service);

        $this->actingAs($user)
            ->post('/student/attendance/check-in', [
                ...$this->payload(),
                'photo' => UploadedFile::fake()->image('attendance.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Foto tidak dapat disimpan. Presensi belum dicatat.')
            ->assertJsonMissingPath('motivation');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_photo_storage_exception_cleans_up_the_candidate_path_and_does_not_create_a_record(): void
    {
        Storage::fake('local');
        [$user] = $this->student();
        $photo = UploadedFile::fake()->image('attendance.jpg');
        $candidatePath = $photo->hashName('attendance');
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFile')->once()->andThrow(new RuntimeException('disk write failed'));
        $disk->shouldReceive('delete')->once()->with($candidatePath)->andReturn(true);
        Storage::shouldReceive('disk')->twice()->with('local')->andReturn($disk);

        $service = Mockery::mock(AttendanceService::class);
        $service->shouldNotReceive('checkIn');
        $this->app->instance(AttendanceService::class, $service);

        $this->actingAs($user)
            ->post('/student/attendance/check-in', [
                ...$this->payload(),
                'photo' => $photo,
            ], ['Accept' => 'application/json'])
            ->assertServerError()
            ->assertDontSee('disk write failed');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_uploaded_photo_is_saved_on_private_local_disk_only(): void
    {
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        Storage::fake('local');
        Storage::fake('public');
        [$user] = $this->student();

        $this->actingAs($user)
            ->post('/student/attendance/check-in', [
                ...$this->payload(),
                'photo' => UploadedFile::fake()->image('attendance.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $record = AttendanceRecord::query()->firstOrFail();
        Storage::disk('local')->assertExists($record->check_in_photo_path);
        $this->assertFalse(Storage::disk('public')->exists($record->check_in_photo_path));
    }

    public function test_domain_failure_removes_unreferenced_uploaded_photo_and_creates_no_record(): void
    {
        Storage::fake('local');
        [$user, , $placement] = $this->student();
        $placement->update(['status' => 'completed']);

        $this->actingAs($user)
            ->post('/student/attendance/check-in', [
                ...$this->payload(),
                'photo' => UploadedFile::fake()->image('attendance.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Siswa belum memiliki penempatan aktif pada tanggal server.')
            ->assertJsonMissingPath('motivation');

        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('attendance'));
    }

    public function test_unexpected_error_is_reported_and_not_exposed_to_client(): void
    {
        Storage::fake('local');
        Exceptions::fake();
        [$user] = $this->student();
        $internalMessage = 'database binding secret';
        $service = Mockery::mock(AttendanceService::class);
        $service->shouldReceive('checkIn')
            ->once()
            ->andThrow(new RuntimeException($internalMessage));
        $this->app->instance(AttendanceService::class, $service);

        $this->actingAs($user)
            ->post('/student/attendance/check-in', [
                ...$this->payload(),
                'photo' => UploadedFile::fake()->image('attendance.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertServerError()
            ->assertJsonPath(
                'message',
                'Presensi gagal diproses. Muat ulang halaman untuk memastikan status terbaru sebelum mencoba kembali.',
            )
            ->assertDontSee($internalMessage)
            ->assertJsonMissingPath('motivation');

        Exceptions::assertReported(RuntimeException::class);
        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('attendance'));
    }

    public function test_invalid_coordinates_and_duplicate_or_unordered_actions_are_rejected(): void
    {
        [$user] = $this->student();
        $this->actingAs($user)->postJson('/student/attendance/check-out', $this->payload())
            ->assertStatus(422)
            ->assertJsonMissingPath('motivation');
        $this->actingAs($user)->postJson('/student/attendance/check-in', [...$this->payload(), 'latitude' => 100])
            ->assertUnprocessable()
            ->assertJsonMissingPath('motivation');
        $this->actingAs($user)->postJson('/student/attendance/check-in', $this->payload())->assertCreated();
        $this->actingAs($user)->postJson('/student/attendance/check-in', $this->payload())
            ->assertStatus(422)
            ->assertJsonMissingPath('motivation');
        $this->actingAs($user)->postJson('/student/attendance/check-out', $this->payload())->assertOk();
        $this->actingAs($user)->postJson('/student/attendance/check-out', $this->payload())
            ->assertStatus(422)
            ->assertJsonMissingPath('motivation');
    }

    public function test_invalid_photo_does_not_return_motivation_or_create_a_record(): void
    {
        [$user] = $this->student();

        $this->actingAs($user)->postJson('/student/attendance/check-in', [
            ...$this->payload(),
            'photo' => UploadedFile::fake()->create('not-an-image.txt', 1),
        ])->assertUnprocessable()
            ->assertJsonMissingPath('motivation');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_guest_inactive_and_non_student_are_rejected(): void
    {
        $this->postJson('/student/attendance/check-in', $this->payload())->assertUnauthorized();
        [$inactive] = $this->student('Inactive');
        $inactive->update(['is_active' => false]);
        $this->actingAs($inactive)->postJson('/student/attendance/check-in', $this->payload())->assertForbidden();
        $admin = User::factory()->create(['name' => 'Admin', 'role' => 'admin']);
        $admin->assignRole('admin');
        $this->actingAs($admin)->postJson('/student/attendance/check-in', $this->payload())->assertForbidden();
    }

    public function test_student_can_open_attendance_page_and_only_sees_own_history(): void
    {
        [$user, $profile] = $this->student();
        [$other] = $this->student('Other');
        AttendanceRecord::create([
            'student_profile_id' => $profile->id,
            'student_placement_id' => $profile->placements()->first()->id,
            'attendance_date' => now()->toDateString(),
            'checked_in_at' => now(),
            'status' => 'checked_in',
        ]);

        $this->actingAs($user)->get('/student/attendance')
            ->assertOk()
            ->assertSee('Presensi hari ini')
            ->assertDontSee($other->name);
    }
}
