@extends('layouts.student')

@section('title', 'Profil Saya | PKL BEDEH')
@section('title-short', 'Profil saya')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <header class="flex flex-col gap-4 rounded-2xl border border-ink-950/10 bg-white p-5 sm:flex-row sm:items-center sm:gap-5 sm:p-6">
        <div class="flex min-w-0 items-center gap-4">
            <div class="flex size-20 shrink-0 items-center justify-center rounded-xl border border-ink-950/10 bg-paper p-2">
                <img src="{{ asset('images/LOGO SMKN 20 JKT.png') }}" alt="Logo SMK Negeri 20 Jakarta" class="h-full w-full object-contain">
            </div>
            <div class="min-w-0">
                <p class="text-sm font-medium text-teal-700">SMK Negeri 20 Jakarta</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">Profil saya</h1>
                <p class="mt-1 text-sm text-muted">Kelola informasi kontak dan keamanan akun.</p>
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="rounded-lg border border-teal-600/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
    @endif

    <section aria-labelledby="judul-identitas" class="space-y-3">
        <h2 id="judul-identitas" class="text-base font-semibold">Identitas</h2>
        <dl class="grid gap-px overflow-hidden rounded-xl border border-ink-950/10 bg-ink-950/10 sm:grid-cols-2">
            <div class="bg-white px-5 py-4"><dt class="text-xs font-medium text-muted">Nama lengkap</dt><dd class="mt-1 font-medium">{{ $profile->full_name ?: $user->name }}</dd></div>
            <div class="bg-white px-5 py-4"><dt class="text-xs font-medium text-muted">NIS</dt><dd class="mt-1 font-medium tabular-nums">{{ $profile->nis }}</dd></div>
            <div class="bg-white px-5 py-4"><dt class="text-xs font-medium text-muted">NISN</dt><dd class="mt-1 font-medium tabular-nums">{{ $profile->nisn ?: '-' }}</dd></div>
            <div class="bg-white px-5 py-4"><dt class="text-xs font-medium text-muted">Jenis kelamin</dt><dd class="mt-1 font-medium">{{ $profile->gender ?: '-' }}</dd></div>
            <div class="bg-white px-5 py-4"><dt class="text-xs font-medium text-muted">Kelas</dt><dd class="mt-1 font-medium">{{ $profile->schoolClass?->name ?: '-' }}</dd></div>
            <div class="bg-white px-5 py-4"><dt class="text-xs font-medium text-muted">Tahun ajaran</dt><dd class="mt-1 font-medium">{{ $profile->schoolClass?->academicYear?->name ?: '-' }}</dd></div>
        </dl>
        <p class="text-xs text-muted">Data identitas hanya dapat diubah oleh admin.</p>
    </section>

    <section aria-labelledby="judul-kontak" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
        <h2 id="judul-kontak" class="text-base font-semibold">Informasi kontak</h2>
        <form method="POST" action="{{ route('student.profile.update') }}" class="mt-5 grid gap-5" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @method('PUT')

            <div>
                <label for="phone" class="mb-2 block text-sm font-medium">Nomor telepon</label>
                <input id="phone" name="phone" value="{{ old('phone', $profile->phone) }}"
                    @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                    class="min-h-11 w-full rounded-lg border border-ink-950/15 px-3.5 py-2.5 text-sm">
                @error('phone')<p id="phone-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="email" class="mb-2 block text-sm font-medium">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $profile->email ?: $user->email) }}"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="min-h-11 w-full rounded-lg border border-ink-950/15 px-3.5 py-2.5 text-sm">
                @error('email')<p id="email-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="address" class="mb-2 block text-sm font-medium">Alamat</label>
                <textarea id="address" name="address" rows="3"
                    @error('address') aria-invalid="true" aria-describedby="address-error" @enderror
                    class="w-full rounded-lg border border-ink-950/15 px-3.5 py-2.5 text-sm">{{ old('address', $profile->address) }}</textarea>
                @error('address')<p id="address-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            <div class="flex justify-end border-t border-ink-950/10 pt-5">
                <button type="submit" :disabled="submitting" class="min-h-11 rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!submitting">Simpan kontak</span>
                    <span x-cloak x-show="submitting">Menyimpan&hellip;</span>
                </button>
            </div>
        </form>
    </section>

    <section aria-labelledby="judul-keamanan" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
        <h2 id="judul-keamanan" class="text-base font-semibold">Keamanan akun</h2>
        <p class="mt-1 text-sm text-muted">Password lama tidak dapat digunakan setelah diganti.</p>

        @if (session('password_status'))
            <div class="mt-4 rounded-lg border border-teal-600/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('password_status') }}</div>
        @endif

        <form method="POST" action="{{ route('student.profile.password.update') }}" class="mt-5 grid gap-5" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @method('PUT')
            <x-password-field name="current_password" label="Password saat ini" bag="password" autocomplete="current-password" />
            <x-password-field name="password" label="Password baru" bag="password" autocomplete="new-password" />
            <x-password-field name="password_confirmation" label="Konfirmasi password baru" bag="password" autocomplete="new-password" />

            <div class="flex justify-end border-t border-ink-950/10 pt-5">
                <button type="submit" :disabled="submitting" class="min-h-11 rounded-lg border border-ink-950/15 px-5 text-sm font-semibold text-ink-800 transition hover:bg-paper disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!submitting">Ganti password</span>
                    <span x-cloak x-show="submitting">Memproses&hellip;</span>
                </button>
            </div>
        </form>
    </section>
</div>
@endsection