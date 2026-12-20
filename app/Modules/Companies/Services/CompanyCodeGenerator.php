<?php

namespace App\Modules\Companies\Services;

use App\Modules\Companies\Models\Company;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Membuat perusahaan baru dengan kode unik otomatis.
 * Format: SRC- + 12 karakter heksadesimal huruf besar (sama dengan kode yang sudah ada).
 */
class CompanyCodeGenerator
{
    private const PREFIX = 'SRC-';

    private const MAX_ATTEMPTS = 10;

    /**
     * Kode apa pun di $attributes diabaikan; kode selalu dibuat oleh sistem.
     */
    public function create(array $attributes): Company
    {
        unset($attributes['code']);

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $code = $this->randomCode();

            if (Company::query()->where('code', $code)->exists()) {
                continue;
            }

            try {
                // Transaksi bersarang = savepoint, sehingga percobaan ulang aman di PostgreSQL.
                return DB::transaction(fn (): Company => Company::query()->create($attributes + ['code' => $code]));
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new RuntimeException('Gagal membuat kode perusahaan yang unik setelah '.self::MAX_ATTEMPTS.' percobaan.');
    }

    protected function randomCode(): string
    {
        return self::PREFIX.strtoupper(bin2hex(random_bytes(6)));
    }
}
