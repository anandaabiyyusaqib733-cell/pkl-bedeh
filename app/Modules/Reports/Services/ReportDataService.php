<?php

namespace App\Modules\Reports\Services;

use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendancePermitCalendarService;
use App\Modules\Companies\Models\Company;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportDataService
{
    public function __construct(private AttendancePermitCalendarService $permitCalendar) {}

    public function activeAcademicYear(): ?AcademicYear
    {
        return AcademicYear::query()
            ->where('is_active', true)
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return Collection<int, AcademicYear>
     */
    public function academicYears(): Collection
    {
        return AcademicYear::query()
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get(['id', 'name', 'starts_on', 'ends_on', 'is_active']);
    }

    /**
     * @return Collection<int, SchoolClass>
     */
    public function classes(?int $academicYearId = null): Collection
    {
        return SchoolClass::query()
            ->when($academicYearId, fn (Builder $query): Builder => $query->where('academic_year_id', $academicYearId))
            ->orderBy('name')
            ->get(['id', 'name', 'academic_year_id']);
    }

    /**
     * @return Collection<int, Company>
     */
    public function companies(): Collection
    {
        return Company::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return array{
     *     total_students: int,
     *     active_placement_students: int,
     *     placements_by_status: array{active: int, completed: int, cancelled: int},
     *     total_journals: int,
     *     total_attendance: int
     * }
     */
    public function overview(?AcademicYear $academicYear): array
    {
        $filters = ['academic_year_id' => $academicYear?->getKey()];
        $students = $this->studentCohortQuery($filters);
        $studentIds = (clone $students)->select('student_profiles.id');
        $placementCounts = StudentPlacement::query()
            ->whereIn('student_profile_id', $studentIds)
            ->when($academicYear, fn (Builder $query): Builder => $query->where('academic_year_id', $academicYear->getKey()))
            ->select('status')
            ->selectRaw('COUNT(DISTINCT student_profile_id) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $attendanceQuery = AttendanceRecord::query()
            ->whereIn('student_profile_id', $studentIds)
            ->when($academicYear, fn (Builder $query): Builder => $query->whereHas(
                'studentPlacement',
                fn (Builder $placement): Builder => $placement->where('academic_year_id', $academicYear->getKey()),
            ));

        return [
            'total_students' => (int) (clone $students)->count(),
            'active_placement_students' => (int) $placementCounts->get('active', 0),
            'placements_by_status' => [
                'active' => (int) $placementCounts->get('active', 0),
                'completed' => (int) $placementCounts->get('completed', 0),
                'cancelled' => (int) $placementCounts->get('cancelled', 0),
            ],
            'total_journals' => (int) $this->journalsForStudents($studentIds, $academicYear)->count(),
            'total_attendance' => (int) $attendanceQuery->count(),
        ];
    }

    public function individualStudents(array $filters): LengthAwarePaginator
    {
        return $this->studentListQuery($filters)
            ->orderBy('student_profiles.full_name')
            ->orderBy('student_profiles.nis')
            ->paginate(20)
            ->withQueryString();
    }

    public function recapitulationStudents(array $filters): LengthAwarePaginator
    {
        return $this->recapStudentsQuery($filters)
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * @return array{
     *     total_students: int,
     *     active_placement_students: int,
     *     total_journals: int,
     *     approved_journals: int,
     *     total_attendance: int
     * }
     */
    public function recapitulationStats(array $filters): array
    {
        $students = $this->studentCohortQuery($filters);
        $studentIds = (clone $students)->select('student_profiles.id');
        $academicYear = $this->academicYearFor($filters);
        $placementQuery = StudentPlacement::query()
            ->whereIn('student_profile_id', $studentIds);
        $this->applyPlacementFilters($placementQuery, $filters);

        $journalCounts = $this->journalsForStudents($studentIds, $academicYear)
            ->select('status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $attendanceQuery = AttendanceRecord::query()
            ->whereIn('student_profile_id', $studentIds);
        $this->applyAttendancePlacementFilter($attendanceQuery, $filters);

        return [
            'total_students' => (int) (clone $students)->count(),
            'active_placement_students' => (int) (clone $placementQuery)
                ->where('status', 'active')
                ->distinct('student_profile_id')
                ->count('student_profile_id'),
            'total_journals' => (int) $journalCounts->sum(),
            'approved_journals' => (int) $journalCounts->get(StudentJournal::STATUS_APPROVED, 0),
            'total_attendance' => (int) $attendanceQuery->count(),
        ];
    }

    /**
     * @return array{
     *     student: StudentProfile,
     *     academic_year: ?AcademicYear,
     *     placement: ?StudentPlacement,
     *     period_start: ?string,
     *     period_end: ?string,
     *     attendance_summary: array{
     *         total_days: int,
     *         checked_in: int,
     *         completed: int,
     *         check_ins: int,
     *         check_outs: int,
     *         pending_corrections: int,
     *         permit_izin: int,
     *         permit_sakit: int
     *     },
     *     permit_days: Collection<int, array{
     *         student_profile_id: int,
     *         student_profile: ?StudentProfile,
     *         attendance_date: CarbonImmutable,
     *         type: string,
     *         permit: AttendancePermitRequest
     *     }>,
     *     journal_summary: array{
     *         total: int,
     *         draft: int,
     *         submitted: int,
     *         under_review: int,
     *         revision_required: int,
     *         approved: int
     *     },
     *     availability: array{identity: bool, placement: bool, attendance: bool, journal: bool},
     *     filters: array<string, mixed>
     * }
     */
    public function individualReport(StudentProfile $student, array $filters): array
    {
        $student->loadMissing([
            'user:id,name',
            'schoolClass:id,name,academic_year_id,wali_user_id',
            'schoolClass.academicYear:id,name,starts_on,ends_on',
            'schoolClass.wali:id,name',
        ]);
        $academicYear = $this->academicYearFor($filters);
        $placementQuery = $student->placements()->getQuery()
            ->with([
                'company:id,name,address',
                'academicYear:id,name,starts_on,ends_on',
                'schoolAdvisor:id,full_name',
            ]);
        $this->applyPlacementFilters($placementQuery, $filters);
        $placement = $placementQuery
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'completed' THEN 1 ELSE 2 END")
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->first();

        $periodStart = $placement?->starts_on?->toDateString() ?? $academicYear?->starts_on?->toDateString();
        $periodEnd = $placement?->ends_on?->toDateString() ?? $academicYear?->ends_on?->toDateString();
        $reportFilters = array_merge($filters, [
            'placement_id' => $placement?->getKey(),
            'student_profile_id' => $student->getKey(),
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'filters' => $filters,
        ]);

        $attendanceQuery = $this->individualAttendanceQuery($reportFilters);
        $attendanceCounts = (clone $attendanceQuery)
            ->toBase()
            ->reorder()
            ->select([])
            ->selectRaw('COUNT(*) AS total_days')
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) AS checked_in_count', ['checked_in'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) AS completed_count', ['completed'])
            ->selectRaw('COUNT(checked_in_at) AS check_ins')
            ->selectRaw('COUNT(checked_out_at) AS check_outs')
            ->first();
        $pendingCorrections = AttendanceCorrectionRequest::query()
            ->where('status', AttendanceCorrectionRequest::STATUS_PENDING)
            ->whereIn('attendance_record_id', (clone $attendanceQuery)->select('attendance_records.id'))
            ->count();
        $approvedPermits = AttendancePermitRequest::query()
            ->where('student_profile_id', $student->getKey())
            ->where('status', AttendancePermitRequest::STATUS_APPROVED)
            ->when($periodStart, fn (Builder $query, string $date): Builder => $query->whereDate('end_date', '>=', $date))
            ->when($periodEnd, fn (Builder $query, string $date): Builder => $query->whereDate('start_date', '<=', $date))
            ->with('studentProfile.user')
            ->get();
        $permitDays = $this->permitCalendar->expandApprovedPermits($approvedPermits, $periodStart, $periodEnd);

        if ($permitDays->isNotEmpty()) {
            $occupiedAttendanceDates = $attendanceQuery->pluck('attendance_date')
                ->map(fn (mixed $date): string => Carbon::parse($date)->toDateString())
                ->flip();
            $permitDays = $permitDays
                ->reject(fn (array $day): bool => $occupiedAttendanceDates->has($day['attendance_date']->toDateString()))
                ->values();
        }

        $journalCounts = $this->individualJournalsQuery($reportFilters)
            ->reorder()
            ->select('status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $journalTotal = (int) $journalCounts->sum();
        $attendanceTotal = (int) ($attendanceCounts->total_days ?? 0) + $permitDays->count();
        $studentName = $student->full_name ?: $student->user?->name;

        return [
            'student' => $student,
            'academic_year' => $academicYear,
            'placement' => $placement,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'placement_id' => $placement?->getKey(),
            'student_profile_id' => $student->getKey(),
            'attendance_summary' => [
                'total_days' => $attendanceTotal,
                'checked_in' => (int) ($attendanceCounts->checked_in_count ?? 0),
                'completed' => (int) ($attendanceCounts->completed_count ?? 0),
                'check_ins' => (int) ($attendanceCounts->check_ins ?? 0),
                'check_outs' => (int) ($attendanceCounts->check_outs ?? 0),
                'pending_corrections' => (int) $pendingCorrections,
                'permit_izin' => $permitDays->where('type', AttendancePermitRequest::TYPE_IZIN)->count(),
                'permit_sakit' => $permitDays->where('type', AttendancePermitRequest::TYPE_SAKIT)->count(),
            ],
            'permit_days' => $permitDays,
            'journal_summary' => [
                'total' => $journalTotal,
                'draft' => (int) $journalCounts->get(StudentJournal::STATUS_DRAFT, 0),
                'submitted' => (int) $journalCounts->get(StudentJournal::STATUS_SUBMITTED, 0),
                'under_review' => (int) $journalCounts->get(StudentJournal::STATUS_UNDER_REVIEW, 0),
                'revision_required' => (int) $journalCounts->get(StudentJournal::STATUS_REVISION_REQUIRED, 0),
                'approved' => (int) $journalCounts->get(StudentJournal::STATUS_APPROVED, 0),
            ],
            'availability' => [
                'identity' => filled($studentName) && filled($student->nis),
                'placement' => $placement !== null,
                'attendance' => $attendanceTotal > 0,
                'journal' => $journalTotal > 0,
            ],
            'filters' => $filters,
        ];
    }

    public function individualJournalsQuery(array $report): Builder
    {
        return $this->individualJournalsQueryForFilters($report)
            ->orderByDesc('activity_date')
            ->orderByDesc('id');
    }

    public function individualAttendanceQuery(array $report): Builder
    {
        $query = AttendanceRecord::query()
            ->where('student_profile_id', $report['student_profile_id'])
            ->withCount([
                'correctionRequests as pending_correction_requests_count' => fn (Builder $correction): Builder => $correction
                    ->where('status', AttendanceCorrectionRequest::STATUS_PENDING),
            ]);

        if ($report['placement_id'] !== null) {
            $query->where('student_placement_id', $report['placement_id']);
        } else {
            $query->whereHas('studentPlacement', fn (Builder $placement): Builder => $this->applyPlacementFilters($placement, $report['filters']));
        }

        return $query->orderByDesc('attendance_date')->orderByDesc('id');
    }

    public function recapStudentsQuery(array $filters): Builder
    {
        $academicYear = $this->academicYearFor($filters);

        return $this->studentListQuery($filters)
            ->withCount([
                'journals as report_journals_count' => fn (Builder $query): Builder => $this->applyJournalPeriod($query, $academicYear),
                'journals as report_draft_journals_count' => fn (Builder $query): Builder => $this->applyJournalPeriod($query, $academicYear)
                    ->where('status', StudentJournal::STATUS_DRAFT),
                'journals as report_submitted_journals_count' => fn (Builder $query): Builder => $this->applyJournalPeriod($query, $academicYear)
                    ->where('status', StudentJournal::STATUS_SUBMITTED),
                'journals as report_under_review_journals_count' => fn (Builder $query): Builder => $this->applyJournalPeriod($query, $academicYear)
                    ->where('status', StudentJournal::STATUS_UNDER_REVIEW),
                'journals as report_revision_required_journals_count' => fn (Builder $query): Builder => $this->applyJournalPeriod($query, $academicYear)
                    ->where('status', StudentJournal::STATUS_REVISION_REQUIRED),
                'journals as report_approved_journals_count' => fn (Builder $query): Builder => $this->applyJournalPeriod($query, $academicYear)
                    ->where('status', StudentJournal::STATUS_APPROVED),
                'attendanceRecords as report_attendance_count' => fn (Builder $query): Builder => $this->applyAttendancePlacementFilter($query, $filters),
                'attendanceRecords as report_checked_in_count' => fn (Builder $query): Builder => $this->applyAttendancePlacementFilter($query, $filters)
                    ->where('status', 'checked_in'),
                'attendanceRecords as report_completed_count' => fn (Builder $query): Builder => $this->applyAttendancePlacementFilter($query, $filters)
                    ->where('status', 'completed'),
                'attendanceRecords as report_pending_correction_records_count' => fn (Builder $query): Builder => $this->applyAttendancePlacementFilter($query, $filters)
                    ->whereHas('correctionRequests', fn (Builder $correction): Builder => $correction
                        ->where('status', AttendanceCorrectionRequest::STATUS_PENDING)),
            ])
            ->orderBy('student_profiles.full_name')
            ->orderBy('student_profiles.nis');
    }

    private function individualJournalsQueryForFilters(array $report): Builder
    {
        $query = StudentJournal::query()
            ->where('student_profile_id', $report['student_profile_id'])
            ->when($report['period_start'], fn (Builder $builder, string $date): Builder => $builder->whereDate('activity_date', '>=', $date))
            ->when($report['period_end'], fn (Builder $builder, string $date): Builder => $builder->whereDate('activity_date', '<=', $date));

        return $query;
    }

    private function studentListQuery(array $filters): Builder
    {
        return $this->studentCohortQuery($filters)
            ->with([
                'user:id,name',
                'schoolClass:id,name,academic_year_id,wali_user_id',
                'schoolClass.academicYear:id,name',
                'schoolClass.wali:id,name',
                'placements' => function ($placement) use ($filters): void {
                    $this->applyPlacementFilters($placement->getQuery(), $filters);
                    $placement
                        ->select([
                            'id',
                            'student_profile_id',
                            'company_id',
                            'academic_year_id',
                            'school_advisor_id',
                            'starts_on',
                            'ends_on',
                            'status',
                        ])
                        ->with([
                            'company:id,name',
                            'academicYear:id,name',
                            'schoolAdvisor:id,full_name',
                        ])
                        ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'completed' THEN 1 ELSE 2 END")
                        ->orderByDesc('starts_on')
                        ->orderByDesc('id');
                },
            ])
            ->select('student_profiles.*');
    }

    private function studentCohortQuery(array $filters): Builder
    {
        $academicYearId = $filters['academic_year_id'] ?? null;

        return StudentProfile::query()
            ->when($academicYearId, function (Builder $query, int|string $yearId): void {
                $query->where(function (Builder $cohort) use ($yearId): void {
                    $cohort->whereHas('schoolClass', fn (Builder $schoolClass): Builder => $schoolClass->where('academic_year_id', $yearId))
                        ->orWhereHas('placements', fn (Builder $placement): Builder => $placement->where('academic_year_id', $yearId));
                });
            })
            ->when($filters['class_id'] ?? null, fn (Builder $query, int|string $classId): Builder => $query->where('school_class_id', $classId))
            ->when(($filters['company_id'] ?? null) || ($filters['placement_status'] ?? null), function (Builder $query) use ($filters): void {
                $query->whereHas('placements', fn (Builder $placement): Builder => $this->applyPlacementFilters($placement, $filters));
            })
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $pattern = '%'.mb_strtolower(trim($search)).'%';
                $query->where(function (Builder $searchQuery) use ($pattern): void {
                    $searchQuery->whereRaw('LOWER(student_profiles.full_name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(student_profiles.nis) LIKE ?', [$pattern])
                        ->orWhereHas('user', fn (Builder $user): Builder => $user->whereRaw('LOWER(name) LIKE ?', [$pattern]));
                });
            });
    }

    private function applyPlacementFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['academic_year_id'] ?? null, fn (Builder $placement, int|string $yearId): Builder => $placement->where('academic_year_id', $yearId))
            ->when($filters['company_id'] ?? null, fn (Builder $placement, int|string $companyId): Builder => $placement->where('company_id', $companyId))
            ->when($filters['placement_status'] ?? null, fn (Builder $placement, string $status): Builder => $placement->where('status', $status));
    }

    private function applyAttendancePlacementFilter(Builder $query, array $filters): Builder
    {
        return $query->whereHas('studentPlacement', fn (Builder $placement): Builder => $this->applyPlacementFilters($placement, $filters));
    }

    private function journalsForStudents(Builder $studentIds, ?AcademicYear $academicYear): Builder
    {
        return StudentJournal::query()
            ->whereIn('student_profile_id', $studentIds)
            ->when($academicYear, fn (Builder $query): Builder => $this->applyJournalPeriod($query, $academicYear));
    }

    private function applyJournalPeriod(Builder $query, ?AcademicYear $academicYear): Builder
    {
        return $query
            ->when($academicYear, fn (Builder $builder): Builder => $builder->whereDate('activity_date', '>=', $academicYear->starts_on->toDateString())
                ->whereDate('activity_date', '<=', $academicYear->ends_on->toDateString()));
    }

    private function academicYearFor(array $filters): ?AcademicYear
    {
        $academicYearId = $filters['academic_year_id'] ?? null;

        return $academicYearId === null ? null : AcademicYear::query()->find($academicYearId);
    }
}
