<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ResetAdminPasswordsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_resets_both_passwords_with_a_simple_password_and_preserves_other_data(): void
    {
        $abiyyu = User::factory()->create([
            'name' => 'Abiyyu',
            'username' => 'abiyyu',
            'password' => 'OldAdminPassword1!',
            'role' => 'admin',
        ]);
        $imam = User::factory()->create([
            'name' => 'Imam Gunawan',
            'username' => 'imam.gunawan',
            'password' => 'OldAdminPassword2!',
            'role' => 'admin',
        ]);
        $originalAttributes = [
            'abiyyu' => Arr::except((array) DB::table('users')->where('username', 'abiyyu')->first(), ['password']),
            'imam.gunawan' => Arr::except((array) DB::table('users')->where('username', 'imam.gunawan')->first(), ['password']),
        ];
        Log::spy();

        $this->artisan('admins:reset-password')
            ->expectsQuestion('Masukkan password baru', 'x')
            ->expectsQuestion('Konfirmasi password baru', 'x')
            ->expectsOutputToContain('Password kedua akun Admin berhasil diperbarui.')
            ->doesntExpectOutputToContain('x')
            ->assertSuccessful();

        foreach (['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency', 'log'] as $method) {
            Log::shouldNotHaveReceived($method);
        }

        $this->assertDatabaseCount('users', 2);

        foreach (['abiyyu', 'imam.gunawan'] as $username) {
            $admin = User::query()->where('username', $username)->firstOrFail();

            $this->assertTrue(Hash::check('x', $admin->password));
            $this->assertSame(
                $originalAttributes[$username],
                Arr::except((array) DB::table('users')->where('username', $username)->first(), ['password']),
            );
        }
    }

    public function test_mismatched_confirmation_does_not_change_either_password(): void
    {
        $abiyyu = User::factory()->create(['username' => 'abiyyu', 'role' => 'admin']);
        $imam = User::factory()->create(['username' => 'imam.gunawan', 'role' => 'admin']);

        $this->artisan('admins:reset-password')
            ->expectsQuestion('Masukkan password baru', 'simple')
            ->expectsQuestion('Konfirmasi password baru', 'different')
            ->expectsOutputToContain('Password wajib diisi dan konfirmasi harus sama.')
            ->doesntExpectOutputToContain('simple')
            ->doesntExpectOutputToContain('different')
            ->assertFailed();

        $this->assertSame($abiyyu->getRawOriginal('password'), $abiyyu->fresh()->getRawOriginal('password'));
        $this->assertSame($imam->getRawOriginal('password'), $imam->fresh()->getRawOriginal('password'));
    }

    public function test_empty_password_does_not_change_either_account(): void
    {
        $abiyyu = User::factory()->create(['username' => 'abiyyu', 'role' => 'admin']);
        $imam = User::factory()->create(['username' => 'imam.gunawan', 'role' => 'admin']);

        $this->artisan('admins:reset-password')
            ->expectsQuestion('Masukkan password baru', '')
            ->expectsQuestion('Konfirmasi password baru', '')
            ->expectsOutputToContain('Password wajib diisi dan konfirmasi harus sama.')
            ->assertFailed();

        $this->assertSame($abiyyu->getRawOriginal('password'), $abiyyu->fresh()->getRawOriginal('password'));
        $this->assertSame($imam->getRawOriginal('password'), $imam->fresh()->getRawOriginal('password'));
    }

    public function test_missing_admin_rolls_back_without_resetting_the_existing_account(): void
    {
        $abiyyu = User::factory()->create([
            'username' => 'abiyyu',
            'role' => 'admin',
            'password' => 'OldAdminPassword1!',
        ]);
        $originalPasswordHash = $abiyyu->getRawOriginal('password');

        $this->artisan('admins:reset-password')
            ->expectsQuestion('Masukkan password baru', 'simple')
            ->expectsQuestion('Konfirmasi password baru', 'simple')
            ->expectsOutputToContain('Kedua akun Admin tidak dapat diperbarui.')
            ->assertFailed();

        $this->assertSame($originalPasswordHash, $abiyyu->fresh()->getRawOriginal('password'));
        $this->assertDatabaseCount('users', 1);
    }
}
