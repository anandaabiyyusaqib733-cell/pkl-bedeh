<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendancePermitCalendarService;
use App\Modules\Companies\Models\Company;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceMonitoringController
{
    public function index(Request $request, AttendancePermitCalendarService $permitCalendar): View
    {
        Gate::authorize('viewAny', AttendancePermitRequest::class);

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'student' => ['nullable', 'string', 'max:100'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'status' => ['nullable', 'in:checked_in,completed'],
            'location_status' => ['nullable', 'in:pending,valid,invalid,manual_review'],
            'permit_type' => ['nullable', 'in:izin,sakit'],
            'permit_status' => ['nullable', 'in:pending,approved,rejected'],
        ]);

        $date = $filters['date'] ?? null;
        $dateFrom = $filters['date_from'] ?? $date;
        $dateTo = $filters['date_to'] ?? $date;
        $query = $this->filteredQuery($filters);
        $records = (clone $query)
            ->with(['studentProfile.user', 'studentProfile.schoolClass', 'studentPlacement.company'])
            ->orderByDesc('attendance_date')
            ->orderByDesc('checked_in_at')
            ->paginate(25)
            ->withQueryString();

        $statsQuery = $this->filteredQuery($filters);
        $totalStudents = $this->studentScope($filters)->count();
        $checkedIn = $statsQuery->clone()->whereNotNull('checked_in_at')->distinct('student_profile_id')->count('student_profile_id');
        $stats = [
            'total_students' => $totalStudents,
            'checked_in' => $checkedIn,
            'checked_out' => $statsQuery->clone()->whereNotNull('checked_out_at')->count(),
            'incomplete' => $statsQuery->clone()->where('status', 'checked_in')->count(),
            'not_checked_in' => max(0, $totalStudents - $checkedIn),
            'location_pending' => $statsQuery->clone()->where(function (Builder $q): void {
                $q->where('check_in_location_status', 'pending')->orWhere('check_out_location_status', 'pending');
            })->count(),
        ];
        $permitRequests = $this->filteredPermitQuery($filters, $dateFrom, $dateTo)
            ->with(['studentProfile.user', 'studentProfile.schoolClass', 'reviewer'])
            ->latest()
            ->paginate(15, ['*'], 'permit_page')
            ->withQueryString();
        $calendarFrom = $dateFrom ?? $dateTo ?? now(config('app.timezone'))->toDateString();
        $calendarTo = $dateTo ?? $dateFrom ?? now(config('app.timezone'))->toDateString();
        $permitDayFilters = $filters;
        unset($permitDayFilters['permit_status']);
        $permitDayRequests = $this->filteredPermitQuery($permitDayFilters, $calendarFrom, $calendarTo)
            ->where('status', AttendancePermitRequest::STATUS_APPROVED)
            ->with(['studentProfile.user', 'studentProfile.schoolClass'])
            ->get();
        $permitDays = $permitCalendar->expandApprovedPermits(
            $permitDayRequests,
            $calendarFrom,
            $calendarTo,
        );

        return view('attendance.monitoring.index', [
            'records' => $records,
            'permitRequests' => $permitRequests,
            'permitDays' => $permitDays,
            'stats' => $stats,
            'filters' => array_merge([
                'date' => $date,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'student' => null,
                'company_id' => null,
                'status' => null,
                'location_status' => null,
                'permit_type' => null,
                'permit_status' => null,
            ], $filters),
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(AttendanceRecord $attendance): View
    {
        $attendance->load(['studentProfile.user', 'studentProfile.schoolClass', 'studentPlacement.company']);
        $permitRequests = AttendancePermitRequest::query()
            ->with('reviewer')
            ->where('student_profile_id', $attendance->student_profile_id)
            ->whereDate('start_date', '<=', $attendance->attendance_date->toDateString())
            ->whereDate('end_date', '>=', $attendance->attendance_date->toDateString())
            ->latest()
            ->get();

        return view('attendance.monitoring.show', [
            'attendance' => $attendance,
            'permitRequests' => $permitRequests,
        ]);
    }

    private function filteredPermitQuery(array $filters, ?string $dateFrom, ?string $dateTo): Builder
    {
        return AttendancePermitRequest::query()
            ->when($dateFrom, fn (Builder $query, string $date) => $query->whereDate('end_date', '>=', $date))
            ->when($dateTo, fn (Builder $query, string $date) => $query->whereDate('start_date', '<=', $date))
            ->when($filters['student'] ?? null, function (Builder $query, string $student): void {
                $query->whereHas('studentProfile', fn (Builder $profile) => $profile
                    ->where('nis', 'like', '%'.$student.'%')
                    ->orWhere('full_name', 'like', '%'.$student.'%')
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', '%'.$student.'%')));
            })
            ->when($filters['company_id'] ?? null, fn (Builder $query, int $companyId) => $query->whereHas(
                'studentProfile.placements',
                fn (Builder $placement) => $placement->where('company_id', $companyId),
            ))
            ->when($filters['permit_type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['permit_status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
    }

    private function filteredQuery(array $filters): Builder
    {
        return AttendanceRecord::query()
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('attendance_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('attendance_date', '<=', $date))
            ->when($filters['student'] ?? null, function (Builder $q, string $student): void {
                $q->whereHas('studentProfile', fn (Builder $profile) => $profile
                    ->where('nis', 'like', '%'.$student.'%')
                    ->orWhere('full_name', 'like', '%'.$student.'%')
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', '%'.$student.'%')));
            })
            ->when($filters['company_id'] ?? null, fn (Builder $q, int $companyId) => $q->whereHas('studentPlacement', fn (Builder $placement) => $placement->where('company_id', $companyId)))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['location_status'] ?? null, function (Builder $q, string $status): void {
                $q->where(function (Builder $nested) use ($status): void {
                    $nested->where('check_in_location_status', $status)->orWhere('check_out_location_status', $status);
                });
            });
    }

    private function studentScope(array $filters): Builder
    {
        return StudentProfile::query()
            ->whereHas('placements', function (Builder $placement) use ($filters): void {
                $placement->where('status', 'active')
                    ->when($filters['company_id'] ?? null, fn (Builder $q, int $companyId) => $q->where('company_id', $companyId))
                    ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date))
                    ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date));
            })
            ->when($filters['student'] ?? null, function (Builder $q, string $student): void {
                $q->where(function (Builder $search) use ($student): void {
                    $search->where('nis', 'like', '%'.$student.'%')
                        ->orWhere('full_name', 'like', '%'.$student.'%')
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', '%'.$student.'%'));
                });
            });
    }
}
