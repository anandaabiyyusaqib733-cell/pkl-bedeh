{{-- ui:students-v2 --}}
@extends('layouts.admin')

@section('title', 'Data Siswa | PKL BEDEH')

@section('content')
    @php
        $dash = "\u{2014}";
        $chips = [];
        if (filled(request('search'))) { $chips[] = ['Pencarian: '.request('search'), 'search']; }
        if (filled(request('class_id')) && ($c = $classes->firstWhere('id', (int) request('class_id')))) { $chips[] = ['Kelas: '.$c->name, 'class_id']; }
        if (filled(request('company_id')) && ($co = $companies->firstWhere('id', (int) request('company_id')))) { $chips[] = ['Perusahaan: '.$co->name, 'company_id']; }
        if (request('activation') === 'active') { $chips[] = ['Status: Sudah aktif', 'activation']; }
        if (request('activation') === 'pending') { $chips[] = ['Status: Belum aktif', 'activation']; }
        $hasFilters = count($chips) > 0;

        $rows = $profiles->getCollection()->map(function ($p) use ($dash) {
            $pl = $p->activePlacement->first();
            $name = $p->full_name ?: $p->user->name;
            return [
                'name' => $name,
                'initials' => collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''),
                'nis' => $p->nis,
                'nisn' => $p->nisn ?: $dash,
                'class' => $p->schoolClass?->name ?: $dash,
                'company' => $pl?->company?->name ?: $dash,
                'advisor' => $pl?->schoolAdvisor?->full_name ?: $dash,
                'start' => $pl?->starts_on?->format('d-m-Y'),
                'end' => $pl?->ends_on?->format('d-m-Y'),
                'active' => (bool) $p->user->activated_at,
                'url' => route('admin.students.show', $p),
            ];
        });
    @endphp

    <div data-ui="students-v2">
        <div class="rise flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-teal-600">Manajemen siswa</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">Data siswa</h1>
                <p class="mt-2 text-sm text-muted">Identitas siswa dan penempatan PKL yang tercatat.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('students.import.create') }}" class="inline-flex h-11 items-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold transition hover:bg-paper">Import Excel</a>
                <a href="{{ route('students.create') }}" class="inline-flex h-11 items-center gap-2 rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-ink-800">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah siswa
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="mt-5 rounded-lg border border-teal-500/25 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
        @endif

        <form method="GET" action="{{ route('students.index') }}" x-data="{ open: {{ $hasFilters ? 'true' : 'false' }} }"
              class="rise mt-6 rounded-2xl border border-ink-950/10 bg-white p-4 sm:p-5" style="--d:.06s" aria-label="Pencarian dan filter siswa">
            <div class="flex gap-2">
                <div class="relative flex-1">
                    <label for="search" class="sr-only">Cari siswa</label>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Cari nama atau NIS" enterkeyhint="search" autocomplete="off"
                           class="h-11 w-full rounded-lg border border-ink-950/15 bg-white pl-10 pr-12 text-sm outline-none transition placeholder:text-muted/70 hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15">
                    <button type="submit" aria-label="Cari" class="absolute inset-y-1 right-1 inline-flex w-9 items-center justify-center rounded-md text-ink-800 transition hover:bg-paper hover:text-teal-600">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </button>
                </div>
                <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="panel-filter"
                        class="inline-flex h-11 items-center gap-2 rounded-lg border border-ink-950/15 px-4 text-sm font-semibold transition hover:bg-paper md:hidden">
                    Filter
                    @if ($hasFilters)<span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-teal-600 px-1.5 text-xs text-white">{{ count($chips) }}</span>@endif
                </button>
            </div>

            <div id="panel-filter" :class="open ? 'grid' : 'hidden md:grid'" class="mt-4 gap-3 md:grid-cols-3">
                <label class="block text-xs font-medium text-muted">Kelas
                    <select name="class_id" class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-medium text-muted">Perusahaan
                    <select name="company_id" class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15">
                        <option value="">Semua perusahaan</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) request('company_id') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-medium text-muted">Status akun
                    <select name="activation" class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15">
                        <option value="">Semua status</option>
                        <option value="active" @selected(request('activation') === 'active')>Sudah aktif</option>
                        <option value="pending" @selected(request('activation') === 'pending')>Belum aktif</option>
                    </select>
                </label>
                <div class="flex items-center gap-3 md:col-span-3">
                    <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 active:translate-y-px">Terapkan filter</button>
                    <a href="{{ route('students.index') }}" class="inline-flex h-11 items-center rounded-lg px-3 text-sm font-semibold text-muted transition hover:text-ink-950">Hapus filter</a>
                </div>
            </div>
        </form>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm text-muted"><span class="font-semibold tabular-nums text-ink-950">{{ number_format($profiles->total()) }}</span> siswa</p>
                @foreach ($chips as [$label, $key])
                    <a href="{{ route('students.index', request()->except([$key, 'page'])) }}" aria-label="Hapus filter {{ $label }}"
                       class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-medium ring-1 ring-ink-950/15 transition hover:ring-teal-600">
                        {{ $label }} <span aria-hidden="true" class="text-muted">&times;</span>
                    </a>
                @endforeach
            </div>
            @if ($profiles->total() > 0)
                <p class="text-sm text-muted tabular-nums">Menampilkan {{ $profiles->firstItem() }}&ndash;{{ $profiles->lastItem() }} dari {{ $profiles->total() }}</p>
            @endif
        </div>

        @if ($rows->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-ink-950/20 bg-white px-6 py-14 text-center">
                <p class="font-semibold">Tidak ada siswa yang cocok dengan filter.</p>
                <p class="mt-1 text-sm text-muted">Ubah kata kunci atau hapus filter untuk melihat semua siswa.</p>
                @if ($hasFilters)
                    <a href="{{ route('students.index') }}" class="mt-5 inline-flex h-10 items-center rounded-lg border border-ink-950/15 px-4 text-sm font-semibold transition hover:bg-paper">Hapus filter</a>
                @endif
            </div>
        @else
            {{-- Desktop: tabel --}}
            <div class="mt-4 hidden overflow-x-auto rounded-2xl border border-ink-950/10 bg-white lg:block">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Daftar siswa beserta penempatan PKL</caption>
                    <thead class="border-b border-ink-950/10 bg-paper/70 text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Siswa</th>
                            <th scope="col" class="px-4 py-3 font-semibold">NISN</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Perusahaan / Guru pembimbing</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Periode</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status akun</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/5">
                        @foreach ($rows as $r)
                            <tr class="transition hover:bg-paper/60">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-ink-950 text-xs font-semibold text-white" aria-hidden="true">{{ $r['initials'] }}</span>
                                        <div class="min-w-0">
                                            <a href="{{ $r['url'] }}" class="block font-semibold hover:text-teal-600">{{ $r['name'] }}</a>
                                            <span class="mt-0.5 block text-xs tabular-nums text-muted">NIS {{ $r['nis'] }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 tabular-nums">{{ $r['nisn'] }}</td>
                                <td class="px-4 py-3.5">{{ $r['class'] }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="block">{{ $r['company'] }}</span>
                                    <span class="mt-0.5 block text-xs text-muted">{{ $r['advisor'] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 tabular-nums">
                                    @if ($r['start'] && $r['end']){{ $r['start'] }} &ndash; {{ $r['end'] }}@else{{ $dash }}@endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $r['active'] ? 'bg-teal-500/10 text-teal-700' : 'bg-amber-500/10 text-amber-800' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $r['active'] ? 'bg-teal-500' : 'bg-amber-500' }}"></span>{{ $r['active'] ? 'Sudah aktif' : 'Belum aktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ $r['url'] }}" aria-label="Detail {{ $r['name'] }}" class="inline-flex h-9 items-center rounded-lg border border-ink-950/15 px-3 text-xs font-semibold transition hover:border-teal-600 hover:text-teal-600">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Tablet dan mobile: kartu --}}
            <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:hidden">
                @foreach ($rows as $r)
                    <li class="rounded-2xl border border-ink-950/10 bg-white p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-ink-950 text-xs font-semibold text-white" aria-hidden="true">{{ $r['initials'] }}</span>
                                <div class="min-w-0">
                                    <p class="font-semibold leading-snug">{{ $r['name'] }}</p>
                                    <p class="mt-0.5 text-xs tabular-nums text-muted">NIS {{ $r['nis'] }}</p>
                                </div>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $r['active'] ? 'bg-teal-500/10 text-teal-700' : 'bg-amber-500/10 text-amber-800' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $r['active'] ? 'bg-teal-500' : 'bg-amber-500' }}"></span>{{ $r['active'] ? 'Sudah aktif' : 'Belum aktif' }}
                            </span>
                        </div>
                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-ink-950/10 pt-4 text-sm">
                            <div><dt class="text-xs text-muted">Kelas</dt><dd class="mt-0.5">{{ $r['class'] }}</dd></div>
                            <div><dt class="text-xs text-muted">NISN</dt><dd class="mt-0.5 tabular-nums">{{ $r['nisn'] }}</dd></div>
                            <div class="col-span-2"><dt class="text-xs text-muted">Perusahaan</dt><dd class="mt-0.5">{{ $r['company'] }}</dd></div>
                            <div class="col-span-2"><dt class="text-xs text-muted">Guru pembimbing</dt><dd class="mt-0.5">{{ $r['advisor'] }}</dd></div>
                            <div class="col-span-2"><dt class="text-xs text-muted">Periode PKL</dt><dd class="mt-0.5 tabular-nums">@if ($r['start'] && $r['end']){{ $r['start'] }} &ndash; {{ $r['end'] }}@else{{ $dash }}@endif</dd></div>
                        </dl>
                        <a href="{{ $r['url'] }}" aria-label="Detail {{ $r['name'] }}" class="mt-4 flex h-11 items-center justify-center rounded-lg border border-ink-950/15 text-sm font-semibold transition hover:border-teal-600 hover:text-teal-600">Lihat detail</a>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="mt-6">{{ $profiles->links() }}</div>
    </div>
@endsection