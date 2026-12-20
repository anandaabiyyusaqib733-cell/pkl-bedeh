<?php

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class StudentExcelImporter
{
    public function import(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        $seenNis = [];
        $seenNisn = [];
        $prepared = [];
        $report = [];

        foreach (array_slice($rows, 1) as $rowNumber => $row) {
            $actualRow = $rowNumber + 2;
            $nis = trim((string) ($row['A'] ?? ''));
            $nisn = trim((string) ($row['B'] ?? ''));
            $name = trim((string) ($row['C'] ?? ''));
            $gender = mb_strtolower(trim((string) ($row['D'] ?? '')));
            $phone = trim((string) ($row['E'] ?? ''));
            $email = trim((string) ($row['F'] ?? ''));
            $address = trim((string) ($row['G'] ?? ''));
            $classId = $row['H'] ?? null;

            if ($nis === '' && $nisn === '' && $name === '') {
                continue;
            }

            $errors = [];
            if (! preg_match('/^[0-9A-Za-z-]+$/', $nis)) {
                $errors[] = 'NIS tidak valid';
            }
            if (! preg_match('/^[0-9]{10}$/', $nisn)) {
                $errors[] = 'NISN harus 10 digit';
            }
            if ($name === '') {
                $errors[] = 'Nama lengkap wajib diisi';
            }
            if (! in_array($gender, ['laki-laki', 'perempuan'], true)) {
                $errors[] = 'Jenis kelamin harus laki-laki atau perempuan';
            }
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email tidak valid';
            }
            if (! is_numeric($classId) || (int) $classId < 1) {
                $errors[] = 'ID kelas tidak valid';
            }
            if (isset($seenNis[$nis])) {
                $errors[] = 'NIS duplikat dalam file';
            }
            if (isset($seenNisn[$nisn])) {
                $errors[] = 'NISN duplikat dalam file';
            }
            if (User::query()->where('nis', $nis)->exists()) {
                $errors[] = 'NIS sudah terdaftar';
            }
            if (StudentProfile::query()->where('nisn', $nisn)->exists()) {
                $errors[] = 'NISN sudah terdaftar';
            }

            $seenNis[$nis] = true;
            $seenNisn[$nisn] = true;

            if ($errors !== []) {
                $report[] = ['row' => $actualRow, 'status' => 'gagal', 'errors' => $errors];

                continue;
            }

            $prepared[] = [
                'nis' => $nis,
                'nisn' => $nisn,
                'name' => $name,
                'gender' => $gender,
                'phone' => $phone ?: null,
                'email' => $email ?: null,
                'address' => $address ?: null,
                'school_class_id' => (int) $classId,
                'row' => $actualRow,
            ];
        }

        DB::transaction(function () use (&$prepared, &$report): void {
            foreach ($prepared as $data) {
                $user = User::query()->create([
                    'name' => $data['name'],
                    'nis' => $data['nis'],
                    'email' => $data['email'],
                    'password' => null,
                    'role' => 'siswa',
                    'is_active' => false,
                    'activated_at' => null,
                ]);

                StudentProfile::query()->create([
                    'user_id' => $user->id,
                    'nis' => $data['nis'],
                    'nisn' => $data['nisn'],
                    'full_name' => $data['name'],
                    'gender' => $data['gender'],
                    'phone' => $data['phone'],
                    'email' => $data['email'],
                    'address' => $data['address'],
                    'school_class_id' => $data['school_class_id'],
                    'academic_status' => 'active',
                ]);

                $report[] = ['row' => $data['row'], 'status' => 'berhasil', 'errors' => []];
            }
        });

        usort($report, fn ($a, $b) => $a['row'] <=> $b['row']);

        return [
            'success' => count(array_filter($report, fn ($item) => $item['status'] === 'berhasil')),
            'failed' => count(array_filter($report, fn ($item) => $item['status'] === 'gagal')),
            'rows' => $report,
        ];
    }
}
