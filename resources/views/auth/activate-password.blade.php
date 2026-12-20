@extends('layouts.auth')

@section('title', 'Buat Password — PKL BEDEH')

@section('content')
    <div x-data="{ loading: false }">
        <h1 class="text-2xl font-semibold tracking-tight">Buat password baru</h1>
        <p class="mt-2 text-sm leading-6 text-muted">NIS dan kode aktivasi berhasil diverifikasi. Pilih password yang hanya Anda ketahui.</p>

        @error('credentials')
            <div class="mt-5 rounded-lg border border-red-700/20 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>
        @enderror

        <form class="mt-7 grid gap-5" method="POST" action="{{ route('activation.store') }}" @submit="loading = true">
            @csrf
            <div x-data="{ visible: false }">
                <label class="mb-2 block text-sm font-medium" for="password">Password baru</label>
                <div class="flex gap-2">
                    <input id="password" name="password" :type="visible ? 'text' : 'password'" autocomplete="new-password" required
                        class="min-w-0 flex-1 rounded-lg border border-ink-950/15 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-3 focus:ring-teal-500/15">
                    <button type="button" class="rounded-lg border border-ink-950/15 px-3 text-sm font-medium" :aria-pressed="visible" @click="visible = !visible">
                        <span x-text="visible ? 'Sembunyikan' : 'Tampilkan'"></span>
                    </button>
                </div>
                @error('password')
                    <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div x-data="{ visible: false }">
                <label class="mb-2 block text-sm font-medium" for="password_confirmation">Konfirmasi password</label>
                <div class="flex gap-2">
                    <input id="password_confirmation" name="password_confirmation" :type="visible ? 'text' : 'password'" autocomplete="new-password" required
                        class="min-w-0 flex-1 rounded-lg border border-ink-950/15 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-3 focus:ring-teal-500/15">
                    <button type="button" class="rounded-lg border border-ink-950/15 px-3 text-sm font-medium" :aria-pressed="visible" @click="visible = !visible">
                        <span x-text="visible ? 'Sembunyikan' : 'Tampilkan'"></span>
                    </button>
                </div>
                @error('password_confirmation')
                    <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" :disabled="loading"
                class="flex w-full items-center justify-center rounded-lg bg-ink-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                <span x-show="!loading">Aktifkan akun</span>
                <span x-cloak x-show="loading">Menyimpan…</span>
            </button>
        </form>
    </div>
@endsection
