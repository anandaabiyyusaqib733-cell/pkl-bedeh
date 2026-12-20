@extends('layouts.admin')

@section('title', 'Detail Perusahaan | PKL BEDEH')

@section('content')
    @php $placements = $company->placements; @endphp

    <a href="{{ route('companies.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke perusahaan</a>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
    @endif

    <header class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight">{{ $company->name }}</h1>
                @if ($company->status === 'active')
                    <span class="rounded-full bg-teal-500/10 px-2.5 py-1 text-xs font-semibold text-teal-700">Aktif</span>
                @else
                    <span class="rounded-full bg-ink-950/5 px-2.5 py-1 text-xs font-semibold text-muted">Tidak aktif</span>
                @endif
            </div>
            <p class="mt-1 break-all font-mono text-xs text-muted">{{ $company->code }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('companies.schedule.edit', $company) }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold transition hover:bg-paper sm:flex-none">Atur jadwal</a>
            <a href="{{ route('companies.edit', $company) }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800 sm:flex-none">Edit</a>
        </div>
    </header>

    <div class="mt-6 grid gap-5 lg:grid-cols-5">
        <section class="rounded-xl border border-ink-950/10 bg-white p-5 lg:col-span-2" aria-labelledby="identitas">
            <h2 id="identitas" class="text-lg font-semibold">Informasi perusahaan</h2>
            <dl class="mt-4 grid gap-4 text-sm">
                <div><dt class="text-muted">Alamat</dt><dd class="mt-1 font-medium">{{ $company->address ?: 'Tidak tersedia' }}</dd></div>
                <div>
                    <dt class="text-muted">Kontak perusahaan</dt>
                    <dd class="mt-1 font-medium">{{ $company->contact_name ?: 'Tidak tersedia' }}@if ($company->contact_phone) <span class="block font-normal text-ink-800">{{ $company->contact_phone }}</span>@endif</dd>
                </div>
                <div>
                    <dt class="text-muted">PIC</dt>
                    <dd class="mt-1 font-medium">{{ $company->pic_name ?: 'Tidak tersedia' }}@if ($company->pic_phone) <span class="block font-normal text-ink-800">{{ $company->pic_phone }}</span>@endif</dd>
                </div>
                @if ($company->additional_info)
                    <div><dt class="text-muted">Informasi tambahan</dt><dd class="mt-1 whitespace-pre-line font-medium">{{ $company->additional_info }}</dd></div>
                @endif
                <div class="border-t border-ink-950/10 pt-4"><dt class="text-muted">Siswa pada penempatan aktif</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $placements->count() }}</dd></div>
            </dl>
        </section>

        <div class="lg:col-span-3">
            <x-effective-schedule :schedule="$effectiveSchedule" title="Jadwal efektif perusahaan" />
        </div>
    </div>

    <section class="mt-8" aria-labelledby="siswa-title">
        <div class="flex items-end justify-between gap-3">
            <h2 id="siswa-title" class="text-lg font-semibold">Siswa dan penempatan aktif</h2>
            <span class="text-sm text-muted">{{ $placements->count() }} siswa</span>
        </div>

        @if ($placements->isEmpty())
            <div class="mt-3 rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-10 text-center text-sm text-muted">Belum ada penempatan aktif pada perusahaan ini.</div>
        @else
            <div class="mt-3 hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-ink-950/10 bg-paper text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Siswa</th>
                            <th scope="col" class="px-4 py-3 font-medium">NIS</th>
                            <th scope="col" class="px-4 py-3 font-medium">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-medium">Guru pembimbing sekolah</th>
                            <th scope="col" class="px-4 py-3 font-medium">Periode</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/5">
                        @foreach ($placements as $placement)
                            @php $studentName = $placement->studentProfile->full_name ?: $placement->studentProfile->user->name; @endphp
                            <tr class="transition hover:bg-paper/70">
                                <td class="px-4 py-3 font-medium">{{ $studentName }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $placement->studentProfile->nis }}</td>
                                <td class="px-4 py-3">{{ $placement->studentProfile->schoolClass?->name ?: '&mdash;' }}</td>
                                <td class="px-4 py-3">{{ $placement->schoolAdvisor?->full_name ?: '&mdash;' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $placement->starts_on->format('d-m-Y') }} &ndash; {{ $placement->ends_on->format('d-m-Y') }}</td>
                                <td class="px-4 py-3 text-right"><a href="{{ route('admin.students.show', $placement->studentProfile) }}" class="whitespace-nowrap font-semibold text-teal-700 hover:underline">Profil siswa<span class="sr-only"> {{ $studentName }}</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="mt-3 grid gap-3 md:hidden">
                @foreach ($placements as $placement)
                    @php $studentName = $placement->studentProfile->full_name ?: $placement->studentProfile->user->name; @endphp
                    <li class="rounded-xl border border-ink-950/10 bg-white p-4 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $studentName }}</p>
                                <p class="mt-0.5 text-xs text-muted">NIS {{ $placement->studentProfile->nis }} &middot; {{ $placement->studentProfile->schoolClass?->name ?: '&mdash;' }}</p>
                            </div>
                            <a href="{{ route('admin.students.show', $placement->studentProfile) }}" class="shrink-0 font-semibold text-teal-700">Profil siswa<span class="sr-only"> {{ $studentName }}</span></a>
                        </div>
                        <dl class="mt-3 grid gap-2 border-t border-ink-950/5 pt-3">
                            <div class="flex justify-between gap-3"><dt class="text-muted">Pembimbing</dt><dd class="text-right font-medium">{{ $placement->schoolAdvisor?->full_name ?: '&mdash;' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Periode</dt><dd class="text-right font-medium tabular-nums">{{ $placement->starts_on->format('d-m-Y') }} &ndash; {{ $placement->ends_on->format('d-m-Y') }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
