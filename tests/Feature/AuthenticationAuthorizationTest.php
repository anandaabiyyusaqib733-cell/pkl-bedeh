<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Models\AccountActivationToken;
use App\Modules\Auth\Services\AccountActivationService;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_login_using_nis(): void
    {
        $student = $this->createStudent('12345678', 'Valid1!Password');
        $originalRememberToken = $student->getRememberToken();

        $response = $this->post('/login', [
            'identifier' => '12345678',
            'password' => 'Valid1!Password',
        ]);

        $response->assertRedirect('/student/dashboard');
        $response->assertCookieMissing(Auth::guard()->getRecallerName());
        $this->assertAuthenticatedAs($student);
        $this->assertSame($originalRememberToken, $student->fresh()->getRememberToken());
    }

    public function test_invalid_remember_value_is_rejected(): void
    {
        $student = $this->createStudent('12345670', 'Valid1!Password');

        $this->post('/login', [
            'identifier' => $student->nis,
            'password' => 'Valid1!Password',
            'remember' => 'yes',
        ])->assertSessionHasErrors('remember');

        $this->assertGuest();
    }

    #[DataProvider('rememberedRoleDestinations')]
    public function test_remembered_login_restores_user_to_role_dashboard(
        string $role,
        string $identifier,
        string $password,
        string $destination,
    ): void {
        config(['session.secure' => true]);

        $user = match ($role) {
            'admin' => User::factory()->create([
                'name' => 'Administrator',
                'username' => $identifier,
                'email' => null,
                'password' => $password,
                'role' => 'admin',
                'is_active' => true,
                'activated_at' => now(),
            ]),
            'wali_kelas' => User::factory()->create([
                'name' => 'Wali Kelas',
                'email' => $identifier,
                'password' => $password,
                'role' => 'wali_kelas',
                'is_active' => true,
                'activated_at' => now(),
            ]),
            'siswa' => $this->createStudent($identifier, $password),
        };

        $loginResponse = $this->post('/login', [
            'identifier' => $identifier,
            'password' => $password,
            'remember' => '1',
        ]);
        $recallerName = Auth::guard()->getRecallerName();
        $rememberCookie = $loginResponse->getCookie($recallerName);

        $loginResponse->assertRedirect($destination)
            ->assertCookieNotExpired($recallerName);
        $this->assertNotNull($rememberCookie);
        $this->assertTrue($rememberCookie->isHttpOnly());
        $this->assertTrue($rememberCookie->isSecure());
        $this->assertSame('lax', $rememberCookie->getSameSite());
        $this->assertNotNull($user->fresh()->getRememberToken());

        $this->startNewBrowserSession();
        $this->withCookie($recallerName, $rememberCookie->getValue())
            ->get('/')
            ->assertRedirect($destination);

        $this->assertAuthenticatedAs($user);

        if ($role === 'siswa') {
            $this->get('/admin')->assertForbidden();
        }
    }

    public static function rememberedRoleDestinations(): array
    {
        return [
            'admin' => ['admin', 'admin', 'SecureAdmin1!Password', '/admin'],
            'homeroom teacher' => ['wali_kelas', 'wali@example.com', 'Valid1!Password', '/wali-kelas/students'],
            'student' => ['siswa', '12345699', 'Valid1!Password', '/student/dashboard'],
        ];
    }

    public function test_inactive_remembered_account_is_logged_out_and_cookie_revoked(): void
    {
        $student = $this->createStudent('12345682', 'Valid1!Password');
        $loginResponse = $this->post('/login', [
            'identifier' => $student->nis,
            'password' => 'Valid1!Password',
            'remember' => '1',
        ]);
        $recallerName = Auth::guard()->getRecallerName();
        $rememberCookie = $loginResponse->getCookie($recallerName);
        $this->assertNotNull($rememberCookie);
        $originalRememberToken = $student->fresh()->getRememberToken();

        $student->forceFill(['is_active' => false])->save();
        $this->startNewBrowserSession();

        $this->withCookie($recallerName, $rememberCookie->getValue())
            ->get('/login')
            ->assertRedirect('/login')
            ->assertCookieExpired($recallerName);

        $this->assertGuest();
        $this->assertNotSame($originalRememberToken, $student->fresh()->getRememberToken());
    }

    public function test_inactive_remembered_account_is_revoked_on_a_protected_request(): void
    {
        $student = $this->createStudent('12345671', 'Valid1!Password');
        $loginResponse = $this->post('/login', [
            'identifier' => $student->nis,
            'password' => 'Valid1!Password',
            'remember' => '1',
        ]);
        $recallerName = Auth::guard()->getRecallerName();
        $rememberCookie = $loginResponse->getCookie($recallerName);
        $this->assertNotNull($rememberCookie);
        $originalRememberToken = $student->fresh()->getRememberToken();

        $student->forceFill(['is_active' => false])->save();
        $this->startNewBrowserSession();

        $this->withCookie($recallerName, $rememberCookie->getValue())
            ->get('/student/dashboard')
            ->assertForbidden()
            ->assertCookieExpired($recallerName);

        $this->assertGuest();
        $this->assertNotSame($originalRememberToken, $student->fresh()->getRememberToken());
    }

    public function test_homeroom_teacher_can_still_log_in_using_email(): void
    {
        $wali = User::factory()->create([
            'name' => 'Wali Kelas',
            'email' => 'wali@example.com',
            'password' => 'Valid1!Password',
            'role' => 'wali_kelas',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $this->post('/login', [
            'identifier' => $wali->email,
            'password' => 'Valid1!Password',
        ])->assertRedirect('/wali-kelas/students');

        $this->assertAuthenticatedAs($wali);
    }

    public function test_login_and_student_portal_use_pkl_bedeh_branding(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('PKL BEDEH')
            ->assertSee('Ingat saya di perangkat ini')
            ->assertSee('name="remember"', false)
            ->assertDontSee('PKL Monitor');

        $student = $this->createStudent('12345689', 'Valid1!Password');

        $this->actingAs($student)
            ->get('/student/profile')
            ->assertOk()
            ->assertSee('PKL BEDEH')
            ->assertDontSee('PKL Monitor');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->createStudent('12345679', 'Valid1!Password');

        $response = $this->from('/login')->post('/login', [
            'identifier' => '12345679',
            'password' => 'Wrong1!Password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_unactivated_account_cannot_login(): void
    {
        $student = User::factory()->create([
            'name' => 'Belum Aktif',
            'nis' => '12345680',
            'email' => null,
            'password' => null,
            'role' => 'siswa',
            'is_active' => false,
            'activated_at' => null,
        ]);

        $response = $this->post('/login', [
            'identifier' => $student->nis,
            'password' => 'Valid1!Password',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_activation_token_can_be_used_only_once(): void
    {
        $student = $this->createUnactivatedStudent('12345681');
        $token = app(AccountActivationService::class)->issue($student);
        $logger = Log::spy();
        $activation = $student->accountActivationTokens()->firstOrFail();

        $this->get('/activate/'.$token)
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('NIS')
            ->assertSee('Kode aktivasi')
            ->assertDontSee('name="password"', false);

        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => $token,
        ])->assertRedirect(route('activation.password'))
            ->assertSessionHas('pending_student_activation', [
                'user_id' => $student->id,
                'activation_id' => $activation->id,
            ]);

        $this->get(route('activation.password'))
            ->assertOk()
            ->assertSee('Password baru')
            ->assertSee('Pilih password yang hanya Anda ketahui.')
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('required', false)
            ->assertDontSee('12 karakter')
            ->assertDontSee('huruf besar')
            ->assertSee('Tampilkan')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->post(route('activation.store'), [
            'password' => 'simple',
            'password_confirmation' => 'simple',
        ])->assertRedirect('/login');

        $student = $student->fresh();
        $this->assertTrue($student->is_active);
        $this->assertNotNull($student->password);
        $this->assertNotNull($student->activated_at);
        $this->assertTrue(Hash::check('simple', $student->password));
        $this->assertNotSame('simple', $student->password);
        $this->assertNotNull($activation->fresh()->used_at);
        $this->assertDatabaseHas('account_activation_tokens', [
            'id' => $activation->id,
            'token_hash' => hash('sha256', $token),
        ]);
        $this->assertDatabaseMissing('account_activation_tokens', ['token_hash' => $token]);

        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => $token,
        ])->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors('credentials');

        $this->post('/login', [
            'identifier' => $student->nis,
            'password' => 'simple',
        ])->assertRedirect('/student/dashboard');
        $this->assertAuthenticatedAs($student);

        foreach (['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency', 'log'] as $level) {
            $logger->shouldNotHaveReceived($level);
        }
    }

    public function test_expired_activation_token_leaves_account_unactivated(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 1)->startOfDay());
        $student = $this->createUnactivatedStudent('12345688');
        $token = app(AccountActivationService::class)->issue($student);
        $this->travel(25)->hours();

        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => $token,
        ])->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors('credentials');

        $this->assertFalse($student->fresh()->is_active);
        $this->assertNull($student->fresh()->password);
        $this->assertNull($student->accountActivationTokens()->firstOrFail()->fresh()->used_at);
    }

    public function test_activation_rejects_an_unregistered_nis_and_wrong_token_generically(): void
    {
        $student = $this->createUnactivatedStudent('12345690');
        $token = app(AccountActivationService::class)->issue($student);

        $this->post(route('activation.verify'), [
            'nis' => '99999999',
            'token' => $token,
        ])->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors([
                'credentials' => 'NIS atau kode aktivasi tidak cocok, sudah tidak berlaku, atau akun telah aktif. Periksa kembali data dari Admin.',
            ]);

        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => str_repeat('f', 64),
        ])->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors([
                'credentials' => 'NIS atau kode aktivasi tidak cocok, sudah tidak berlaku, atau akun telah aktif. Periksa kembali data dari Admin.',
            ]);

        $this->assertFalse($student->fresh()->is_active);
        $this->assertNull($student->fresh()->password);
    }

    public function test_activation_rejects_a_token_owned_by_another_student(): void
    {
        $owner = $this->createUnactivatedStudent('12345691');
        $otherStudent = $this->createUnactivatedStudent('12345692');
        $token = app(AccountActivationService::class)->issue($owner);

        $this->post(route('activation.verify'), [
            'nis' => $otherStudent->nis,
            'token' => $token,
        ])->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors('credentials');

        $this->assertFalse($owner->fresh()->is_active);
        $this->assertFalse($otherStudent->fresh()->is_active);
    }

    public function test_activation_rejects_an_already_active_account(): void
    {
        $student = $this->createStudent('12345693', 'Existing1!Password');
        $token = str_repeat('a', 64);
        AccountActivationToken::query()->create([
            'user_id' => $student->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(24),
        ]);

        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => $token,
        ])->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors('credentials');

        $this->assertTrue($student->fresh()->is_active);
        $this->assertTrue(Hash::check('Existing1!Password', $student->fresh()->password));
    }

    public function test_password_confirmation_mismatch_does_not_activate_the_account_or_use_the_token(): void
    {
        $student = $this->createUnactivatedStudent('12345694');
        $token = app(AccountActivationService::class)->issue($student);
        $activation = $student->accountActivationTokens()->firstOrFail();
        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => $token,
        ])->assertRedirect(route('activation.password'));

        $this->from(route('activation.password'))->post(route('activation.store'), [
            'password' => 'simple',
            'password_confirmation' => 'different',
        ])->assertRedirect(route('activation.password'))
            ->assertSessionHasErrors([
                'password' => 'Konfirmasi password tidak sama.',
            ]);

        $this->assertFalse($student->fresh()->is_active);
        $this->assertNull($student->fresh()->password);
        $this->assertNull($activation->fresh()->used_at);
    }

    public function test_empty_password_and_confirmation_are_rejected_without_using_the_token(): void
    {
        $student = $this->createUnactivatedStudent('12345697');
        $token = app(AccountActivationService::class)->issue($student);
        $activation = $student->accountActivationTokens()->firstOrFail();
        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => $token,
        ])->assertRedirect(route('activation.password'));

        $this->from(route('activation.password'))->post(route('activation.store'), [
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('activation.password'))
            ->assertSessionHasErrors(['password', 'password_confirmation']);

        $this->assertFalse($student->fresh()->is_active);
        $this->assertNull($student->fresh()->password);
        $this->assertNull($activation->fresh()->used_at);
    }

    #[DataProvider('passwordsWithoutComplexityRequirements')]
    public function test_activation_accepts_passwords_without_complexity_requirements(string $password): void
    {
        $student = $this->createUnactivatedStudent('12345698');
        $token = app(AccountActivationService::class)->issue($student);
        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => $token,
        ])->assertRedirect(route('activation.password'));

        $this->post(route('activation.store'), [
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect('/login');

        $activatedStudent = $student->fresh();
        $this->assertTrue($activatedStudent->is_active);
        $this->assertTrue(Hash::check($password, $activatedStudent->password));
        $this->assertNotSame($password, $activatedStudent->password);
    }

    public static function passwordsWithoutComplexityRequirements(): array
    {
        return [
            'short and simple' => ['simple'],
            'no uppercase letters' => ['password123!'],
            'no numbers' => ['PasswordOnly!'],
            'no symbols' => ['Password12345'],
        ];
    }

    public function test_regenerated_token_invalidates_an_existing_password_setup_session(): void
    {
        $student = $this->createUnactivatedStudent('12345695');
        $service = app(AccountActivationService::class);
        $oldToken = $service->issue($student);
        $oldActivation = $student->accountActivationTokens()->firstOrFail();
        $this->post(route('activation.verify'), [
            'nis' => $student->nis,
            'token' => $oldToken,
        ])->assertRedirect(route('activation.password'));

        $newToken = $service->issue($student);
        $newActivation = $student->accountActivationTokens()->latest('id')->firstOrFail();
        $this->post(route('activation.store'), [
            'password' => 'NewValid1!Password',
            'password_confirmation' => 'NewValid1!Password',
        ])->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors('credentials');

        $this->assertNotNull($oldActivation->fresh()->used_at);
        $this->assertSame(hash('sha256', $newToken), $newActivation->token_hash);
        $this->assertNull($newActivation->used_at);
        $this->assertFalse($student->fresh()->is_active);
        $this->assertNull($student->fresh()->password);
    }

    public function test_activation_endpoint_rate_limits_repeated_requests(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('activation.verify'), [
                'nis' => '12345696',
                'token' => str_repeat('f', 64),
            ])->assertRedirect(route('activation.create'));
        }

        $this->post(route('activation.verify'), [
            'nis' => '12345696',
            'token' => str_repeat('f', 64),
        ])->assertTooManyRequests();
    }

    public function test_logout_ends_the_session(): void
    {
        $student = $this->createStudent('12345683', 'Valid1!Password');

        $this->actingAs($student)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_logout_revokes_persistent_authentication_from_the_old_cookie(): void
    {
        $student = $this->createStudent('12345681', 'Valid1!Password');
        $loginResponse = $this->post('/login', [
            'identifier' => $student->nis,
            'password' => 'Valid1!Password',
            'remember' => '1',
        ]);
        $recallerName = Auth::guard()->getRecallerName();
        $rememberCookie = $loginResponse->getCookie($recallerName);
        $this->assertNotNull($rememberCookie);
        $originalRememberToken = $student->fresh()->getRememberToken();

        $this->withCookie($recallerName, $rememberCookie->getValue())
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertCookieExpired($recallerName);

        $this->assertGuest();
        $this->assertNotSame($originalRememberToken, $student->fresh()->getRememberToken());

        $this->startNewBrowserSession();
        $this->withCookie($recallerName, $rememberCookie->getValue())
            ->get('/login')
            ->assertOk();
        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login_for_a_protected_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_student_cannot_view_another_students_profile(): void
    {
        $student = $this->createStudent('12345684', 'Valid1!Password');
        $other = $this->createStudent('12345685', 'Valid1!Password');

        $this->actingAs($student)
            ->get('/students/'.$other->id)
            ->assertForbidden();
    }

    public function test_student_cannot_access_admin_page(): void
    {
        $student = $this->createStudent('12345686', 'Valid1!Password');

        $this->actingAs($student)
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_homeroom_teacher_cannot_access_admin_page(): void
    {
        $wali = User::factory()->create([
            'name' => 'Wali Kelas',
            'email' => 'wali@example.com',
            'role' => 'wali_kelas',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $this->actingAs($wali)
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_admin_can_access_administrative_page(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();
    }

    public function test_active_admin_can_log_in_and_access_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => null,
            'password' => 'SecureAdmin1!Password',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $this->post('/login', [
            'identifier' => 'ADMIN',
            'password' => 'SecureAdmin1!Password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard admin');
    }

    public function test_admin_cannot_log_in_using_email_instead_of_username(): void
    {
        User::factory()->create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => 'SecureAdmin1!Password',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $this->post('/login', [
            'identifier' => 'admin@example.com',
            'password' => 'SecureAdmin1!Password',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_inactive_staff_account_cannot_login(): void
    {
        $user = User::factory()->create([
            'name' => 'Staff Nonaktif',
            'email' => 'inactive@example.com',
            'password' => 'Valid1!Password',
            'role' => 'wali_kelas',
            'is_active' => false,
            'activated_at' => now(),
        ]);

        $this->from('/login')->post('/login', [
            'identifier' => $user->email,
            'password' => 'Valid1!Password',
        ]);

        $this->assertGuest();
    }

    public function test_login_rate_limiting_works(): void
    {
        $student = $this->createStudent('12345687', 'Valid1!Password');
        $key = 'login:'.sha1(strtolower($student->nis).'|127.0.0.1');
        RateLimiter::clear($key);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->withHeader('X-Forwarded-For', '127.0.0.1')->post('/login', [
                'identifier' => $student->nis,
                'password' => 'Wrong1!Password',
            ]);
        }

        $response = $this->withHeader('X-Forwarded-For', '127.0.0.1')->post('/login', [
            'identifier' => $student->nis,
            'password' => 'Wrong1!Password',
        ]);

        $response->assertSessionHasErrors('identifier');
    }

    private function createStudent(string $nis, string $password): User
    {
        $student = User::factory()->create([
            'name' => 'Siswa '.$nis,
            'nis' => $nis,
            'email' => null,
            'password' => $password,
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        StudentProfile::query()->create([
            'user_id' => $student->id,
            'nis' => $nis,
            'school_class_id' => null,
        ]);

        return $student;
    }

    private function createUnactivatedStudent(string $nis): User
    {
        $student = User::factory()->create([
            'name' => 'Siswa Belum Aktif',
            'nis' => $nis,
            'email' => null,
            'password' => null,
            'role' => 'siswa',
            'is_active' => false,
            'activated_at' => null,
        ]);

        StudentProfile::query()->create([
            'user_id' => $student->id,
            'nis' => $nis,
            'school_class_id' => null,
        ]);

        return $student;
    }

    private function startNewBrowserSession(): void
    {
        $this->flushSession();
        Auth::forgetGuards();
    }
}
