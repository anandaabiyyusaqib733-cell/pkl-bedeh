@extends('layouts.admin')

@section('title', 'Rekapitulasi Laporan PKL | PKL BEDEH')
@section('title-short', 'Rekapitulasi PKL')

@section('content')
<div class="space-y-6">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <nav aria-label="Breadcrumb" class="text-xs text-muted">
                <a href="{{ route('admin.reports.index') }}" class="font-medium text-teal-700 hover:underline">Laporan PKL</a>
                <span aria-hidden="true">/</span>
                <span class="text-ink-950">Rekapitulasi</span>
            </nav>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink-950">Rekapitulasi Seluruh Siswa</h1>
            <p class="mt-1 text-sm text-muted">Data rekap dan statistik mengikuti filter yang diterapkan.</p>
        </div>
        <a href="{{ route('admin.reports.individual.index') }}" class="inline-flex min-h-10 shrink-0 items-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold text-ink-800 transition hover:bg-paper">Buka laporan individual</a>
    </header>

    <section aria-label="Statistik sesuai filter">
        <dl class="grid grid-cols-2 overflow-hidden rounded-xl border border-ink-950/10 bg-white lg:grid-cols-5">
            @foreach ([['Siswa', 'total_students'], ['Penempatan aktif', 'active_placement_students'], ['Jurnal', 'total_journals'], ['Jurnal disetujui', 'approved_journals'], ['Presensi', 'total_attendance']] as [$label, $key])
                <div class="border-ink-950/10 px-5 py-4 [&:not(:nth-child(2n))]:border-r lg:[&:not(:nth-child(2n))]:border-r-0 lg:border-r last:border-r-0">
                    <dt class="text-xs font-medium text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-ink-950">{{ number_format($stats[$key]) }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <form method="GET" aria-label="Filter rekapitulasi" class="space-y-4 rounded-xl border border-ink-950/10 bg-white p-4 sm:p-5">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_minmax(0,1.3fr)] xl:items-end">
            <div>
                <label for="academic_year_id" class="mb-1.5 block text-xs font-medium text-muted">Tahun ajaran</label>
                <select id="academic_year_id" name="academic_year_id" class="min-h-10 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm">
                    <option value="">Tahun aktif</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((string) ($filters['academic_year_id'] ?? '') === (string) $year->id)>{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="class_id" class="mb-1.5 block text-xs font-medium text-muted">Kelas</label>
                <select id="class_id" name="class_id" class="min-h-10 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) ($filters['class_id'] ?? '') === (string) $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="company_id" class="mb-1.5 block text-xs font-medium text-muted">Perusahaan</label>
                <select id="company_id" name="company_id" class="min-h-10 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm">
                    <option value="">Semua perusahaan</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected((string) ($filters['company_id'] ?? '') === (string) $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="placement_status" class="mb-1.5 block text-xs font-medium text-muted">Status penempatan</label>
                <select id="placement_status" name="placement_status" class="min-h-10 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm">
                    <option value="">Semua status</option>
                    <option value="active" @selected(($filters['placement_status'] ?? '') === 'active')>Aktif</option>
                    <option value="completed" @selected(($filters['placement_status'] ?? '') === 'completed')>Selesai</option>
                    <option value="cancelled" @selected(($filters['placement_status'] ?? '') === 'cancelled')>Dibatalkan</option>
                </select>
            </div>
            <div>
                <label for="q" class="mb-1.5 block text-xs font-medium text-muted">Nama siswa atau NIS</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau NIS" class="min-h-10 w-full rounded-lg border border-ink-950/15 px-3 text-sm">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 border-t border-ink-950/10 pt-4">
            <button type="submit" class="min-h-10 rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800">Terapkan filter</button>
            <a href="{{ route('admin.reports.recap.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold text-ink-800 transition hover:bg-paper">Reset</a>
            <div class="ml-auto flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-muted">Ekspor sesuai filter:</span>
                <a href="{{ route('admin.reports.recap.excel', request()->query()) }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold text-ink-800 transition hover:bg-paper">Excel</a>
                <a href="{{ route('admin.reports.recap.pdf', request()->query()) }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold text-ink-800 transition hover:bg-paper">PDF</a>
            </div>
        </div>
    </form>

    <section aria-label="Tabel rekapitulasi siswa" class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
        <div class="hidden overflow-x-auto lg:block">
            <table class="w-full min-w-[84rem] text-left text-sm">
                <caption class="sr-only">Rekapitulasi siswa sesuai filter</caption>
                <thead class="bg-paper text-xs font-medium text-muted">
                    <tr class="border-b border-ink-950/10">
                        <th scope="col" class="w-12 px-4 py-2.5 font-medium">No.</th>
                        <th scope="col" class="min-w-[12rem] px-4 py-2.5 font-medium">Nama siswa</th>
                        <th scope="col" class="w-24 px-4 py-2.5 font-medium">NIS</th>
                        <th scope="col" class="w-36 px-4 py-2.5 font-medium">Kelas</th>
                        <th scope="col" class="min-w-[14rem] px-4 py-2.5 font-medium">Perusahaan</th>
                        <th scope="col" class="w-56 px-4 py-2.5 font-medium">Periode PKL</th>
                        <th scope="col" class="w-28 px-4 py-2.5 font-medium">Status</th>
                        <th scope="col" class="w-24 px-4 py-2.5 text-right font-medium">Presensi</th>
                        <th scope="col" class="w-20 px-4 py-2.5 text-right font-medium">Jurnal</th>
                        <th scope="col" class="w-24 px-4 py-2.5 text-right font-medium">Disetujui</th>
                        <th scope="col" class="w-36 px-4 py-2.5 font-medium">Ketersediaan</th>
                        <th scope="col" class="sticky right-0 w-32 bg-paper px-4 py-2.5"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-950/10">
                    @forelse ($students as $student)
                        @php
                            $placement = $student->placements->first();
                            $identityAvailable = filled($student->full_name ?: $student->user?->name) && filled($student->nis);
                            $hasAvailableData = $identityAvailable && $placement !== null && $student->report_attendance_count > 0 && $student->report_journals_count > 0;
                            $displayName = $student->full_name ?: $student->user?->name;
                            $periode = $placement ? (($placement->starts_on?->format('d-m-Y') ?? '-') . ' s.d. ' . ($placement->ends_on?->format('d-m-Y') ?? '-')) : '-';
                        @endphp
                        <tr class="group hover:bg-paper">
                            <td class="px-4 py-3 tabular-nums text-muted">{{ $students->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-semibold text-ink-950">{{ $displayName }}</td>
                            <td class="px-4 py-3 tabular-nums text-ink-800">{{ $student->nis ?: '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-ink-800">{{ $student->schoolClass?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-ink-800"><span class="block max-w-[14rem] truncate" title="{{ $placement?->company?->name }}">{{ $placement?->company?->name ?? '-' }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums text-ink-800">{{ $periode }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-ink-800">{{ ['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$placement?->status ?? ''] ?? 'Belum ada' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($student->report_attendance_count) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($student->report_journals_count) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($student->report_approved_journals_count) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap text-xs font-medium {{ $hasAvailableData ? 'text-teal-700' : 'text-muted' }}">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $hasAvailableData ? 'bg-teal-600' : 'bg-ink-950/25' }}"></span>
                                    {{ $hasAvailableData ? 'Data tersedia' : 'Belum tersedia' }}
                                </span>
                            </td>
                            <td class="sticky right-0 bg-white px-4 py-3 text-right group-hover:bg-paper">
                                <a href="{{ route('admin.reports.individual.show', array_merge(['student' => $student->id], request()->query())) }}" class="inline-flex min-h-9 items-center whitespace-nowrap rounded-md px-2 font-semibold text-ink-950 transition hover:bg-ink-950/5 hover:text-teal-700">Buka<span aria-hidden="true">&nbsp;&rarr;</span><span class="sr-only"> laporan {{ $displayName }}</span></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-5 py-14 text-center">
                                <p class="font-medium text-ink-950">Tidak ada data siswa untuk filter ini.</p>
                                <p class="mt-1 text-sm text-muted">Ubah filter atau reset untuk melihat seluruh siswa.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <ul class="divide-y divide-ink-950/10 lg:hidden">
            @forelse ($students as $student)
                @php
                    $placement = $student->placements->first();
                    $identityAvailable = filled($student->full_name ?: $student->user?->name) && filled($student->nis);
                    $hasAvailableData = $identityAvailable && $placement !== null && $student->report_attendance_count > 0 && $student->report_journals_count > 0;
                    $displayName = $student->full_name ?: $student->user?->name;
                @endphp
                <li class="space-y-3 px-4 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink-950 break-words">{{ $displayName }}</p>
                            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $student->nis ?: 'NIS tidak tersedia' }} &middot; {{ $student->schoolClass?->name ?? 'Kelas tidak tersedia' }}</p>
                        </div>
                        <span class="shrink-0 text-xs font-medium text-ink-800">{{ ['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$placement?->status ?? ''] ?? 'Belum ada' }}</span>
                    </div>
                    <p class="text-sm text-ink-800 break-words">{{ $placement?->company?->name ?? 'Perusahaan belum tersedia' }}</p>
                    <dl class="grid grid-cols-3 gap-2 rounded-lg bg-paper p-3 text-center">
                        <div><dt class="text-[11px] text-muted">Presensi</dt><dd class="mt-0.5 text-base font-semibold tabular-nums">{{ number_format($student->report_attendance_count) }}</dd></div>
                        <div><dt class="text-[11px] text-muted">Jurnal</dt><dd class="mt-0.5 text-base font-semibold tabular-nums">{{ number_format($student->report_journals_count) }}</dd></div>
                        <div><dt class="text-[11px] text-muted">Disetujui</dt><dd class="mt-0.5 text-base font-semibold tabular-nums">{{ number_format($student->report_approved_journals_count) }}</dd></div>
                    </dl>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs {{ $hasAvailableData ? 'text-teal-700 font-medium' : 'text-muted' }}">{{ $hasAvailableData ? 'Data tersedia' : 'Belum tersedia' }}</span>
                        <a href="{{ route('admin.reports.individual.show', array_merge(['student' => $student->id], request()->query())) }}" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-ink-950">Buka laporan<span aria-hidden="true">&nbsp;&rarr;</span><span class="sr-only"> {{ $displayName }}</span></a>
                    </div>
                </li>
            @empty
                <li class="px-4 py-12 text-center">
                    <p class="font-medium text-ink-950">Tidak ada data siswa untuk filter ini.</p>
                    <p class="mt-1 text-sm text-muted">Ubah filter atau reset untuk melihat seluruh siswa.</p>
                </li>
            @endforelse
        </ul>

        @if ($students->hasPages())
            <div class="flex flex-col gap-3 border-t border-ink-950/10 px-5 py-3 text-sm text-muted sm:flex-row sm:items-center sm:justify-between">
                <p>Menampilkan <span class="font-semibold text-ink-950 tabular-nums">{{ $students->firstItem() }}&ndash;{{ $students->lastItem() }}</span> dari <span class="font-semibold text-ink-950 tabular-nums">{{ $students->total() }}</span> siswa</p>
                {{ $students->links() }}
            </div>
        @endif
    </section>
</div>
@endsection