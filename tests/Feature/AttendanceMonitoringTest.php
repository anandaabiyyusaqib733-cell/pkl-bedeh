<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_wali_can_monitor_all_students(): void
    {
        [$admin, $records] = $this->dataset();
        $wali = User::factory()->create(['role' => 'wali_kelas']);
        $wali->assignRole('wali_kelas');

        foreach ([$admin, $wali] as $viewer) {
            $this->actingAs($viewer)->get(route('monitoring.attendance.index'))
                ->assertOk()
                ->assertSee($records[0]->studentProfile->user->name)
                ->assertSee($records[1]->studentProfile->user->name);
        }
    }

    public function test_students_and_guests_cannot_monitor(): void
    {
        [$admin, $records] = $this->dataset();
        $this->get(route('monitoring.attendance.index'))->assertRedirect(route('login'));
        $this->actingAs($records[0]->studentProfile->user)->get(route('monitoring.attendance.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('monitoring.attendance.show', $records[0]))->assertOk();
    }

    public function test_filters_pagination_and_statistics_use_the_same_scope(): void
    {
        [$admin, $records] = $this->dataset();
        $response = $this->actingAs($admin)->get(route('monitoring.attendance.index', [
            'student' => $records[0]->studentProfile->nis,
            'status' => 'completed',
        ]));

        $response->assertOk()->assertSee('1')->assertSee($records[0]->studentProfile->user->name)->assertDontSee($records[1]->studentProfile->user->name);
    }

    public function test_student_search_does_not_escape_company_and_date_filters_in_statistics(): void
    {
        [$admin, $records] = $this->dataset();
        $companyId = $records[0]->studentPlacement->company_id;

        $response = $this->actingAs($admin)->get(route('monitoring.attendance.index', [
            'student' => $records[1]->studentProfile->full_name,
            'company_id' => $companyId,
            'date' => '2026-12-19',
        ]));

        $response->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total_students'] === 0
                && $stats['checked_in'] === 0
                && $stats['not_checked_in'] === 0);
    }

    public function test_monitoring_is_read_only_and_does_not_expose_photo_url(): void
    {
        [$admin, $records] = $this->dataset();
        $response = $this->actingAs($admin)->get(route('monitoring.attendance.show', $records[0]));
        $response->assertOk()->assertSee('Foto tersimpan private')->assertDontSee('/storage/');
        $this->actingAs($admin)->put(route('monitoring.attendance.show', $records[0]), [])->assertMethodNotAllowed();
    }

    private function dataset(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('admin');
        $companyA = Company::create(['code' => 'CMP-A', 'name' => 'Perusahaan A']);
        $companyB = Company::create(['code' => 'CMP-B', 'name' => 'Perusahaan B']);
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => true]);
        $records = [];

        foreach ([['Siswa Alpha', '10000001', $companyA], ['Siswa Beta', '10000002', $companyB]] as [$name, $nis, $company]) {
            $user = User::factory()->create(['name' => $name, 'role' => 'siswa']);
            $user->assignRole('siswa');
            $profile = StudentProfile::create(['user_id' => $user->id, 'nis' => $nis, 'full_name' => $name]);
            $placement = StudentPlacement::create(['student_profile_id' => $profile->id, 'company_id' => $company->id, 'academic_year_id' => $year->id, 'starts_on' => '2026-01-01', 'ends_on' => '2027-12-31', 'status' => 'active']);
            $records[] = AttendanceRecord::create(['student_profile_id' => $profile->id, 'student_placement_id' => $placement->id, 'attendance_date' => '2026-12-19', 'checked_in_at' => now(), 'checked_out_at' => $name === 'Siswa Alpha' ? now() : null, 'status' => $name === 'Siswa Alpha' ? 'completed' : 'checked_in', 'check_in_location_status' => 'pending']);
        }

        return [$admin, $records];
    }
}
