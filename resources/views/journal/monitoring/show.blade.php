{{-- journal-redesign-v3 --}}
@extends(request()->user()->isRole('admin') ? 'layouts.admin' : 'layouts.wali')

@section('title', 'Detail Jurnal | PKL BEDEH')

@section('content')
    @php
        $studentName = $journal->studentProfile->user->name;
        $initials = collect(preg_split('/\s+/', trim((string) $studentName)))
            ->filter()->take(2)
            ->map(fn (string $w): string => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: '?';
        $tz = config('app.timezone');
        $canAct = $canReview && $journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_SUBMITTED;
    @endphp

    <style>
        [x-cloak] { display: none !important; }
        .jr { max-width: 48rem; margin: 0 auto; display: grid; gap: 1.25rem; color: #102b46; }
        .jr *, .jr *::before, .jr *::after { box-sizing: border-box; }
        .jr svg { flex: none; }
        .jr-back { display: inline-flex; align-items: center; gap: .4rem; min-height: 2.25rem; font-size: .875rem; font-weight: 600; color: #0f766e; text-decoration: none; }
        .jr-back:hover { color: #115e59; }
        .jr-back svg { width: 1rem; height: 1rem; }
        .jr-flash { display: flex; gap: .75rem; align-items: flex-start; margin: 0; padding: 1rem; border: 1px solid #a7f3d0; border-radius: .75rem; background: #ecfdf5; color: #065f46; font-size: .875rem; }
        .jr-flash svg { width: 1.25rem; height: 1.25rem; margin-top: .05rem; }

        .jr-card { overflow: hidden; background: #fff; border: 1px solid rgba(16,43,70,.1); border-radius: .875rem; }
        .jr-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.1rem 1.75rem; background: #f5f7f8; border-bottom: 1px solid rgba(16,43,70,.1); }
        .jr-who { display: flex; align-items: center; gap: .875rem; min-width: 0; }
        .jr-avatar { display: grid; place-items: center; width: 3rem; height: 3rem; flex: none; border-radius: 50%; background: #102b46; color: #fff; font-size: .875rem; font-weight: 600; }
        .jr-name { margin: 0; font-weight: 600; line-height: 1.25; overflow-wrap: anywhere; }
        .jr-sub { margin: .25rem 0 0; font-size: .875rem; color: #617080; }
        .jr-badge { display: inline-flex; align-items: center; gap: .4rem; padding: .3rem .75rem; border-radius: 999px; font-size: .75rem; font-weight: 600; background: #f1f5f9; color: #334155; }
        .jr-badge::before { content: ""; width: .4rem; height: .4rem; border-radius: 50%; background: currentColor; }
        .jr-s-submitted { background: #f0fdfa; color: #0f766e; }
        .jr-s-under_review { background: #eff6ff; color: #1d4ed8; }
        .jr-s-revision_required { background: #fffbeb; color: #92400e; }
        .jr-s-approved { background: #ecfdf5; color: #065f46; }

        .jr-body { display: grid; gap: 1.75rem; padding: 1.75rem; }
        .jr-date { display: inline-flex; align-items: center; gap: .45rem; margin: 0; padding: .25rem .75rem; border: 1px solid rgba(16,43,70,.12); border-radius: 999px; font-size: .75rem; font-weight: 500; color: #617080; }
        .jr-date svg { width: .9rem; height: .9rem; }
        .jr-title { margin: .75rem 0 0; font-size: 1.875rem; line-height: 1.2; font-weight: 600; letter-spacing: -.01em; overflow-wrap: anywhere; }
        .jr-h { display: flex; align-items: center; gap: .5rem; margin: 0 0 .65rem; font-size: .875rem; font-weight: 600; }
        .jr-h--teal::before, .jr-h--amber::before { content: ""; width: .25rem; height: 1rem; border-radius: 999px; }
        .jr-h--teal::before { background: #12a99b; }
        .jr-h--amber::before { background: #f59e0b; }
        .jr-box { padding: 1rem 1.1rem; background: #f5f7f8; border: 1px solid rgba(16,43,70,.1); border-radius: .625rem; }
        .jr-text { margin: 0; font-size: .875rem; line-height: 1.8; color: #1b3d5b; white-space: pre-line; overflow-wrap: anywhere; }

        .jr-meta { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; margin: 0; }
        .jr-tile { display: flex; align-items: flex-start; gap: .75rem; padding: .875rem; border: 1px solid rgba(16,43,70,.1); border-radius: .625rem; min-width: 0; }
        .jr-ico { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; flex: none; border-radius: .5rem; background: #e6f6f4; color: #0f766e; }
        .jr-ico--n { background: #eef1f4; color: #475569; }
        .jr-ico svg { width: 1.1rem; height: 1.1rem; }
        .jr-tile dt { margin: 0; font-size: .75rem; color: #617080; }
        .jr-tile dd { margin: .2rem 0 0; font-size: .875rem; font-weight: 500; overflow-wrap: anywhere; }

        .jr-photo { display: block; width: 100%; max-height: 32rem; object-fit: contain; background: #f5f7f8; border: 1px solid rgba(16,43,70,.1); border-radius: .625rem; }

        .jr-tl { list-style: none; margin: 1rem 0 0 .4rem; padding: 0; border-left: 2px solid rgba(16,43,70,.12); }
        .jr-tl li { position: relative; padding: 0 0 1.25rem 1.25rem; }
        .jr-tl li:last-child { padding-bottom: 0; }
        .jr-dot { position: absolute; left: -7px; top: 4px; width: .75rem; height: .75rem; border-radius: 50%; background: #94a3b8; box-shadow: 0 0 0 4px #fff; }
        .jr-d-submitted { background: #12a99b; }
        .jr-d-under_review { background: #3b82f6; }
        .jr-d-revision_required { background: #f59e0b; }
        .jr-d-approved { background: #10b981; }
        .jr-tl-title { margin: 0; font-size: .875rem; font-weight: 600; line-height: 1.4; }
        .jr-tl-meta { margin: .25rem 0 0; font-size: .75rem; color: #617080; }
        .jr-tl-note { margin: .6rem 0 0; padding: .7rem .85rem; background: #f5f7f8; border: 1px solid rgba(16,43,70,.1); border-radius: .625rem; font-size: .875rem; line-height: 1.6; color: #1b3d5b; white-space: pre-line; overflow-wrap: anywhere; }
        .jr-muted { margin: 0; font-size: .875rem; color: #617080; }

        .jr-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: 1rem 1.75rem; background: #f5f7f8; border-top: 1px solid rgba(16,43,70,.1); }
        .jr-btns { display: flex; flex-wrap: wrap; gap: .625rem; }
        .jr-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.75rem; padding: 0 1.1rem; border: 1px solid transparent; border-radius: .5rem; font: inherit; font-size: .875rem; font-weight: 600; cursor: pointer; transition: background-color .15s, border-color .15s; }
        .jr-btn svg { width: 1rem; height: 1rem; }
        .jr-btn:focus-visible, .jr-chip:focus-visible { outline: 2px solid #0e9185; outline-offset: 2px; }
        .jr-btn:disabled { opacity: .65; cursor: wait; }
        .jr-btn--primary { background: #0f766e; color: #fff; }
        .jr-btn--primary:hover:not(:disabled) { background: #115e59; }
        .jr-btn--navy { background: #102b46; color: #fff; }
        .jr-btn--navy:hover:not(:disabled) { background: #1b3d5b; }
        .jr-btn--ghost { background: #fff; border-color: rgba(16,43,70,.2); color: #1b3d5b; }
        .jr-btn--ghost:hover:not(:disabled) { background: #f5f7f8; }
        .jr-btn--amber { background: #fff; border-color: #fcd34d; color: #78350f; }
        .jr-btn--amber:hover:not(:disabled) { background: #fffbeb; }

        .jr-overlay { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(16,43,70,.5); }
        .jr-modal { width: 100%; max-width: 28rem; max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto; background: #fff; border: 1px solid rgba(16,43,70,.1); border-radius: .875rem; box-shadow: 0 20px 40px -12px rgba(16,43,70,.35); color: #102b46; }
        .jr-modal--wide { max-width: 32rem; }
        .jr-m-body { padding: 1.5rem; }
        .jr-m-body--center { text-align: center; }
        .jr-m-foot { display: flex; flex-direction: column-reverse; gap: .5rem; padding: 1rem; background: #f5f7f8; border-top: 1px solid rgba(16,43,70,.1); }
        .jr-halo { display: grid; place-items: center; width: 3.5rem; height: 3.5rem; margin: 0 auto; border-radius: 50%; background: #e6f6f4; color: #0f766e; box-shadow: 0 0 0 8px rgba(230,246,244,.6); }
        .jr-halo svg { width: 1.75rem; height: 1.75rem; }
        .jr-m-title { margin: 1.25rem 0 0; font-size: 1.125rem; font-weight: 600; line-height: 1.3; }
        .jr-m-desc { margin: .5rem 0 0; font-size: .875rem; line-height: 1.6; color: #1b3d5b; }
        .jr-ctx { margin-top: 1.25rem; padding: .85rem 1rem; text-align: left; background: #f5f7f8; border: 1px solid rgba(16,43,70,.1); border-radius: .625rem; }
        .jr-ctx small { display: block; font-size: .75rem; color: #617080; }
        .jr-ctx strong { display: block; margin-top: .15rem; font-size: .875rem; font-weight: 600; overflow-wrap: anywhere; }
        .jr-m-head { display: flex; align-items: flex-start; gap: .875rem; }
        .jr-m-head .jr-m-title { margin-top: 0; }
        .jr-ico--amber { width: 2.75rem; height: 2.75rem; border-radius: 50%; background: #fffbeb; color: #92400e; }
        .jr-label { display: block; margin-top: 1.25rem; font-size: .875rem; font-weight: 500; }
        .jr-label span { color: #b91c1c; }
        .jr-ta { display: block; width: 100%; margin-top: .4rem; padding: .65rem .75rem; background: #fff; border: 1px solid rgba(16,43,70,.2); border-radius: .5rem; font: inherit; font-size: .875rem; line-height: 1.6; color: #102b46; resize: vertical; }
        .jr-ta::placeholder { color: #8a97a6; }
        .jr-ta:focus { outline: none; border-color: #0e9185; box-shadow: 0 0 0 3px rgba(14,145,133,.2); }
        .jr-ta--err { border-color: #dc2626; }
        .jr-ta-row { display: flex; align-items: flex-start; justify-content: space-between; gap: .75rem; margin-top: .3rem; }
        .jr-err { margin: 0; font-size: .875rem; color: #b91c1c; }
        .jr-count { margin: 0 0 0 auto; font-size: .75rem; color: #617080; font-variant-numeric: tabular-nums; }
        .jr-chips-label { margin: .9rem 0 0; font-size: .75rem; font-weight: 500; color: #617080; }
        .jr-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .5rem; }
        .jr-chip { padding: .35rem .8rem; background: #fff; border: 1px solid rgba(16,43,70,.2); border-radius: 999px; font: inherit; font-size: .75rem; font-weight: 500; color: #1b3d5b; cursor: pointer; transition: border-color .15s, color .15s; }
        .jr-chip:hover { border-color: #0e9185; color: #0f766e; }
        .jr-spin { width: 1rem; height: 1rem; animation: jr-spin .7s linear infinite; }
        @@keyframes jr-spin { to { transform: rotate(360deg); } }

        @@media (min-width: 40rem) {
            .jr-m-foot { flex-direction: row; justify-content: flex-end; }
        }
        @@media (max-width: 39.99rem) {
            .jr-head, .jr-bar { padding-left: 1.1rem; padding-right: 1.1rem; }
            .jr-body { padding: 1.25rem 1.1rem; }
            .jr-meta { grid-template-columns: 1fr; }
            .jr-title { font-size: 1.5rem; }
            .jr-overlay { align-items: flex-end; }
            .jr-btns, .jr-btns .jr-btn { width: 100%; }
        }
        @@media (prefers-reduced-motion: reduce) { .jr-spin { animation: none; } }
    </style>

    <div class="jr">
        <a href="{{ route('monitoring.journals.index') }}" class="jr-back">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
            Kembali ke monitoring
        </a>

        @if (session('status'))
            <p role="status" class="jr-flash">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16 9.5"/></svg>
                <span>{{ session('status') }}</span>
            </p>
        @endif

        <article class="jr-card">
            <header class="jr-head">
                <div class="jr-who">
                    <span class="jr-avatar" aria-hidden="true">{{ $initials }}</span>
                    <div style="min-width:0">
                        <p class="jr-name">{{ $studentName }}</p>
                        <p class="jr-sub">
                            NIS {{ $journal->studentProfile->nis }}
                            @if ($journal->studentProfile->schoolClass)
                                &middot; {{ $journal->studentProfile->schoolClass->name }}
                            @endif
                        </p>
                    </div>
                </div>
                <span class="jr-badge jr-s-{{ $journal->status }}">{{ $journal->statusLabel() }}</span>
            </header>

            <div class="jr-body">
                <div>
                    <p class="jr-date">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        Tanggal kegiatan: {{ $journal->activity_date->format('d-m-Y') }}
                    </p>
                    <h1 class="jr-title">{{ $journal->title }}</h1>
                </div>

                <section aria-labelledby="journal-description">
                    <h2 id="journal-description" class="jr-h">Uraian kegiatan</h2>
                    <div class="jr-box"><p class="jr-text">{{ $journal->description }}</p></div>
                </section>

                <dl class="jr-meta">
                    <div class="jr-tile">
                        <span class="jr-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg></span>
                        <div style="min-width:0">
                            <dt>Perusahaan PKL</dt>
                            <dd>{{ $placement?->company?->name ?? 'Tidak ada penempatan aktif pada tanggal kegiatan' }}</dd>
                        </div>
                    </div>
                    <div class="jr-tile">
                        <span class="jr-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg></span>
                        <div style="min-width:0">
                            <dt>Dikirim pada</dt>
                            <dd>{{ $journal->submitted_at?->timezone($tz)->format('d-m-Y H:i') ?? 'Belum pernah dikirim' }}</dd>
                        </div>
                    </div>
                    <div class="jr-tile">
                        <span class="jr-ico jr-ico--n" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg></span>
                        <div style="min-width:0">
                            <dt>Dibuat</dt>
                            <dd>{{ $journal->created_at->timezone($tz)->format('d-m-Y H:i') }}</dd>
                        </div>
                    </div>
                    <div class="jr-tile">
                        <span class="jr-ico jr-ico--n" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                        <div style="min-width:0">
                            <dt>Terakhir diperbarui</dt>
                            <dd>{{ $journal->updated_at->timezone($tz)->format('d-m-Y H:i') }}</dd>
                        </div>
                    </div>
                </dl>

                @if ($journal->competencies)
                    <section aria-labelledby="journal-competencies">
                        <h2 id="journal-competencies" class="jr-h jr-h--teal">Kompetensi yang diperoleh</h2>
                        <p class="jr-text">{{ $journal->competencies }}</p>
                    </section>
                @endif

                @if ($journal->obstacles)
                    <section aria-labelledby="journal-obstacles">
                        <h2 id="journal-obstacles" class="jr-h jr-h--amber">Kendala yang dihadapi</h2>
                        <p class="jr-text">{{ $journal->obstacles }}</p>
                    </section>
                @endif

                @if ($journal->photo_path)
                    <section aria-labelledby="journal-photo">
                        <h2 id="journal-photo" class="jr-h">Dokumentasi</h2>
                        <img
                            src="{{ route('monitoring.journals.photo', $journal) }}"
                            alt="Dokumentasi untuk {{ $journal->title }}"
                            class="jr-photo"
                        >
                    </section>
                @endif

                <section aria-labelledby="journal-review-history">
                    <h2 id="journal-review-history" class="jr-h">Riwayat pemeriksaan</h2>
                    @if ($journal->statusHistories->isEmpty())
                        <p class="jr-muted">Belum ada riwayat perubahan status.</p>
                    @else
                        <ol class="jr-tl">
                            @foreach ($journal->statusHistories as $history)
                                <li>
                                    <span class="jr-dot jr-d-{{ $history->to_status }}" aria-hidden="true"></span>
                                    <p class="jr-tl-title">
                                        {{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$history->from_status] ?? $history->from_status }}
                                        &rarr; {{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$history->to_status] ?? $history->to_status }}
                                    </p>
                                    <p class="jr-tl-meta">
                                        {{ in_array($history->to_status, [
                                            \App\Modules\Journal\Models\StudentJournal::STATUS_APPROVED,
                                            \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED,
                                        ], true) ? 'Pemeriksa' : 'Diperbarui oleh' }}:
                                        {{ $history->actor_name ?? 'Pengguna tidak diketahui' }}
                                        &middot; {{ $history->acted_at->timezone($tz)->format('d-m-Y H:i') }}
                                    </p>
                                    @if ($history->note)
                                        <p class="jr-tl-note">{{ $history->note }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>

            @if ($canAct)
                {{-- Bar tindakan + dua modal kustom (tanpa window.confirm). Endpoint dan field tidak berubah. --}}
                <section
                    class="jr-bar"
                    aria-label="Tindakan pemeriksaan jurnal"
                    x-data="{
                        approveOpen: false,
                        revisionOpen: @js($errors->has('note')),
                        approving: false,
                        revising: false,
                        note: @js((string) old('note', '')),
                        get busy() { return this.approving || this.revising; },
                        closeAll() { if (this.busy) return; this.approveOpen = false; this.revisionOpen = false; },
                        openApprove() { this.approveOpen = true; this.$nextTick(() => this.$refs.approveCancel?.focus()); },
                        openRevision() { this.revisionOpen = true; this.$nextTick(() => this.$refs.noteField?.focus()); },
                        addPhrase(text) {
                            const base = this.note.replace(/\s+$/, '');
                            this.note = (base ? base + '\n' : '') + text;
                            if (this.note.length > 2000) this.note = this.note.slice(0, 2000);
                            this.$nextTick(() => this.$refs.noteField?.focus());
                        },
                    }"
                    x-effect="document.body.style.overflow = (approveOpen || revisionOpen) ? 'hidden' : ''"
                    x-on:keydown.escape.window="closeAll()"
                    x-on:pageshow.window="if ($event.persisted) { approving = false; revising = false }"
                    x-init="if (revisionOpen) $nextTick(() => $refs.noteField?.focus())"
                >
                    <p class="jr-muted">Jurnal ini menunggu pemeriksaan Anda.</p>
                    <div class="jr-btns">
                        <button type="button" class="jr-btn jr-btn--amber" x-on:click="openRevision()">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z"/></svg>
                            Minta Revisi
                        </button>
                        <button type="button" class="jr-btn jr-btn--primary" x-on:click="openApprove()">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                            Setujui Jurnal
                        </button>
                    </div>

                    {{-- Modal: Setujui Jurnal --}}
                    <div x-cloak x-show="approveOpen" x-transition.opacity.duration.150ms x-on:click.self="closeAll()" class="jr-overlay">
                        <section
                            role="dialog" aria-modal="true"
                            aria-labelledby="approve-dialog-title" aria-describedby="approve-dialog-desc"
                            x-show="approveOpen" x-transition.opacity.scale.95.duration.150ms
                            class="jr-modal"
                        >
                            <form method="POST" action="{{ route('monitoring.journals.approve', $journal) }}" x-on:submit="if (approving) { $event.preventDefault(); return } approving = true">
                                @csrf
                                <div class="jr-m-body jr-m-body--center">
                                    <span class="jr-halo" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16 9.5"/></svg>
                                    </span>
                                    <h2 id="approve-dialog-title" class="jr-m-title">Setujui Jurnal?</h2>
                                    <p id="approve-dialog-desc" class="jr-m-desc">Jurnal yang disetujui tidak dapat diproses kembali. Pastikan isi jurnal sudah diperiksa dengan benar.</p>
                                    <div class="jr-ctx">
                                        <small>{{ $studentName }} &middot; {{ $journal->activity_date->format('d-m-Y') }}</small>
                                        <strong>{{ $journal->title }}</strong>
                                    </div>
                                </div>
                                <div class="jr-m-foot">
                                    <button type="button" x-ref="approveCancel" class="jr-btn jr-btn--ghost" x-on:click="closeAll()" x-bind:disabled="approving">Batal</button>
                                    <button type="submit" class="jr-btn jr-btn--primary" x-bind:disabled="approving" x-bind:aria-busy="approving.toString()">
                                        <svg x-cloak x-show="approving" class="jr-spin" viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                                        <span x-show="!approving">Ya, Setujui</span>
                                        <span x-cloak x-show="approving" role="status">Memproses&hellip;</span>
                                    </button>
                                </div>
                            </form>
                        </section>
                    </div>

                    {{-- Modal: Minta Revisi Jurnal --}}
                    <div x-cloak x-show="revisionOpen" x-transition.opacity.duration.150ms x-on:click.self="closeAll()" class="jr-overlay">
                        <section
                            role="dialog" aria-modal="true"
                            aria-labelledby="revision-dialog-title" aria-describedby="revision-dialog-desc"
                            x-show="revisionOpen" x-transition.opacity.scale.95.duration.150ms
                            class="jr-modal jr-modal--wide"
                        >
                            <form method="POST" action="{{ route('monitoring.journals.request-revision', $journal) }}" x-on:submit="if (revising) { $event.preventDefault(); return } revising = true">
                                @csrf
                                <div class="jr-m-body">
                                    <div class="jr-m-head">
                                        <span class="jr-ico jr-ico--amber" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z"/></svg>
                                        </span>
                                        <div style="min-width:0">
                                            <h2 id="revision-dialog-title" class="jr-m-title">Minta Revisi Jurnal</h2>
                                            <p id="revision-dialog-desc" class="jr-m-desc">Berikan arahan yang jelas agar siswa mengetahui bagian yang perlu diperbaiki.</p>
                                        </div>
                                    </div>

                                    <div class="jr-ctx">
                                        <small>{{ $studentName }} &middot; {{ $journal->activity_date->format('d-m-Y') }}</small>
                                        <strong>{{ $journal->title }}</strong>
                                    </div>

                                    <label for="revision-note" class="jr-label">Catatan revisi <span aria-hidden="true">*</span></label>
                                    <textarea
                                        id="revision-note"
                                        name="note"
                                        x-ref="noteField"
                                        x-model="note"
                                        required
                                        maxlength="2000"
                                        rows="5"
                                        placeholder="Jelaskan bagian jurnal yang perlu diperbaiki..."
                                        aria-invalid="{{ $errors->has('note') ? 'true' : 'false' }}"
                                        aria-describedby="revision-note-count @if ($errors->has('note')) revision-note-error @endif"
                                        class="jr-ta {{ $errors->has('note') ? 'jr-ta--err' : '' }}"
                                    >{{ old('note') }}</textarea>
                                    <div class="jr-ta-row">
                                        @error('note')
                                            <p id="revision-note-error" role="alert" class="jr-err">{{ $message }}</p>
                                        @enderror
                                        <p id="revision-note-count" class="jr-count"><span x-text="note.length">0</span>/2000</p>
                                    </div>

                                    <p class="jr-chips-label">Tambahkan arahan cepat</p>
                                    <div class="jr-chips">
                                        <button type="button" class="jr-chip" x-on:click="addPhrase('Perjelas uraian kegiatan yang dilakukan.')">Perjelas uraian</button>
                                        <button type="button" class="jr-chip" x-on:click="addPhrase('Tambahkan kompetensi yang diperoleh dari kegiatan ini.')">Tambah kompetensi</button>
                                        <button type="button" class="jr-chip" x-on:click="addPhrase('Lengkapi dokumentasi kegiatan.')">Lengkapi dokumentasi</button>
                                        <button type="button" class="jr-chip" x-on:click="addPhrase('Periksa kembali judul dan tanggal kegiatan.')">Periksa judul</button>
                                    </div>
                                </div>
                                <div class="jr-m-foot">
                                    <button type="button" class="jr-btn jr-btn--ghost" x-on:click="closeAll()" x-bind:disabled="revising">Batal</button>
                                    <button type="submit" class="jr-btn jr-btn--navy" x-bind:disabled="revising" x-bind:aria-busy="revising.toString()">
                                        <svg x-cloak x-show="revising" class="jr-spin" viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                                        <span x-show="!revising">Kirim Permintaan Revisi</span>
                                        <span x-cloak x-show="revising" role="status">Mengirim&hellip;</span>
                                    </button>
                                </div>
                            </form>
                        </section>
                    </div>
                </section>
            @endif
        </article>
    </div>
@endsection