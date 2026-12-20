@extends('layouts.admin')

@section('title', 'Perusahaan PKL | PKL BEDEH')

@section('content')
    @php $search = trim((string) request('search')); @endphp

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Perusahaan PKL</h1>
            <p class="mt-1 text-sm text-muted">Kelola perusahaan mitra dan pantau jumlah siswa pada penempatan aktif.</p>
        </div>
        <a href="{{ route('companies.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah perusahaan
        </a>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
    @endif

    <form class="mt-6 flex flex-col gap-2 sm:flex-row" method="GET" action="{{ route('companies.index') }}" role="search">
        <div class="relative w-full sm:max-w-md">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <label for="search" class="sr-only">Cari perusahaan</label>
            <input id="search" type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau kode perusahaan" class="min-h-11 w-full rounded-lg border border-ink-950/15 bg-white py-2.5 pl-10 pr-3 text-sm">
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="min-h-11 rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold transition hover:bg-paper">Cari</button>
            @if ($search !== '')
                <a href="{{ route('companies.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink-950">Hapus pencarian</a>
            @endif
        </div>
    </form>

    <p class="mt-4 text-sm text-muted" aria-live="polite">
        {{ $companies->total() }} perusahaan
        @if ($search !== '')
            untuk &ldquo;{{ $search }}&rdquo;
        @endif
    </p>

    @if ($companies->isEmpty())
        <div class="mt-3 rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-14 text-center">
            <p class="font-semibold">{{ $search !== '' ? 'Tidak ada perusahaan yang cocok' : 'Belum ada data perusahaan' }}</p>
            <p class="mt-1 text-sm text-muted">{{ $search !== '' ? 'Coba kata kunci lain atau hapus pencarian.' : 'Tambahkan perusahaan pertama untuk mulai menempatkan siswa.' }}</p>
            <a href="{{ $search !== '' ? route('companies.index') : route('companies.create') }}" class="mt-5 inline-flex min-h-11 items-center rounded-lg border border-ink-950/15 px-4 text-sm font-semibold transition hover:bg-paper">{{ $search !== '' ? 'Hapus pencarian' : 'Tambah perusahaan' }}</a>
        </div>
    @else
        {{-- Desktop / tablet: tabel --}}
        <div class="mt-3 hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-ink-950/10 bg-paper text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Perusahaan</th>
                        <th scope="col" class="px-4 py-3 font-medium">Alamat</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Siswa ditempatkan</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-950/5">
                    @foreach ($companies as $company)
                        <tr class="transition hover:bg-paper/70">
                            <td class="max-w-xs px-4 py-4 align-top">
                                <a href="{{ route('companies.show', $company) }}" class="font-semibold text-ink-950 hover:text-teal-700">{{ $company->name }}</a>
                                <span class="mt-1 block break-all font-mono text-xs text-muted">{{ $company->code }}</span>
                            </td>
                            <td class="max-w-md px-4 py-4 align-top text-ink-800"><span class="line-clamp-2">{{ $company->address ?: 'Tidak tersedia' }}</span></td>
                            <td class="px-4 py-4 text-right align-top tabular-nums"><span class="inline-flex min-w-8 justify-center rounded-full bg-ink-950/5 px-2.5 py-1 text-xs font-semibold">{{ $company->active_students_count }}</span></td>
                            <td class="px-4 py-4 align-top">
                                @if ($company->status === 'active')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-500/10 px-2.5 py-1 text-xs font-semibold text-teal-700"><span class="h-1.5 w-1.5 rounded-full bg-teal-600"></span>Aktif</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ink-950/5 px-2.5 py-1 text-xs font-semibold text-muted"><span class="h-1.5 w-1.5 rounded-full bg-muted"></span>Tidak aktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-right align-top"><a class="whitespace-nowrap font-semibold text-teal-700 hover:underline" href="{{ route('companies.show', $company) }}">Lihat detail<span class="sr-only"> {{ $company->name }}</span> &rarr;</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <ul class="mt-3 grid gap-3 md:hidden">
            @foreach ($companies as $company)
                <li class="rounded-xl border border-ink-950/10 bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('companies.show', $company) }}" class="font-semibold text-ink-950">{{ $company->name }}</a>
                            <span class="mt-1 block break-all font-mono text-xs text-muted">{{ $company->code }}</span>
                        </div>
                        @if ($company->status === 'active')
                            <span class="shrink-0 rounded-full bg-teal-500/10 px-2.5 py-1 text-xs font-semibold text-teal-700">Aktif</span>
                        @else
                            <span class="shrink-0 rounded-full bg-ink-950/5 px-2.5 py-1 text-xs font-semibold text-muted">Tidak aktif</span>
                        @endif
                    </div>
                    <p class="mt-3 line-clamp-3 text-sm text-ink-800">{{ $company->address ?: 'Tidak tersedia' }}</p>
                    <div class="mt-4 flex items-center justify-between border-t border-ink-950/5 pt-3 text-sm">
                        <span class="text-muted"><span class="font-semibold tabular-nums text-ink-950">{{ $company->active_students_count }}</span> siswa ditempatkan</span>
                        <a href="{{ route('companies.show', $company) }}" class="font-semibold text-teal-700">Lihat detail &rarr;</a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-5">{{ $companies->links() }}</div>
@endsection
