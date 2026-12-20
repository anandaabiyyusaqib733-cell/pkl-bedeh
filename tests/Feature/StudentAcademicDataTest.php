<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentAcademicDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_student_with_profile(): void
    {
        $admin = $this->admin();
        $class = $this->class();

        $this->actingAs($admin)->post('/admin/students', [
            'nis' => '20010001',
            'nisn' => '1234567890',
            'name' => 'Siswa Utama',
            'gender' => 'laki-laki',
            'phone' => '081234567890',
            'email' => 'siswa@example.com',
            'address' => 'Jakarta',
            'school_class_id' => $class->id,
        ])->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('users', ['nis' => '20010001', 'role' => 'siswa']);
        $this->assertDatabaseHas('student_profiles', ['nis' => '20010001', 'nisn' => '1234567890', 'school_class_id' => $class->id]);
    }

    public function test_nis_and_nisn_duplicates_are_rejected(): void
    {
        $admin = $this->admin();
        $class = $this->class();
        $this->createStudent('20010002', '1234567891', $class);

        $this->actingAs($admin)->post('/admin/students', [
            'nis' => '20010002',
            'nisn' => '1234567892',
            'name' => 'Duplikat NIS',
            'gender' => 'perempuan',
            'school_class_id' => $class->id,
        ])->assertSessionHasErrors('nis');

        $this->actingAs($admin)->post('/admin/students', [
            'nis' => '20010003',
            'nisn' => '1234567891',
            'name' => 'Duplikat NISN',
            'gender' => 'perempuan',
            'school_class_id' => $class->id,
        ])->assertSessionHasErrors('nisn');
    }

    public function test_excel_import_valid_rows_and_invalid_report_work(): void
    {
        $admin = $this->admin();
        $class = $this->class();
        $file = $this->excel([
            ['20010010', '2234567890', 'Siswa Excel', 'laki-laki', '0812', 'excel@example.com', 'Jakarta', $class->id],
            ['bad', '12', '', 'unknown', '', '', '', $class->id],
        ]);

        $this->actingAs($admin)->post('/admin/student-import', ['file' => $file])
            ->assertRedirect()
            ->assertSessionHas('import_report');

        $this->assertDatabaseHas('users', ['nis' => '20010010']);
        $this->assertDatabaseHas('student_profiles', ['nisn' => '2234567890']);
    }

    public function test_reimport_does_not_duplicate_accounts(): void
    {
        $admin = $this->admin();
        $class = $this->class();
        $file = $this->excel([
            ['20010011', '3234567890', 'Siswa Import', 'perempuan', '', '', '', $class->id],
        ]);

        $this->actingAs($admin)->post('/admin/student-import', ['file' => $file])->assertRedirect();
        $file = $this->excel([
            ['20010011', '3234567890', 'Siswa Import', 'perempuan', '', '', '', $class->id],
        ]);
        $this->actingAs($admin)->post('/admin/student-import', ['file' => $file])->assertRedirect();

        $this->assertSame(1, User::query()->where('nis', '20010011')->count());
        $this->assertSame(1, StudentProfile::query()->where('nisn', '3234567890')->count());
    }

    public function test_homeroom_teacher_only_has_class_scope(): void
    {
        $year = $this->academicYear();
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true, 'activated_at' => now()]);
        $class = SchoolClass::create(['name' => 'XII BD 1', 'code' => 'XBD1', 'academic_year_id' => $year->id, 'wali_user_id' => $wali->id]);
        $otherClass = SchoolClass::create(['name' => 'XII BD 2', 'code' => 'XBD2', 'academic_year_id' => $year->id]);
        $student = $this->createStudent('20010020', '4234567890', $class);
        $other = $this->createStudent('20010021', '4234567891', $otherClass);

        $this->actingAs($wali)->get('/wali-kelas/students')->assertOk();
        $this->actingAs($wali)->get('/students/'.$student->studentProfile->user_id)->assertOk();
        $this->actingAs($wali)->get('/students/'.$other->studentProfile->user_id)->assertForbidden();
    }

    public function test_student_cannot_change_academic_administrative_data(): void
    {
        $class = $this->class();
        $student = $this->createStudent('20010030', '5234567890', $class);

        $this->actingAs($student)
            ->put('/admin/students/'.$student->studentProfile->id, ['nisn' => '9999999999'])
            ->assertForbidden();
    }

    public function test_admin_can_manage_classes_and_companies(): void
    {
        $admin = $this->admin();
        $year = $this->academicYear();

        $this->actingAs($admin)->post('/admin/classes', [
            'name' => 'XII Bisnis Digital',
            'code' => 'XII-BD',
            'academic_year_id' => $year->id,
        ])->assertRedirect(route('classes.index'));

        $this->actingAs($admin)->post('/admin/companies', [
            'code' => 'COMP-A',
            'name' => 'Perusahaan A',
            'status' => 'active',
        ])->assertRedirect(route('companies.index'));
    }

    public function test_each_company_can_have_a_different_schedule(): void
    {
        $admin = $this->admin();
        $a = Company::create(['code' => 'A', 'name' => 'Perusahaan A', 'status' => 'active']);
        $b = Company::create(['code' => 'B', 'name' => 'Perusahaan B', 'status' => 'active']);

        $this->actingAs($admin)->put('/admin/companies/'.$a->id.'/schedule', [
            'days' => ['1' => ['is_operational' => '1', 'clock_in' => '08:00', 'clock_out' => '16:00']],
        ])->assertSessionHasErrors();

        $this->actingAs($admin)->put('/admin/companies/'.$a->id.'/schedule', [
            'days' => [
                1 => ['is_operational' => '1', 'clock_in' => '08:00', 'clock_out' => '16:00'],
                2 => ['is_operational' => '1', 'clock_in' => '08:00', 'clock_out' => '16:00'],
                3 => ['is_operational' => '1', 'clock_in' => '08:00', 'clock_out' => '16:00'],
                4 => ['is_operational' => '1', 'clock_in' => '08:00', 'clock_out' => '16:00'],
                5 => ['is_operational' => '1', 'clock_in' => '08:00', 'clock_out' => '16:00'],
                6 => ['is_operational' => '1', 'clock_in' => '08:00', 'clock_out' => '16:00'],
                7 => ['is_operational' => '1', 'clock_in' => '08:00', 'clock_out' => '16:00'],
            ],
        ])->assertRedirect();
        $this->actingAs($admin)->put('/admin/companies/'.$b->id.'/schedule', [
            'days' => [
                1 => ['is_operational' => '1', 'clock_in' => '09:00', 'clock_out' => '17:00'],
                2 => ['is_operational' => '1', 'clock_in' => '09:00', 'clock_out' => '17:00'],
                3 => ['is_operational' => '1', 'clock_in' => '09:00', 'clock_out' => '17:00'],
                4 => ['is_operational' => '1', 'clock_in' => '09:00', 'clock_out' => '17:00'],
                5 => ['is_operational' => '1', 'clock_in' => '09:00', 'clock_out' => '17:00'],
                6 => ['is_operational' => '1', 'clock_in' => '09:00', 'clock_out' => '17:00'],
                7 => ['is_operational' => '1', 'clock_in' => '09:00', 'clock_out' => '17:00'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('company_schedules', ['company_id' => $a->id, 'day_of_week' => 1, 'clock_in' => '08:00']);
        $this->assertDatabaseHas('company_schedules', ['company_id' => $b->id, 'day_of_week' => 1, 'clock_in' => '09:00']);
    }

    public function test_duplicate_active_placement_is_rejected(): void
    {
        $admin = $this->admin();
        $class = $this->class();
        $year = $this->academicYear();
        $student = $this->createStudent('20010040', '6234567890', $class);
        $company = Company::create(['code' => 'C1', 'name' => 'Perusahaan C1', 'status' => 'active']);
        StudentPlacement::create([
            'student_profile_id' => $student->studentProfile->id,
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'starts_on' => '2026-07-01',
            'ends_on' => '2026-12-31',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/admin/placements', [
            'student_profile_id' => $student->studentProfile->id,
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-01-31',
            'status' => 'active',
        ])->assertSessionHasErrors('student_profile_id');
    }

    public function test_student_company_class_and_placement_relations_work(): void
    {
        $class = $this->class();
        $year = $this->academicYear();
        $student = $this->createStudent('20010050', '7234567890', $class);
        $company = Company::create(['code' => 'C2', 'name' => 'Perusahaan C2', 'status' => 'active']);
        $placement = StudentPlacement::create([
            'student_profile_id' => $student->studentProfile->id,
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'starts_on' => '2026-07-01',
            'ends_on' => '2026-12-31',
            'status' => 'active',
        ]);

        $this->assertTrue($placement->studentProfile->is($student->studentProfile));
        $this->assertTrue($placement->company->is($company));
        $this->assertTrue($placement->academicYear->is($year));
        $this->assertTrue($student->studentProfile->schoolClass->is($class));
    }

    public function test_unprivileged_user_cannot_access_administrative_functions(): void
    {
        $student = $this->createStudent('20010060', '8234567890', $this->class());
        $this->actingAs($student)->get('/admin/students')->assertForbidden();
    }

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'milestone3-admin@example.com',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
    }

    private function academicYear(): AcademicYear
    {
        return AcademicYear::firstOrCreate(
            ['name' => '2026/2027'],
            ['starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => true],
        );
    }

    private function class(): SchoolClass
    {
        $year = $this->academicYear();

        return SchoolClass::firstOrCreate(
            ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year->id],
            ['code' => 'XII-BD'],
        );
    }

    private function createStudent(string $nis, string $nisn, SchoolClass $class): User
    {
        $user = User::factory()->create([
            'name' => 'Siswa '.$nis,
            'nis' => $nis,
            'email' => null,
            'password' => 'Valid1!Password',
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $profile = StudentProfile::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'nisn' => $nisn,
            'full_name' => $user->name,
            'gender' => 'laki-laki',
            'school_class_id' => $class->id,
            'academic_status' => 'active',
        ]);
        $user->setRelation('studentProfile', $profile);

        return $user;
    }

    private function excel(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['NIS', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'Nomor Telepon', 'Email', 'Alamat', 'ID Kelas'], null, 'A1');
        $sheet->fromArray($rows, null, 'A2');
        $path = tempnam(sys_get_temp_dir(), 'pkl-import-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'siswa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
