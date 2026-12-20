<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\StudentProfile;
use App\Modules\Students\Services\OfficialStudentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OfficialStudentImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_import_defaults_to_a_read_only_dry_run(): void
    {
        AcademicYear::create([
            'name' => '2026/2027',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);

        $attendancePath = $this->attendanceWorkbook();
        $placementPath = $this->placementWorkbook();

        try {
            $exitCode = Artisan::call('pkl:students:prepare', [
                'attendance-file' => $attendancePath,
                'placement-file' => $placementPath,
            ]);
            $output = Artisan::output();

            $this->assertSame(0, $exitCode);
            $this->assertStringContainsString('"database_writes": 0', $output);
            $this->assertStringContainsString('Tanggal mulai dan selesai PKL tidak tersedia', $output);
            $this->assertSame(0, User::query()->count());
            $this->assertSame(0, StudentProfile::query()->count());
            $this->assertSame(0, Company::query()->count());
            $this->assertSame(0, StudentPlacement::query()->count());

            $exitCode = Artisan::call('pkl:students:prepare', [
                'attendance-file' => $attendancePath,
                'placement-file' => $placementPath,
                '--commit' => true,
            ]);

            $this->assertSame(1, $exitCode);
            $this->assertStringContainsString('Import permanen ditolak', Artisan::output());
            $this->assertSame(0, User::query()->count());
            $this->assertSame(0, StudentProfile::query()->count());
            $this->assertSame(0, Company::query()->count());
            $this->assertSame(0, StudentPlacement::query()->count());
        } finally {
            unlink($attendancePath);
            unlink($placementPath);
        }
    }

    public function test_updated_nisn_map_uses_nis_and_preserves_leading_zeroes(): void
    {
        AcademicYear::create([
            'name' => '2026/2027',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);
        $attendancePath = $this->attendanceWorkbook();
        $placementPath = $this->placementWorkbook();

        try {
            $service = app(OfficialStudentImportService::class);
            $result = $service->prepare(
                $attendancePath,
                $placementPath,
                '2027-01-05',
                '2027-04-30',
                ['12345678' => '0123456789'],
            );

            $this->assertSame('0123456789', $result['records']['students'][0]['nisn']);
            $this->assertSame('1234567890', $result['records']['students'][0]['source_nisn']);
            $this->assertSame('2027-01-05', $result['records']['starts_on']);
            $this->assertSame('2027-04-30', $result['records']['ends_on']);

            $mismatchedMap = $service->prepare(
                $attendancePath,
                $placementPath,
                '2027-01-05',
                '2027-04-30',
                ['99999' => '0123456789'],
            );
            $this->assertSame(['12345678'], $mismatchedMap['report']['nisn_mapping']['missing_source_nis']);
            $this->assertFalse($mismatchedMap['report']['ready_for_permanent_import']);
            $this->assertSame(0, User::query()->count());
        } finally {
            unlink($attendancePath);
            unlink($placementPath);
        }
    }

    private function attendanceWorkbook(): string
    {
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('Table 1');
        $sheet->fromArray(['NO', 'NAMA', 'NIS', 'NISN'], null, 'A4');
        $sheet->fromArray([1, 'Siswa Uji', '12345678', '1234567890'], null, 'A5');

        return $this->saveWorkbook($workbook);
    }

    private function placementWorkbook(): string
    {
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('Guru Pembimbing BD');
        $sheet->fromArray([
            'Nama Peserta',
            'NIS',
            'Tempat PKL',
            'Alamat Tempat PKL',
            'Nama Guru Pembimbing',
        ], null, 'A6');
        $sheet->fromArray([
            'Siswa Uji',
            '12345678',
            'Perusahaan Sumber',
            'Jakarta',
            'Guru Uji',
        ], null, 'A7');

        return $this->saveWorkbook($workbook);
    }

    private function saveWorkbook(Spreadsheet $workbook): string
    {
        $path = tempnam(sys_get_temp_dir(), 'pkl-official-').'.xlsx';
        (new Xlsx($workbook))->save($path);

        return $path;
    }
}
