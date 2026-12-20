<?php

namespace App\Modules\Journal\Http\Controllers;

use App\Modules\Journal\Http\Requests\JournalListRequest;
use App\Modules\Journal\Http\Requests\SaveStudentJournalRequest;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Journal\Services\StudentJournalService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentJournalController
{
    public function index(JournalListRequest $request): View
    {
        $profile = $request->user()->studentProfile()->firstOrFail();
        $filters = $request->validated();
        $timezone = config('app.timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $monthValue = $filters['month'] ?? (isset($filters['selected_date'])
            ? substr($filters['selected_date'], 0, 7)
            : $today->format('Y-m'));
        $month = CarbonImmutable::parse($monthValue.'-01', $timezone)->startOfMonth();
        $selectedDate = isset($filters['selected_date'])
            ? CarbonImmutable::parse($filters['selected_date'], $timezone)
            : ($month->format('Y-m') === $today->format('Y-m') ? $today : $month);
        $viewMode = $filters['view'] ?? 'calendar';
        $listFilters = array_intersect_key($filters, array_flip(['q', 'status', 'date']));
        $calendarJournals = collect();
        $calendarCells = [];
        $selectedJournals = collect();
        $journals = null;
        $counts = collect();
        $monthNames = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        if ($viewMode === 'calendar') {
            $calendarJournals = $profile->journals()
                ->whereBetween('activity_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
                ->orderBy('activity_date')
                ->orderBy('id')
                ->get(['id', 'activity_date', 'title', 'status']);

            $journalsByDate = $calendarJournals->groupBy(
                fn (StudentJournal $journal): string => $journal->activity_date->format('Y-m-d'),
            );
            $selectedJournals = $journalsByDate->get($selectedDate->toDateString(), collect());
            $leadingEmptyDays = $month->dayOfWeekIso - 1;
            $totalCells = (int) (ceil(($leadingEmptyDays + $month->daysInMonth) / 7) * 7);

            for ($cellIndex = 0; $cellIndex < $totalCells; $cellIndex++) {
                $dayNumber = $cellIndex - $leadingEmptyDays + 1;

                if ($dayNumber < 1 || $dayNumber > $month->daysInMonth) {
                    $calendarCells[] = null;

                    continue;
                }

                $date = $month->setDay($dayNumber);
                $dateJournals = $journalsByDate->get($date->toDateString(), collect());
                $statusCounts = $dateJournals->countBy('status');
                $statusSummary = [];

                foreach (StudentJournal::STATUSES as $status) {
                    $count = $statusCounts->get($status, 0);

                    if ($count > 0) {
                        $statusSummary[] = StudentJournal::STATUS_LABELS[$status].' ('.$count.')';
                    }
                }

                $accessibleLabel = 'Tanggal '.$dayNumber.' '.$monthNames[$month->month].' '.$month->year;
                $accessibleLabel .= $dateJournals->isEmpty()
                    ? ', tidak ada jurnal'
                    : ', '.$dateJournals->count().' jurnal. Status: '.implode(', ', $statusSummary);

                $calendarCells[] = [
                    'day' => $dayNumber,
                    'date' => $date->toDateString(),
                    'journals_count' => $dateJournals->count(),
                    'status_counts' => $statusCounts,
                    'accessible_label' => $accessibleLabel,
                    'is_selected' => $date->isSameDay($selectedDate),
                ];
            }
        } else {
            $journals = $profile->journals()
                ->when($filters['q'] ?? null, fn ($query, $value) => $query->where('title', 'like', '%'.$value.'%'))
                ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
                ->when($filters['date'] ?? null, fn ($query, $value) => $query->whereDate('activity_date', $value))
                ->latest('activity_date')
                ->latest('id')
                ->paginate(10)
                ->withQueryString();

            $counts = $profile->journals()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');
        }

        $previousMonth = $month->subMonth();
        $nextMonth = $month->addMonth();
        $dateForMonthNavigation = fn (CarbonImmutable $targetMonth): string => $targetMonth
            ->setDay(min($selectedDate->day, $targetMonth->daysInMonth))
            ->toDateString();
        $weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $weekdayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $selectedDateLabel = $weekdayNames[$selectedDate->dayOfWeekIso - 1]
            .' '.$selectedDate->day
            .' '.$monthNames[$selectedDate->month]
            .' '.$selectedDate->year;

        return view('student.journals.index', [
            'user' => $request->user(),
            'profile' => $profile,
            'journals' => $journals,
            'counts' => $counts,
            'filters' => $filters,
            'listFilters' => $listFilters,
            'viewMode' => $viewMode,
            'calendarMonth' => $month,
            'calendarMonthLabel' => $monthNames[$month->month].' '.$month->year,
            'calendarCells' => $calendarCells,
            'calendarJournals' => $calendarJournals,
            'selectedDate' => $selectedDate,
            'selectedDateLabel' => $selectedDateLabel,
            'todayDate' => $today->toDateString(),
            'selectedJournals' => $selectedJournals,
            'previousMonth' => $previousMonth,
            'nextMonth' => $nextMonth,
            'dateForMonthNavigation' => $dateForMonthNavigation,
            'weekdays' => $weekdays,
            'statusMarkerClasses' => [
                StudentJournal::STATUS_DRAFT => 'bg-slate-400',
                StudentJournal::STATUS_SUBMITTED => 'bg-teal-500',
                StudentJournal::STATUS_UNDER_REVIEW => 'bg-blue-500',
                StudentJournal::STATUS_REVISION_REQUIRED => 'bg-amber-500',
                StudentJournal::STATUS_APPROVED => 'bg-emerald-500',
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', StudentJournal::class);

        return view('student.journals.form', [
            'user' => $request->user(),
            'profile' => $request->user()->studentProfile()->firstOrFail(),
            'journal' => null,
            'latestRevision' => null,
            'initialDate' => $request->validate(['activity_date' => ['nullable', 'date_format:Y-m-d']])['activity_date'] ?? null,
        ]);
    }

    public function store(SaveStudentJournalRequest $request, StudentJournalService $service): RedirectResponse
    {
        $profile = $request->user()->studentProfile()->firstOrFail();
        $data = $request->validated();
        $intent = $data['_intent'] ?? 'draft';
        unset($data['_intent'], $data['photo']);

        $journal = $service->save($profile, $data, $request->file('photo'));
        if ($intent === 'submit') {
            $journal = $service->submit($request->user(), $journal);
        }

        $message = $intent === 'submit'
            ? 'Jurnal berhasil dikirim.'
            : 'Jurnal berhasil disimpan sebagai draft.';

        return redirect()->route('student.journals.show', $journal)->with('status', $message);
    }

    public function show(Request $request, StudentJournal $journal): View
    {
        Gate::authorize('view', $journal);
        $journal->loadMissing(['studentProfile.user', 'statusHistories.actor']);
        $latestRevision = $journal->statusHistories
            ->where('to_status', StudentJournal::STATUS_REVISION_REQUIRED)
            ->last();

        return view('student.journals.show', [
            'user' => $request->user(),
            'profile' => $request->user()->studentProfile,
            'journal' => $journal,
            'latestRevision' => $latestRevision,
        ]);
    }

    public function edit(Request $request, StudentJournal $journal): View
    {
        Gate::authorize('update', $journal);
        $journal->loadMissing('statusHistories.actor');
        $latestRevision = $journal->statusHistories
            ->where('to_status', StudentJournal::STATUS_REVISION_REQUIRED)
            ->last();

        return view('student.journals.form', [
            'user' => $request->user(),
            'profile' => $request->user()->studentProfile,
            'journal' => $journal,
            'latestRevision' => $latestRevision,
        ]);
    }

    public function update(
        SaveStudentJournalRequest $request,
        StudentJournal $journal,
        StudentJournalService $service,
    ): RedirectResponse {
        $wasRevisionRequired = $journal->status === StudentJournal::STATUS_REVISION_REQUIRED;
        $data = $request->validated();
        $intent = $data['_intent'] ?? 'draft';
        unset($data['_intent'], $data['photo']);

        $journal = $service->save($journal->studentProfile, $data, $request->file('photo'), $journal);
        if ($intent === 'submit') {
            $journal = $service->submit($request->user(), $journal);
        }

        $message = $intent === 'submit'
            ? ($wasRevisionRequired ? 'Jurnal berhasil dikirim ulang.' : 'Jurnal berhasil dikirim.')
            : 'Jurnal berhasil diperbarui.';

        return redirect()->route('student.journals.show', $journal)->with('status', $message);
    }

    public function submit(Request $request, StudentJournal $journal, StudentJournalService $service): RedirectResponse
    {
        Gate::authorize('submit', $journal);
        $wasRevisionRequired = $journal->status === StudentJournal::STATUS_REVISION_REQUIRED;
        $service->submit($request->user(), $journal);

        $message = $wasRevisionRequired
            ? 'Jurnal berhasil dikirim ulang.'
            : 'Jurnal berhasil dikirim.';

        return redirect()->route('student.journals.show', $journal)->with('status', $message);
    }

    public function photo(StudentJournal $journal): BinaryFileResponse
    {
        Gate::authorize('view', $journal);
        abort_unless($journal->photo_path && Storage::disk('local')->exists($journal->photo_path), 404);

        return response()->file(Storage::disk('local')->path($journal->photo_path));
    }
}
