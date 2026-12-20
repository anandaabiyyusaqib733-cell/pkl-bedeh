<?php

namespace App\Modules\Students\Http\Controllers;

use App\Modules\Students\Services\StudentExcelImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController
{
    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('admin.students.import');
    }

    public function store(Request $request, StudentExcelImporter $importer)
    {
        Gate::authorize('manage-users');

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'extensions:xlsx,xls', 'max:5120'],
        ]);

        $result = $importer->import($validated['file']);

        return back()->with('import_report', $result);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage-users');

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $headers = ['NIS', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'Nomor Telepon', 'Email', 'Alamat', 'ID Kelas'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray(['12345678', '1234567890', 'Nama Siswa', 'laki-laki', '081234567890', 'siswa@example.com', 'Alamat', '1'], null, 'A2');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:H1');

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'template-import-siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
