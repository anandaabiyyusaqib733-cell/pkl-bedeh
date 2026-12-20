<?php

namespace App\Modules\Students\Services;

use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Membuat kode kelas unik di backend.
 *
 * Format: TINGKAT-SINGKATAN-TAHUN, contoh "XII Bisnis Digital" (2026/2027) => XII-BD-2627.
 * Bila bentrok ditambahkan akhiran -2, -3, dst. Keunikan akhir dijaga oleh unique index database.
 */
class ClassCodeGenerator
{
    public const MAX_ATTEMPTS = 10;

    private const MAX_BASE_LENGTH = 24;

    private const LEVELS = ['X', 'XI', 'XII'];

    /** Kode dasar (tanpa akhiran pembeda) dari nama kelas dan tahun ajaran. */
    public function base(string $name, ?AcademicYear $year): string
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $level = '';
        if ($tokens !== [] && in_array(mb_strtoupper($tokens[0]), self::LEVELS, true)) {
            $level = mb_strtoupper(array_shift($tokens));
        }

        $abbreviation = '';
        foreach ($tokens as $token) {
            if (ctype_digit($token)) {
                $abbreviation .= $token;
            } elseif (mb_strlen($token) > 1 && $token === mb_strtoupper($token)) {
                $abbreviation .= $token; // singkatan seperti TKJ dipertahankan utuh
            } else {
                $abbreviation .= mb_strtoupper(mb_substr($token, 0, 1));
            }
        }

        $parts = array_filter([$level, $abbreviation, $this->yearSegment($year)], fn ($part) => $part !== '');
        $base = $parts === [] ? 'KLS' : implode('-', $parts);

        return rtrim(mb_substr($base, 0, self::MAX_BASE_LENGTH), '-');
    }

    /**
     * Menyimpan kelas. Kode dibuat hanya bila kelas belum punya kode.
     * Kode yang sudah ada tidak pernah diganti.
     *
     * @param  array<string, mixed>  $attributes  name, academic_year_id, wali_user_id (tanpa code)
     */
    public function persist(SchoolClass $class, array $attributes): SchoolClass
    {
        unset($attributes['code']);

        if (filled($class->code)) {
            $class->forceFill($attributes)->save();

            return $class;
        }

        $year = AcademicYear::query()->find($attributes['academic_year_id'] ?? $class->academic_year_id);
        $base = $this->base((string) ($attributes['name'] ?? $class->name), $year);
        $suffix = 1;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            do {
                $code = $this->candidate($base, $suffix++);
            } while ($this->isTaken($code));

            try {
                DB::transaction(function () use ($class, $attributes, $code): void {
                    $class->forceFill(array_merge($attributes, ['code' => $code]))->save();
                });

                return $class;
            } catch (UniqueConstraintViolationException $exception) {
                if (! $this->isCodeCollision($exception)) {
                    throw $exception;
                }
                // Tabrakan balapan (race): coba kandidat berikutnya.
            }
        }

        throw new RuntimeException('Kode kelas unik tidak dapat dibuat setelah '.self::MAX_ATTEMPTS.' percobaan.');
    }

    protected function isTaken(string $code): bool
    {
        return DB::table('school_classes')
            ->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)])
            ->exists();
    }

    private function candidate(string $base, int $n): string
    {
        return $n <= 1 ? $base : $base.'-'.$n;
    }

    private function yearSegment(?AcademicYear $year): string
    {
        if ($year === null) {
            return '';
        }

        $label = (string) ($year->getAttribute('name') ?? '');
        if (preg_match('/(\d{4})\D+(\d{4})/', $label, $m) === 1) {
            return substr($m[1], 2).substr($m[2], 2);
        }

        $start = $year->getAttribute('starts_on');

        return $start ? Carbon::parse($start)->format('y') : '';
    }

    private function isCodeCollision(UniqueConstraintViolationException $exception): bool
    {
        return preg_match('/school_classes_code|\(code\)/i', $exception->getMessage()) === 1;
    }
}
