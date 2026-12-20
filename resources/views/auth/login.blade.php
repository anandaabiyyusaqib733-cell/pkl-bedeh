@extends('layouts.auth')

@section('title', 'Masuk — PKL BEDEH')

@section('content')
    <div x-data="{ loading: false, passwordVisible: false }">
        <h1 class="text-2xl font-semibold tracking-tight">Masuk ke PKL BEDEH</h1>
        <p class="mt-2 text-sm leading-6 text-muted">Administrator menggunakan username, siswa menggunakan NIS, dan wali kelas menggunakan email.</p>

        @if (session('status'))
            <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm text-ink-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form class="mt-7 space-y-5" method="POST" action="{{ route('login.store') }}" @submit="loading = true">
            @csrf
            <div>
                <label class="mb-2 block text-sm font-medium" for="identifier">Username, NIS, atau email</label>
                <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" autocomplete="username" required
                    class="w-full rounded-lg border border-ink-950/15 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-3 focus:ring-teal-500/15">
                @error('identifier')
                    <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium" for="password">Password</label>
                <div class="relative">
                    <input id="password" name="password" :type="passwordVisible ? 'text' : 'password'" autocomplete="current-password" required
                        class="w-full rounded-lg border border-ink-950/15 bg-white px-3.5 py-3 pr-24 text-sm outline-none transition focus:border-teal-600 focus:ring-3 focus:ring-teal-500/15">
                    <button type="button" @click="passwordVisible = !passwordVisible" :aria-pressed="passwordVisible" class="absolute inset-y-0 right-3 my-auto h-fit rounded px-1 py-2 text-xs font-semibold text-ink-800 hover:text-teal-600">
                        <span x-show="!passwordVisible">Tampilkan</span>
                        <span x-cloak x-show="passwordVisible">Sembunyikan</span>
                    </button>
                </div>
                @error('password')
                    <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <label for="remember" class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-800">
                <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                    class="h-4 w-4 rounded border-ink-950/25 text-teal-700 focus:ring-teal-500">
                <span>Ingat saya di perangkat ini</span>
            </label>
            <button type="submit" :disabled="loading"
                class="flex w-full items-center justify-center rounded-lg bg-ink-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                <span x-show="!loading">Masuk</span>
                <span x-cloak x-show="loading">Memproses…</span>
            </button>
        </form>
    </div>
@endsection
