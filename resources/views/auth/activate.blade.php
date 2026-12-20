@extends('layouts.auth')

@section('title', 'Verifikasi Aktivasi — PKL BEDEH')

@section('content')
    <div x-data="{ loading: false }">
        <h1 class="text-2xl font-semibold tracking-tight">Aktivasi akun siswa</h1>
        <p class="mt-2 text-sm leading-6 text-muted">Masukkan NIS dan kode aktivasi pribadi yang diberikan Admin. Setelah verifikasi, Anda dapat membuat password sendiri.</p>

        @error('credentials')
            <div class="mt-5 rounded-lg border border-red-700/20 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>
        @enderror

        <form class="mt-7 grid gap-5" method="POST" action="{{ route('activation.verify') }}" @submit="loading = true">
            @csrf
            <div>
                <label class="mb-2 block text-sm font-medium" for="nis">NIS</label>
                <input id="nis" name="nis" type="text" value="{{ old('nis') }}" autocomplete="username" required
                    class="w-full rounded-lg border border-ink-950/15 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-3 focus:ring-teal-500/15">
                @error('nis')
                    <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium" for="token">Kode aktivasi</label>
                <input id="token" name="token" type="text" value="{{ old('token', $activationToken ?? '') }}" autocomplete="off" autocapitalize="off" spellcheck="false" required
                    class="w-full rounded-lg border border-ink-950/15 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-3 focus:ring-teal-500/15">
                @error('token')
                    <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" :disabled="loading"
                class="flex w-full items-center justify-center rounded-lg bg-ink-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                <span x-show="!loading">Verifikasi NIS dan kode</span>
                <span x-cloak x-show="loading">Memverifikasi…</span>
            </button>
        </form>

        <p class="mt-5 text-sm text-muted">Belum menerima kode aktivasi? Hubungi Admin sekolah.</p>
    </div>
@endsection
