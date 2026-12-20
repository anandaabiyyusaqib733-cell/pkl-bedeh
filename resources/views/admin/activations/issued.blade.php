@extends('layouts.admin')

@section('title', 'Kode Aktivasi Dibuat | PKL BEDEH')

@section('content')
    <div class="max-w-3xl">
        <a class="text-sm font-semibold text-teal-700 hover:underline" href="{{ route('admin.activations.index') }}">&larr; Kembali ke aktivasi</a>

        <header class="mt-4">
            <h1 class="text-2xl font-semibold tracking-tight">Kode aktivasi siap diserahkan</h1>
            <p class="mt-2 text-sm leading-6 text-muted">
                Kode untuk {{ $user->name }} (NIS {{ $user->nis }}) hanya ditampilkan pada respons ini. Simpan atau serahkan sekarang.
                Jika kode hilang, admin harus membuat ulang token.
            </p>
        </header>

        <div class="mt-5 rounded-lg border border-amber-600/30 bg-amber-500/10 px-4 py-3 text-sm" role="note">
            <p class="font-semibold">Tautan ini tidak dapat ditampilkan lagi.</p>
            <p class="mt-1">Salin tautan sebelum meninggalkan atau memuat ulang halaman ini.</p>
        </div>

        <dl class="mt-6 grid gap-4 rounded-xl border border-ink-950/10 bg-white p-5 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-muted">Siswa</dt>
                <dd class="mt-1 font-medium">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-muted">NIS</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $user->nis }}</dd>
            </div>
            <div>
                <dt class="text-muted">Berlaku sampai</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $expiresAt->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</dd>
            </div>
            <div class="sm:col-span-3 border-t border-ink-950/10 pt-4">
                <dt class="text-muted">Status akun</dt>
                <dd class="mt-1 font-medium">Belum aktif; siswa membuat password sendiri saat aktivasi.</dd>
            </div>
        </dl>

        <div x-data="{ copied: false, copyFailed: false }" class="mt-6 rounded-xl border border-ink-950/10 bg-white p-5">
            <label for="activation-url" class="mb-2 block text-sm font-medium">Tautan aktivasi</label>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input x-ref="activationUrl" id="activation-url" type="text" readonly value="{{ $activationUrl }}" @focus="$el.select()" class="min-h-11 min-w-0 flex-1 rounded-lg border border-ink-950/15 bg-paper px-3 py-2.5 font-mono text-xs">
                <button type="button" @click="navigator.clipboard.writeText($refs.activationUrl.value).then(() => { copied = true; copyFailed = false; }).catch(() => { copyFailed = true; copied = false; $refs.activationUrl.select(); })" class="min-h-11 rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800">
                    <span x-show="!copied">Salin tautan</span>
                    <span x-cloak x-show="copied">Tersalin</span>
                </button>
            </div>
            <p x-show="copied" x-cloak class="mt-2 text-sm text-teal-700" role="status">Tautan tersalin.</p>
            <p x-show="copyFailed" x-cloak class="mt-2 text-sm text-red-700" role="alert">Tidak dapat menyalin otomatis. Pilih dan salin tautan secara manual.</p>
        </div>

        <a href="{{ route('admin.activations.index') }}" class="mt-6 inline-flex min-h-11 items-center rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold text-ink-800 transition hover:bg-paper">Selesai, kembali ke daftar aktivasi</a>
    </div>
@endsection
