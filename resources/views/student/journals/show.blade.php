@extends('layouts.student')

@section('title', 'Detail Jurnal | PKL BEDEH')

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <a href="{{ route('student.journals.index') }}" class="text-sm font-semibold text-teal-700 hover:text-teal-900">← Kembali ke jurnal</a>

        @if (session('status'))
            <p role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        <article class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted">{{ $journal->activity_date->format('d-m-Y') }}</p>
                <span @class([
                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                    'bg-slate-100 text-slate-700' => $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_DRAFT,
                    'bg-blue-50 text-blue-700' => $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_SUBMITTED,
                    'bg-amber-50 text-amber-800' => $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_UNDER_REVIEW,
                    'bg-orange-50 text-orange-800' => $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED,
                    'bg-emerald-50 text-emerald-800' => $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_APPROVED,
                ])>{{ $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED ? 'Memerlukan Revisi' : $journal->statusLabel() }}</span>
            </div>

            <h1 class="mt-3 text-3xl font-semibold">{{ $journal->title }}</h1>
            <p class="mt-6 whitespace-pre-line text-sm leading-7 text-ink-800">{{ $journal->description }}</p>

            @if ($journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED)
                <section role="status" class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                    <h2 class="font-semibold">Jurnal memerlukan revisi</h2>
                    @if ($latestRevision?->note)
                        <p class="mt-2 font-semibold">Catatan revisi</p>
                        <p class="mt-1 whitespace-pre-line">{{ $latestRevision->note }}</p>
                    @else
                        <p class="mt-2">Catatan revisi belum tersedia. Hubungi pemeriksa untuk meminta penjelasan.</p>
                    @endif
                </section>
            @endif

            @if ($journal->competencies)
                <section class="mt-6 border-t border-ink-950/10 pt-5">
                    <h2 class="font-semibold">Kompetensi yang diperoleh</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-ink-800">{{ $journal->competencies }}</p>
                </section>
            @endif

            @if ($journal->obstacles)
                <section class="mt-6 border-t border-ink-950/10 pt-5">
                    <h2 class="font-semibold">Kendala yang dihadapi</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-ink-800">{{ $journal->obstacles }}</p>
                </section>
            @endif

            @if ($journal->photo_path)
                <section class="mt-6 border-t border-ink-950/10 pt-5">
                    <h2 class="font-semibold">Dokumentasi</h2>
                    <img
                        src="{{ route('student.journals.photo', $journal) }}"
                        alt="Dokumentasi untuk {{ $journal->title }}"
                        class="mt-3 max-h-[32rem] w-full rounded-lg border border-ink-950/10 object-contain"
                    >
                </section>
            @endif

            <section class="mt-6 border-t border-ink-950/10 pt-5" aria-labelledby="student-journal-history">
                <h2 id="student-journal-history" class="font-semibold">Riwayat jurnal</h2>
                @if ($journal->statusHistories->isEmpty())
                    <p class="mt-2 text-sm text-muted">Belum ada riwayat perubahan status.</p>
                @else
                    <ol class="mt-4 space-y-4">
                        @foreach ($journal->statusHistories as $history)
                            <li class="border-l-2 border-teal-200 pl-4">
                                <p class="text-sm font-semibold">
                                    {{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$history->from_status] ?? $history->from_status }}
                                    → {{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$history->to_status] ?? $history->to_status }}
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ in_array($history->to_status, [
                                        \App\Modules\Journal\Models\StudentJournal::STATUS_APPROVED,
                                        \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED,
                                    ], true) ? 'Pemeriksa' : 'Diperbarui oleh' }}:
                                    {{ $history->actor_name ?? 'Pengguna tidak diketahui' }}
                                    · {{ $history->acted_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}
                                </p>
                                @if ($history->note)
                                    <p class="mt-2 whitespace-pre-line text-sm text-ink-800">{{ $history->note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            @if (in_array($journal->status, \App\Modules\Journal\Models\StudentJournal::EDITABLE_STATUSES, true))
                <div class="mt-7 flex flex-wrap gap-3 border-t border-ink-950/10 pt-5">
                    <a href="{{ route('student.journals.edit', $journal) }}" class="rounded-lg border border-ink-950/15 px-4 py-2.5 text-sm font-semibold text-ink-900">
                        {{ $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED ? 'Perbaiki Jurnal' : 'Edit Jurnal' }}
                    </a>
                    <form
                        method="POST"
                        action="{{ route('student.journals.submit', $journal) }}"
                        x-data="{ submitting: false }"
                        x-on:submit="submitting = true"
                    >
                        @csrf
                        <button
                            type="submit"
                            x-bind:disabled="submitting"
                            class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:cursor-wait disabled:opacity-60"
                        >
                            <span x-show="!submitting">{{ $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED ? 'Kirim Ulang' : 'Kirim Jurnal' }}</span>
                            <span x-cloak x-show="submitting">Mengirim...</span>
                        </button>
                    </form>
                </div>
            @else
                <p class="mt-7 border-t border-ink-950/10 pt-5 text-sm text-muted">
                    Jurnal yang telah dikirim hanya dapat dilihat sampai ada status revisi.
                </p>
            @endif
        </article>
    </div>
@endsection
