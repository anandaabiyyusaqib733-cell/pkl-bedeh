@extends('layouts.admin')

@section('title', 'Kelas | PKL BEDEH')

@section('content')
    @php
        $highlight = (int) session('highlight', 0);
    @endphp

    <div x-data="{
            copied: null,
            copy(code, id) {
                const done = () => { this.copied = id; setTimeout(() => { if (this.copied === id) this.copied = null; }, 1800); };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(code).then(done).catch(() => {});
                    return;
                }
                const t = document.createElement('textarea');
                t.value = code;
                t.setAttribute('readonly', '');
                t.style.position = 'fixed';
                t.style.opacity = '0';
                document.body.appendChild(t);
                t.select();
                try { document.execCommand('copy'); done(); } catch (e) {}
                t.remove();
            }
         }">

        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Kelas</h1>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-muted">Kelas, tahun ajaran, dan penugasan wali kelas. Kode kelas dibuat otomatis oleh sistem saat kelas disimpan.</p>
            </div>
            <a href="{{ route('classes.create') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah kelas
            </a>
        </header>

        @if (session('status'))
            <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
        @endif

        <p class="mt-6 text-sm text-muted" aria-live="polite">
            {{ number_format($classes->total()) }} kelas
            @if ($withoutWali > 0)
                &middot; <span class="font-medium text-amber-800">{{ number_format($withoutWali) }} belum memiliki wali kelas</span>
            @endif
        </p>
        <span class="sr-only" role="status" aria-live="polite" x-text="copied ? 'Kode kelas tersalin' : ''"></span>

        @if ($classes->isEmpty())
            <div class="mt-3 rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-12 text-center">
                <p class="font-semibold">Belum ada kelas</p>
                <p class="mt-1 text-sm text-muted">Tambahkan kelas pertama. Kodenya dibuat otomatis.</p>
                <a href="{{ route('classes.create') }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-ink-950/15 px-4 text-sm font-semibold transition hover:bg-paper">Tambah kelas</a>
            </div>
        @else
            {{-- Desktop / tablet --}}
            <div class="mt-3 hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-ink-950/10 bg-paper text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-medium">Kode</th>
                            <th scope="col" class="px-4 py-3 font-medium">Tahun ajaran</th>
                            <th scope="col" class="px-4 py-3 font-medium">Wali kelas</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Siswa</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/5">
                        @foreach ($classes as $class)
                            <tr class="align-top transition hover:bg-paper/60 {{ $highlight === $class->id ? 'bg-teal-500/5' : '' }}">
                                <td class="px-4 py-3.5 font-semibold">{{ $class->name }}</td>
                                <td class="px-4 py-3.5">
                                    @if (filled($class->code))
                                        <button type="button" @click="copy(@js($class->code), {{ $class->id }})" title="Salin kode" class="inline-flex min-h-9 items-center gap-2 rounded-md border border-ink-950/10 bg-paper px-2.5 font-mono text-xs font-semibold transition hover:border-ink-950/30">
                                            <span>{{ $class->code }}</span>
                                            <svg x-show="copied !== {{ $class->id }}" class="h-3.5 w-3.5 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg>
                                            <span x-cloak x-show="copied === {{ $class->id }}" class="font-sans text-teal-700">Tersalin</span>
                                            <span class="sr-only">Salin kode {{ $class->code }}</span>
                                        </button>
                                    @else
                                        <span class="text-xs text-muted">Belum ada kode</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 tabular-nums">{{ $class->academicYear?->name ?: '-' }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($class->wali)
                                        <span class="block font-medium">{{ $class->wali->name }}</span>
                                        <span class="mt-1 inline-flex items-center gap-1.5 rounded-full bg-teal-500/10 px-2 py-0.5 text-xs font-semibold text-teal-700"><span class="h-1.5 w-1.5 rounded-full bg-teal-500" aria-hidden="true"></span>Ditugaskan</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/15 px-2.5 py-1 text-xs font-semibold text-amber-800"><span class="h-1.5 w-1.5 rounded-full bg-amber-600" aria-hidden="true"></span>Wali belum ditetapkan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums">{{ number_format($studentCounts[$class->id] ?? 0) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a href="{{ route('classes.edit', $class) }}" class="font-semibold text-teal-700 transition hover:text-teal-600">Edit<span class="sr-only"> {{ $class->name }}</span></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <ul class="mt-3 grid gap-3 md:hidden">
                @foreach ($classes as $class)
                    <li class="rounded-xl border border-ink-950/10 p-4 text-sm {{ $highlight === $class->id ? 'bg-teal-500/5' : 'bg-white' }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="break-words font-semibold">{{ $class->name }}</p>
                                <p class="mt-0.5 text-xs text-muted tabular-nums">Tahun ajaran {{ $class->academicYear?->name ?: '-' }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-muted tabular-nums">{{ number_format($studentCounts[$class->id] ?? 0) }} siswa</span>
                        </div>
                        <dl class="mt-3 grid gap-2 border-t border-ink-950/5 pt-3 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted">Kode</dt>
                                <dd>
                                    @if (filled($class->code))
                                        <button type="button" @click="copy(@js($class->code), {{ $class->id }})" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-ink-950/10 bg-paper px-3 font-mono text-xs font-semibold">
                                            <span>{{ $class->code }}</span>
                                            <span x-show="copied !== {{ $class->id }}" class="font-sans text-muted">Salin</span>
                                            <span x-cloak x-show="copied === {{ $class->id }}" class="font-sans text-teal-700">Tersalin</span>
                                        </button>
                                    @else
                                        <span class="text-muted">Belum ada kode</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="pt-0.5 text-muted">Wali kelas</dt>
                                <dd class="text-right">
                                    @if ($class->wali)
                                        <span class="block break-words font-medium">{{ $class->wali->name }}</span>
                                        <span class="mt-1 inline-flex items-center gap-1.5 rounded-full bg-teal-500/10 px-2 py-0.5 font-semibold text-teal-700"><span class="h-1.5 w-1.5 rounded-full bg-teal-500" aria-hidden="true"></span>Ditugaskan</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/15 px-2.5 py-1 font-semibold text-amber-800"><span class="h-1.5 w-1.5 rounded-full bg-amber-600" aria-hidden="true"></span>Wali belum ditetapkan</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                        <a href="{{ route('classes.edit', $class) }}" class="mt-3 inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-ink-950/15 text-sm font-semibold text-teal-700 transition hover:bg-paper">Edit kelas<span class="sr-only"> {{ $class->name }}</span></a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-5">{{ $classes->links() }}</div>
        @endif
    </div>
@endsection