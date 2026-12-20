@extends('layouts.student')

@section('title', 'Dashboard | PKL BEDEH')
@section('title-short', 'Dashboard')

@section('content')
<div class="space-y-8">
    <header class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-muted">Portal siswa &middot; Tahun ajaran {{ $profile->schoolClass?->academicYear?->name ?: '-' }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">Halo, {{ $profile->full_name ?: $user->name }}</h1>
            <p class="mt-1 text-sm text-muted">Berikut ringkasan aktivitas PKL Anda.</p>
        </div>
    </header>

    @if (session('status'))
        <div class="rounded-lg border border-teal-600/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
    @endif

    <section aria-labelledby="judul-data-siswa">
        <h2 id="judul-data-siswa" class="sr-only">Data siswa</h2>
        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-ink-950/10 bg-ink-950/10 lg:grid-cols-4">
            <div class="bg-white px-5 py-4">
                <dt class="text-xs font-medium text-muted">NIS</dt>
                <dd class="mt-1 font-semibold tabular-nums">{{ $profile->nis }}</dd>
            </div>
            <div class="bg-white px-5 py-4">
                <dt class="text-xs font-medium text-muted">Kelas</dt>
                <dd class="mt-1 font-semibold">{{ $profile->schoolClass?->name ?: 'Belum ditetapkan' }}</dd>
            </div>
            <div class="bg-white px-5 py-4">
                <dt class="text-xs font-medium text-muted">Tahun ajaran</dt>
                <dd class="mt-1 font-semibold">{{ $profile->schoolClass?->academicYear?->name ?: '-' }}</dd>
            </div>
            <div class="bg-white px-5 py-4">
                <dt class="text-xs font-medium text-muted">Status penempatan</dt>
                <dd class="mt-1 font-semibold">{{ $placement ? 'Aktif' : 'Belum ada' }}</dd>
            </div>
        </dl>
    </section>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section aria-labelledby="judul-penempatan" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <h2 id="judul-penempatan" class="text-base font-semibold">Penempatan PKL</h2>
                <a href="{{ route('student.pkl') }}" class="shrink-0 text-sm font-semibold text-teal-600 hover:underline">Informasi PKL</a>
            </div>

            @if ($placement)
                <dl class="mt-5 grid gap-5 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted">Perusahaan</dt>
                        <dd class="mt-1 font-semibold">{{ $placement->company->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Pembimbing industri</dt>
                        <dd class="mt-1 font-semibold">{{ $placement->industrial_supervisor_name ?: 'Belum diisi' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Tanggal mulai</dt>
                        <dd class="mt-1">{{ $placement->starts_on->format('d-m-Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Tanggal selesai</dt>
                        <dd class="mt-1">{{ $placement->ends_on->format('d-m-Y') }}</dd>
                    </div>
                </dl>
            @else
                <div class="mt-5 rounded-lg border border-dashed border-ink-950/20 px-5 py-8 text-center">
                    <p class="font-medium">Belum ada penempatan aktif</p>
                    <p class="mt-1 text-sm text-muted">Informasi penempatan akan tampil setelah admin menetapkannya.</p>
                </div>
            @endif
        </section>

        <section aria-labelledby="judul-aktivitas" class="space-y-3">
            <h2 id="judul-aktivitas" class="text-base font-semibold">Aktivitas</h2>

            <a href="{{ route('student.attendance.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-ink-950/10 bg-white px-5 py-4 text-sm font-semibold transition hover:border-teal-600/40 hover:text-teal-600">
                Presensi
                <span aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('student.journals.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-ink-950/10 bg-white px-5 py-4 text-sm font-semibold transition hover:border-teal-600/40 hover:text-teal-600">
                Jurnal kegiatan
                <span aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('student.attendance.corrections.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-ink-950/10 bg-white px-5 py-4 text-sm font-semibold transition hover:border-teal-600/40 hover:text-teal-600">
                Permintaan koreksi
                <span aria-hidden="true">&rarr;</span>
            </a>
        </section>
    </div>
</div>
@endsection