<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Models\CompanySchedule;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use App\Modules\Students\Models\StudentSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_precedence_and_resets_are_applied_without_changing_other_students(): void
    {
        $admin = $this->createUser('Admin Jadwal', 'admin');
        $year = $this->createAcademicYear();
        $class = $this->createClass($year);
        $company = Company::query()->create([
            'code' => 'SCHED-A',
            'name' => 'Perusahaan Jadwal A',
            'status' => 'active',
        ]);
        [$firstStudent, $firstProfile] = $this->createStudent('20010001', '0000000001', $class);
        [$secondStudent] = $this->createStudent('20010002', '0000000002', $class);
        $this->createPlacement($firstProfile, $company, $year);
        $this->createPlacement($secondStudent->studentProfile, $company, $year);

        $this->actingAs($admin)
            ->get(route('companies.show', $company))
            ->assertOk()
            ->assertSee('Sumber jadwal: Default')
            ->assertSee('09.00')
            ->assertSee('17.30')
            ->assertSee('Hari operasional dan jam istirahat belum ditentukan.');

        $this->putCompanySchedule($company, '10:00', '18:00')
            ->assertRedirect(route('companies.schedule.edit', $company));
        $this->assertSame(7, CompanySchedule::query()->count());
        $this->actingAs($admin)
            ->get(route('companies.schedule.edit', $company))
            ->assertOk()
            ->assertSee('Simpan jadwal perusahaan')
            ->assertSee('Kembalikan ke jadwal default');

        $this->actingAs($firstStudent)
            ->get(route('student.pkl'))
            ->assertOk()
            ->assertSee('Sumber jadwal: Perusahaan')
            ->assertSee('10.00–18.00');

        $this->actingAs($admin)
            ->put(route('students.schedule.update', $firstProfile), [
                'days' => $this->scheduleDays('07:00', '15:00'),
            ])
            ->assertRedirect(route('students.schedule.edit', $firstProfile));
        $this->assertSame(7, StudentSchedule::query()->count());

        $this->get(route('admin.students.show', $firstProfile))
            ->assertOk()
            ->assertSee('Sumber jadwal: Individual')
            ->assertSee('07.00–15.00');

        $this->actingAs($secondStudent)
            ->get(route('student.pkl'))
            ->assertOk()
            ->assertSee('Sumber jadwal: Perusahaan')
            ->assertSee('10.00–18.00');

        $this->putCompanySchedule($company, '11:00', '19:00')->assertRedirect();
        $this->actingAs($firstStudent)
            ->get(route('student.pkl'))
            ->assertOk()
            ->assertSee('Sumber jadwal: Individual')
            ->assertSee('07.00–15.00');
        $this->actingAs($secondStudent)
            ->get(route('student.pkl'))
            ->assertOk()
            ->assertSee('Sumber jadwal: Perusahaan')
            ->assertSee('11.00–19.00');

        $this->actingAs($admin)
            ->delete(route('students.schedule.destroy', $firstProfile))
            ->assertRedirect(route('admin.students.show', $firstProfile));
        $this->assertSame(0, StudentSchedule::query()->count());
        $this->actingAs($firstStudent)
            ->get(route('student.pkl'))
            ->assertOk()
            ->assertSee('Sumber jadwal: Perusahaan')
            ->assertSee('11.00–19.00');

        $this->actingAs($admin)
            ->delete(route('companies.schedule.destroy', $company))
            ->assertRedirect(route('companies.schedule.edit', $company));
        $this->assertSame(0, CompanySchedule::query()->count());
        $this->actingAs($firstStudent)
            ->get(route('student.pkl'))
            ->assertOk()
            ->assertSee('Sumber jadwal: Default')
            ->assertSee('09.00')
            ->assertSee('17.30');
    }

    public function test_student_and_homeroom_teacher_can_view_but_cannot_manage_schedules(): void
    {
        $admin = $this->createUser('Admin Jadwal', 'admin');
        $wali = $this->createUser('Wali Kelas', 'wali_kelas');
        $year = $this->createAcademicYear();
        $class = $this->createClass($year, $wali);
        $company = Company::query()->create([
            'code' => 'SCHED-B',
            'name' => 'Perusahaan Jadwal B',
            'status' => 'active',
        ]);
        [$student, $profile] = $this->createStudent('20010003', '0000000003', $class);
        $this->createPlacement($profile, $company, $year);
        $this->putCompanySchedule($company, '08:30', '16:30');

        $this->actingAs($student)
            ->get(route('student.pkl'))
            ->assertOk()
            ->assertSee('Sumber jadwal: Perusahaan')
            ->assertSee('08.30–16.30');
        $this->put(route('students.schedule.update', $profile), [
            'days' => $this->scheduleDays('06:00', '14:00'),
        ])->assertForbidden();
        $this->assertSame(0, StudentSchedule::query()->count());

        $this->actingAs($wali)
            ->get(route('homeroom.students.index'))
            ->assertOk()
            ->assertSee('Jadwal efektif · Perusahaan')
            ->assertSee('08.30–16.30');
        $this->get(route('students.show', $student))->assertOk()->assertSee('08.30–16.30');
        $this->get(route('students.schedule.edit', $profile))->assertForbidden();
        $this->put(route('students.schedule.update', $profile), [
            'days' => $this->scheduleDays('06:00', '14:00'),
        ])->assertForbidden();
        $this->put(route('companies.schedule.update', $company), [
            'days' => $this->scheduleDays('06:00', '14:00'),
        ])->assertForbidden();
        $this->assertSame(0, StudentSchedule::query()->count());
        $this->assertSame(7, CompanySchedule::query()->count());

        $this->actingAs($admin)
            ->get(route('students.schedule.edit', $profile))
            ->assertOk()
            ->assertSee('Jadwal individual');
    }

    /**
     * @return array<int, array{is_operational: string, clock_in: string, clock_out: string, break_start: string, break_end: string}>
     */
    private function scheduleDays(string $clockIn, string $clockOut): array
    {
        $days = [];

        foreach (range(1, 7) as $day) {
            $days[$day] = [
                'is_operational' => '1',
                'clock_in' => $clockIn,
                'clock_out' => $clockOut,
                'break_start' => '',
                'break_end' => '',
            ];
        }

        return $days;
    }

    private function putCompanySchedule(Company $company, string $clockIn, string $clockOut): TestResponse
    {
        return $this->actingAs($this->createUser('Admin Jadwal', 'admin'))->put(
            route('companies.schedule.update', $company),
            ['days' => $this->scheduleDays($clockIn, $clockOut)],
        );
    }

    private function createAcademicYear(): AcademicYear
    {
        return AcademicYear::query()->create([
            'name' => '2026/2027',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-07-31',
            'is_active' => true,
        ]);
    }

    private function createClass(AcademicYear $year, ?User $wali = null): SchoolClass
    {
        return SchoolClass::query()->create([
            'name' => 'XII Bisnis Digital',
            'code' => 'XII-BD-'.str_pad((string) $year->id.($wali?->id ?? 0), 4, '0', STR_PAD_LEFT),
            'academic_year_id' => $year->id,
            'wali_user_id' => $wali?->id,
        ]);
    }

    private function createUser(string $name, string $role): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => null,
            'password' => 'Safe-Test-Password',
            'role' => $role,
            'is_active' => true,
            'activated_at' => now(),
        ]);
    }

    /**
     * @return array{0: User, 1: StudentProfile}
     */
    private function createStudent(string $nis, string $nisn, SchoolClass $class): array
    {
        $student = $this->createUser('Siswa '.$nis, 'siswa');
        $student->nis = $nis;
        $student->save();
        $profile = StudentProfile::query()->create([
            'user_id' => $student->id,
            'nis' => $nis,
            'nisn' => $nisn,
            'full_name' => $student->name,
            'school_class_id' => $class->id,
            'academic_status' => 'active',
        ]);
        $student->setRelation('studentProfile', $profile);

        return [$student, $profile];
    }

    private function createPlacement(StudentProfile $profile, Company $company, AcademicYear $year): StudentPlacement
    {
        return StudentPlacement::query()->create([
            'student_profile_id' => $profile->id,
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'starts_on' => '2027-01-05',
            'ends_on' => '2027-04-30',
            'status' => 'active',
        ]);
    }
}
