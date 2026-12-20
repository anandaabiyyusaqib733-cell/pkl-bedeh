@extends('layouts.admin')

@section('title', 'Laporan Individual | PKL BEDEH')
@section('title-short', 'Laporan Individual')

@section('content')
<div class="space-y-6">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <nav aria-label="Breadcrumb" class="text-xs text-muted">
                <a href="{{ route('admin.reports.index') }}" class="font-medium text-teal-700 hover:underline">Laporan PKL</a>
                <span aria-hidden="true">/</span>
                <span class="text-ink-950">Laporan Individual</span>
            </nav>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink-950">Laporan Individual</h1>
            <p class="mt-1 text-sm text-muted">Cari siswa untuk meninjau identitas dan riwayat PKL yang tersedia.</p>
        </div>
        <a href="{{ route('admin.reports.recap.index') }}" class="inline-flex min-h-10 shrink-0 items-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold text-ink-800 transition hover:bg-paper">Buka rekapitulasi</a>
    </header>

    <form method="GET" aria-label="Filter pencarian siswa" class="rounded-xl border border-ink-950/10 bg-white p-4 sm:p-5">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1.6fr)_repeat(4,minmax(0,1fr))_auto] xl:items-end">
            <div>
                <label for="q" class="mb-1.5 block text-xs font-medium text-muted">Nama siswa atau NIS</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau NIS" class="min-h-10 w-full rounded-lg border border-ink-950/15 px-3 text-sm">
            </div>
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
            <div class="flex gap-2">
                <button type="submit" class="min-h-10 flex-1 rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800 xl:flex-none">Cari siswa</button>
                <a href="{{ route('admin.reports.individual.index') }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold text-ink-800 transition hover:bg-paper xl:flex-none">Reset</a>
            </div>
        </div>
    </form>

    <section aria-label="Hasil pencarian" class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <caption class="sr-only">Hasil pencarian laporan individual</caption>
                <thead class="bg-paper text-xs font-medium text-muted">
                    <tr class="border-b border-ink-950/10">
                        <th scope="col" class="px-5 py-2.5 font-medium">Siswa</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Kelas</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Perusahaan</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Tahun ajaran</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Status</th>
                        <th scope="col" class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-950/10">
                    @forelse ($students as $student)
                        @php
                            $placement = $student->placements->first();
                            $detailUrl = route('admin.reports.individual.show', array_filter([
                                'student' => $student->id,
                                'academic_year_id' => $filters['academic_year_id'] ?? null,
                                'company_id' => $filters['company_id'] ?? null,
                            ], fn ($value) => $value !== null));
                            $displayName = $student->full_name ?: $student->user?->name;
                        @endphp
                        <tr class="group hover:bg-paper">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-ink-950">{{ $displayName }}</p>
                                <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $student->nis ?: 'NIS tidak tersedia' }}</p>
                            </td>
                            <td class="px-5 py-3 text-ink-800">{{ $student->schoolClass?->name ?? '-' }}</td>
                            <td class="px-5 py-3 text-ink-800">{{ $placement?->company?->name ?? '-' }}</td>
                            <td class="px-5 py-3 tabular-nums text-ink-800">{{ $placement?->academicYear?->name ?? $student->schoolClass?->academicYear?->name ?? '-' }}</td>
                            <td class="px-5 py-3 text-ink-800">{{ ['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$placement?->status ?? ''] ?? 'Belum ada penempatan' }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{!! $detailUrl !!}" class="inline-flex min-h-10 items-center gap-1.5 whitespace-nowrap rounded-md px-2 text-sm font-semibold text-ink-950 transition hover:bg-ink-950/5 hover:text-teal-700">
                                    Buka
                                    <span aria-hidden="true">&rarr;</span>
                                    <span class="sr-only">laporan {{ $displayName }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-14 text-center">
                                <p class="font-medium text-ink-950">Tidak ada siswa yang cocok dengan filter.</p>
                                <p class="mt-1 text-sm text-muted">Coba ubah kata kunci atau reset filter.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <ul class="divide-y divide-ink-950/10 md:hidden">
            @forelse ($students as $student)
                @php
                    $placement = $student->placements->first();
                    $detailUrl = route('admin.reports.individual.show', array_filter([
                        'student' => $student->id,
                        'academic_year_id' => $filters['academic_year_id'] ?? null,
                        'company_id' => $filters['company_id'] ?? null,
                    ], fn ($value) => $value !== null));
                    $displayName = $student->full_name ?: $student->user?->name;
                @endphp
                <li class="flex items-center justify-between gap-3 px-4 py-3.5">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-ink-950">{{ $displayName }}</p>
                        <p class="mt-0.5 truncate text-xs text-muted">{{ $student->nis ?: 'NIS tidak tersedia' }} &middot; {{ $student->schoolClass?->name ?? 'Kelas tidak tersedia' }}</p>
                        <p class="mt-0.5 truncate text-xs text-muted">{{ $placement?->company?->name ?? 'Perusahaan belum tersedia' }}</p>
                    </div>
                    <a href="{!! $detailUrl !!}" class="inline-flex min-h-11 shrink-0 items-center gap-1 px-2 text-sm font-semibold text-ink-950">
                        Buka <span aria-hidden="true">&rarr;</span>
                        <span class="sr-only">laporan {{ $displayName }}</span>
                    </a>
                </li>
            @empty
                <li class="px-4 py-12 text-center">
                    <p class="font-medium text-ink-950">Tidak ada siswa yang cocok dengan filter.</p>
                    <p class="mt-1 text-sm text-muted">Coba ubah kata kunci atau reset filter.</p>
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