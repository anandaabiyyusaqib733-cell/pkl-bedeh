<?php

namespace Tests\Feature\Students;

use App\Models\User;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function student(): User
    {
        $user = User::factory()->create([
            'nis' => '20021001',
            'role' => 'siswa',
            'password' => 'password-lama-123',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        StudentProfile::create([
            'user_id' => $user->id,
            'nis' => $user->nis,
        ]);

        return $user;
    }

    public function test_student_can_change_password_with_correct_current_password(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->put(route('student.profile.password.update'), [
                'current_password' => 'password-lama-123',
                'password' => 'password-baru-456',
                'password_confirmation' => 'password-baru-456',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('password_status');

        $user->refresh();
        $this->assertTrue(Hash::check('password-baru-456', $user->password));
        $this->assertFalse(Hash::check('password-lama-123', $user->password));
    }

    public function test_password_change_invalidates_an_existing_remember_cookie(): void
    {
        $user = $this->student();
        $loginResponse = $this->post('/login', [
            'identifier' => $user->nis,
            'password' => 'password-lama-123',
            'remember' => '1',
        ]);
        $recallerName = Auth::guard()->getRecallerName();
        $rememberCookie = $loginResponse->getCookie($recallerName);
        $this->assertNotNull($rememberCookie);

        $this->put(route('student.profile.password.update'), [
            'current_password' => 'password-lama-123',
            'password' => 'password-baru-456',
            'password_confirmation' => 'password-baru-456',
        ])->assertSessionHas('password_status');

        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($recallerName, $rememberCookie->getValue())
            ->get('/login')
            ->assertOk();

        $this->assertGuest();
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->from(route('student.profile'))
            ->put(route('student.profile.password.update'), [
                'current_password' => 'salah',
                'password' => 'password-baru-456',
                'password_confirmation' => 'password-baru-456',
            ])
            ->assertSessionHasErrorsIn('password', 'current_password');

        $this->assertTrue(Hash::check('password-lama-123', $user->fresh()->password));
    }

    public function test_password_change_requires_current_password_and_new_password(): void
    {
        $user = $this->student();
        $originalHash = $user->password;

        $this->actingAs($user)
            ->from(route('student.profile'))
            ->put(route('student.profile.password.update'), [
                'current_password' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('student.profile'))
            ->assertSessionHasErrorsIn('password', ['current_password', 'password']);

        $this->assertSame($originalHash, $user->fresh()->password);
    }

    public function test_confirmation_must_match(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->from(route('student.profile'))
            ->put(route('student.profile.password.update'), [
                'current_password' => 'password-lama-123',
                'password' => 'password-baru-456',
                'password_confirmation' => 'tidak-sama',
            ])
            ->assertSessionHasErrorsIn('password', 'password');
    }

    public function test_contact_update_does_not_change_password(): void
    {
        $user = $this->student();

        $this->actingAs($user)->put(route('student.profile.update'), [
            'phone' => '08123456789',
            'email' => 'siswa.baru@example.test',
            'address' => 'Alamat baru',
        ]);

        $this->assertTrue(Hash::check('password-lama-123', $user->fresh()->password));
    }

    public function test_admin_cannot_use_student_password_endpoint(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'activated_at' => now()]);

        $this->actingAs($admin)
            ->put(route('student.profile.password.update'), [
                'current_password' => 'x',
                'password' => 'password-baru-456',
                'password_confirmation' => 'password-baru-456',
            ])
            ->assertForbidden();
    }
}
