@extends('layouts.admin')

@section('title', 'Detail Penempatan | PKL BEDEH')

@section('content')
    @php
        $C = \Illuminate\Support\Carbon::class;
        $meta = [
            'active' => ['Aktif', 'bg-teal-500/10 text-teal-700', 'bg-teal-500'],
            'completed' => ['Selesai', 'bg-sky-600/10 text-sky-800', 'bg-sky-600'],
            'cancelled' => ['Dibatalkan', 'bg-red-700/10 text-red-800', 'bg-red-700'],
        ];
        $m = $meta[$placement->status] ?? [ucfirst((string) $placement->status), 'bg-ink-950/5 text-ink-800', 'bg-ink-800'];
        $statusLabel = fn ($s) => $meta[$s][0] ?? ($s ? ucfirst((string) $s) : '—');

        $start = $placement->starts_on ? $C::parse($placement->starts_on)->startOfDay() : null;
        $end = $placement->ends_on ? $C::parse($placement->ends_on)->startOfDay() : null;
        $day = fn ($d) => $d ? $d->copy()->locale('id')->isoFormat('D MMMM YYYY') : '—';
        $total = ($start && $end) ? (int) abs($start->diffInDays($end)) + 1 : null;

        $today = now()->startOfDay();
        $pct = null;
        $phase = null;
        if ($start && $end && $total) {
            if ($today->lt($start)) {
                $pct = 0;
                $phase = 'Dimulai '.(int) abs($today->diffInDays($start)).' hari lagi';
            } elseif ($today->gt($end)) {
                $pct = 100;
                $phase = 'Periode telah berakhir';
            } else {
                $elapsed = (int) abs($start->diffInDays($today)) + 1;
                $pct = (int) round(min(100, max(0, $elapsed / $total * 100)));
                $phase = 'Hari ke-'.$elapsed.' dari '.$total;
            }
        }

        $profile = $placement->studentProfile;
        $name = $profile?->full_name ?: '—';
        $initials = collect(preg_split('/\s+/', trim((string) $profile?->full_name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
        $company = $placement->company;
        $a = $placement->academicYear?->getAttributes() ?? [];
        $year = $a['name'] ?? $a['label'] ?? ($a['starts_on'] ?? '—');

        $sup = [
            'name' => $placement->industrial_supervisor_name,
            'position' => $placement->industrial_supervisor_position,
            'phone' => $placement->industrial_supervisor_phone,
            'email' => $placement->industrial_supervisor_email,
        ];
        $hasSup = collect($sup)->filter(fn ($v) => filled($v))->isNotEmpty();
        $telHref = fn ($p) => 'tel:'.preg_replace('/[^0-9+]/', '', (string) $p);

        $actionMeta = [
            'created' => ['Penempatan dibuat', 'bg-teal-500'],
            'updated' => ['Penempatan diperbarui', 'bg-sky-600'],
        ];
        $fieldLabels = [
            'student_profile_id' => 'siswa', 'company_id' => 'perusahaan', 'academic_year_id' => 'tahun ajaran',
            'starts_on' => 'tanggal mulai', 'ends_on' => 'tanggal selesai', 'status' => 'status',
            'industrial_supervisor_name' => 'nama pembimbing', 'industrial_supervisor_position' => 'jabatan pembimbing',
            'industrial_supervisor_phone' => 'kontak pembimbing', 'industrial_supervisor_email' => 'email pembimbing', 'notes' => 'catatan',
        ];
        $audits = $placement->audits->sortByDesc('id')->values();
    @endphp

    <div class="max-w-5xl">
        {{-- Navigasi & aksi --}}
        <div class="flex items-center justify-between gap-3">
            <a class="inline-flex min-h-11 items-center text-sm font-semibold text-teal-700 hover:underline" href="{{ route('placements.index') }}">&larr; Kembali ke daftar</a>
            <a href="{{ route('placements.edit', $placement) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                Edit penempatan
            </a>
        </div>

        <header class="mt-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Detail penempatan PKL</p>
            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
                <h1 class="min-w-0 break-words text-2xl font-semibold tracking-tight">{{ $name }}</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold {{ $m[1] }}">
                    <span class="h-2 w-2 rounded-full {{ $m[2] }}" aria-hidden="true"></span>{{ $m[0] }}
                </span>
            </div>
        </header>

        @if (session('status'))
            <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
        @endif

        {{-- Identitas: siswa -> perusahaan --}}
        <section class="mt-6 grid gap-3 md:grid-cols-[1fr_auto_1fr] md:items-stretch" aria-label="Siswa dan perusahaan">
            <div class="flex items-center gap-4 rounded-xl border border-ink-950/10 bg-white p-5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-ink-950 text-sm font-semibold text-white" aria-hidden="true">{{ $initials }}</span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted">Siswa</p>
                    <p class="mt-0.5 break-words font-semibold">{{ $name }}</p>
                    <p class="mt-0.5 text-sm text-muted">NIS <span class="tabular-nums">{{ $profile?->nis ?? '—' }}</span></p>
                </div>
            </div>
            <div class="hidden items-center text-muted md:flex" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </div>
            <div class="flex items-center gap-4 rounded-xl border border-ink-950/10 bg-white p-5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-teal-500/10 text-teal-700" aria-hidden="true">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16"/><path d="M15 9h4a1 1 0 0 1 1 1v11"/><path d="M8 8h3M8 12h3M8 16h3M2 21h20"/></svg>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted">Tempat PKL</p>
                    <p class="mt-0.5 break-words font-semibold">
                        @if ($company)<a href="{{ route('companies.show', $company) }}" class="hover:underline">{{ $company->name }}</a>@else — @endif
                    </p>
                    <p class="mt-0.5 text-sm text-muted">Tahun ajaran {{ $year }}</p>
                </div>
            </div>
        </section>

        <div class="mt-5 grid gap-5 lg:grid-cols-[3fr_2fr]">
            <div class="grid content-start gap-5">
                {{-- Periode --}}
                <section class="rounded-xl border border-ink-950/10 bg-white p-5" aria-labelledby="h-periode">
                    <h2 id="h-periode" class="text-sm font-semibold">Periode PKL</h2>
                    <dl class="mt-4 grid grid-cols-2 gap-4 text-sm">
                        <div><dt class="text-muted">Mulai</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ $day($start) }}</dd></div>
                        <div><dt class="text-muted">Selesai</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ $day($end) }}</dd></div>
                    </dl>
                    @if ($pct !== null)
                        <div class="mt-5">
                            <div class="h-2 overflow-hidden rounded-full bg-ink-950/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}" aria-label="Kemajuan periode PKL">
                                <div class="h-full rounded-full bg-teal-500" style="width: {{ $pct }}%"></div>
                            </div>
                            <div class="mt-2 flex flex-wrap justify-between gap-x-3 text-xs text-muted tabular-nums">
                                <span>{{ $phase }}</span>
                                <span>{{ number_format($total) }} hari kalender</span>
                            </div>
                        </div>
                    @endif
                </section>

                {{-- Catatan --}}
                <section class="rounded-xl border border-ink-950/10 bg-white p-5" aria-labelledby="h-catatan">
                    <h2 id="h-catatan" class="text-sm font-semibold">Catatan</h2>
                    @if (filled($placement->notes))
                        <p class="mt-3 whitespace-pre-line break-words text-sm leading-6">{{ $placement->notes }}</p>
                    @else
                        <p class="mt-3 text-sm text-muted">Tidak ada catatan.</p>
                    @endif
                </section>
            </div>

            {{-- Pembimbing industri --}}
            <section class="content-start rounded-xl border border-ink-950/10 bg-white p-5" aria-labelledby="h-pembimbing">
                <h2 id="h-pembimbing" class="text-sm font-semibold">Pembimbing industri</h2>
                @if ($hasSup)
                    <p class="mt-3 break-words text-base font-semibold">{{ filled($sup['name']) ? $sup['name'] : 'Nama belum diisi' }}</p>
                    <p class="text-sm text-muted">{{ filled($sup['position']) ? $sup['position'] : 'Jabatan belum diisi' }}</p>
                    <ul class="mt-4 grid gap-2 border-t border-ink-950/5 pt-4 text-sm">
                        <li class="flex items-start gap-3">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8.1 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2Z"/></svg>
                            <span class="min-w-0"><span class="sr-only">Kontak: </span>
                                @if (filled($sup['phone']))<a href="{{ $telHref($sup['phone']) }}" class="break-words font-medium tabular-nums text-teal-700 hover:underline">{{ $sup['phone'] }}</a>@else<span class="text-muted">Kontak belum diisi</span>@endif
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <span class="min-w-0"><span class="sr-only">Email: </span>
                                @if (filled($sup['email']))<a href="mailto:{{ $sup['email'] }}" class="break-all font-medium text-teal-700 hover:underline">{{ $sup['email'] }}</a>@else<span class="text-muted">Email belum diisi</span>@endif
                            </span>
                        </li>
                    </ul>
                @else
                    <p class="mt-3 text-sm text-muted">Data pembimbing industri belum diisi.</p>
                    <a href="{{ route('placements.edit', $placement) }}" class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-teal-700 hover:underline">Lengkapi lewat Edit</a>
                @endif
            </section>
        </div>

        {{-- Riwayat perubahan --}}
        <section class="mt-5 rounded-xl border border-ink-950/10 bg-white p-5" aria-labelledby="h-riwayat">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="h-riwayat" class="text-sm font-semibold">Riwayat perubahan</h2>
                <p class="text-xs text-muted">Terbaru di atas</p>
            </div>
            @if ($audits->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada riwayat tercatat.</p>
            @else
                <ol class="mt-4">
                    @foreach ($audits as $audit)
                        @php
                            $am = $actionMeta[$audit->action] ?? [ucfirst((string) $audit->action), 'bg-ink-800'];
                            $old = is_array($audit->old_values) ? $audit->old_values : [];
                            $new = is_array($audit->new_values) ? $audit->new_values : [];
                            $changedKeys = collect($new)->filter(fn ($v, $k) => isset($fieldLabels[$k]) && ($old[$k] ?? null) != $v)->keys();
                            $changedNames = $changedKeys->map(fn ($k) => $fieldLabels[$k])->values();
                            $statusChanged = $audit->action === 'updated' && $changedKeys->contains('status');
                            $when = $audit->created_at?->timezone(config('app.timezone'));
                        @endphp
                        <li class="relative flex gap-4 pb-6 last:pb-0">
                            @unless ($loop->last)<span class="absolute left-[7px] top-4 h-full w-px bg-ink-950/10" aria-hidden="true"></span>@endunless
                            <span class="relative mt-1 h-4 w-4 shrink-0 rounded-full border-2 border-white ring-1 ring-ink-950/15 {{ $am[1] }}" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1 text-sm">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5">
                                    <p class="font-semibold">{{ $am[0] }}</p>
                                    <time class="text-xs text-muted tabular-nums" @if ($when) datetime="{{ $when->toIso8601String() }}" @endif>{{ $when ? $when->locale('id')->isoFormat('D MMM YYYY, HH:mm') : '—' }}</time>
                                </div>
                                <p class="mt-0.5 text-xs text-muted">oleh {{ $audit->performer?->name ?? 'sistem' }}</p>
                                @if ($audit->action === 'updated' && $changedNames->isNotEmpty())
                                    <p class="mt-1.5 text-xs leading-5">Yang diubah: <span class="font-medium">{{ $changedNames->implode(', ') }}</span></p>
                                @endif
                                @if ($statusChanged)
                                    <p class="mt-1 text-xs text-muted">Status: {{ $statusLabel($old['status'] ?? null) }} &rarr; <span class="font-medium text-ink-950">{{ $statusLabel($new['status'] ?? null) }}</span></p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection