<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AdminBootstrapCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_both_admins_with_one_hidden_password_and_they_can_log_in(): void
    {
        $password = 'SecureAdmin1!Password';
        Log::spy();

        $this->artisan('admins:bootstrap')
            ->expectsQuestion('Masukkan password bersama (input tidak ditampilkan)', $password)
            ->expectsOutputToContain('Kedua akun admin berhasil dibuat.')
            ->doesntExpectOutputToContain($password)
            ->assertSuccessful();

        foreach (['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency', 'log'] as $method) {
            Log::shouldNotHaveReceived($method);
        }

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('account_activation_tokens', 0);

        $abiyyu = User::query()->where('username', 'abiyyu')->firstOrFail();
        $imam = User::query()->where('username', 'imam.gunawan')->firstOrFail();

        $this->assertSame('Abiyyu', $abiyyu->name);
        $this->assertSame('Imam Gunawan', $imam->name);
        $this->assertSame('admin', $abiyyu->role);
        $this->assertSame('admin', $imam->role);
        $this->assertTrue($abiyyu->is_active);
        $this->assertTrue($imam->is_active);
        $this->assertNotNull($abiyyu->activated_at);
        $this->assertNotNull($imam->activated_at);
        $this->assertSame($abiyyu->password, $imam->password);
        $this->assertTrue(Hash::check($password, $abiyyu->password));
        $this->assertTrue(Hash::check($password, $imam->password));

        foreach ([$abiyyu, $imam] as $admin) {
            $this->post('/login', [
                'identifier' => strtoupper($admin->username),
                'password' => $password,
            ])->assertRedirect('/admin/users');

            $this->assertAuthenticatedAs($admin);
            $this->get('/admin')->assertOk();
            $this->get('/admin/users')
                ->assertOk()
                ->assertSee($admin->username);
            $this->post('/logout')->assertRedirect('/login');
        }
    }

    public function test_command_rejects_case_insensitive_duplicate_without_creating_the_other_admin(): void
    {
        $existingAdmin = User::factory()->create([
            'name' => 'Existing Abiyyu',
            'username' => 'AbIyYu',
            'role' => 'admin',
        ]);

        $this->artisan('admins:bootstrap')
            ->expectsOutputToContain('Satu atau kedua username admin sudah digunakan.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertModelExists($existingAdmin);
        $this->assertDatabaseMissing('users', ['username' => 'imam.gunawan']);
    }

    public function test_database_rejects_case_insensitive_duplicate_usernames(): void
    {
        User::factory()->create(['username' => 'abiyyu']);

        $this->expectException(QueryException::class);

        User::factory()->create(['username' => 'ABIYYU']);
    }

    public function test_invalid_password_does_not_create_admin_accounts(): void
    {
        $this->artisan('admins:bootstrap')
            ->expectsQuestion('Masukkan password bersama (input tidak ditampilkan)', 'short')
            ->expectsOutputToContain('Password tidak memenuhi kebijakan keamanan akun.')
            ->doesntExpectOutputToContain('short')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
