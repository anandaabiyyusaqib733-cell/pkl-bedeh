{{-- journal-index-quick-review --}}
@extends(request()->user()->isRole('admin') ? 'layouts.admin' : 'layouts.wali')

@section('title', 'Monitoring Jurnal | PKL BEDEH')
@section('title-short', 'Monitoring Jurnal')

@section('content')
    @php
        $statItems = [
            ['Total jurnal', 'total', null],
            ['Draft', 'draft', 'draft'],
            ['Menunggu pemeriksaan', 'waiting_review', 'submitted'],
            ['Memerlukan revisi', 'revision_required', 'revision_required'],
            ['Disetujui', 'approved', 'approved'],
        ];
        $statusBadgeClasses = [
            \App\Modules\Journal\Models\StudentJournal::STATUS_DRAFT => 'bg-slate-100 text-slate-700',
            \App\Modules\Journal\Models\StudentJournal::STATUS_SUBMITTED => 'bg-teal-50 text-teal-700',
            \App\Modules\Journal\Models\StudentJournal::STATUS_UNDER_REVIEW => 'bg-blue-50 text-blue-700',
            \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED => 'bg-amber-50 text-amber-800',
            \App\Modules\Journal\Models\StudentJournal::STATUS_APPROVED => 'bg-emerald-50 text-emerald-800',
        ];
        $submittedStatus = \App\Modules\Journal\Models\StudentJournal::STATUS_SUBMITTED;
        $reviewRows = $journals->getCollection()
            ->filter(fn ($j) => $j->status === $submittedStatus)
            ->mapWithKeys(fn ($j) => [$j->getKey() => [
                'id' => $j->getKey(),
                'student' => $j->studentProfile->user->name,
                'title' => $j->title,
                'date' => $j->activity_date->format('d-m-Y'),
                'approve' => route('monitoring.journals.approve', $j),
                'revision' => route('monitoring.journals.request-revision', $j),
            ]])
            ->all();
        $onlySubmitted = ($filters['status'] ?? null) === $submittedStatus;
    @endphp

    <style>
        [x-cloak] { display: none !important; }
        .jq-banner { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .9rem 1.1rem; border: 1px solid #99e0d8; border-radius: .75rem; background: #f0fdfa; color: #0f766e; font-size: .875rem; }
        .jq-banner strong { font-weight: 600; }
        .jq-banner a { display: inline-flex; align-items: center; min-height: 2.25rem; padding: 0 .9rem; border-radius: .5rem; background: #0f766e; color: #fff; font-weight: 600; text-decoration: none; }
        .jq-banner a:hover { background: #115e59; }
        .jq-flash { margin: 0; padding: .9rem 1.1rem; border: 1px solid #fecaca; border-radius: .75rem; background: #fef2f2; color: #991b1b; font-size: .875rem; }
        .jq-stat { display: block; text-decoration: none; color: inherit; transition: border-color .15s; }
        a.jq-stat:hover { border-color: #0e9185; }
        .jq-acts { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; }
        .jq-act { display: inline-flex; align-items: center; justify-content: center; gap: .35rem; min-height: 2.25rem; padding: 0 .8rem; border: 1px solid transparent; border-radius: .5rem; font: inherit; font-size: .8125rem; font-weight: 600; cursor: pointer; text-decoration: none; transition: background-color .15s, border-color .15s; }
        .jq-act svg { width: .9rem; height: .9rem; flex: none; }
        .jq-act--ok { background: #0f766e; color: #fff; }
        .jq-act--ok:hover { background: #115e59; }
        .jq-act--rev { background: #fff; border-color: #fcd34d; color: #78350f; }
        .jq-act--rev:hover { background: #fffbeb; }
        .jq-act--link { color: #0f766e; padding: 0 .4rem; }
        .jq-act--link:hover { color: #115e59; }
        .jq-act:focus-visible, .jq-btn:focus-visible, .jq-chip:focus-visible { outline: 2px solid #0e9185; outline-offset: 2px; }
        .jq-mobile-acts { display: flex; gap: .5rem; }
        .jq-mobile-acts .jq-act { flex: 1; min-height: 2.75rem; }

        .jq-overlay { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(16,43,70,.5); }
        .jq-modal { width: 100%; max-width: 28rem; max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto; background: #fff; border: 1px solid rgba(16,43,70,.1); border-radius: .875rem; box-shadow: 0 20px 40px -12px rgba(16,43,70,.35); color: #102b46; }
        .jq-modal--wide { max-width: 32rem; }
        .jq-body { padding: 1.5rem; }
        .jq-body--center { text-align: center; }
        .jq-foot { display: flex; flex-direction: column-reverse; gap: .5rem; padding: 1rem; background: #f5f7f8; border-top: 1px solid rgba(16,43,70,.1); }
        .jq-halo { display: grid; place-items: center; width: 3.5rem; height: 3.5rem; margin: 0 auto; border-radius: 50%; background: #e6f6f4; color: #0f766e; box-shadow: 0 0 0 8px rgba(230,246,244,.6); }
        .jq-halo svg { width: 1.75rem; height: 1.75rem; }
        .jq-title { margin: 1.25rem 0 0; font-size: 1.125rem; font-weight: 600; line-height: 1.3; }
        .jq-desc { margin: .5rem 0 0; font-size: .875rem; line-height: 1.6; color: #1b3d5b; }
        .jq-ctx { margin-top: 1.25rem; padding: .85rem 1rem; text-align: left; background: #f5f7f8; border: 1px solid rgba(16,43,70,.1); border-radius: .625rem; }
        .jq-ctx small { display: block; font-size: .75rem; color: #617080; }
        .jq-ctx strong { display: block; margin-top: .15rem; font-size: .875rem; font-weight: 600; overflow-wrap: anywhere; }
        .jq-head { display: flex; align-items: flex-start; gap: .875rem; }
        .jq-head .jq-title { margin-top: 0; }
        .jq-ico { display: grid; place-items: center; width: 2.75rem; height: 2.75rem; flex: none; border-radius: 50%; background: #fffbeb; color: #92400e; }
        .jq-label { display: block; margin-top: 1.25rem; font-size: .875rem; font-weight: 500; }
        .jq-label span { color: #b91c1c; }
        .jq-ta { display: block; width: 100%; margin-top: .4rem; padding: .65rem .75rem; background: #fff; border: 1px solid rgba(16,43,70,.2); border-radius: .5rem; font: inherit; font-size: .875rem; line-height: 1.6; color: #102b46; resize: vertical; }
        .jq-ta::placeholder { color: #8a97a6; }
        .jq-ta:focus { outline: none; border-color: #0e9185; box-shadow: 0 0 0 3px rgba(14,145,133,.2); }
        .jq-ta--err { border-color: #dc2626; }
        .jq-ta-row { display: flex; align-items: flex-start; justify-content: space-between; gap: .75rem; margin-top: .3rem; }
        .jq-err { margin: 0; font-size: .875rem; color: #b91c1c; }
        .jq-count { margin: 0 0 0 auto; font-size: .75rem; color: #617080; font-variant-numeric: tabular-nums; }
        .jq-chips-label { margin: .9rem 0 0; font-size: .75rem; font-weight: 500; color: #617080; }
        .jq-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .5rem; }
        .jq-chip { padding: .35rem .8rem; background: #fff; border: 1px solid rgba(16,43,70,.2); border-radius: 999px; font: inherit; font-size: .75rem; font-weight: 500; color: #1b3d5b; cursor: pointer; }
        .jq-chip:hover { border-color: #0e9185; color: #0f766e; }
        .jq-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.75rem; padding: 0 1.1rem; border: 1px solid transparent; border-radius: .5rem; font: inherit; font-size: .875rem; font-weight: 600; cursor: pointer; transition: background-color .15s; }
        .jq-btn:disabled { opacity: .65; cursor: wait; }
        .jq-btn--primary { background: #0f766e; color: #fff; }
        .jq-btn--primary:hover:not(:disabled) { background: #115e59; }
        .jq-btn--navy { background: #102b46; color: #fff; }
        .jq-btn--navy:hover:not(:disabled) { background: #1b3d5b; }
        .jq-btn--ghost { background: #fff; border-color: rgba(16,43,70,.2); color: #1b3d5b; }
        .jq-btn--ghost:hover:not(:disabled) { background: #f5f7f8; }
        .jq-spin { width: 1rem; height: 1rem; animation: jq-spin .7s linear infinite; }
        @@keyframes jq-spin { to { transform: rotate(360deg); } }
        @@media (min-width: 40rem) { .jq-foot { flex-direction: row; justify-content: flex-end; } }
        @@media (max-width: 39.99rem) { .jq-overlay { align-items: flex-end; } }
        @@media (prefers-reduced-motion: reduce) { .jq-spin { animation: none; } }
    </style>

    <div
        class="space-y-6"
        x-data="{
            rows: @js($reviewRows),
            mode: null,
            cur: null,
            approving: false,
            revising: false,
            note: @js((string) old('note', '')),
            get busy() { return this.approving || this.revising; },
            open(mode, id, keep = false) {
                if (!this.rows[id]) return;
                this.cur = this.rows[id];
                if (!keep) this.note = '';
                this.mode = mode;
                this.$nextTick(() => (mode === 'revision' ? this.$refs.noteField : this.$refs.approveCancel)?.focus());
            },
            close() { if (this.busy) return; this.mode = null; },
            addPhrase(text) {
                const base = this.note.replace(/\s+$/, '');
                this.note = (base ? base + '\n' : '') + text;
                if (this.note.length > 2000) this.note = this.note.slice(0, 2000);
                this.$nextTick(() => this.$refs.noteField?.focus());
            },
        }"
        x-effect="document.body.style.overflow = mode ? 'hidden' : ''"
        x-on:keydown.escape.window="close()"
        x-on:pageshow.window="if ($event.persisted) { approving = false; revising = false }"
        x-init="@if ($errors->has('note')) open('revision', @js((string) old('journal_ref', '')), true); @endif"
    >
        <header>
            <h1 class="text-3xl font-semibold">Monitoring Jurnal</h1>
            <p class="mt-2 text-sm text-muted">Pantau aktivitas dan perkembangan jurnal kegiatan siswa PKL.</p>
        </header>

        @if ($errors->has('journal'))
            <p class="jq-flash" role="alert">{{ $errors->first('journal') }}</p>
        @endif

        @if (! $onlySubmitted && ($stats['waiting_review'] ?? 0) > 0)
            <div class="jq-banner" role="status">
                <span><strong>{{ number_format($stats['waiting_review']) }} jurnal</strong> menunggu pemeriksaan. Tampilkan saja yang perlu diperiksa agar lebih cepat.</span>
                <a href="{{ route('monitoring.journals.index', ['status' => $submittedStatus]) }}">Tampilkan yang menunggu</a>
            </div>
        @endif

        <section aria-label="Ringkasan jurnal" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
            @foreach ($statItems as [$label, $key, $statusFilter])
                @if ($statusFilter)
                    <a href="{{ route('monitoring.journals.index', ['status' => $statusFilter]) }}" class="jq-stat rounded-xl border border-ink-950/10 bg-white p-4">
                        <h2 class="text-sm font-medium text-muted">{{ $label }}</h2>
                        <p class="mt-2 text-2xl font-semibold tabular-nums">{{ number_format($stats[$key]) }}</p>
                    </a>
                @else
                    <article class="rounded-xl border border-ink-950/10 bg-white p-4">
                        <h2 class="text-sm font-medium text-muted">{{ $label }}</h2>
                        <p class="mt-2 text-2xl font-semibold tabular-nums">{{ number_format($stats[$key]) }}</p>
                    </article>
                @endif
            @endforeach
        </section>

        <form method="GET" action="{{ route('monitoring.journals.index') }}"
            class="grid gap-3 rounded-xl border border-ink-950/10 bg-white p-4 sm:grid-cols-2 xl:grid-cols-4">
            <label class="text-sm font-medium">
                Cari nama siswa atau NIS
                <input type="search" name="student" value="{{ $filters['student'] }}" maxlength="100"
                    placeholder="Nama atau NIS" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
            </label>
            <label class="text-sm font-medium">
                Kelas
                <select name="class_id" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
                    <option value="">{{ request()->user()->isRole('admin') ? 'Semua kelas' : 'Semua kelas dalam cakupan' }}</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->getKey() }}" @selected((string) $filters['class_id'] === (string) $class->getKey())>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium">
                Siswa
                <select name="student_profile_id" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
                    <option value="">Semua siswa dalam cakupan</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->getKey() }}" @selected((string) $filters['student_profile_id'] === (string) $student->getKey())>
                            {{ $student->user?->name ?? $student->full_name }} &mdash; {{ $student->nis }}
                        </option>
                    @endforeach
                </select>
                @error('student_profile_id')
                    <span class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                @enderror
            </label>
            <label class="text-sm font-medium">
                Status
                <select name="status" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
                    <option value="">Semua status</option>
                    @foreach (\App\Modules\Journal\Models\StudentJournal::STATUSES as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>
                            {{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$status] }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium">
                Dari tanggal kegiatan
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                    class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
            </label>
            <label class="text-sm font-medium">
                Sampai tanggal kegiatan
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                    class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
                @error('date_to')
                    <span class="mt-1 block text-xs text-red-700">{{ $message }}</span>
                @enderror
            </label>
            <label class="text-sm font-medium">
                Judul kegiatan
                <input name="q" value="{{ $filters['q'] }}" maxlength="160" placeholder="Cari judul"
                    class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2">
            </label>
            <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-4">
                <button type="submit"
                    class="rounded-lg bg-ink-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    Terapkan filter
                </button>
                <a href="{{ route('monitoring.journals.index') }}"
                    class="rounded-lg border border-ink-950/15 px-4 py-2.5 text-sm font-semibold text-ink-800 hover:bg-paper">
                    Reset filter
                </a>
            </div>
        </form>

        <section aria-label="Daftar jurnal kegiatan" class="grid gap-3 lg:hidden">
            @forelse ($journals as $journal)
                <article class="grid gap-3 rounded-xl border border-ink-950/10 bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="break-words font-semibold">{{ $journal->studentProfile->user->name }}</p>
                            <p class="mt-1 text-xs text-muted">NIS {{ $journal->studentProfile->nis }}</p>
                        </div>
                        <span @class([
                            'shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                            $statusBadgeClasses[$journal->status] ?? 'bg-slate-100 text-slate-700',
                        ])>
                            {{ $journal->statusLabel() }}
                        </span>
                    </div>
                    <a class="break-words font-semibold text-teal-700 hover:text-teal-900"
                        href="{{ route('monitoring.journals.show', $journal) }}">
                        {{ $journal->title }}
                    </a>
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt class="text-xs text-muted">Kelas</dt>
                            <dd class="mt-1">{{ $journal->studentProfile->schoolClass?->name ?? '&mdash;' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted">Tanggal kegiatan</dt>
                            <dd class="mt-1">{{ $journal->activity_date->format('d-m-Y') }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-xs text-muted">Terakhir diperbarui</dt>
                            <dd class="mt-1">{{ $journal->updated_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</dd>
                        </div>
                    </dl>
                    @if (isset($reviewRows[$journal->getKey()]))
                        <div class="jq-mobile-acts">
                            <button type="button" class="jq-act jq-act--rev" x-on:click="open('revision', {{ $journal->getKey() }})">Revisi</button>
                            <button type="button" class="jq-act jq-act--ok" x-on:click="open('approve', {{ $journal->getKey() }})">Setujui</button>
                        </div>
                    @endif
                    <a href="{{ route('monitoring.journals.show', $journal) }}"
                        class="justify-self-start rounded-lg border border-ink-950/15 px-3 py-2 text-sm font-semibold text-ink-800 hover:border-teal-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                        Lihat detail
                    </a>
                </article>
            @empty
                <div class="rounded-xl border border-ink-950/10 bg-white px-5 py-12 text-center">
                    <p class="font-semibold">Tidak ada jurnal yang cocok.</p>
                    <p class="mt-1 text-sm text-muted">Ubah filter atau periksa kembali cakupan kelas Anda.</p>
                </div>
            @endforelse
        </section>

        <section class="hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white lg:block">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[68rem] text-left text-sm">
                    <caption class="sr-only">Jurnal kegiatan yang dapat diakses</caption>
                    <thead class="border-b border-ink-950/10 text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Nama siswa</th>
                            <th scope="col" class="px-4 py-3 font-medium">NIS</th>
                            <th scope="col" class="px-4 py-3 font-medium">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-medium">Tanggal kegiatan</th>
                            <th scope="col" class="px-4 py-3 font-medium">Judul kegiatan</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 font-medium">Terakhir diperbarui</th>
                            <th scope="col" class="px-4 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/5">
                        @forelse ($journals as $journal)
                            <tr class="hover:bg-paper">
                                <td class="px-4 py-4 font-medium">{{ $journal->studentProfile->user->name }}</td>
                                <td class="px-4 py-4">{{ $journal->studentProfile->nis }}</td>
                                <td class="px-4 py-4">{{ $journal->studentProfile->schoolClass?->name ?? '&mdash;' }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $journal->activity_date->format('d-m-Y') }}</td>
                                <td class="max-w-xs break-words px-4 py-4">{{ $journal->title }}</td>
                                <td class="px-4 py-4">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                        $statusBadgeClasses[$journal->status] ?? 'bg-slate-100 text-slate-700',
                                    ])>{{ $journal->statusLabel() }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $journal->updated_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</td>
                                <td class="px-4 py-4">
                                    <div class="jq-acts">
                                        @if (isset($reviewRows[$journal->getKey()]))
                                            <button type="button" class="jq-act jq-act--ok" x-on:click="open('approve', {{ $journal->getKey() }})">Setujui</button>
                                            <button type="button" class="jq-act jq-act--rev" x-on:click="open('revision', {{ $journal->getKey() }})">Revisi</button>
                                        @endif
                                        <a href="{{ route('monitoring.journals.show', $journal) }}" class="jq-act jq-act--link">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center">
                                    <p class="font-semibold">Tidak ada jurnal yang cocok.</p>
                                    <p class="mt-1 text-sm text-muted">Ubah filter atau periksa kembali cakupan kelas Anda.</p>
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

        {{-- Modal: Setujui Jurnal (satu modal dipakai semua baris; endpoint lama) --}}
        <div x-cloak x-show="mode === 'approve'" x-transition.opacity.duration.150ms x-on:click.self="close()" class="jq-overlay">
            <section role="dialog" aria-modal="true" aria-labelledby="qa-title" aria-describedby="qa-desc"
                x-show="mode === 'approve'" x-transition.opacity.scale.95.duration.150ms class="jq-modal">
                <form method="POST" x-bind:action="cur ? cur.approve : ''" x-on:submit="if (approving) { $event.preventDefault(); return } approving = true">
                    @csrf
                    <div class="jq-body jq-body--center">
                        <span class="jq-halo" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16 9.5"/></svg>
                        </span>
                        <h2 id="qa-title" class="jq-title">Setujui Jurnal?</h2>
                        <p id="qa-desc" class="jq-desc">Jurnal yang disetujui tidak dapat diproses kembali. Pastikan isi jurnal sudah diperiksa dengan benar.</p>
                        <div class="jq-ctx">
                            <small x-text="cur ? cur.student + ' \u00b7 ' + cur.date : ''"></small>
                            <strong x-text="cur ? cur.title : ''"></strong>
                        </div>
                    </div>
                    <div class="jq-foot">
                        <button type="button" x-ref="approveCancel" class="jq-btn jq-btn--ghost" x-on:click="close()" x-bind:disabled="approving">Batal</button>
                        <button type="submit" class="jq-btn jq-btn--primary" x-bind:disabled="approving" x-bind:aria-busy="approving.toString()">
                            <svg x-cloak x-show="approving" class="jq-spin" viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                            <span x-show="!approving">Ya, Setujui</span>
                            <span x-cloak x-show="approving" role="status">Memproses&hellip;</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>

        {{-- Modal: Minta Revisi Jurnal --}}
        <div x-cloak x-show="mode === 'revision'" x-transition.opacity.duration.150ms x-on:click.self="close()" class="jq-overlay">
            <section role="dialog" aria-modal="true" aria-labelledby="qr-title" aria-describedby="qr-desc"
                x-show="mode === 'revision'" x-transition.opacity.scale.95.duration.150ms class="jq-modal jq-modal--wide">
                <form method="POST" x-bind:action="cur ? cur.revision : ''" x-on:submit="if (revising) { $event.preventDefault(); return } revising = true">
                    @csrf
                    <input type="hidden" name="journal_ref" x-bind:value="cur ? cur.id : ''">
                    <div class="jq-body">
                        <div class="jq-head">
                            <span class="jq-ico" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z"/></svg>
                            </span>
                            <div style="min-width:0">
                                <h2 id="qr-title" class="jq-title">Minta Revisi Jurnal</h2>
                                <p id="qr-desc" class="jq-desc">Berikan arahan yang jelas agar siswa mengetahui bagian yang perlu diperbaiki.</p>
                            </div>
                        </div>
                        <div class="jq-ctx">
                            <small x-text="cur ? cur.student + ' \u00b7 ' + cur.date : ''"></small>
                            <strong x-text="cur ? cur.title : ''"></strong>
                        </div>

                        <label for="quick-revision-note" class="jq-label">Catatan revisi <span aria-hidden="true">*</span></label>
                        <textarea
                            id="quick-revision-note"
                            name="note"
                            x-ref="noteField"
                            x-model="note"
                            required
                            maxlength="2000"
                            rows="5"
                            placeholder="Jelaskan bagian jurnal yang perlu diperbaiki..."
                            aria-invalid="{{ $errors->has('note') ? 'true' : 'false' }}"
                            aria-describedby="quick-note-count @if ($errors->has('note')) quick-note-error @endif"
                            class="jq-ta {{ $errors->has('note') ? 'jq-ta--err' : '' }}"
                        >{{ old('note') }}</textarea>
                        <div class="jq-ta-row">
                            @error('note')
                                <p id="quick-note-error" role="alert" class="jq-err">{{ $message }}</p>
                            @enderror
                            <p id="quick-note-count" class="jq-count"><span x-text="note.length">0</span>/2000</p>
                        </div>

                        <p class="jq-chips-label">Tambahkan arahan cepat</p>
                        <div class="jq-chips">
                            <button type="button" class="jq-chip" x-on:click="addPhrase('Perjelas uraian kegiatan yang dilakukan.')">Perjelas uraian</button>
                            <button type="button" class="jq-chip" x-on:click="addPhrase('Tambahkan kompetensi yang diperoleh dari kegiatan ini.')">Tambah kompetensi</button>
                            <button type="button" class="jq-chip" x-on:click="addPhrase('Lengkapi dokumentasi kegiatan.')">Lengkapi dokumentasi</button>
                            <button type="button" class="jq-chip" x-on:click="addPhrase('Periksa kembali judul dan tanggal kegiatan.')">Periksa judul</button>
                        </div>
                    </div>
                    <div class="jq-foot">
                        <button type="button" class="jq-btn jq-btn--ghost" x-on:click="close()" x-bind:disabled="revising">Batal</button>
                        <button type="submit" class="jq-btn jq-btn--navy" x-bind:disabled="revising" x-bind:aria-busy="revising.toString()">
                            <svg x-cloak x-show="revising" class="jq-spin" viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                            <span x-show="!revising">Kirim Permintaan Revisi</span>
                            <span x-cloak x-show="revising" role="status">Mengirim&hellip;</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection