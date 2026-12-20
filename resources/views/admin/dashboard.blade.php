{{-- ui:dashboard-v3 --}}
@extends('layouts.admin')

@section('title', 'Dashboard Admin | PKL BEDEH')
@section('title-short', 'Dashboard')

@section('content')
    @php
        $totalAccounts = $activatedAccountCount + $pendingAccountCount;
        $activationPct = $totalAccounts > 0 ? (int) round($activatedAccountCount / $totalAccounts * 100) : 0;
        $placementPct = $studentCount > 0 ? min(100, (int) round($activePlacementCount / $studentCount * 100)) : 0;
        $kpis = [
            ['Total siswa', $studentCount, 'students.index'],
            ['Total perusahaan', $companyCount, 'companies.index'],
            ['Guru pembimbing sekolah', $schoolAdvisorCount, 'school-advisors.index'],
            ['Penempatan aktif', $activePlacementCount, 'placements.index'],
        ];
        $shortcuts = [
            ['Data siswa', 'students.index'], ['Impor data siswa', 'students.import.create'],
            ['Perusahaan', 'companies.index'], ['Guru pembimbing', 'school-advisors.index'],
            ['Aktivasi akun', 'admin.activations.index'], ['Penempatan', 'placements.index'],
            ['Kelas', 'classes.index'], ['Akun staf', 'admin.users.index'],
        ];
    @endphp

    <div data-ui="dashboard-v3" class="space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm text-muted">Panel administrasi &middot; 2026/2027</p>
                <h1 id="judul-dashboard" class="mt-1 text-2xl font-semibold tracking-tight">Dashboard admin</h1>
                <p class="mt-1 text-sm text-muted">
                    @if (request()->user()?->name) Selamat datang, {{ request()->user()->name }}. @endif
                    Ringkasan data operasional PKL tahun ajaran 2026/2027.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('students.index') }}" class="inline-flex h-10 items-center rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800">Lihat data siswa</a>
                <a href="{{ route('admin.activations.index') }}" class="inline-flex h-10 items-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold text-ink-800 transition hover:bg-paper">Kelola aktivasi akun</a>
            </div>
        </header>

        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($kpis as [$label, $value, $route])
                <a href="{{ route($route) }}" class="rounded-xl border border-ink-950/10 bg-white p-4 transition hover:border-teal-600/40 sm:p-5">
                    <dt class="text-xs text-muted sm:text-sm">{{ $label }}</dt>
                    <dd class="mt-2 text-2xl font-semibold tabular-nums tracking-tight text-ink-950 sm:text-3xl">{{ number_format($value) }}</dd>
                </a>
            @endforeach
        </dl>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="rounded-xl border border-ink-950/10 bg-white p-6" aria-labelledby="judul-aktivasi">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="judul-aktivasi" class="text-base font-semibold">Aktivasi akun siswa</h2>
                        <p class="mt-1 text-sm text-muted"><span class="font-semibold tabular-nums text-ink-950">{{ number_format($activatedAccountCount) }}</span> dari <span class="tabular-nums">{{ number_format($totalAccounts) }}</span> akun sudah aktif</p>
                    </div>
                    <a href="{{ route('admin.activations.index') }}" class="shrink-0 text-sm font-semibold text-teal-600 hover:underline">Kelola</a>
                </div>

                @if ($totalAccounts === 0)
                    <p class="mt-5 text-sm text-muted">Belum ada akun siswa. Impor data siswa untuk memulai.</p>
                @else
                    <div class="mt-5 h-2 overflow-hidden rounded-full bg-ink-950/10" role="progressbar" aria-label="Persentase akun siswa yang sudah aktif" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $activationPct }}">
                        <div class="h-full rounded-full bg-teal-500" style="width: {{ $activationPct }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-muted tabular-nums">{{ $activationPct }}% aktif</p>
                @endif

                <dl class="mt-5 grid grid-cols-3 gap-3 border-t border-ink-950/10 pt-5">
                    <div><dt class="text-xs text-muted">Sudah aktif</dt><dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($activatedAccountCount) }}</dd></div>
                    <div><dt class="text-xs text-muted">Belum aktif</dt><dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($pendingAccountCount) }}</dd></div>
                    <div><dt class="text-xs text-muted">Tanpa token</dt><dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($accountsWithoutTokenCount) }}</dd></div>
                </dl>

                @if ($accountsWithoutTokenCount > 0)
                    <p class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="note">
                        {{ number_format($accountsWithoutTokenCount) }} akun belum memiliki token aktivasi.
                        <a href="{{ route('admin.activations.index') }}" class="font-semibold underline underline-offset-2">Buka Aktivasi akun</a>.
                    </p>
                @endif
            </section>

            <section class="rounded-xl border border-ink-950/10 bg-white p-6" aria-labelledby="judul-penempatan">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="judul-penempatan" class="text-base font-semibold">Penempatan PKL</h2>
                        <p class="mt-1 text-sm text-muted"><span class="font-semibold tabular-nums text-ink-950">{{ number_format($activePlacementCount) }}</span> penempatan aktif untuk <span class="tabular-nums">{{ number_format($studentCount) }}</span> siswa</p>
                    </div>
                    <a href="{{ route('placements.index') }}" class="shrink-0 text-sm font-semibold text-teal-600 hover:underline">Lihat</a>
                </div>

                <div class="mt-5 h-2 overflow-hidden rounded-full bg-ink-950/10" role="progressbar" aria-label="Penempatan aktif terhadap total siswa" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $placementPct }}">
                    <div class="h-full rounded-full bg-ink-950" style="width: {{ $placementPct }}%"></div>
                </div>
                <p class="mt-2 text-xs text-muted tabular-nums">{{ $placementPct }}% dari total siswa</p>

                <p class="mt-5 border-t border-ink-950/10 pt-5 text-sm text-muted">
                    Mitra tempat praktik: <span class="font-semibold tabular-nums text-ink-950">{{ number_format($companyCount) }}</span> perusahaan &middot;
                    pembimbing sekolah: <span class="font-semibold tabular-nums text-ink-950">{{ number_format($schoolAdvisorCount) }}</span> guru.
                </p>
            </section>
        </div>

        <section aria-labelledby="judul-pintasan">
            <h2 id="judul-pintasan" class="text-sm font-semibold text-muted">Pintasan menu</h2>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($shortcuts as [$label, $route])
                    <a href="{{ route($route) }}" class="flex min-h-12 items-center justify-between gap-2 rounded-xl border border-ink-950/10 bg-white px-4 py-3 text-sm font-semibold transition hover:border-teal-600/40 hover:text-teal-600">
                        {{ $label }}
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
@endsection