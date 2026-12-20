<?php

namespace App\Modules\Journal\Http\Controllers;

use App\Modules\Attendance\Services\CompanyLocationResolver;
use App\Modules\Journal\Http\Requests\JournalListRequest;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Journal\Services\StudentJournalService;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class JournalMonitoringController
{
    public function index(JournalListRequest $request): View
    {
        $filters = array_merge([
            'student' => null,
            'student_profile_id' => null,
            'class_id' => null,
            'date' => null,
            'date_from' => null,
            'date_to' => null,
            'status' => null,
            'q' => null,
        ], array_intersect_key($request->validated(), array_flip([
            'student',
            'student_profile_id',
            'class_id',
            'date',
            'date_from',
            'date_to',
            'status',
            'q',
        ])));
        $actor = $request->user();
        $isAdmin = $actor->isRole('admin');
        $homeroomClassId = $isAdmin ? null : $actor->homeroomClass()->value('id');
        abort_if(! $isAdmin && $homeroomClassId === null, 403);

        $studentProfilesQuery = StudentProfile::query()
            ->when(! $isAdmin, fn (Builder $query): Builder => $query->where('school_class_id', $homeroomClassId))
            ->when($filters['class_id'], fn (Builder $query, int|string $classId): Builder => $query->where('school_class_id', $classId))
            ->when($filters['student_profile_id'], fn (Builder $query, int|string $studentProfileId): Builder => $query->whereKey($studentProfileId))
            ->when($filters['student'], function (Builder $query, string $search): Builder {
                $pattern = '%'.$search.'%';

                return $query->where(function (Builder $searchQuery) use ($pattern): void {
                    $searchQuery->where('nis', 'like', $pattern)
                        ->orWhere('full_name', 'like', $pattern)
                        ->orWhereHas('user', fn (Builder $userQuery): Builder => $userQuery->where('name', 'like', $pattern));
                });
            });

        $journalQuery = StudentJournal::query()
            ->whereIn('student_profile_id', (clone $studentProfilesQuery)->select('id'))
            ->when($filters['q'], fn (Builder $query, string $title): Builder => $query->where('title', 'like', '%'.$title.'%'))
            ->when($filters['status'], fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['date'], fn (Builder $query, string $date): Builder => $query->whereDate('activity_date', $date))
            ->when($filters['date_from'], fn (Builder $query, string $date): Builder => $query->whereDate('activity_date', '>=', $date))
            ->when($filters['date_to'], fn (Builder $query, string $date): Builder => $query->whereDate('activity_date', '<=', $date));

        $statusCounts = (clone $journalQuery)
            ->select('status')
            ->selectRaw('count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $stats = [
            'total' => (int) $statusCounts->sum(),
            'draft' => (int) $statusCounts->get(StudentJournal::STATUS_DRAFT, 0),
            'waiting_review' => (int) $statusCounts->get(StudentJournal::STATUS_SUBMITTED, 0)
                + (int) $statusCounts->get(StudentJournal::STATUS_UNDER_REVIEW, 0),
            'revision_required' => (int) $statusCounts->get(StudentJournal::STATUS_REVISION_REQUIRED, 0),
            'approved' => (int) $statusCounts->get(StudentJournal::STATUS_APPROVED, 0),
        ];

        $journals = (clone $journalQuery)
            ->select(['id', 'student_profile_id', 'activity_date', 'title', 'status', 'created_at', 'updated_at'])
            ->with([
                'studentProfile:id,user_id,nis,school_class_id',
                'studentProfile.user:id,name',
                'studentProfile.schoolClass:id,name',
            ])
            ->latest('activity_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $classQuery = SchoolClass::query();
        if (! $isAdmin) {
            $classQuery->whereKey($homeroomClassId);
        }

        return view('journal.monitoring.index', [
            'journals' => $journals,
            'stats' => $stats,
            'classes' => $classQuery->orderBy('name')->get(['id', 'name']),
            'students' => StudentProfile::query()
                ->when(! $isAdmin, fn (Builder $query): Builder => $query->where('school_class_id', $homeroomClassId))
                ->when($filters['class_id'], fn (Builder $query, int|string $classId): Builder => $query->where('school_class_id', $classId))
                ->with('user:id,name')
                ->orderBy('full_name')
                ->get(['id', 'user_id', 'school_class_id', 'nis', 'full_name']),
            'filters' => $filters,
        ]);
    }

    public function show(StudentJournal $journal, CompanyLocationResolver $companyLocationResolver): View
    {
        Gate::authorize('view', $journal);
        $journal->loadMissing([
            'studentProfile.user',
            'studentProfile.schoolClass',
            'statusHistories.actor',
        ]);
        $placement = $companyLocationResolver->activePlacementFor(
            $journal->studentProfile,
            $journal->activity_date,
        );

        return view('journal.monitoring.show', [
            'journal' => $journal,
            'placement' => $placement,
            'canReview' => Gate::allows('review', $journal),
        ]);
    }

    public function approve(
        Request $request,
        StudentJournal $journal,
        StudentJournalService $service,
    ): RedirectResponse {
        $service->approve($request->user(), $journal);

        return redirect()->route('monitoring.journals.show', $journal)
            ->with('status', 'Jurnal berhasil disetujui.');
    }

    public function requestRevision(
        Request $request,
        StudentJournal $journal,
        StudentJournalService $service,
    ): RedirectResponse {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ], [
            'note.required' => 'Catatan revisi wajib diisi.',
            'note.max' => 'Catatan revisi maksimal 2.000 karakter.',
        ]);
        $service->requestRevision($request->user(), $journal, $data['note']);

        return redirect()->route('monitoring.journals.show', $journal)
            ->with('status', 'Permintaan revisi berhasil dikirim kepada siswa.');
    }

    public function photo(StudentJournal $journal): BinaryFileResponse
    {
        Gate::authorize('view', $journal);
        abort_unless($journal->photo_path && Storage::disk('local')->exists($journal->photo_path), 404);

        return response()->file(Storage::disk('local')->path($journal->photo_path));
    }
}
