<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('admins:bootstrap')]
#[Description('Create the two configured administrator accounts')]
class BootstrapAdminAccounts extends Command
{
    private const ADMIN_ACCOUNTS = [
        ['name' => 'Abiyyu', 'username' => 'abiyyu'],
        ['name' => 'Imam Gunawan', 'username' => 'imam.gunawan'],
    ];

    public function handle(): int
    {
        if ($this->adminAccountsExist()) {
            $this->error('Satu atau kedua username admin sudah digunakan. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        $password = $this->secret('Masukkan password bersama (input tidak ditampilkan)', false);
        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()]],
        );

        if ($validator->fails()) {
            $this->error('Password tidak memenuhi kebijakan keamanan akun. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        $passwordHash = Hash::make($password);
        unset($password);

        try {
            $created = DB::transaction(function () use ($passwordHash): bool {
                if ($this->adminAccountsExist()) {
                    return false;
                }

                foreach (self::ADMIN_ACCOUNTS as $account) {
                    User::query()->create([
                        'name' => $account['name'],
                        'username' => $account['username'],
                        'email' => null,
                        'nis' => null,
                        'password' => $passwordHash,
                        'role' => 'admin',
                        'is_active' => true,
                        'activated_at' => now(),
                    ]);
                }

                return true;
            });
        } catch (QueryException) {
            $this->error('Pembuatan akun admin gagal. Tidak ada perubahan yang disimpan.');

            return self::FAILURE;
        }

        if (! $created) {
            $this->error('Satu atau kedua username admin sudah digunakan. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        $this->info('Kedua akun admin berhasil dibuat.');

        return self::SUCCESS;
    }

    private function adminAccountsExist(): bool
    {
        return User::query()
            ->whereRaw('LOWER(username) IN (?, ?)', ['abiyyu', 'imam.gunawan'])
            ->exists();
    }
}
