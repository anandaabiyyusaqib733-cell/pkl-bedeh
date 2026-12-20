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
use RuntimeException;

#[Signature('admins:reset-password')]
#[Description('Reset the passwords for both administrator accounts')]
class ResetAdminPasswords extends Command
{
    private const ADMIN_USERNAMES = ['abiyyu', 'imam.gunawan'];

    public function handle(): int
    {
        $password = $this->secret('Masukkan password baru', false);
        $confirmation = $this->secret('Konfirmasi password baru', false);
        $validator = Validator::make(
            [
                'password' => $password,
                'password_confirmation' => $confirmation,
            ],
            [
                'password' => ['required', 'string', 'confirmed'],
            ],
        );

        if ($validator->fails()) {
            unset($password, $confirmation, $validator);

            $this->error('Password wajib diisi dan konfirmasi harus sama. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        unset($validator);
        $passwordHash = Hash::make($password);
        unset($password, $confirmation);

        try {
            DB::transaction(function () use ($passwordHash): void {
                $admins = User::query()
                    ->withRole('admin')
                    ->whereIn('username', self::ADMIN_USERNAMES)
                    ->lockForUpdate()
                    ->get();

                if ($admins->count() !== count(self::ADMIN_USERNAMES)) {
                    throw new RuntimeException;
                }

                $updatedCount = DB::table('users')
                    ->whereIn('id', $admins->modelKeys())
                    ->update(['password' => $passwordHash]);

                if ($updatedCount !== count(self::ADMIN_USERNAMES)) {
                    throw new RuntimeException;
                }
            });
        } catch (RuntimeException) {
            $this->error('Kedua akun Admin tidak dapat diperbarui. Tidak ada perubahan yang disimpan.');

            return self::FAILURE;
        } catch (QueryException) {
            $this->error('Reset password gagal. Tidak ada perubahan yang disimpan.');

            return self::FAILURE;
        }

        $this->info('Password kedua akun Admin berhasil diperbarui.');

        return self::SUCCESS;
    }
}
