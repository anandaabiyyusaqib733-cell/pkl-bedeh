<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Modules\Companies\Models\Company;
use App\Modules\Reports\Http\Requests\ReportFilterRequest;
use App\Modules\Reports\Services\ReportDataService;
use App\Modules\Reports\Services\ReportExportService;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController
{
    public function index(ReportDataService $data): View
    {
        $academicYear = $data->activeAcademicYear();

        return view('admin.reports.index', [
            'academicYear' => $academicYear,
            'summary' => $data->overview($academicYear),
        ]);
    }

    public function individualIndex(ReportFilterRequest $request, ReportDataService $data): View
    {
        $filters = $request->filters($data);

        return view('admin.reports.individual.index', [
            'filters' => $filters,
            'students' => $data->individualStudents($filters),
            'academicYears' => $data->academicYears(),
            'classes' => $data->classes(isset($filters['academic_year_id']) ? (int) $filters['academic_year_id'] : null),
            'companies' => $data->companies(),
        ]);
    }

    public function individualShow(
        ReportFilterRequest $request,
        StudentProfile $student,
        ReportDataService $data,
    ): View {
        $filters = $request->filters($data);
        $report = $data->individualReport($student, $filters);
        $journals = $data->individualJournalsQuery($report)
            ->paginate(15)
            ->withQueryString();
        $attendance = $data->individualAttendanceQuery($report)->limit(20)->get();

        return view('admin.reports.individual.show', [
            'report' => $report,
            'journals' => $journals,
            'attendance' => $attendance,
        ]);
    }

    public function individualExcel(
        ReportFilterRequest $request,
        StudentProfile $student,
        ReportDataService $data,
        ReportExportService $exports,
    ): StreamedResponse {
        $report = $data->individualReport($student, $request->filters($data));

        return $exports->individualExcel(
            $report,
            $data->individualAttendanceQuery($report)->get(),
            $data->individualJournalsQuery($report)->get(),
        );
    }

    public function individualPdf(
        ReportFilterRequest $request,
        StudentProfile $student,
        ReportDataService $data,
        ReportExportService $exports,
    ): StreamedResponse {
        $report = $data->individualReport($student, $request->filters($data));

        return $exports->individualPdf(
            $report,
            $data->individualAttendanceQuery($report)->get(),
            $data->individualJournalsQuery($report)->get(),
        );
    }

    public function recapIndex(ReportFilterRequest $request, ReportDataService $data): View
    {
        $filters = $request->filters($data);
        $filters = $this->addFilterLabels($filters);

        return view('admin.reports.recap.index', [
            'filters' => $filters,
            'students' => $data->recapitulationStudents($filters),
            'stats' => $data->recapitulationStats($filters),
            'academicYears' => $data->academicYears(),
            'classes' => $data->classes(isset($filters['academic_year_id']) ? (int) $filters['academic_year_id'] : null),
            'companies' => $data->companies(),
        ]);
    }

    public function recapExcel(
        ReportFilterRequest $request,
        ReportDataService $data,
        ReportExportService $exports,
    ): StreamedResponse {
        $filters = $this->addFilterLabels($request->filters($data));

        return $exports->recapExcel(
            $filters,
            $data->recapitulationStats($filters),
            $data->recapStudentsQuery($filters)->get(),
        );
    }

    public function recapPdf(
        ReportFilterRequest $request,
        ReportDataService $data,
        ReportExportService $exports,
    ): StreamedResponse {
        $filters = $this->addFilterLabels($request->filters($data));

        return $exports->recapPdf(
            $filters,
            $data->recapitulationStats($filters),
            $data->recapStudentsQuery($filters)->get(),
        );
    }

    private function addFilterLabels(array $filters): array
    {
        $filters['academic_year_name'] = isset($filters['academic_year_id'])
            ? AcademicYear::query()->whereKey($filters['academic_year_id'])->value('name')
            : null;
        $filters['class_name'] = isset($filters['class_id'])
            ? SchoolClass::query()->whereKey($filters['class_id'])->value('name')
            : null;
        $filters['company_name'] = isset($filters['company_id'])
            ? Company::query()->whereKey($filters['company_id'])->value('name')
            : null;
        $filters['placement_status_label'] = match ($filters['placement_status'] ?? null) {
            'active' => 'Aktif',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => 'Semua status',
        };

        return $filters;
    }
}
