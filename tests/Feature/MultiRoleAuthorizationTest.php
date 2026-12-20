<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MultiRoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_wali_user_can_log_in_with_admin_as_default(): void
    {
        $imam = User::factory()->create([
            'name' => 'Imam Gunawan',
            'username' => 'imam.gunawan',
            'email' => 'imam@example.com',
            'password' => 'Valid1!Password',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $imam->assignRole('wali_kelas');

        $this->post('/login', [
            'identifier' => 'imam.gunawan',
            'password' => 'Valid1!Password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($imam);
        $this->assertTrue($imam->fresh()->hasRole('admin'));
        $this->assertTrue($imam->fresh()->hasRole('wali_kelas'));
    }

    public function test_admin_and_wali_user_can_log_in_using_email_and_defaults_to_admin(): void
    {
        $imam = User::factory()->create([
            'name' => 'Imam Gunawan',
            'username' => 'imam.gunawan',
            'email' => 'imam@example.com',
            'password' => 'Valid1!Password',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $imam->assignRole('wali_kelas');

        $this->post('/login', [
            'identifier' => 'imam@example.com',
            'password' => 'Valid1!Password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($imam);
    }

    public function test_admin_and_wali_user_can_access_both_role_routes(): void
    {
        $imam = User::factory()->create([
            'name' => 'Imam Gunawan',
            'username' => 'imam.gunawan',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $imam->assignRole('wali_kelas');
        $this->createHomeroomClass($imam);

        $this->actingAs($imam)
            ->get('/admin/users')
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->first(fn (User $user): bool => $user->is($imam))
                ?->roleNames()->all() === ['admin', 'wali_kelas'])
            ->assertSee('Imam Gunawan')
            ->assertSee('Admin')
            ->assertSee('Wali Kelas');

        $this->get('/wali-kelas/students')->assertOk();
    }

    public function test_admin_only_user_cannot_access_homeroom_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get('/wali-kelas/students')->assertForbidden();
    }

    public function test_wali_only_user_cannot_access_admin_route(): void
    {
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);

        $this->actingAs($wali)->get('/admin/users')->assertForbidden();
    }

    public function test_student_cannot_access_admin_or_homeroom_routes(): void
    {
        $student = User::factory()->create([
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $this->actingAs($student)->get('/admin/users')->assertForbidden();
        $this->get('/wali-kelas/students')->assertForbidden();
    }

    public function test_role_middleware_accepts_any_configured_role(): void
    {
        Route::get('/testing/multi-role', fn () => response('Authorized'))
            ->middleware(['auth', 'active', 'role:admin,wali_kelas']);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'siswa', 'is_active' => true]);

        $this->actingAs($admin)->get('/testing/multi-role')->assertOk()->assertSeeText('Authorized');
        $this->actingAs($wali)->get('/testing/multi-role')->assertOk()->assertSeeText('Authorized');
        $this->actingAs($student)->get('/testing/multi-role')->assertForbidden();
    }

    public function test_active_admin_and_wali_accounts_are_selectable_for_class_assignment(): void
    {
        $operator = User::factory()->create([
            'name' => 'Operator Admin',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $adminWali = User::factory()->create([
            'name' => 'Admin Tujuan',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $wali = User::factory()->create([
            'name' => 'Wali Tujuan',
            'role' => 'wali_kelas',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $inactiveAdmin = User::factory()->create([
            'name' => 'Admin Nonaktif',
            'role' => 'admin',
            'is_active' => false,
        ]);
        $student = User::factory()->create([
            'name' => 'Siswa Aktif',
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $year = $this->createAcademicYear();

        $this->actingAs($operator)
            ->get(route('classes.create'))
            ->assertOk()
            ->assertViewHas('waliClasses', fn ($accounts): bool => $accounts->contains('id', $adminWali->id)
                && $accounts->contains('id', $wali->id)
                && ! $accounts->contains('id', $inactiveAdmin->id)
                && ! $accounts->contains('id', $student->id));

        $this->post(route('classes.store'), [
            'name' => 'XII Bisnis Digital',
            'academic_year_id' => $year->id,
            'wali_user_id' => $adminWali->id,
        ])->assertRedirect(route('classes.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('school_classes', [
            'name' => 'XII Bisnis Digital',
            'wali_user_id' => $adminWali->id,
        ]);
        $this->assertTrue($adminWali->fresh()->hasRole('admin'));
        $this->assertTrue($adminWali->fresh()->hasRole('wali_kelas'));
    }

    public function test_inactive_admin_cannot_be_assigned_as_homeroom_teacher(): void
    {
        $operator = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $year = $this->createAcademicYear();

        $this->actingAs($operator)->post(route('classes.store'), [
            'name' => 'XII Bisnis Digital',
            'academic_year_id' => $year->id,
            'wali_user_id' => $inactiveAdmin->id,
        ])->assertSessionHasErrors('wali_user_id');

        $this->assertDatabaseMissing('school_classes', ['name' => 'XII Bisnis Digital']);
        $this->assertFalse($inactiveAdmin->fresh()->hasRole('wali_kelas'));
    }

    public function test_role_assignment_is_idempotent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $admin->assignRole('admin')->assignRole('wali_kelas')->assignRole('wali_kelas');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('user_roles', 2);
    }

    public function test_removing_wali_role_preserves_admin_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('wali_kelas');

        $this->assertTrue($admin->removeRole('wali_kelas'));

        $admin->refresh();
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertFalse($admin->hasRole('wali_kelas'));
        $this->assertDatabaseHas('user_roles', ['user_id' => $admin->id, 'role' => 'admin']);
        $this->assertDatabaseMissing('user_roles', ['user_id' => $admin->id, 'role' => 'wali_kelas']);
    }

    private function createAcademicYear(): AcademicYear
    {
        return AcademicYear::query()->create([
            'name' => '2026/2027',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);
    }

    private function createHomeroomClass(User $wali): SchoolClass
    {
        $year = $this->createAcademicYear();

        return SchoolClass::query()->create([
            'name' => 'XII Bisnis Digital',
            'code' => 'XII-BD-2627',
            'academic_year_id' => $year->id,
            'wali_user_id' => $wali->id,
        ]);
    }
}
