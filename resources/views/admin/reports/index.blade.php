@extends('layouts.admin')

@section('title', 'Laporan PKL | PKL BEDEH')
@section('title-short', 'Laporan PKL')

@section('content')
<div class="space-y-8">

    {{-- Header --}}
    <header class="flex flex-col gap-5 border-b border-ink-950/10 pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Administrasi dan monitoring</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink-950">Laporan PKL</h1>
            <p class="mt-2 text-sm leading-6 text-muted">Tinjau, cari, dan unduh laporan pelaksanaan Praktik Kerja Lapangan siswa.</p>
        </div>
        <dl class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm">
            <dt class="text-muted">Periode ringkasan</dt>
            <dd class="inline-flex min-h-9 items-center rounded-lg border border-ink-950/15 bg-white px-3 font-semibold text-ink-950">{{ $academicYear?->name ?? 'Semua tahun ajaran' }}</dd>
        </dl>
    </header>

    {{-- Statistik: satu panel dengan pemisah --}}
    <section aria-labelledby="judul-ringkasan" class="space-y-3">
        <h2 id="judul-ringkasan" class="sr-only">Ringkasan laporan</h2>
        <dl class="grid grid-cols-2 overflow-hidden rounded-xl border border-ink-950/10 bg-white lg:grid-cols-4">
            <div class="border-b border-r border-ink-950/10 px-5 py-5 lg:border-b-0">
                <dt class="text-sm font-medium text-muted">Siswa dalam periode</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums text-ink-950">{{ number_format($summary['total_students']) }}</dd>
            </div>
            <div class="border-b border-ink-950/10 px-5 py-5 lg:border-b-0 lg:border-r">
                <dt class="text-sm font-medium text-muted">Penempatan aktif</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums text-ink-950">{{ number_format($summary['active_placement_students']) }}</dd>
            </div>
            <div class="border-r border-ink-950/10 px-5 py-5">
                <dt class="text-sm font-medium text-muted">Jurnal tercatat</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums text-ink-950">{{ number_format($summary['total_journals']) }}</dd>
            </div>
            <div class="px-5 py-5">
                <dt class="text-sm font-medium text-muted">Presensi tercatat</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums text-ink-950">{{ number_format($summary['total_attendance']) }}</dd>
            </div>
        </dl>

        <dl class="grid gap-3 sm:grid-cols-3">
            <div class="flex items-center justify-between rounded-lg bg-white px-4 py-3 text-sm ring-1 ring-ink-950/10">
                <dt class="text-muted">Penempatan aktif</dt>
                <dd class="font-semibold tabular-nums text-ink-950">{{ number_format($summary['placements_by_status']['active']) }}</dd>
            </div>
            <div class="flex items-center justify-between rounded-lg bg-white px-4 py-3 text-sm ring-1 ring-ink-950/10">
                <dt class="text-muted">Penempatan selesai</dt>
                <dd class="font-semibold tabular-nums text-ink-950">{{ number_format($summary['placements_by_status']['completed']) }}</dd>
            </div>
            <div class="flex items-center justify-between rounded-lg bg-white px-4 py-3 text-sm ring-1 ring-ink-950/10">
                <dt class="text-muted">Penempatan dibatalkan</dt>
                <dd class="font-semibold tabular-nums text-ink-950">{{ number_format($summary['placements_by_status']['cancelled']) }}</dd>
            </div>
        </dl>
    </section>

    {{-- Jenis laporan: pintu utama --}}
    <section aria-labelledby="judul-jenis" class="space-y-4">
        <h2 id="judul-jenis" class="text-lg font-semibold text-ink-950">Pilih jenis laporan</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <a href="{{ route('admin.reports.individual.index') }}" class="group flex flex-col justify-between gap-6 rounded-xl border border-ink-950/10 bg-white p-6 transition hover:border-teal-600/50 focus-visible:outline-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Per siswa</p>
                    <h3 class="mt-2 text-xl font-semibold text-ink-950">Laporan Individual</h3>
                    <p class="mt-2 text-sm leading-6 text-muted">Cari siswa, lalu tinjau identitas, penempatan PKL, rekap presensi, dan jurnal kegiatan. Unduh laporan per siswa dalam PDF atau Excel.</p>
                </div>
                <span class="inline-flex items-center gap-2 text-sm font-semibold text-ink-950 group-hover:text-teal-700">Buka laporan individual <span aria-hidden="true">&rarr;</span></span>
            </a>
            <a href="{{ route('admin.reports.recap.index') }}" class="group flex flex-col justify-between gap-6 rounded-xl border border-ink-950/10 bg-white p-6 transition hover:border-teal-600/50 focus-visible:outline-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Seluruh siswa</p>
                    <h3 class="mt-2 text-xl font-semibold text-ink-950">Rekapitulasi Seluruh Siswa</h3>
                    <p class="mt-2 text-sm leading-6 text-muted">Saring data siswa, presensi, dan jurnal dalam satu tabel rekap. Ekspor hasil filter ke Excel atau PDF.</p>
                </div>
                <span class="inline-flex items-center gap-2 text-sm font-semibold text-ink-950 group-hover:text-teal-700">Buka rekapitulasi <span aria-hidden="true">&rarr;</span></span>
            </a>
        </div>
    </section>

    {{-- Panduan singkat --}}
    <section aria-labelledby="judul-panduan" class="rounded-xl border border-dashed border-ink-950/20 bg-white p-5 sm:p-6">
        <h2 id="judul-panduan" class="text-sm font-semibold text-ink-950">Catatan tentang data laporan</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-muted">
            <li>Angka pada halaman ini mengikuti tahun ajaran aktif.</li>
            <li>Indikator ketersediaan data hanya menunjukkan data yang tercatat, bukan penilaian atau pengesahan laporan PKL.</li>
            <li>Laporan individual menampilkan izin dan sakit yang telah disetujui; kategori alpa dan terlambat belum tersedia.</li>
        </ul>
    </section>
</div>
@endsection