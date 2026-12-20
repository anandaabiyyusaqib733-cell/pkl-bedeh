<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\StudentProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceGeofenceTest extends TestCase
{
    use RefreshDatabase;

    private const COMPANY_LATITUDE = -6.272895;

    private const COMPANY_LONGITUDE = 106.821045;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-20 08:00:00', 'Asia/Jakarta');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_check_in_inside_radius_with_maximum_accepted_accuracy_is_recorded(): void
    {
        [$user] = $this->student();

        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE + (50 / 111_194.9266),
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 50,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('attendance_records', [
            'student_profile_id' => $user->studentProfile->id,
            'check_in_gps_accuracy' => 50,
            'check_in_location_status' => 'pending',
        ]);
    }

    public function test_check_in_outside_company_radius_is_rejected_without_recording(): void
    {
        [$user] = $this->student();

        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE + 0.002,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Anda berada di luar radius presensi perusahaan (100 meter). Silakan menuju lokasi perusahaan.');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_check_in_with_gps_accuracy_above_fifty_meters_is_rejected(): void
    {
        [$user] = $this->student();

        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 51,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Akurasi GPS tidak memadai. Ambil lokasi ulang dengan akurasi maksimal 50 meter.');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_student_cannot_substitute_another_company_location_from_the_request(): void
    {
        [$user] = $this->student();
        $otherCompany = $this->company(self::COMPANY_LATITUDE + 0.002, self::COMPANY_LONGITUDE);

        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE + 0.002,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
                'company_id' => $otherCompany->id,
                'company_latitude' => $otherCompany->latitude,
                'company_longitude' => $otherCompany->longitude,
                'attendance_radius_meters' => 100_000,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Anda berada di luar radius presensi perusahaan (100 meter). Silakan menuju lokasi perusahaan.');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_unconfigured_company_does_not_fall_back_to_another_configured_company(): void
    {
        $unconfiguredCompany = $this->company(null, null);
        [$user] = $this->student($unconfiguredCompany);
        $otherCompany = $this->company(self::COMPANY_LATITUDE, self::COMPANY_LONGITUDE);

        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
                'company_id' => $otherCompany->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Lokasi perusahaan belum dikonfigurasi untuk presensi.');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_check_out_validates_a_fresh_gps_position_against_the_check_in_placement(): void
    {
        [$user] = $this->student();

        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
            ])
            ->assertCreated();

        $this->actingAs($user)
            ->postJson('/student/attendance/check-out', [
                'latitude' => self::COMPANY_LATITUDE + 0.002,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
            ])
            ->assertUnprocessable();

        $this->assertNull(AttendanceRecord::query()->firstOrFail()->checked_out_at);

        $checkoutLatitude = self::COMPANY_LATITUDE + 0.0001;
        $this->actingAs($user)
            ->postJson('/student/attendance/check-out', [
                'latitude' => $checkoutLatitude,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
            ])
            ->assertOk();

        $record = AttendanceRecord::query()->firstOrFail();
        $this->assertSame($checkoutLatitude, (float) $record->check_out_latitude);
        $this->assertNotSame((float) $record->check_in_latitude, (float) $record->check_out_latitude);
    }

    public function test_check_out_rejects_gps_accuracy_above_fifty_meters(): void
    {
        [$user] = $this->student();
        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
            ])
            ->assertCreated();

        $this->actingAs($user)
            ->postJson('/student/attendance/check-out', [
                'latitude' => self::COMPANY_LATITUDE,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 51,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Akurasi GPS tidak memadai. Ambil lokasi ulang dengan akurasi maksimal 50 meter.');

        $this->assertNull(AttendanceRecord::query()->firstOrFail()->checked_out_at);
    }

    public function test_check_out_uses_the_company_from_the_existing_attendance_placement(): void
    {
        [$user, $profile, $placement] = $this->student();
        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
            ])
            ->assertCreated();

        $otherCompany = $this->company(self::COMPANY_LATITUDE + 0.01, self::COMPANY_LONGITUDE);
        $placement->update(['status' => 'completed']);
        StudentPlacement::create([
            'student_profile_id' => $profile->id,
            'company_id' => $otherCompany->id,
            'academic_year_id' => AcademicYear::query()->firstOrFail()->id,
            'starts_on' => '2026-12-20',
            'ends_on' => '2027-12-31',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->postJson('/student/attendance/check-out', [
                'latitude' => self::COMPANY_LATITUDE,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
            ])
            ->assertOk();

        $this->assertDatabaseHas('attendance_records', [
            'student_profile_id' => $profile->id,
            'student_placement_id' => $placement->id,
            'status' => 'completed',
        ]);
    }

    public function test_check_in_requires_a_current_active_placement(): void
    {
        [$user, , $placement] = $this->student();
        $placement->update(['status' => 'completed']);

        $this->actingAs($user)
            ->postJson('/student/attendance/check-in', [
                'latitude' => self::COMPANY_LATITUDE,
                'longitude' => self::COMPANY_LONGITUDE,
                'gps_accuracy' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Siswa belum memiliki penempatan aktif pada tanggal server.');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_company_location_coordinates_are_nullable_and_radius_defaults_to_one_hundred_meters(): void
    {
        $company = Company::create([
            'code' => fake()->unique()->bothify('CMP-###'),
            'name' => 'Unconfigured Company',
        ])->refresh();

        $this->assertNull($company->latitude);
        $this->assertNull($company->longitude);
        $this->assertSame(100, $company->attendance_radius_meters);
    }

    public function test_attendance_page_shows_placement_company_and_geofence_radius(): void
    {
        [$user] = $this->student();

        $this->actingAs($user)
            ->get('/student/attendance')
            ->assertOk()
            ->assertSee('Lokasi perusahaan untuk presensi')
            ->assertSee('Company')
            ->assertSee('100 meter')
            ->assertSee('Siap digunakan');
    }

    public function test_attendance_page_reports_a_future_placement_as_not_yet_active(): void
    {
        [$user, , $placement] = $this->student();
        $placement->update(['starts_on' => '2027-01-04']);

        $this->actingAs($user)
            ->get('/student/attendance')
            ->assertOk()
            ->assertSee('Penempatan belum aktif')
            ->assertSee('Belum ada penempatan PKL yang berlaku pada tanggal ini.');
    }

    private function student(?Company $company = null): array
    {
        $user = User::factory()->create(['name' => 'Student', 'role' => 'siswa']);
        $user->assignRole('siswa');
        $profile = StudentProfile::create([
            'user_id' => $user->id,
            'nis' => fake()->unique()->numerify('########'),
            'full_name' => 'Student',
        ]);
        $academicYear = AcademicYear::create([
            'name' => '2026/2027'.fake()->unique()->numerify('##'),
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);
        $company ??= $this->company();
        $placement = StudentPlacement::create([
            'student_profile_id' => $profile->id,
            'company_id' => $company->id,
            'academic_year_id' => $academicYear->id,
            'starts_on' => '2026-01-01',
            'ends_on' => '2027-12-31',
            'status' => 'active',
        ]);

        return [$user, $profile, $placement, $company];
    }

    private function company(?float $latitude = self::COMPANY_LATITUDE, ?float $longitude = self::COMPANY_LONGITUDE): Company
    {
        $company = Company::create([
            'code' => fake()->unique()->bothify('CMP-###'),
            'name' => 'Company',
        ]);
        $company->latitude = $latitude;
        $company->longitude = $longitude;
        $company->attendance_radius_meters = 100;
        $company->save();

        return $company;
    }
}
