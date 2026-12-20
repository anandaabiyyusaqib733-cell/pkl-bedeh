@extends('layouts.student')

@section('title', 'Jurnal Kegiatan | PKL BEDEH')

@section('content')
    @php
        $calendarQuery = array_merge($listFilters, [
            'view' => 'calendar',
            'month' => $calendarMonth->format('Y-m'),
            'selected_date' => $selectedDate->toDateString(),
        ]);
        $listQuery = array_merge($listFilters, [
            'view' => 'list',
            'month' => $calendarMonth->format('Y-m'),
            'selected_date' => $selectedDate->toDateString(),
        ]);
        $previousMonthQuery = array_merge($listFilters, [
            'view' => 'calendar',
            'month' => $previousMonth->format('Y-m'),
            'selected_date' => $dateForMonthNavigation($previousMonth),
        ]);
        $nextMonthQuery = array_merge($listFilters, [
            'view' => 'calendar',
            'month' => $nextMonth->format('Y-m'),
            'selected_date' => $dateForMonthNavigation($nextMonth),
        ]);
        $todayQuery = array_merge($listFilters, [
            'view' => 'calendar',
            'month' => substr($todayDate, 0, 7),
            'selected_date' => $todayDate,
        ]);
        $resetQuery = [
            'view' => 'list',
            'month' => $calendarMonth->format('Y-m'),
            'selected_date' => $selectedDate->toDateString(),
        ];
        $statusBadgeClasses = [
            \App\Modules\Journal\Models\StudentJournal::STATUS_DRAFT => 'bg-slate-100 text-slate-700',
            \App\Modules\Journal\Models\StudentJournal::STATUS_SUBMITTED => 'bg-teal-50 text-teal-700',
            \App\Modules\Journal\Models\StudentJournal::STATUS_UNDER_REVIEW => 'bg-blue-50 text-blue-700',
            \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED => 'bg-amber-50 text-amber-800',
            \App\Modules\Journal\Models\StudentJournal::STATUS_APPROVED => 'bg-emerald-50 text-emerald-800',
        ];
    @endphp

    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-muted">Catatan kegiatan PKL</p>
                <h1 class="mt-1 text-3xl font-semibold">Jurnal Kegiatan</h1>
                <p class="mt-2 text-sm text-muted">Dokumentasikan kegiatan dan kompetensi yang diperoleh.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <nav aria-label="Tampilan jurnal" class="inline-flex rounded-lg border border-ink-950/10 bg-paper p-1">
                    <a href="{{ route('student.journals.index', $calendarQuery) }}"
                        @if ($viewMode === 'calendar') aria-current="page" @endif
                        @class([
                            'rounded-md px-3 py-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600',
                            'bg-white text-ink-950 shadow-sm' => $viewMode === 'calendar',
                            'text-muted hover:text-ink-950' => $viewMode !== 'calendar',
                        ])>Kalender</a>
                    <a href="{{ route('student.journals.index', $listQuery) }}"
                        @if ($viewMode === 'list') aria-current="page" @endif
                        @class([
                            'rounded-md px-3 py-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600',
                            'bg-white text-ink-950 shadow-sm' => $viewMode === 'list',
                            'text-muted hover:text-ink-950' => $viewMode !== 'list',
                        ])>Daftar</a>
                </nav>
                <a href="{{ $viewMode === 'calendar' ? route('student.journals.create', ['activity_date' => $selectedDate->toDateString()]) : route('student.journals.create') }}"
                    class="rounded-lg bg-ink-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    Tambah Jurnal
                </a>
            </div>
        </header>

        @if ($viewMode === 'calendar')
            <section class="rounded-xl border border-ink-950/10 bg-white p-4 sm:p-6" aria-label="Kalender jurnal">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center justify-between gap-2 sm:justify-start">
                        <a href="{{ route('student.journals.index', $previousMonthQuery) }}"
                            aria-label="Bulan sebelumnya"
                            class="inline-flex size-10 items-center justify-center rounded-lg border border-ink-950/15 text-lg font-semibold hover:border-teal-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            <span aria-hidden="true">&larr;</span>
                        </a>
                        <h2 class="min-w-36 text-center text-lg font-semibold sm:min-w-44">{{ $calendarMonthLabel }}</h2>
                        <a href="{{ route('student.journals.index', $nextMonthQuery) }}"
                            aria-label="Bulan berikutnya"
                            class="inline-flex size-10 items-center justify-center rounded-lg border border-ink-950/15 text-lg font-semibold hover:border-teal-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                    <a href="{{ route('student.journals.index', $todayQuery) }}"
                        class="self-start rounded-lg border border-ink-950/15 px-3 py-2 text-sm font-semibold text-ink-800 hover:border-teal-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 sm:self-auto">
                        Bulan ini
                    </a>
                </div>

                <ul aria-label="Legenda status jurnal" class="mt-5 flex flex-wrap gap-x-4 gap-y-2 text-xs text-muted">
                    @foreach (\App\Modules\Journal\Models\StudentJournal::STATUSES as $status)
                        <li class="inline-flex items-center gap-2">
                            <span aria-hidden="true" class="size-2.5 rounded-full {{ $statusMarkerClasses[$status] }}"></span>
                            {{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$status] }}
                        </li>
                    @endforeach
                </ul>

                <div class="mt-5 grid grid-cols-7 gap-1 text-center text-xs font-semibold text-muted sm:gap-2" aria-hidden="true">
                    @foreach ($weekdays as $weekday)
                        <div class="py-2">{{ $weekday }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 gap-1 sm:gap-2" role="group" aria-label="Tanggal pada {{ $calendarMonthLabel }}">
                    @foreach ($calendarCells as $cell)
                        @if ($cell === null)
                            <div aria-hidden="true" class="min-h-16 rounded-lg sm:min-h-20"></div>
                        @else
                            <a href="{{ route('student.journals.index', array_merge($listFilters, [
                                'view' => 'calendar',
                                'month' => $calendarMonth->format('Y-m'),
                                'selected_date' => $cell['date'],
                            ])) }}"
                                aria-label="{{ $cell['accessible_label'] }}"
                                @if ($cell['is_selected']) aria-current="date" @endif
                                @class([
                                    'min-h-16 min-w-0 rounded-lg border p-1 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 sm:min-h-20 sm:p-2',
                                    'border-teal-600 bg-teal-50' => $cell['is_selected'],
                                    'border-ink-950/10 bg-white hover:border-teal-400' => ! $cell['is_selected'],
                                ])>
                                <span class="text-sm font-semibold">{{ $cell['day'] }}</span>
                                @if ($cell['journals_count'] > 0)
                                    <div aria-hidden="true" class="mt-1 flex min-h-2 flex-wrap items-center gap-1">
                                        @foreach (\App\Modules\Journal\Models\StudentJournal::STATUSES as $status)
                                            @php($statusCount = $cell['status_counts']->get($status, 0))
                                            @for ($marker = 0; $marker < min($statusCount, 3); $marker++)
                                                <span class="size-2 rounded-full {{ $statusMarkerClasses[$status] }}"></span>
                                            @endfor
                                            @if ($statusCount > 3)
                                                <span class="text-[10px] leading-none">+{{ $statusCount - 3 }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                    <span class="mt-1 block truncate text-[10px] leading-4 text-muted sm:text-xs">
                                        {{ $cell['journals_count'] }} jurnal
                                    </span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                </div>

                <section class="mt-6 border-t border-ink-950/10 pt-5" aria-live="polite" aria-label="Jurnal pada tanggal terpilih">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm text-muted">{{ $selectedDateLabel }}</p>
                            <h3 class="mt-1 text-lg font-semibold">Jurnal pada tanggal terpilih</h3>
                        </div>
                        <a href="{{ route('student.journals.create', ['activity_date' => $selectedDate->toDateString()]) }}"
                            class="rounded-lg bg-ink-950 px-3 py-2 text-sm font-semibold text-white hover:bg-ink-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            Tambah Jurnal
                        </a>
                    </div>

                    @if ($selectedJournals->isNotEmpty())
                        <ul class="mt-4 grid gap-2">
                            @foreach ($selectedJournals as $journal)
                                <li>
                                    <a href="{{ route('student.journals.show', $journal) }}"
                                        class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-ink-950/10 px-4 py-3 hover:border-teal-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                                        <span class="break-words font-semibold text-teal-700">{{ $journal->title }}</span>
                                        <span @class([
                                            'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                            $statusBadgeClasses[$journal->status] ?? 'bg-slate-100 text-slate-700',
                                        ])>{{ $journal->statusLabel() }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="mt-4 rounded-lg bg-paper p-4">
                            <p class="font-semibold">Belum ada jurnal pada tanggal ini.</p>
                            <p class="mt-1 text-sm text-muted">Tambahkan catatan kegiatan untuk tanggal terpilih atau pilih tanggal lain.</p>
                        </div>
                    @endif
                </section>
            </section>
        @else
            <section aria-label="Ringkasan status jurnal" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach (\App\Modules\Journal\Models\StudentJournal::STATUSES as $status)
                    <div class="rounded-xl border border-ink-950/10 bg-white p-4">
                        <p class="text-xs font-medium text-muted">{{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$status] }}</p>
                        <p class="mt-1 text-2xl font-semibold">{{ $counts[$status] ?? 0 }}</p>
                    </div>
                @endforeach
            </section>

            <form action="{{ route('student.journals.index') }}" method="GET" class="grid gap-3 rounded-xl border border-ink-950/10 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
                <input type="hidden" name="view" value="list">
                <input type="hidden" name="month" value="{{ $calendarMonth->format('Y-m') }}">
                <input type="hidden" name="selected_date" value="{{ $selectedDate->toDateString() }}">
                <label class="text-sm font-medium">
                    Cari judul
                    <input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="160" placeholder="Cari kegiatan" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
                </label>
                <label class="text-sm font-medium">
                    Status
                    <select name="status" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
                        <option value="">Semua status</option>
                        @foreach (\App\Modules\Journal\Models\StudentJournal::STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                                {{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$status] }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-medium">
                    Tanggal kegiatan
                    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
                </label>
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-ink-950 px-4 py-2 font-semibold text-white hover:bg-ink-800">Terapkan</button>
                    <a href="{{ route('student.journals.index', $resetQuery) }}" class="rounded-lg border border-ink-950/15 px-4 py-2 font-semibold text-ink-800">Reset</a>
                </div>
            </form>

            <section aria-label="Daftar jurnal kegiatan" class="grid gap-3 md:hidden">
                @forelse ($journals as $journal)
                    <article class="grid gap-3 rounded-xl border border-ink-950/10 bg-white p-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm text-muted">{{ $journal->activity_date->format('d-m-Y') }}</p>
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                $statusBadgeClasses[$journal->status] ?? 'bg-slate-100 text-slate-700',
                            ])>{{ $journal->statusLabel() }}</span>
                        </div>
                        <a class="break-words font-semibold text-teal-700 hover:text-teal-900" href="{{ route('student.journals.show', $journal) }}">
                            {{ $journal->title }}
                        </a>
                        <p class="text-xs text-muted">Diperbarui {{ $journal->updated_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</p>
                    </article>
                @empty
                    <div class="rounded-xl border border-ink-950/10 bg-white px-5 py-12 text-center">
                        <p class="font-semibold">Belum ada jurnal yang cocok.</p>
                        <p class="mt-1 text-sm text-muted">Coba ubah filter atau tambahkan catatan kegiatan pertama Anda.</p>
                    </div>
                @endforelse
            </section>

            <section class="hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white md:block">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[42rem] text-left text-sm">
                        <caption class="sr-only">Daftar jurnal kegiatan milik Anda</caption>
                        <thead class="border-b border-ink-950/10 text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
                                <th scope="col" class="px-5 py-3 font-medium">Kegiatan</th>
                                <th scope="col" class="px-5 py-3 font-medium">Status</th>
                                <th scope="col" class="px-5 py-3 font-medium">Diperbarui</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-950/5">
                            @forelse ($journals as $journal)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4">{{ $journal->activity_date->format('d-m-Y') }}</td>
                                    <td class="px-5 py-4">
                                        <a class="font-semibold text-teal-700 hover:text-teal-900" href="{{ route('student.journals.show', $journal) }}">
                                            {{ $journal->title }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                            $statusBadgeClasses[$journal->status] ?? 'bg-slate-100 text-slate-700',
                                        ])>{{ $journal->statusLabel() }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-muted">{{ $journal->updated_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-12 text-center">
                                        <p class="font-semibold">Belum ada jurnal yang cocok.</p>
                                        <p class="mt-1 text-sm text-muted">Coba ubah filter atau tambahkan catatan kegiatan pertama Anda.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($journals->hasPages())
                    <div class="border-t border-ink-950/10 p-4">{{ $journals->links() }}</div>
                @endif
            </section>
        @endif
    </div>
@endsection
