@extends('layouts.admin')

@section('title', 'Akun Staf | PKL BEDEH')

@section('content')
    <div class="max-w-4xl">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-teal-600">Pengelolaan akun</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">Akun staf</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">
                    Akun administrator dan wali kelas. Akun siswa dikelola melalui Aktivasi Akun.
                </p>
            </div>
            <div class="inline-flex items-center gap-3 self-start rounded-xl border border-ink-950/10 bg-white px-4 py-3 sm:self-auto">
                <span class="inline-flex h-10 min-w-10 items-center justify-center rounded-lg bg-ink-950 px-2 text-lg font-semibold tabular-nums text-white">{{ number_format($users->total()) }}</span>
                <div>
                    <p class="text-sm font-semibold">akun staf</p>
                    <p class="text-xs text-muted">terdaftar</p>
                </div>
            </div>
        </header>

        <p class="mt-6 text-sm text-muted" aria-live="polite">
            Menampilkan <span class="font-semibold tabular-nums text-ink-950">{{ $users->firstItem() ?? 0 }}&ndash;{{ $users->lastItem() ?? 0 }}</span>
            dari <span class="font-semibold tabular-nums text-ink-950">{{ number_format($users->total()) }}</span> akun staf
        </p>

        @if ($users->isEmpty())
            <div class="mt-3 rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-12 text-center">
                <p class="font-semibold">Belum ada akun staf</p>
                <p class="mt-1 text-sm text-muted">Akun administrator dan wali kelas akan ditampilkan di sini.</p>
            </div>
        @else
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($users as $user)
                    @php
                        $initials = collect(preg_split('/\s+/', trim($user->name)))
                            ->filter()
                            ->take(2)
                            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
                            ->implode('');
                        $identifier = $user->hasRole('admin')
                            ? ($user->username ?: $user->email)
                            : $user->email;
                    @endphp

                    <article class="rounded-2xl border border-ink-950/10 bg-white p-5 sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-ink-950 text-sm font-semibold text-white" aria-hidden="true">{{ $initials }}</span>
                            <div class="min-w-0 flex-1">
                                <h2 class="truncate text-base font-semibold">{{ $user->name }}</h2>
                                <p class="mt-1 break-all text-sm text-muted">{{ $identifier ?: 'Identifier belum tersedia' }}</p>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ($user->roleNames() as $role)
                                <span class="inline-flex rounded-full bg-ink-950/5 px-2.5 py-1 text-xs font-semibold text-ink-800">{{ ucwords(str_replace('_', ' ', $role)) }}</span>
                            @endforeach
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-ink-950/5 pt-4">
                            <span class="text-xs font-medium text-muted">Status akun</span>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-teal-500/10 text-teal-700' : 'bg-amber-500/10 text-amber-800' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $user->is_active ? 'bg-teal-600' : 'bg-amber-500' }}" aria-hidden="true"></span>
                                {{ $user->is_active ? 'Aktif' : 'Belum aktif' }}
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($users->hasPages())
            <div class="mt-6">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
