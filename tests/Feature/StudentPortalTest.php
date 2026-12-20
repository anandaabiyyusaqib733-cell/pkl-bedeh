<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_access_personal_dashboard(): void
    {
        [$student] = $this->studentWithPlacement();
        $this->actingAs($student)->get('/student/dashboard')->assertOk()->assertSee($student->name);
    }

    public function test_dashboard_displays_database_student_and_placement_data(): void
    {
        [$student, $profile, $placement] = $this->studentWithPlacement();
        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertSee($profile->nis)
            ->assertSee($profile->schoolClass->name)
            ->assertSee($placement->company->name)
            ->assertSee($placement->starts_on->format('d-m-Y'))
            ->assertDontSee('Dummy');
    }

    public function test_student_cannot_access_other_student_dashboard(): void
    {
        [$student] = $this->studentWithPlacement();
        [$other] = $this->studentWithPlacement('20020002', '4234567891');
        $this->actingAs($student)->get('/student/dashboard/'.$other->id)->assertNotFound();
    }

    public function test_student_can_view_own_placement_information(): void
    {
        [$student, $profile, $placement] = $this->studentWithPlacement();
        $this->actingAs($student)->get('/student/pkl')
            ->assertOk()
            ->assertSee($placement->company->name)
            ->assertSee($placement->company->address)
            ->assertSee('Jadwal operasional');
    }

    public function test_student_without_placement_sees_empty_state(): void
    {
        $student = $this->studentWithoutPlacement();
        $this->actingAs($student)->get('/student/pkl')
            ->assertOk()
            ->assertSee('Belum ada penempatan aktif');
    }

    public function test_student_can_update_phone(): void
    {
        [$student, $profile] = $this->studentWithPlacement();
        $this->actingAs($student)->put('/student/profile', [
            'phone' => '081299988877',
            'email' => $profile->email,
            'address' => $profile->address,
        ])->assertRedirect();
        $this->assertDatabaseHas('student_profiles', ['id' => $profile->id, 'phone' => '081299988877']);
    }

    public function test_profile_displays_school_logo_and_password_controls(): void
    {
        [$student] = $this->studentWithPlacement();

        $this->actingAs($student)->get(route('student.profile'))
            ->assertOk()
            ->assertSee('alt="Logo SMK Negeri 20 Jakarta"', false)
            ->assertSee('images/LOGO SMKN 20 JKT.png', false)
            ->assertSee('object-contain', false)
            ->assertSee('Informasi kontak')
            ->assertSee('Password saat ini')
            ->assertSee('Ganti password')
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('required', false);
    }

    public function test_student_cannot_change_nis(): void
    {
        [$student, $profile] = $this->studentWithPlacement();
        $original = $profile->nis;
        $this->actingAs($student)->put('/student/profile', [
            'phone' => '0812',
            'nis' => '99999999',
            'address' => $profile->address,
        ]);
        $this->assertSame($original, $profile->fresh()->nis);
    }

    public function test_student_cannot_change_class_or_academic_fields(): void
    {
        [$student, $profile] = $this->studentWithPlacement();
        $originalClass = $profile->school_class_id;
        $this->actingAs($student)->put('/student/profile', [
            'phone' => '0812',
            'school_class_id' => 999,
            'nisn' => '9999999999',
            'name' => 'Nama Tidak Sah',
        ]);
        $profile = $profile->fresh();
        $this->assertSame($originalClass, $profile->school_class_id);
        $this->assertNotSame('Nama Tidak Sah', $profile->full_name);
    }

    public function test_student_cannot_change_placement_company(): void
    {
        [$student, $profile, $placement] = $this->studentWithPlacement();
        $originalCompany = $placement->company_id;
        $this->actingAs($student)->put('/student/profile', [
            'phone' => '0812',
            'company_id' => 999,
        ]);
        $this->assertSame($originalCompany, $placement->fresh()->company_id);
    }

    public function test_student_can_fill_industrial_supervisor(): void
    {
        [$student] = $this->studentWithPlacement();
        $this->actingAs($student)->put('/student/supervisor', [
            'industrial_supervisor_name' => 'Pembimbing Nyata',
            'industrial_supervisor_position' => 'Manajer',
            'industrial_supervisor_phone' => '081233344455',
            'industrial_supervisor_email' => 'pembimbing@example.com',
        ])->assertRedirect();
        $this->assertDatabaseHas('student_placements', [
            'industrial_supervisor_name' => 'Pembimbing Nyata',
            'industrial_supervisor_email' => 'pembimbing@example.com',
        ]);
    }

    public function test_student_can_update_industrial_supervisor(): void
    {
        [$student, $profile, $placement] = $this->studentWithPlacement();
        $this->actingAs($student)->put('/student/supervisor', [
            'industrial_supervisor_name' => 'Pembimbing Lama',
            'industrial_supervisor_position' => 'Staff',
        ]);
        $this->actingAs($student)->put('/student/supervisor', [
            'industrial_supervisor_name' => 'Pembimbing Baru',
            'industrial_supervisor_position' => 'Supervisor',
            'industrial_supervisor_phone' => '081211122233',
        ]);
        $this->assertDatabaseHas('student_placements', [
            'id' => $placement->id,
            'industrial_supervisor_name' => 'Pembimbing Baru',
            'industrial_supervisor_position' => 'Supervisor',
        ]);
    }

    public function test_student_cannot_change_another_students_supervisor(): void
    {
        [$student] = $this->studentWithPlacement();
        [$other, $otherProfile, $otherPlacement] = $this->studentWithPlacement('20020002', '4234567891');
        $original = $otherPlacement->industrial_supervisor_name;

        $this->actingAs($student)->put('/student/supervisor', [
            'industrial_supervisor_name' => 'Pembimbing Berusaha Mengubah',
        ]);
        $this->assertSame($original, $otherPlacement->fresh()->industrial_supervisor_name);
    }

    public function test_supervisor_validation_runs(): void
    {
        [$student] = $this->studentWithPlacement();
        $this->actingAs($student)->from('/student/supervisor')->put('/student/supervisor', [
            'industrial_supervisor_name' => '',
            'industrial_supervisor_email' => 'bukan-email',
        ])->assertRedirect('/student/supervisor')->assertSessionHasErrors(['industrial_supervisor_name', 'industrial_supervisor_email']);
    }

    public function test_guest_cannot_access_student_portal(): void
    {
        $this->get('/student/dashboard')->assertRedirect('/login');
        $this->get('/student/profile')->assertRedirect('/login');
        $this->get('/student/pkl')->assertRedirect('/login');
        $this->get('/student/supervisor')->assertRedirect('/login');
    }

    private function studentWithPlacement(string $nis = '20020001', string $nisn = '4234567890'): array
    {
        $year = AcademicYear::firstOrCreate(
            ['name' => '2026/2027'],
            ['starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => true],
        );
        $class = SchoolClass::firstOrCreate(
            ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year->id],
            ['code' => 'XII-BD'],
        );
        $student = User::factory()->create([
            'name' => 'Siswa Portal',
            'nis' => $nis,
            'email' => $nis.'@siswa.test',
            'password' => 'Valid1!Password',
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $profile = StudentProfile::create([
            'user_id' => $student->id,
            'nis' => $nis,
            'nisn' => $nisn,
            'full_name' => $student->name,
            'gender' => 'laki-laki',
            'phone' => '081200000000',
            'email' => $student->email,
            'address' => 'Jakarta',
            'school_class_id' => $class->id,
            'academic_status' => 'active',
        ]);
        $company = Company::create([
            'code' => 'COMP-'.$nis,
            'name' => 'Perusahaan '.$nis,
            'address' => 'Alamat perusahaan '.$nis,
            'contact_phone' => '021-555000',
            'pic_name' => 'PIC '.$nis,
            'status' => 'active',
        ]);
        $placement = StudentPlacement::create([
            'student_profile_id' => $profile->id,
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'starts_on' => '2026-07-01',
            'ends_on' => '2026-12-31',
            'status' => 'active',
        ]);

        return [$student, $profile, $placement];
    }

    private function studentWithoutPlacement(): User
    {
        $year = AcademicYear::firstOrCreate(
            ['name' => '2026/2027'],
            ['starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => true],
        );
        $class = SchoolClass::firstOrCreate(
            ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year->id],
            ['code' => 'XII-BD'],
        );
        $student = User::factory()->create([
            'name' => 'Siswa Tanpa Penempatan',
            'nis' => '20020003',
            'email' => '20020003@siswa.test',
            'password' => 'Valid1!Password',
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        StudentProfile::create([
            'user_id' => $student->id,
            'nis' => '20020003',
            'nisn' => '4234567892',
            'full_name' => $student->name,
            'gender' => 'perempuan',
            'school_class_id' => $class->id,
            'academic_status' => 'active',
        ]);

        return $student;
    }
}
