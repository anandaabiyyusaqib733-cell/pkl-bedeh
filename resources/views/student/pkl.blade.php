@extends('layouts.student')

@section('title', 'Informasi PKL | PKL BEDEH')
@section('title-short', 'Informasi PKL')

@section('content')
@php
    $company   = $placement?->company;
    $days      = $effectiveSchedule['days'] ?? [];
    $dayNames  = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $firstDay  = $days[0] ?? null;
    $clockIn   = $firstDay['clock_in'] ?? null;
    $clockOut  = $firstDay['clock_out'] ?? null;
    $operationalDays = collect($days)->where('is_operational', true)->count();
@endphp

<div class="mx-auto max-w-5xl space-y-6">
    <header class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Penempatan siswa</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">Informasi PKL</h1>
            <p class="mt-1 text-sm text-muted">Perusahaan, pembimbing industri, dan jadwal operasional tempat PKL Anda.</p>
        </div>
    </header>

    @if (! $placement)
        <div class="rounded-xl border border-dashed border-ink-950/20 bg-white px-5 py-12 text-center">
            <p class="font-medium">Belum ada penempatan aktif</p>
            <p class="mt-1 text-sm text-muted">Data perusahaan dan jadwal PKL akan tampil setelah admin menetapkan penempatan Anda.</p>
        </div>
    @else
        <section aria-labelledby="judul-perusahaan" class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
            <div class="border-b border-ink-950/10 px-5 py-5 sm:px-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-muted">Perusahaan</p>
                        <h2 id="judul-perusahaan" class="mt-1 text-xl font-semibold tracking-tight sm:text-2xl">{{ $company->name }}</h2>
                        <p class="mt-2 text-sm leading-6 text-muted">{{ $company->address ?: 'Alamat belum diisi' }}</p>
                    </div>
                    <div class="shrink-0 rounded-lg bg-paper px-4 py-3 sm:text-right">
                        <p class="text-xs text-muted">Periode PKL</p>
                        <p class="mt-1 text-sm font-semibold tabular-nums">{{ $placement->starts_on->format('d-m-Y') }} s.d. {{ $placement->ends_on->format('d-m-Y') }}</p>
                    </div>
                </div>
            </div>

            <dl class="grid gap-px bg-ink-950/10 sm:grid-cols-2">
                <div class="bg-white px-5 py-4 sm:px-6">
                    <dt class="text-xs font-medium text-muted">Kontak perusahaan</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $company->contact_name ?: 'Belum diisi' }}</dd>
                    <dd class="text-sm tabular-nums text-muted">{{ $company->contact_phone ?: '-' }}</dd>
                </div>
                <div class="bg-white px-5 py-4 sm:px-6">
                    <dt class="text-xs font-medium text-muted">PIC</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $company->pic_name ?: 'Belum diisi' }}</dd>
                    <dd class="text-sm tabular-nums text-muted">{{ $company->pic_phone ?: '-' }}</dd>
                </div>
            </dl>

            <div class="flex justify-end border-t border-ink-950/10 px-5 py-3 sm:px-6">
                <a href="{{ route('student.supervisor.edit') }}" class="text-sm font-semibold text-teal-600 hover:underline">Kelola pembimbing industri</a>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
            <section aria-labelledby="judul-pembimbing" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
                <h2 id="judul-pembimbing" class="text-base font-semibold">Pembimbing industri</h2>
                <dl class="mt-5 grid gap-5 text-sm">
                    <div>
                        <dt class="text-xs font-medium text-muted">Nama</dt>
                        <dd class="mt-1 font-semibold">{{ $placement->industrial_supervisor_name ?: 'Belum diisi' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-5">
                        <div>
                            <dt class="text-xs font-medium text-muted">Jabatan</dt>
                            <dd class="mt-1 font-medium">{{ $placement->industrial_supervisor_position ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Telepon</dt>
                            <dd class="mt-1 font-medium tabular-nums">{{ $placement->industrial_supervisor_phone ?: '-' }}</dd>
                        </div>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-muted">Email</dt>
                        <dd class="mt-1 break-all font-medium">{{ $placement->industrial_supervisor_email ?: '-' }}</dd>
                    </div>
                </dl>
            </section>

            <section aria-labelledby="judul-jadwal" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="judul-jadwal" class="text-base font-semibold">Jadwal operasional</h2>
                    <span class="text-xs text-muted">Sumber: {{ $effectiveSchedule['source_label'] }}</span>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-lg bg-paper px-4 py-3">
                        <p class="text-xs text-muted">Jam masuk</p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $clockIn ?? '-' }}</p>
                    </div>
                    <div class="rounded-lg bg-paper px-4 py-3">
                        <p class="text-xs text-muted">Jam pulang</p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $clockOut ?? '-' }}</p>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[20rem] text-left text-sm">
                        <caption class="sr-only">Jadwal operasional per hari</caption>
                        <thead class="border-b border-ink-950/10 text-xs text-muted">
                            <tr>
                                <th scope="col" class="pb-2 font-medium">Hari</th>
                                <th scope="col" class="pb-2 font-medium">Masuk</th>
                                <th scope="col" class="pb-2 font-medium">Pulang</th>
                                <th scope="col" class="pb-2 font-medium">Istirahat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-950/10">
                            @foreach ($days as $day)
                                @php $operational = $day['is_operational']; @endphp
                                <tr class="{{ $operational === false ? 'text-muted' : '' }}">
                                    <th scope="row" class="py-2.5 pr-3 font-medium">{{ $dayNames[$day['day_of_week']] ?? '-' }}</th>
                                    <td class="py-2.5 pr-3 tabular-nums">{{ $operational === false ? 'Libur' : ($day['clock_in'] ?? 'Tidak diatur') }}</td>
                                    <td class="py-2.5 pr-3 tabular-nums">{{ $operational === false ? '-' : ($day['clock_out'] ?? 'Tidak diatur') }}</td>
                                    <td class="py-2.5 tabular-nums">
                                        @if ($operational === false)
                                            -
                                        @elseif ($day['break_start'] && $day['break_end'])
                                            {{ $day['break_start'] }}&ndash;{{ $day['break_end'] }}
                                        @else
                                            Tidak diatur
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-4 text-xs text-muted">{{ $operationalDays > 0 ? $operationalDays.' hari operasional per minggu.' : 'Hari operasional belum ditentukan.' }}</p>
            </section>
        </div>
    @endif

    <div class="flex justify-end">
        <a href="{{ route('student.dashboard') }}" class="text-sm font-semibold text-teal-600 hover:underline">Kembali ke dashboard</a>
    </div>
</div>
@endsection