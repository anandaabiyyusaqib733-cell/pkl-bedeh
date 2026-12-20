@extends('layouts.admin')

@section('title', 'Aktivasi Akun Siswa | PKL BEDEH')

@section('content')
    @php
        $fmt = fn ($date) => $date ? $date->timezone(config('app.timezone'))->format('d-m-Y H:i') : '&mdash;';
        $badge = fn (string $label) => match ($label) {
            'Sudah diaktivasi' => 'bg-teal-500/10 text-teal-700',
            'Token aktif' => 'bg-sky-600/10 text-sky-800',
            'Token kedaluwarsa' => 'bg-amber-500/15 text-amber-800',
            'Token dicabut' => 'bg-red-700/10 text-red-800',
            default => 'bg-ink-950/5 text-ink-800',
        };
        $tiles = [
            ['not_issued', 'Belum pernah dibuat', $counts['not_issued']],
            ['active', 'Token aktif', $counts['active']],
            ['expired', 'Token kedaluwarsa', $counts['expired']],
            ['revoked', 'Token dicabut', $counts['revoked']],
            ['activated', 'Sudah diaktivasi', $counts['activated']],
        ];
        $pending = $users->filter(fn ($u) => ! $u->activated_at);
    @endphp

    <div x-data="{
            busy: false, bulkSent: false, ack: false,
            cfg: { title: '', body: '', points: [], ack: '', confirm: 'Lanjutkan', danger: false, form: '', bulk: false },
            ask(c) {
                this.cfg = Object.assign({ title: '', body: '', points: [], ack: '', confirm: 'Lanjutkan', danger: false, form: '', bulk: false }, c);
                this.ack = false;
                this.$refs.dlg.showModal();
            },
            confirmAction() {
                if (this.cfg.ack && !this.ack) return;
                this.$refs.dlg.close();
                this.busy = true;
                if (this.cfg.bulk) this.bulkSent = true;
                document.getElementById(this.cfg.form).requestSubmit();
            }
         }" @pageshow.window="if ($event.persisted) busy = false">

        <header>
            <h1 class="text-2xl font-semibold tracking-tight">Aktivasi akun siswa</h1>
            <p class="mt-1 max-w-3xl text-sm leading-6 text-muted">
                Token hanya dibuat setelah admin menjalankan aksi. Tautan token ditampilkan satu kali atau diunduh melalui respons privat; server tidak menyimpan plaintext token.
            </p>
        </header>

        @if (session('status'))
            <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->has('activation'))
            <div class="mt-5 rounded-lg border border-red-500/20 bg-red-500/10 px-4 py-3 text-sm" role="alert">{{ $errors->first('activation') }}</div>
        @endif

        {{-- Ringkasan: setiap kartu menyaring daftar lewat filter status yang sudah ada --}}
        <ul class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-5">
            @foreach ($tiles as [$key, $label, $count])
                <li>
                    <a href="{{ route('admin.activations.index', ['status' => $key]) }}" @if ($status === $key) aria-current="true" @endif class="block rounded-xl border px-4 py-3 transition hover:bg-white {{ $status === $key ? 'border-ink-950 bg-white' : 'border-ink-950/10 bg-white/60' }}">
                        <span class="block text-sm text-muted">{{ $label }}</span>
                        <span class="mt-1 block text-2xl font-semibold tabular-nums">{{ number_format($count) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- Aksi massal --}}
        @if ($counts['not_issued'] > 0)
            <section class="mt-6 flex flex-col gap-4 rounded-xl border border-ink-950/10 bg-white p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5" aria-labelledby="massal-title">
                <div class="max-w-2xl text-sm leading-6">
                    <h2 id="massal-title" class="font-semibold">Buat token massal</h2>
                    <p class="mt-1"><span class="font-semibold">{{ $counts['not_issued'] }} siswa</span> belum pernah dibuatkan token. Aksi ini membuat token untuk seluruh siswa tersebut dan mengunduh file distribusi privat.</p>
                    <p x-show="bulkSent" x-cloak class="mt-2 font-medium text-teal-700" role="status">Permintaan dikirim. Jika file CSV sudah terunduh, <a href="{{ route('admin.activations.index') }}" class="underline">muat ulang halaman</a> untuk melihat status terbaru. Jangan kirim ulang.</p>
                </div>
                <button type="button" :disabled="busy" @click="ask(@js([
                    'form' => 'bulk-form',
                    'bulk' => true,
                    'title' => 'Buat token untuk '.$counts['not_issued'].' siswa?',
                    'body' => 'Token dibuat untuk seluruh siswa yang belum pernah dibuatkan token, lalu file CSV distribusi diunduh melalui respons privat.',
                    'points' => ['Token berlaku 24 jam sejak dibuat.', 'File hanya dapat diunduh sekali dari respons ini.', 'Server tidak menyimpan plaintext token; jika file hilang, token harus dibuat ulang.', 'Simpan file di tempat aman dan jangan dibagikan secara publik.'],
                    'ack' => 'Saya mengerti file hanya dapat diunduh sekali.',
                    'confirm' => 'Buat & unduh token',
                ]))" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-ink-950 px-4 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-not-allowed disabled:opacity-60">
                    <span x-show="!busy">Buat &amp; unduh token</span>
                    <span x-cloak x-show="busy">Memproses&hellip;</span>
                </button>
            </section>
        @endif

        {{-- Pencarian & filter --}}
        <form method="GET" action="{{ route('admin.activations.index') }}" class="mt-6 grid gap-3 sm:grid-cols-[minmax(12rem,1fr)_14rem_auto]" role="search">
            <label class="text-sm font-medium">
                Cari siswa
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Nama atau NIS" class="mt-1.5 min-h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 py-2.5 font-normal">
            </label>
            <label class="text-sm font-medium">
                Status aktivasi
                <select name="status" class="mt-1.5 min-h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 py-2.5 font-normal">
                    <option value="">Semua status</option>
                    <option value="not_issued" @selected($status === 'not_issued')>Belum dibuat token</option>
                    <option value="active" @selected($status === 'active')>Token aktif</option>
                    <option value="expired" @selected($status === 'expired')>Token kedaluwarsa</option>
                    <option value="revoked" @selected($status === 'revoked')>Token dicabut</option>
                    <option value="activated" @selected($status === 'activated')>Sudah diaktivasi</option>
                </select>
            </label>
            <div class="flex items-end gap-3">
                <button type="submit" class="min-h-11 rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold transition hover:bg-paper">Terapkan</button>
                <a href="{{ route('admin.activations.index') }}" class="pb-3 text-sm font-semibold text-muted transition hover:text-ink-950">Reset</a>
            </div>
        </form>

        <p class="mt-5 text-sm text-muted" aria-live="polite">{{ $users->total() }} akun siswa@if ($status !== '' || request('search')) sesuai filter@endif</p>

        @if ($users->isEmpty())
            <div class="mt-3 rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-12 text-center">
                <p class="font-semibold">Tidak ada akun yang cocok dengan pilihan ini</p>
                <a href="{{ route('admin.activations.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-ink-950/15 px-4 text-sm font-semibold transition hover:bg-paper">Reset filter</a>
            </div>
        @else
            {{-- Desktop --}}
            <div class="mt-3 hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-ink-950/10 bg-paper text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Siswa</th>
                            <th scope="col" class="px-4 py-3 font-medium">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 font-medium">Token</th>
                            <th scope="col" class="px-4 py-3 font-medium">Diaktivasi</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/5">
                        @foreach ($users as $user)
                            @php
                                $token = $user->latestActivationToken;
                                $name = $user->studentProfile?->full_name ?: $user->name;
                            @endphp
                            <tr class="align-top">
                                <td class="px-4 py-3.5"><span class="block font-semibold">{{ $name }}</span><span class="mt-0.5 block text-xs text-muted">NIS {{ $user->nis }}</span></td>
                                <td class="px-4 py-3.5">{!! $user->studentProfile?->schoolClass?->name ? e($user->studentProfile->schoolClass->name) : '&mdash;' !!}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge($user->activation_status) }}">{{ $user->activation_status }}</span>
                                    <span class="mt-1 block text-xs text-muted">Akun {{ $user->activated_at ? 'sudah aktif' : 'belum aktif' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs leading-5 tabular-nums">
                                    <span class="block"><span class="text-muted">Dibuat</span> {!! $fmt($token?->created_at) !!}</span>
                                    <span class="block"><span class="text-muted">Berlaku sampai</span> {!! $fmt($token?->expires_at) !!}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 tabular-nums">{!! $fmt($user->activated_at) !!}</td>
                                <td class="px-4 py-3.5 text-right">
                                    @if (! $user->activated_at)
                                        <div class="flex justify-end gap-3">
                                            <button type="button" :disabled="busy" @click="ask(@js([
                                                'form' => 'issue-'.$user->id,
                                                'title' => ($token ? 'Regenerasi' : 'Buat').' token untuk '.$name.'?',
                                                'body' => 'Token sebelumnya yang masih berlaku akan dibatalkan. Tautan aktivasi baru hanya ditampilkan satu kali di halaman berikutnya.',
                                                'points' => ['Token berlaku 24 jam sejak dibuat.', 'Siswa membuat password sendiri saat aktivasi.'],
                                                'confirm' => $token ? 'Regenerasi token' : 'Buat token',
                                            ]))" class="whitespace-nowrap font-semibold text-teal-700 transition hover:text-teal-600 disabled:cursor-not-allowed disabled:opacity-60">{{ $token ? 'Regenerasi' : 'Buat token' }}<span class="sr-only"> untuk {{ $name }}</span></button>
                                            @if ($user->activation_status === 'Token aktif')
                                                <button type="button" :disabled="busy" @click="ask(@js([
                                                    'form' => 'revoke-'.$user->id,
                                                    'danger' => true,
                                                    'title' => 'Cabut token aktif '.$name.'?',
                                                    'body' => 'Tautan aktivasi yang sudah dibagikan tidak dapat dipakai lagi.',
                                                    'confirm' => 'Cabut token',
                                                ]))" class="whitespace-nowrap font-semibold text-red-700 transition hover:text-red-800 disabled:cursor-not-allowed disabled:opacity-60">Cabut<span class="sr-only"> token {{ $name }}</span></button>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Tablet / mobile --}}
            <ul class="mt-3 grid gap-3 lg:hidden">
                @foreach ($users as $user)
                    @php
                        $token = $user->latestActivationToken;
                        $name = $user->studentProfile?->full_name ?: $user->name;
                    @endphp
                    <li class="rounded-xl border border-ink-950/10 bg-white p-4 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $name }}</p>
                                <p class="mt-0.5 text-xs text-muted">NIS {{ $user->nis }} &middot; {!! $user->studentProfile?->schoolClass?->name ? e($user->studentProfile->schoolClass->name) : '&mdash;' !!}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge($user->activation_status) }}">{{ $user->activation_status }}</span>
                        </div>
                        <dl class="mt-3 grid gap-1.5 border-t border-ink-950/5 pt-3 text-xs">
                            <div class="flex justify-between gap-3"><dt class="text-muted">Status akun</dt><dd class="font-medium">{{ $user->activated_at ? 'Sudah aktif' : 'Belum aktif' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Token dibuat</dt><dd class="font-medium tabular-nums">{!! $fmt($token?->created_at) !!}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Berlaku sampai</dt><dd class="font-medium tabular-nums">{!! $fmt($token?->expires_at) !!}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Diaktivasi</dt><dd class="font-medium tabular-nums">{!! $fmt($user->activated_at) !!}</dd></div>
                        </dl>
                        @if (! $user->activated_at)
                            <div class="mt-3 flex gap-2 border-t border-ink-950/5 pt-3">
                                <button type="button" :disabled="busy" @click="ask(@js([
                                    'form' => 'issue-'.$user->id,
                                    'title' => ($token ? 'Regenerasi' : 'Buat').' token untuk '.$name.'?',
                                    'body' => 'Token sebelumnya yang masih berlaku akan dibatalkan. Tautan aktivasi baru hanya ditampilkan satu kali di halaman berikutnya.',
                                    'points' => ['Token berlaku 24 jam sejak dibuat.', 'Siswa membuat password sendiri saat aktivasi.'],
                                    'confirm' => $token ? 'Regenerasi token' : 'Buat token',
                                ]))" class="min-h-11 flex-1 rounded-lg border border-ink-950/15 px-4 text-sm font-semibold text-teal-700 transition hover:bg-paper disabled:cursor-not-allowed disabled:opacity-60">{{ $token ? 'Regenerasi' : 'Buat token' }}</button>
                                @if ($user->activation_status === 'Token aktif')
                                    <button type="button" :disabled="busy" @click="ask(@js([
                                        'form' => 'revoke-'.$user->id,
                                        'danger' => true,
                                        'title' => 'Cabut token aktif '.$name.'?',
                                        'body' => 'Tautan aktivasi yang sudah dibagikan tidak dapat dipakai lagi.',
                                        'confirm' => 'Cabut token',
                                    ]))" class="min-h-11 flex-1 rounded-lg border border-red-700/30 px-4 text-sm font-semibold text-red-700 transition hover:bg-red-700/5 disabled:cursor-not-allowed disabled:opacity-60">Cabut</button>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="mt-5">{{ $users->links() }}</div>

        {{-- Form POST nyata (disembunyikan). Dikirim hanya setelah Admin mengonfirmasi lewat dialog. --}}
        @if ($counts['not_issued'] > 0)
            <form id="bulk-form" method="POST" action="{{ route('admin.activations.bulk') }}" hidden>
                @csrf
                <input type="hidden" name="confirm" value="1">
            </form>
        @endif
        @foreach ($pending as $user)
            <form id="issue-{{ $user->id }}" method="POST" action="{{ route('admin.activations.issue', $user) }}" hidden>
                @csrf
                <input type="hidden" name="confirm" value="1">
            </form>
            @if ($user->activation_status === 'Token aktif')
                <form id="revoke-{{ $user->id }}" method="POST" action="{{ route('admin.activations.revoke', $user) }}" hidden>
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="confirm" value="1">
                </form>
            @endif
        @endforeach

        {{-- Dialog konfirmasi (elemen dialog bawaan: focus trap dan Esc ditangani browser) --}}
        <dialog x-ref="dlg" aria-labelledby="dlg-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-ink-950/10 bg-white p-0 text-ink-950 shadow-xl backdrop:bg-ink-950/50">
            <div class="p-5 sm:p-6">
                <h2 id="dlg-title" class="text-lg font-semibold" x-text="cfg.title"></h2>
                <p class="mt-2 text-sm leading-6 text-ink-800" x-text="cfg.body"></p>
                <ul x-show="cfg.points.length" class="mt-3 list-disc space-y-1 pl-5 text-sm leading-6 text-ink-800">
                    <template x-for="point in cfg.points" :key="point"><li x-text="point"></li></template>
                </ul>
                <label x-show="cfg.ack" class="mt-4 flex cursor-pointer items-start gap-2.5 text-sm font-medium">
                    <input type="checkbox" x-model="ack" class="mt-0.5 h-4 w-4">
                    <span x-text="cfg.ack"></span>
                </label>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-ink-950/10 p-4 sm:flex-row sm:justify-end">
                <button type="button" @click="$refs.dlg.close()" autofocus class="min-h-11 rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold text-ink-800 transition hover:bg-paper">Batal</button>
                <button type="button" @click="confirmAction()" :disabled="cfg.ack && !ack" :class="cfg.danger ? 'bg-red-700 hover:bg-red-800' : 'bg-ink-950 hover:bg-ink-800'" class="min-h-11 rounded-lg px-5 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50" x-text="cfg.confirm"></button>
            </div>
        </dialog>
    </div>
@endsection
