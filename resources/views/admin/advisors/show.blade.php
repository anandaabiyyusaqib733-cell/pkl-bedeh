@extends('layouts.admin')

@section('title', 'Siswa Bimbingan | PKL BEDEH')

@section('content')
    @php $companyCount = $placements->pluck('company.name')->unique()->count(); @endphp

    <a class="text-sm font-semibold text-teal-700 hover:underline" href="{{ route('school-advisors.index') }}">&larr; Semua guru pembimbing</a>

    <header class="mt-3">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $advisor->full_name }}</h1>
        <p class="mt-1 text-sm text-muted">Guru pembimbing sekolah</p>
        <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-3 border-y border-ink-950/10 py-4 text-sm">
            <div><dt class="text-muted">Siswa pada penempatan aktif</dt><dd class="mt-0.5 text-2xl font-semibold tabular-nums">{{ $placements->count() }}</dd></div>
            <div><dt class="text-muted">Perusahaan</dt><dd class="mt-0.5 text-2xl font-semibold tabular-nums">{{ $companyCount }}</dd></div>
        </dl>
    </header>

    <section class="mt-6" aria-labelledby="daftar-siswa">
        <h2 id="daftar-siswa" class="text-lg font-semibold">Siswa bimbingan</h2>

        @if ($placements->isEmpty())
            <div class="mt-3 rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-12 text-center text-sm text-muted">Belum ada siswa pada penempatan aktif.</div>
        @else
            {{-- Tablet / desktop --}}
            <div class="mt-3 hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-ink-950/10 bg-paper text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Siswa</th>
                            <th scope="col" class="px-4 py-3 font-medium">NIS</th>
                            <th scope="col" class="px-4 py-3 font-medium">Perusahaan</th>
                            <th scope="col" class="px-4 py-3 font-medium">Periode</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/5">
                        @foreach ($placements as $placement)
                            @php $studentName = $placement->studentProfile->full_name ?: $placement->studentProfile->user->name; @endphp
                            <tr class="transition hover:bg-paper/70">
                                <td class="px-4 py-3"><a href="{{ route('admin.students.show', $placement->studentProfile) }}" class="font-semibold hover:text-teal-700">{{ $studentName }}</a></td>
                                <td class="px-4 py-3 tabular-nums">{{ $placement->studentProfile->nis }}</td>
                                <td class="px-4 py-3"><a href="{{ route('companies.show', $placement->company) }}" class="hover:text-teal-700 hover:underline">{{ $placement->company->name }}</a></td>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $placement->starts_on->format('d-m-Y') }} &ndash; {{ $placement->ends_on->format('d-m-Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <ul class="mt-3 grid gap-3 md:hidden">
                @foreach ($placements as $placement)
                    @php $studentName = $placement->studentProfile->full_name ?: $placement->studentProfile->user->name; @endphp
                    <li class="rounded-xl border border-ink-950/10 bg-white p-4 text-sm">
                        <a href="{{ route('admin.students.show', $placement->studentProfile) }}" class="font-semibold">{{ $studentName }}</a>
                        <p class="mt-0.5 text-xs text-muted">NIS {{ $placement->studentProfile->nis }}</p>
                        <dl class="mt-3 grid gap-2 border-t border-ink-950/5 pt-3">
                            <div class="flex justify-between gap-3"><dt class="text-muted">Perusahaan</dt><dd class="text-right font-medium"><a href="{{ route('companies.show', $placement->company) }}" class="text-teal-700">{{ $placement->company->name }}</a></dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Periode</dt><dd class="text-right font-medium tabular-nums">{{ $placement->starts_on->format('d-m-Y') }} &ndash; {{ $placement->ends_on->format('d-m-Y') }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
