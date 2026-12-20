@extends('layouts.admin')

@section('title', 'Laporan PKL Individual | PKL BEDEH')
@section('title-short', 'Laporan Siswa')

@section('content')
@php
    $student = $report['student'];
    $placement = $report['placement'];
    $studentName = $student->full_name ?: $student->user?->name;
    $statusLabels = ['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    $attendanceCards = [
        ['Hari tercatat', 'total_days'],
        ['Check-in', 'checked_in'],
        ['Presensi lengkap', 'completed'],
        ['Check-in tercatat', 'check_ins'],
        ['Check-out tercatat', 'check_outs'],
        ['Koreksi menunggu', 'pending_corrections'],
        ['Izin disetujui', 'permit_izin'],
        ['Sakit disetujui', 'permit_sakit'],
    ];
    $journalCards = [
        ['Total', 'total'],
        ['Draft', 'draft'],
        ['Submitted', 'submitted'],
        ['Under Review', 'under_review'],
        ['Revision Required', 'revision_required'],
        ['Approved', 'approved'],
    ];
@endphp

<div class="space-y-8">
    <nav aria-label="Breadcrumb" class="text-sm text-muted">
        <a href="{{ route('admin.reports.index') }}" class="font-medium text-teal-700 hover:underline">Laporan PKL</a>
        <span aria-hidden="true"> / </span>
        <a href="{{ route('admin.reports.individual.index', request()->query()) }}" class="font-medium text-teal-700 hover:underline">Laporan Individual</a>
        <span aria-hidden="true"> / </span>
        <span class="text-ink-950">{{ $studentName ?: 'Siswa' }}</span>
    </nav>

    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Laporan PKL individual</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight break-words">{{ $studentName ?: 'Belum tersedia' }}</h1>
            <p class="mt-1 text-sm text-muted tabular-nums">NIS {{ $student->nis ?: 'tidak tersedia' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.reports.individual.pdf', array_merge(['student' => $student->id], request()->query())) }}" class="inline-flex min-h-11 items-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold text-ink-800 transition hover:bg-paper">Unduh PDF</a>
            <a href="{{ route('admin.reports.individual.excel', array_merge(['student' => $student->id], request()->query())) }}" class="inline-flex min-h-11 items-center rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800">Unduh Excel</a>
        </div>
    </header>

    <div class="grid gap-6 xl:grid-cols-2">
        <section aria-labelledby="judul-identitas" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
            <h2 id="judul-identitas" class="text-base font-semibold">Identitas siswa</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-medium text-muted">Nama lengkap</dt><dd class="mt-1 font-semibold break-words">{{ $studentName ?: 'Belum tersedia' }}</dd></div>
                <div><dt class="text-xs font-medium text-muted">NIS</dt><dd class="mt-1 font-medium tabular-nums">{{ $student->nis ?: 'Belum tersedia' }}</dd></div>
                <div><dt class="text-xs font-medium text-muted">Kelas</dt><dd class="mt-1 font-medium">{{ $student->schoolClass?->name ?? 'Belum tersedia' }}</dd></div>
                <div><dt class="text-xs font-medium text-muted">Program keahlian</dt><dd class="mt-1 font-medium">Program keahlian tidak tersedia</dd></div>
                <div><dt class="text-xs font-medium text-muted">Tahun ajaran</dt><dd class="mt-1 font-medium">{{ $placement?->academicYear?->name ?? $report['academic_year']?->name ?? $student->schoolClass?->academicYear?->name ?? 'Belum tersedia' }}</dd></div>
                <div><dt class="text-xs font-medium text-muted">Wali kelas</dt><dd class="mt-1 font-medium">{{ $student->schoolClass?->wali?->name ?? 'Belum tersedia' }}</dd></div>
            </dl>
        </section>

        <section aria-labelledby="judul-penempatan" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
            <h2 id="judul-penempatan" class="text-base font-semibold">Informasi penempatan PKL</h2>
            @if ($placement)
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">Perusahaan</dt><dd class="mt-1 font-semibold break-words">{{ $placement->company?->name ?? 'Belum tersedia' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">Alamat perusahaan</dt><dd class="mt-1 leading-6 break-words">{{ $placement->company?->address ?: 'Belum tersedia' }}</dd></div>
                    <div><dt class="text-xs font-medium text-muted">Periode PKL</dt><dd class="mt-1 font-medium tabular-nums">{{ $placement->starts_on?->format('d-m-Y') ?? 'Belum tersedia' }} s.d. {{ $placement->ends_on?->format('d-m-Y') ?? 'Belum tersedia' }}</dd></div>
                    <div><dt class="text-xs font-medium text-muted">Status</dt><dd class="mt-1 font-medium">{{ $statusLabels[$placement->status] ?? $placement->status }}</dd></div>
                    <div><dt class="text-xs font-medium text-muted">Pembimbing sekolah</dt><dd class="mt-1 font-medium">{{ $placement->schoolAdvisor?->full_name ?? 'Belum tersedia' }}</dd></div>
                    <div><dt class="text-xs font-medium text-muted">Pembimbing industri</dt><dd class="mt-1 font-medium">{{ $placement->industrial_supervisor_name ?: 'Belum tersedia' }}</dd></div>
                </dl>
            @else
                <div class="mt-4 rounded-lg border border-dashed border-ink-950/20 px-5 py-8 text-center">
                    <p class="font-medium">Belum ada penempatan</p>
                    <p class="mt-1 text-sm text-muted">Tidak ada penempatan untuk filter periode yang dipilih.</p>
                </div>
            @endif
        </section>
    </div>

    <section aria-labelledby="judul-presensi" class="space-y-4">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="judul-presensi" class="text-base font-semibold">Rekapitulasi presensi</h2>
                <p class="mt-1 text-sm text-muted">
                    Periode {{ $report['period_start'] ? \Illuminate\Support\Carbon::parse($report['period_start'])->format('d-m-Y') : 'tidak dibatasi' }}
                    &ndash; {{ $report['period_end'] ? \Illuminate\Support\Carbon::parse($report['period_end'])->format('d-m-Y') : 'tidak dibatasi' }}
                </p>
            </div>
        </div>

        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-ink-950/10 bg-ink-950/10 md:grid-cols-3 xl:grid-cols-6">
            @foreach ($attendanceCards as [$label, $key])
                <div class="bg-white px-4 py-3.5">
                    <dt class="text-xs font-medium text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($report['attendance_summary'][$key]) }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="text-xs text-muted">Hari izin dan sakit hanya dihitung dari pengajuan yang telah disetujui. Permintaan koreksi tidak dihitung sebagai kejadian presensi.</p>

        @if ($attendance->isNotEmpty())
            <div class="hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white md:block">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[38rem] text-left text-sm">
                        <caption class="sr-only">Catatan presensi siswa</caption>
                        <thead class="border-b border-ink-950/10 bg-paper text-xs text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
                                <th scope="col" class="px-5 py-3 font-medium">Status</th>
                                <th scope="col" class="px-5 py-3 font-medium">Check-in</th>
                                <th scope="col" class="px-5 py-3 font-medium">Check-out</th>
                                <th scope="col" class="px-5 py-3 font-medium">Koreksi pending</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-950/10">
                            @foreach ($attendance as $record)
                                <tr>
                                    <td class="px-5 py-3 tabular-nums">{{ $record->attendance_date?->format('d-m-Y') }}</td>
                                    <td class="px-5 py-3">{{ $record->status === 'completed' ? 'Lengkap' : 'Belum lengkap' }}</td>
                                    <td class="px-5 py-3 tabular-nums">{{ $record->checked_in_at?->timezone(config('app.timezone'))->format('H:i') ?? '-' }}</td>
                                    <td class="px-5 py-3 tabular-nums">{{ $record->checked_out_at?->timezone(config('app.timezone'))->format('H:i') ?? '-' }}</td>
                                    <td class="px-5 py-3 tabular-nums">{{ $record->pending_correction_requests_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <ul class="space-y-3 md:hidden">
                @foreach ($attendance as $record)
                    <li class="rounded-xl border border-ink-950/10 bg-white p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-semibold tabular-nums">{{ $record->attendance_date?->format('d-m-Y') }}</p>
                            <span class="text-sm text-muted">{{ $record->status === 'completed' ? 'Lengkap' : 'Belum lengkap' }}</span>
                        </div>
                        <dl class="mt-3 grid grid-cols-3 gap-3 text-sm">
                            <div><dt class="text-xs text-muted">Check-in</dt><dd class="mt-1 tabular-nums">{{ $record->checked_in_at?->timezone(config('app.timezone'))->format('H:i') ?? '-' }}</dd></div>
                            <div><dt class="text-xs text-muted">Check-out</dt><dd class="mt-1 tabular-nums">{{ $record->checked_out_at?->timezone(config('app.timezone'))->format('H:i') ?? '-' }}</dd></div>
                            <div><dt class="text-xs text-muted">Koreksi pending</dt><dd class="mt-1 tabular-nums">{{ $record->pending_correction_requests_count }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="rounded-xl border border-dashed border-ink-950/20 bg-white px-5 py-8 text-center">
                <p class="font-medium">Belum ada catatan presensi</p>
                <p class="mt-1 text-sm text-muted">Belum tersedia catatan presensi pada periode ini.</p>
            </div>
        @endif
    </section>

    <section aria-labelledby="judul-izin-sakit-disetujui" class="space-y-3">
        <div>
            <h2 id="judul-izin-sakit-disetujui" class="text-base font-semibold">Izin/sakit disetujui</h2>
            <p class="mt-1 text-sm text-muted">Kategori harian ini tidak membuat atau mengubah catatan presensi.</p>
        </div>
        <div class="overflow-x-auto rounded-xl border border-ink-950/10 bg-white">
            <table class="w-full min-w-[32rem] text-left text-sm">
                <caption class="sr-only">Tanggal izin dan sakit yang disetujui</caption>
                <thead class="border-b border-ink-950/10 bg-paper text-xs text-muted">
                    <tr><th scope="col" class="px-5 py-3 font-medium">Tanggal</th><th scope="col" class="px-5 py-3 font-medium">Kategori</th><th scope="col" class="px-5 py-3 font-medium">Rentang pengajuan</th></tr>
                </thead>
                <tbody class="divide-y divide-ink-950/10">
                    @forelse ($report['permit_days'] as $day)
                        <tr>
                            <td class="px-5 py-3 tabular-nums">{{ $day['attendance_date']->format('d-m-Y') }}</td>
                            <td class="px-5 py-3">{{ $day['type'] === 'izin' ? 'Izin' : 'Sakit' }}</td>
                            <td class="px-5 py-3 tabular-nums">{{ $day['permit']->start_date->format('d-m-Y') }} – {{ $day['permit']->end_date->format('d-m-Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-8 text-center text-muted">Belum ada izin atau sakit disetujui pada periode laporan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="judul-jurnal" class="space-y-4">
        <div>
            <h2 id="judul-jurnal" class="text-base font-semibold">Rekapitulasi jurnal kegiatan</h2>
        </div>

        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-ink-950/10 bg-ink-950/10 sm:grid-cols-3 xl:grid-cols-6">
            @foreach ($journalCards as [$label, $key])
                <div class="bg-white px-4 py-3.5">
                    <dt class="text-xs font-medium text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($report['journal_summary'][$key]) }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[42rem] text-left text-sm">
                    <caption class="sr-only">Riwayat jurnal kegiatan siswa</caption>
                    <thead class="border-b border-ink-950/10 bg-paper text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Tanggal kegiatan</th>
                            <th scope="col" class="px-5 py-3 font-medium">Judul kegiatan</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 font-medium">Terakhir diperbarui</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/10">
                        @forelse ($journals as $journal)
                            <tr class="hover:bg-paper">
                                <td class="px-5 py-3.5 tabular-nums">{{ $journal->activity_date?->format('d-m-Y') }}</td>
                                <td class="px-5 py-3.5 font-medium break-words">{{ $journal->title }}</td>
                                <td class="px-5 py-3.5">{{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$journal->status] ?? $journal->status }}</td>
                                <td class="px-5 py-3.5 tabular-nums">{{ $journal->updated_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-right"><a href="{{ route('monitoring.journals.show', $journal) }}" class="inline-flex min-h-11 items-center font-semibold text-teal-700 hover:underline">Lihat jurnal</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-muted">Belum tersedia jurnal kegiatan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <ul class="divide-y divide-ink-950/10 md:hidden">
                @forelse ($journals as $journal)
                    <li class="space-y-1.5 px-4 py-4">
                        <p class="text-xs text-muted tabular-nums">{{ $journal->activity_date?->format('d-m-Y') }}</p>
                        <p class="font-semibold break-words">{{ $journal->title }}</p>
                        <p class="text-sm">{{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$journal->status] ?? $journal->status }}</p>
                        <p class="text-xs text-muted tabular-nums">Diperbarui {{ $journal->updated_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?? '-' }}</p>
                        <a href="{{ route('monitoring.journals.show', $journal) }}" class="inline-flex min-h-11 items-center font-semibold text-teal-700 hover:underline">Lihat jurnal</a>
                    </li>
                @empty
                    <li class="px-4 py-10 text-center text-sm text-muted">Belum tersedia jurnal kegiatan pada periode ini.</li>
                @endforelse
            </ul>
            <div class="border-t border-ink-950/10 px-5 py-4">{{ $journals->links() }}</div>
        </div>
    </section>

    <section aria-labelledby="judul-ketersediaan" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
        <h2 id="judul-ketersediaan" class="text-base font-semibold">Ketersediaan data</h2>
        <p class="mt-1 text-sm text-muted">Indikator ini hanya menunjukkan ketersediaan data, bukan kelengkapan formal atau pengesahan laporan PKL.</p>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([['Identitas siswa', 'identity'], ['Penempatan PKL', 'placement'], ['Riwayat presensi', 'attendance'], ['Jurnal kegiatan', 'journal']] as [$label, $key])
                <div class="flex items-center justify-between gap-3 rounded-lg border border-ink-950/10 px-4 py-3">
                    <dt class="text-sm">{{ $label }}</dt>
                    <dd class="text-sm font-semibold {{ $report['availability'][$key] ? 'text-teal-700' : 'text-muted' }}">{{ $report['availability'][$key] ? 'Data tersedia' : 'Belum tersedia' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>
@endsection