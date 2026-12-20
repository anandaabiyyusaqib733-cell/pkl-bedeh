<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Http\Requests\StoreAttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceAuditEvent;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendanceCorrectionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceCorrectionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->authenticatedUser($request);
        $isStudent = ! $user->hasAnyRole('admin', 'wali_kelas');
        $profile = $isStudent ? $user->studentProfile()->first() : null;
        abort_if($isStudent && ! $profile, 403);

        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected,stale'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $corrections = AttendanceCorrectionRequest::query()
            ->with([
                'attendanceRecord.studentProfile.user',
                'requester',
                'reviewer',
            ])
            ->when($isStudent, fn (Builder $query) => $query->whereHas(
                'attendanceRecord.studentProfile',
                fn (Builder $profileQuery) => $profileQuery->where('user_id', $user->getKey()),
            ))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('submitted_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('submitted_at', '<=', $date))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('attendance.corrections.index', [
            'corrections' => $corrections,
            'filters' => array_merge(['status' => null, 'date_from' => null, 'date_to' => null], $filters),
            'isStudent' => $isStudent,
            'user' => $user,
            'profile' => $profile,
        ]);
    }

    public function create(Request $request, AttendanceRecord $attendance): View
    {
        Gate::authorize('create', [AttendanceCorrectionRequest::class, $attendance]);

        $user = $this->authenticatedUser($request);
        $isStudent = ! $user->hasAnyRole('admin', 'wali_kelas');
        $profile = $isStudent ? $user->studentProfile()->firstOrFail() : null;
        $attendance->load(['studentProfile.user', 'studentPlacement.company']);

        return view('attendance.corrections.create', [
            'attendance' => $attendance,
            'isStudent' => $isStudent,
            'user' => $user,
            'profile' => $profile,
        ]);
    }

    public function store(
        StoreAttendanceCorrectionRequest $request,
        AttendanceRecord $attendance,
        AttendanceCorrectionService $service,
    ): RedirectResponse {
        $data = $request->validated();
        $user = $this->authenticatedUser($request);
        $correction = $service->submit(
            $user,
            $attendance,
            $data['field'],
            $data['value'],
            $data['reason'],
            $data['reference'] ?? null,
        );

        if ($request->routeIs('student.*')) {
            return redirect()
                ->route('student.attendance.corrections.index')
                ->with('status', 'Permintaan koreksi berhasil diajukan.');
        }

        return redirect()
            ->route('monitoring.attendance.corrections.show', $correction)
            ->with('status', 'Permintaan koreksi berhasil diajukan.');
    }

    public function show(Request $request, AttendanceCorrectionRequest $correction): View
    {
        Gate::authorize('view', $correction);

        $user = $this->authenticatedUser($request);
        $isStudent = ! $user->hasAnyRole('admin', 'wali_kelas');
        $profile = $isStudent ? $user->studentProfile()->firstOrFail() : null;

        $correction->load([
            'attendanceRecord.studentProfile.user',
            'attendanceRecord.studentPlacement.company',
            'requester',
            'reviewer',
            'auditEvents',
        ]);
        $correction->setRelation(
            'auditEvents',
            $correction->auditEvents()->with('actor')->orderBy('occurred_at')->orderBy('id')->get(),
        );

        return view('attendance.corrections.show', [
            'correction' => $correction,
            'isStudent' => $isStudent,
            'user' => $user,
            'profile' => $profile,
        ]);
    }

    public function approve(
        Request $request,
        AttendanceCorrectionRequest $correction,
        AttendanceCorrectionService $service,
    ): RedirectResponse {
        Gate::authorize('review', $correction);
        $data = $this->validatedReviewNote($request, required: false);
        $applied = $service->approve($this->authenticatedUser($request), $correction, $data['review_note'] ?? null);

        return redirect()
            ->route('monitoring.attendance.corrections.show', $correction)
            ->with('status', $applied
                ? 'Permintaan disetujui dan koreksi diterapkan.'
                : 'Permintaan kedaluwarsa karena data presensi berubah. Ajukan koreksi baru.');
    }

    public function reject(
        Request $request,
        AttendanceCorrectionRequest $correction,
        AttendanceCorrectionService $service,
    ): RedirectResponse {
        Gate::authorize('review', $correction);
        $data = $this->validatedReviewNote($request, required: true);
        $service->reject($this->authenticatedUser($request), $correction, $data['review_note']);

        return redirect()
            ->route('monitoring.attendance.corrections.show', $correction)
            ->with('status', 'Permintaan koreksi ditolak.');
    }

    public function audit(Request $request, AttendanceRecord $attendance): View
    {
        Gate::authorize('view-attendance-audit', $attendance);

        $attendance->load(['studentProfile.user', 'studentPlacement.company']);
        $events = AttendanceAuditEvent::query()
            ->with(['actor', 'correctionRequest.requester'])
            ->where('attendance_record_id', $attendance->getKey())
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(25);

        $user = $this->authenticatedUser($request);
        $isStudent = ! $user->hasAnyRole('admin', 'wali_kelas');
        $profile = $isStudent ? $user->studentProfile()->firstOrFail() : null;

        return view('attendance.corrections.audit', [
            'attendance' => $attendance,
            'events' => $events,
            'isStudent' => $isStudent,
            'user' => $user,
            'profile' => $profile,
        ]);
    }

    /**
     * @return array{review_note?: string|null}
     */
    private function validatedReviewNote(Request $request, bool $required): array
    {
        $data = $request->validate([
            'review_note' => [$required ? 'required' : 'nullable', 'string', 'max:2000'],
        ]);
        $unexpected = array_diff(array_keys($request->except(['_token', '_method'])), ['review_note']);

        if ($unexpected !== []) {
            throw ValidationException::withMessages([
                'review_note' => 'Permintaan memuat kolom yang tidak diizinkan.',
            ]);
        }

        return $data;
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
