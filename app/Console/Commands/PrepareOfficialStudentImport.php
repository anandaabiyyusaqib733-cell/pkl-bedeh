<?php

namespace App\Console\Commands;

use App\Modules\Students\Services\OfficialStudentImportService;
use Illuminate\Console\Command;

class PrepareOfficialStudentImport extends Command
{
    protected $signature = 'pkl:students:prepare
        {attendance-file : Workbook Absensi XII Bisnis Digital}
        {placement-file : Workbook Guru Pembimbing PKL}
        {--starts-on= : Tanggal mulai yang telah dikonfirmasi, YYYY-MM-DD}
        {--ends-on= : Tanggal selesai yang telah dikonfirmasi, YYYY-MM-DD}
        {--nisn-map= : JSON object berisi pasangan NIS ke NISN string}
        {--commit : Simpan transaksi hanya setelah semua validasi lulus}';

    protected $description = 'Validasi dan siapkan import resmi siswa PKL (default: dry-run)';

    public function handle(OfficialStudentImportService $service): int
    {
        $nisnMap = null;
        if ($this->option('nisn-map')) {
            $mapPath = $this->option('nisn-map');
            if (! is_file($mapPath) || ! is_readable($mapPath)) {
                $this->error('File pemetaan NISN tidak ditemukan atau tidak dapat dibaca.');

                return self::FAILURE;
            }

            $mapContents = file_get_contents($mapPath);
            if ($mapContents === false) {
                $this->error('File pemetaan NISN gagal dibaca.');

                return self::FAILURE;
            }

            $nisnMap = json_decode($mapContents, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($nisnMap)) {
                $this->error('File pemetaan harus berupa object JSON dengan NIS sebagai key dan NISN string sebagai value.');

                return self::FAILURE;
            }
        }

        $result = $service->prepare(
            $this->argument('attendance-file'),
            $this->argument('placement-file'),
            $this->option('starts-on') ?: null,
            $this->option('ends-on') ?: null,
            $nisnMap,
        );

        $this->line(json_encode($result['report'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        if (! $this->option('commit')) {
            return self::SUCCESS;
        }

        if (! $result['report']['ready_for_permanent_import']) {
            $this->error('Import permanen ditolak: terdapat blocker. Tidak ada perubahan database.');

            return self::FAILURE;
        }

        $counts = $service->commit($result['records']);
        $this->info(json_encode(['committed_records' => $counts], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
