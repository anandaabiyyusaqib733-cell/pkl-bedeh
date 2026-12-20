@extends('layouts.admin')

@section('title', 'Penempatan Siswa | PKL BEDEH')

@section('content')
    @php
        $meta = [
            'active' => ['Aktif', 'bg-teal-500/10 text-teal-700', 'bg-teal-500'],
            'completed' => ['Selesai', 'bg-sky-600/10 text-sky-800', 'bg-sky-600'],
            'cancelled' => ['Dibatalkan', 'bg-red-700/10 text-red-800', 'bg-red-700'],
        ];
        $day = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->locale('id')->isoFormat('D MMM YYYY') : '—';
        $search = request('search');
    @endphp

    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Penempatan siswa</h1>
            <p class="mt-1 max-w-2xl text-sm leading-6 text-muted">Hubungan siswa, perusahaan, dan periode PKL. Buka detail untuk melihat pembimbing industri dan riwayat perubahan.</p>
        </div>
        <a href="{{ route('placements.create') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah penempatan
        </a>
    </header>

    @if (session('status'))
        <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
    @endif

    <form method="GET" action="{{ route('placements.index') }}" role="search" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
        <label class="block flex-1 text-sm font-medium sm:max-w-md">
            Cari siswa
            <input type="search" name="search" value="{{ $search }}" placeholder="NIS atau nama siswa" autocomplete="off" class="mt-1.5 min-h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 py-2.5 font-normal">
        </label>
        <div class="flex items-center gap-3">
            <button type="submit" class="min-h-11 rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold transition hover:bg-paper">Cari</button>
            @if ($search)
                <a href="{{ route('placements.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink-950">Reset</a>
            @endif
        </div>
    </form>

    <p class="mt-5 text-sm text-muted" aria-live="polite">
        {{ number_format($placements->total()) }} penempatan
        @if ($search)
            untuk &ldquo;{{ $search }}&rdquo;
        @endif
    </p>

    @if ($placements->isEmpty())
        <div class="mt-3 rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-12 text-center">
            <p class="font-semibold">{{ $search ? 'Tidak ada penempatan yang cocok' : 'Belum ada penempatan' }}</p>
            <p class="mt-1 text-sm text-muted">{{ $search ? 'Periksa ejaan nama atau NIS, atau reset pencarian.' : 'Mulai dengan menambahkan penempatan pertama.' }}</p>
            <a href="{{ $search ? route('placements.index') : route('placements.create') }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-ink-950/15 px-4 text-sm font-semibold transition hover:bg-paper">{{ $search ? 'Reset pencarian' : 'Tambah penempatan' }}</a>
        </div>
    @else
        {{-- Desktop --}}
        <div class="mt-3 hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-ink-950/10 bg-paper text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Siswa</th>
                        <th scope="col" class="px-4 py-3 font-medium">Perusahaan</th>
                        <th scope="col" class="px-4 py-3 font-medium">Periode</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-950/5">
                    @foreach ($placements as $p)
                        @php
                            $m = $meta[$p->status] ?? [ucfirst((string) $p->status), 'bg-ink-950/5 text-ink-800', 'bg-ink-800'];
                            $name = $p->studentProfile?->full_name ?: '—';
                        @endphp
                        <tr class="align-top transition hover:bg-paper/60">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('placements.show', $p) }}" class="block font-semibold hover:underline">{{ $name }}</a>
                                <span class="mt-0.5 block text-xs text-muted tabular-nums">NIS {{ $p->studentProfile?->nis ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3.5">{{ $p->company?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs leading-5 tabular-nums">
                                <span class="block">{{ $day($p->starts_on) }}</span>
                                <span class="block text-muted">s/d {{ $day($p->ends_on) }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $m[1] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $m[2] }}" aria-hidden="true"></span>{{ $m[0] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <a href="{{ route('placements.show', $p) }}" class="font-semibold text-teal-700 transition hover:text-teal-600">Detail<span class="sr-only"> {{ $name }}</span></a>
                                <a href="{{ route('placements.edit', $p) }}" class="ml-4 font-semibold text-ink-800 transition hover:text-ink-950">Edit<span class="sr-only"> {{ $name }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile --}}
        <ul class="mt-3 grid gap-3 md:hidden">
            @foreach ($placements as $p)
                @php
                    $m = $meta[$p->status] ?? [ucfirst((string) $p->status), 'bg-ink-950/5 text-ink-800', 'bg-ink-800'];
                    $name = $p->studentProfile?->full_name ?: '—';
                @endphp
                <li class="rounded-xl border border-ink-950/10 bg-white p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('placements.show', $p) }}" class="block break-words font-semibold hover:underline">{{ $name }}</a>
                            <p class="mt-0.5 text-xs text-muted tabular-nums">NIS {{ $p->studentProfile?->nis ?? '—' }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $m[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $m[2] }}" aria-hidden="true"></span>{{ $m[0] }}
                        </span>
                    </div>
                    <dl class="mt-3 grid gap-1.5 border-t border-ink-950/5 pt-3 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Perusahaan</dt><dd class="text-right font-medium">{{ $p->company?->name ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Periode</dt><dd class="text-right font-medium tabular-nums">{{ $day($p->starts_on) }} &ndash; {{ $day($p->ends_on) }}</dd></div>
                    </dl>
                    <div class="mt-3 flex gap-2 border-t border-ink-950/5 pt-3">
                        <a href="{{ route('placements.show', $p) }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-ink-950/15 text-sm font-semibold text-teal-700 transition hover:bg-paper">Detail</a>
                        <a href="{{ route('placements.edit', $p) }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-ink-950/15 text-sm font-semibold transition hover:bg-paper">Edit</a>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-5">{{ $placements->links() }}</div>
    @endif
@endsection