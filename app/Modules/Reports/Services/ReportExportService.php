<?php

namespace App\Modules\Reports\Services;

use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Placements\Models\StudentPlacement;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    private const EXCEL_CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function individualExcel(array $report, Collection $attendance, Collection $journals): StreamedResponse
    {
        $workbook = new Spreadsheet;
        $identity = $workbook->getActiveSheet();
        $identity->setTitle('Identitas Siswa');
        $this->writeKeyValueSheet($identity, 'Identitas Siswa', [
            ['Nama lengkap', $this->studentName($report)],
            ['NIS', $report['student']->nis],
            ['Kelas', $report['student']->schoolClass?->name],
            ['Program keahlian', null],
            ['Tahun ajaran', $report['academic_year']?->name],
            ['Wali kelas', $report['student']->schoolClass?->wali?->name],
        ]);

        $attendanceSheet = $workbook->createSheet();
        $attendanceSheet->setTitle('Rekap Presensi');
        $attendanceSummary = $report['attendance_summary'];
        $this->writeKeyValueSheet($attendanceSheet, 'Rekap Presensi', [
            ['Total hari presensi/izin/sakit', $attendanceSummary['total_days']],
            ['Presensi hadir (check-in)', $attendanceSummary['checked_in']],
            ['Presensi lengkap (check-out)', $attendanceSummary['completed']],
            ['Total check-in', $attendanceSummary['check_ins']],
            ['Total check-out', $attendanceSummary['check_outs']],
            ['Catatan presensi dengan koreksi pending', $attendanceSummary['pending_corrections']],
            ['Izin disetujui', $report['permit_days']->where('type', 'izin')->count()],
            ['Sakit disetujui', $report['permit_days']->where('type', 'sakit')->count()],
        ]);
        $attendanceRows = $attendance->map(fn ($record): array => [
            'sort_date' => $record->attendance_date?->toDateString(),
            'values' => [
                $record->attendance_date?->format('d-m-Y'),
                $record->status === 'completed' ? 'Hadir lengkap' : 'Hadir, belum lengkap',
                $record->checked_in_at?->timezone(config('app.timezone'))->format('H:i'),
                $record->checked_out_at?->timezone(config('app.timezone'))->format('H:i'),
                (int) $record->pending_correction_requests_count,
            ],
        ])->concat($report['permit_days']->map(fn (array $day): array => [
            'sort_date' => $day['attendance_date']->toDateString(),
            'values' => [
                $day['attendance_date']->format('d-m-Y'),
                $day['type'] === 'izin' ? 'Izin disetujui' : 'Sakit disetujui',
                null,
                null,
                0,
            ],
        ]))->sortByDesc('sort_date')->pluck('values')->all();
        $this->writeTable($attendanceSheet, 'A10', [
            'Tanggal',
            'Status',
            'Check-in',
            'Check-out',
            'Permintaan koreksi pending',
        ], $attendanceRows);

        $journalSheet = $workbook->createSheet();
        $journalSheet->setTitle('Riwayat Jurnal');
        $this->writeKeyValueSheet($journalSheet, 'Rekap Jurnal', [
            ['Total jurnal', $report['journal_summary']['total']],
            ['Draft', $report['journal_summary']['draft']],
            ['Submitted', $report['journal_summary']['submitted']],
            ['Under Review', $report['journal_summary']['under_review']],
            ['Revision Required', $report['journal_summary']['revision_required']],
            ['Approved', $report['journal_summary']['approved']],
        ]);
        $this->writeTable($journalSheet, 'A9', [
            'Tanggal kegiatan',
            'Judul kegiatan',
            'Status',
            'Terakhir diperbarui',
        ], $journals->map(fn (StudentJournal $journal): array => [
            $journal->activity_date?->format('d-m-Y'),
            $journal->title,
            StudentJournal::STATUS_LABELS[$journal->status] ?? $journal->status,
            $journal->updated_at?->timezone(config('app.timezone'))->format('d-m-Y H:i'),
        ])->all());

        $placementSheet = $workbook->createSheet();
        $placementSheet->setTitle('Informasi Penempatan');
        $placement = $report['placement'];
        $this->writeKeyValueSheet($placementSheet, 'Informasi Penempatan', [
            ['Perusahaan', $placement?->company?->name],
            ['Alamat perusahaan', $placement?->company?->address],
            ['Periode mulai', $placement?->starts_on?->format('d-m-Y')],
            ['Periode selesai', $placement?->ends_on?->format('d-m-Y')],
            ['Status penempatan', $this->placementStatusLabel($placement?->status)],
            ['Tahun ajaran', $placement?->academicYear?->name],
            ['Pembimbing sekolah', $placement?->schoolAdvisor?->full_name],
            ['Pembimbing industri', $placement?->industrial_supervisor_name],
            ['Jabatan pembimbing industri', $placement?->industrial_supervisor_position],
        ]);

        return $this->excelDownload($workbook, 'Laporan Individual PKL '.$this->safeFilename($this->studentName($report)).'.xlsx');
    }

    public function recapExcel(array $filters, array $stats, Collection $students): StreamedResponse
    {
        $workbook = new Spreadsheet;
        $summary = $workbook->getActiveSheet();
        $summary->setTitle('Ringkasan');

        $summaryRows = [
            ['Tahun ajaran', $filters['academic_year_name'] ?? 'Semua tahun ajaran'],
            ['Filter kelas', $filters['class_name'] ?? 'Semua kelas'],
            ['Filter perusahaan', $filters['company_name'] ?? 'Semua perusahaan'],
            ['Status penempatan', $filters['placement_status_label'] ?? 'Semua status'],
        ];

        if (filled($filters['q'] ?? null)) {
            $summaryRows[] = ['Pencarian siswa/NIS', $filters['q']];
        }

        $summaryRows = [
            ...$summaryRows,
            ['Total siswa', $stats['total_students']],
            ['Penempatan aktif', $stats['active_placement_students']],
            ['Total jurnal', $stats['total_journals']],
            ['Jurnal disetujui', $stats['approved_journals']],
            ['Total kehadiran tercatat', $stats['total_attendance']],
            ['Tanggal laporan', now()->timezone(config('app.timezone'))->format('d-m-Y H:i')],
        ];
        $this->writeSummarySheet($summary, 'Ringkasan Laporan PKL', $summaryRows);

        $studentSheet = $workbook->createSheet();
        $studentSheet->setTitle('Rekapitulasi Siswa');
        $studentRows = $students->values()->map(fn ($student, int $index): array => [
            $index + 1,
            $student->full_name ?: $student->user?->name,
            $student->nis,
            $student->schoolClass?->name,
            $student->placements->first()?->company?->name,
            $this->placementPeriod($student->placements->first()),
            $this->placementStatusLabel($student->placements->first()?->status),
            (int) $student->report_attendance_count,
            (int) $student->report_journals_count,
            (int) $student->report_approved_journals_count,
            $this->studentAvailability($student),
        ])->all();
        $this->writeDataSheet(
            $studentSheet,
            ['No.', 'Nama siswa', 'NIS', 'Kelas', 'Perusahaan', 'Periode PKL', 'Status penempatan', 'Total presensi', 'Total jurnal', 'Jurnal disetujui', 'Ketersediaan data'],
            $studentRows,
            [6, 28, 12, 18, 36, 30, 18, 14, 14, 16, 20],
            [7, 8, 9],
            [0],
        );

        $attendanceSheet = $workbook->createSheet();
        $attendanceSheet->setTitle('Rekap Presensi');
        $this->writeDataSheet(
            $attendanceSheet,
            ['Nama siswa', 'NIS', 'Total presensi', 'Check-in tercatat', 'Presensi lengkap', 'Catatan presensi dengan koreksi pending'],
            $students->map(fn ($student): array => [
                $student->full_name ?: $student->user?->name,
                $student->nis,
                (int) $student->report_attendance_count,
                (int) $student->report_checked_in_count,
                (int) $student->report_completed_count,
                (int) $student->report_pending_correction_records_count,
            ])->values()->all(),
            [28, 12, 16, 18, 18, 30],
            [2, 3, 4, 5],
        );

        $journalSheet = $workbook->createSheet();
        $journalSheet->setTitle('Rekap Jurnal');
        $this->writeDataSheet(
            $journalSheet,
            ['Nama siswa', 'NIS', 'Total jurnal', 'Draft', 'Submitted', 'Under Review', 'Revision Required', 'Approved'],
            $students->map(fn ($student): array => [
                $student->full_name ?: $student->user?->name,
                $student->nis,
                (int) $student->report_journals_count,
                (int) $student->report_draft_journals_count,
                (int) $student->report_submitted_journals_count,
                (int) $student->report_under_review_journals_count,
                (int) $student->report_revision_required_journals_count,
                (int) $student->report_approved_journals_count,
            ])->values()->all(),
            [28, 12, 14, 12, 14, 16, 18, 14],
            [2, 3, 4, 5, 6, 7],
        );

        $period = $this->safeFilename((string) ($filters['academic_year_name'] ?? 'Semua Periode'));

        return $this->excelDownload($workbook, 'Rekap Laporan PKL '.$period.'.xlsx');
    }

    private function writeSummarySheet(Worksheet $sheet, string $title, array $rows): void
    {
        $sheet->mergeCells('A1:B1');
        $this->setCell($sheet, 'A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new Color('FF102B46'));
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);

        foreach ($rows as $index => [$label, $value]) {
            $row = $index + 2;
            $this->setCell($sheet, 'A'.$row, $label);
            $this->setCell($sheet, 'B'.$row, $value);
            $sheet->getStyle('A'.$row)->getFont()->setBold(true)->setColor(new Color('FF1B3D5B'));
            $sheet->getStyle('B'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            if (is_int($value)) {
                $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode('#,##0');
            }
        }

        $lastRow = count($rows) + 1;
        $body = $sheet->getStyle('A2:B'.$lastRow);
        $body->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD5DCE1');
        $body->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2:A'.$lastRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFF5F7F8');

        $sheet->getColumnDimension('A')->setWidth(32);
        $sheet->getColumnDimension('B')->setWidth(48);
        $sheet->setShowGridlines(false);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     * @param  list<int>  $widths
     * @param  list<int>  $numberCols  indeks kolom (0-based) yang berisi angka
     * @param  list<int>  $centerCols  indeks kolom (0-based) yang rata tengah
     */
    private function writeDataSheet(Worksheet $sheet, array $headers, array $rows, array $widths, array $numberCols = [], array $centerCols = []): void
    {
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $lastRow = count($rows) + 1;

        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $this->setCell($sheet, $column.'1', $header);
            $sheet->getColumnDimension($column)->setWidth($widths[$index] ?? 16);
        }

        foreach ($rows as $rowIndex => $values) {
            foreach (array_values($values) as $colIndex => $value) {
                $this->setCell($sheet, Coordinate::stringFromColumnIndex($colIndex + 1).($rowIndex + 2), $value);
            }
        }

        $header = $sheet->getStyle('A1:'.$lastColumn.'1');
        $header->getFont()->setBold(true)->setSize(10)->setColor(new Color('FFFFFFFF'));
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF102B46');
        $header->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        $header->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD5DCE1');
        $sheet->getRowDimension(1)->setRowHeight(30);

        if ($lastRow > 1) {
            $body = $sheet->getStyle('A2:'.$lastColumn.$lastRow);
            $body->getFont()->setSize(10);
            $body->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $body->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD5DCE1');

            foreach ($numberCols as $index) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->getStyle($column.'2:'.$column.$lastRow)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle($column.'2:'.$column.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }

            foreach ($centerCols as $index) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->getStyle($column.'2:'.$column.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:'.$lastColumn.$lastRow);
        $sheet->setShowGridlines(false);

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(1, 1);
    }

    public function recapPdf(array $filters, array $stats, Collection $students): StreamedResponse
    {
        $content = $this->renderPdf('admin.reports.exports.recap-pdf', [
            'filters' => $filters,
            'stats' => $stats,
            'students' => $students,
            'generatedAt' => now()->timezone(config('app.timezone')),
        ], 'landscape');
        $period = $this->safeFilename((string) ($filters['academic_year_name'] ?? 'Semua Periode'));

        return $this->pdfDownload($content, 'Rekap Laporan PKL '.$period.'.pdf');
    }

    public function individualPdf(array $report, Collection $attendance, Collection $journals): StreamedResponse
    {
        $studentName = $this->studentName($report);
        $content = $this->renderPdf('admin.reports.exports.individual-pdf', [
            'report' => $report,
            'attendance' => $attendance,
            'journals' => $journals,
            'studentName' => $studentName,
            'generatedAt' => now()->timezone(config('app.timezone')),
        ], 'portrait');

        return $this->pdfDownload(
            $content,
            'Laporan Individual PKL '.$this->safeFilename($studentName).'.pdf',
        );
    }

    private function writeKeyValueSheet(Worksheet $sheet, string $title, array $rows): void
    {
        $sheet->setCellValueExplicit('A1', $title, DataType::TYPE_STRING);
        foreach ($rows as $index => [$label, $value]) {
            $row = $index + 2;
            $this->setCell($sheet, 'A'.$row, $label);
            $this->setCell($sheet, 'B'.$row, $value);
        }

        $sheet->freezePane('A2');
        $sheet->getColumnDimension('A')->setWidth(36);
        $sheet->getColumnDimension('B')->setWidth(46);
        $this->styleHeader($sheet, 'A1:B1');
    }

    private function writeTable(Worksheet $sheet, string $startCell, array $headers, array $rows): void
    {
        [$startColumn, $startRow] = Coordinate::coordinateFromString($startCell);
        $startColumnIndex = Coordinate::columnIndexFromString($startColumn);
        foreach ($headers as $index => $header) {
            $cell = Coordinate::stringFromColumnIndex($startColumnIndex + $index).$startRow;
            $this->setCell($sheet, $cell, $header);
        }

        foreach ($rows as $rowIndex => $rowValues) {
            foreach ($rowValues as $columnIndex => $value) {
                $cell = Coordinate::stringFromColumnIndex($startColumnIndex + $columnIndex).($startRow + $rowIndex + 1);
                $this->setCell($sheet, $cell, $value);
            }
        }

        $lastColumn = Coordinate::stringFromColumnIndex($startColumnIndex + count($headers) - 1);
        $lastRow = $startRow + count($rows);
        $sheet->freezePane(Coordinate::stringFromColumnIndex($startColumnIndex).($startRow + 1));
        $sheet->setAutoFilter($startColumn.$startRow.':'.$lastColumn.$lastRow);
        $this->styleHeader($sheet, $startColumn.$startRow.':'.$lastColumn.$startRow);

        for ($column = $startColumnIndex; $column < $startColumnIndex + count($headers); $column++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setAutoSize(true);
        }
    }

    private function styleHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8F1F1');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    private function setCell(Worksheet $sheet, string $coordinate, mixed $value): void
    {
        if (is_int($value) || is_float($value)) {
            $sheet->setCellValue($coordinate, $value);

            return;
        }

        $sheet->setCellValueExplicit($coordinate, (string) ($value ?? '-'), DataType::TYPE_STRING);
    }

    private function excelDownload(Spreadsheet $workbook, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($workbook): void {
            (new Xlsx($workbook))->save('php://output');
            $workbook->disconnectWorksheets();
        }, $filename, ['Content-Type' => self::EXCEL_CONTENT_TYPE]);
    }

    private function pdfDownload(string $content, string $filename): StreamedResponse
    {
        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    private function renderPdf(string $view, array $data, string $orientation): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->setPaper('A4', $orientation);
        $pdf->render();

        return $pdf->output();
    }

    private function studentName(array $report): string
    {
        return $report['student']->full_name ?: ($report['student']->user?->name ?? '-');
    }

    private function placementStatusLabel(?string $status): string
    {
        return match ($status) {
            'active' => 'Aktif',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => '-',
        };
    }

    private function placementPeriod(?StudentPlacement $placement): string
    {
        if ($placement === null) {
            return '-';
        }

        return ($placement->starts_on?->format('d-m-Y') ?? '-').' s.d. '.($placement->ends_on?->format('d-m-Y') ?? '-');
    }

    private function studentAvailability($student): string
    {
        $values = [
            filled($student->full_name ?: $student->user?->name) && filled($student->nis),
            $student->placements->isNotEmpty(),
            (int) $student->report_attendance_count > 0,
            (int) $student->report_journals_count > 0,
        ];

        return collect($values)->every(fn (bool $available): bool => $available) ? 'Data tersedia' : 'Belum tersedia';
    }

    private function safeFilename(string $value): string
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($value));

        return trim((string) $filename, '-.') ?: 'Laporan';
    }
}
