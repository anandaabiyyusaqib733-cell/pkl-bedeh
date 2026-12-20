@extends('layouts.admin')

@section('title', 'Jadwal Individual | PKL BEDEH')

@section('content')
    @php
        $studentName = $student->full_name ?: $student->user->name;
        $hasOwnSchedule = $student->schedules->isNotEmpty();
    @endphp

    <a href="{{ route('admin.students.show', $student) }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke profil siswa</a>
    <header class="mt-3">
        <h1 class="text-2xl font-semibold tracking-tight">Jadwal individual</h1>
        <p class="mt-1 text-sm text-muted">{{ $studentName }} &middot; NIS {{ $student->nis }}@if ($student->schoolClass?->name) &middot; {{ $student->schoolClass->name }}@endif</p>
    </header>

    @if (session('status'))
        <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-700/20 bg-red-700/5 px-4 py-3 text-sm text-red-700" role="alert">Periksa kembali hari dan jam yang ditandai.</div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
        <aside class="grid gap-4 lg:sticky lg:top-24">
            <x-effective-schedule :schedule="$effectiveSchedule" title="Jadwal efektif siswa" />

            <section class="rounded-xl border border-ink-950/10 bg-white p-5 text-sm" aria-labelledby="prioritas">
                <h2 id="prioritas" class="font-semibold">Urutan prioritas jadwal</h2>
                <ol class="mt-3 grid gap-2 text-ink-800">
                    <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-ink-950 text-xs font-semibold text-white">1</span>Jadwal individual siswa</li>
                    <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-ink-950/10 text-xs font-semibold">2</span>Jadwal perusahaan</li>
                    <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-ink-950/10 text-xs font-semibold">3</span>Default 09.00&ndash;17.30</li>
                </ol>
                <p class="mt-3 text-muted">Mengubah jadwal perusahaan tidak mengubah jadwal individual.</p>
            </section>
        </aside>

        <div class="grid gap-6 lg:col-span-2">
            @if ($hasOwnSchedule)
                <div class="rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm">Siswa ini memakai <strong>jadwal individual</strong>. Jadwal ini mengesampingkan jadwal perusahaan.</div>
            @else
                <div class="rounded-lg border border-amber-600/30 bg-amber-500/10 px-4 py-3 text-sm text-ink-950" role="note">
                    <p class="font-semibold">Siswa belum punya jadwal individual.</p>
                    <p class="mt-1">Saat disimpan, jadwal individual dibuat untuk ketujuh hari dan menggantikan jadwal perusahaan atau default. Hari yang tidak diaktifkan akan tersimpan sebagai tidak operasional.</p>
                </div>
            @endif

            <form method="POST" action="{{ route('students.schedule.update', $student) }}" x-data="{ submitting: false, dirty: false }" @input="dirty = true" @change="dirty = true" @submit="submitting = true">
                @csrf
                @method('PUT')

                <x-weekly-schedule-fields :schedule-rows="$scheduleRows" />

                <div class="sticky bottom-0 -mx-4 mt-5 flex flex-col gap-3 border-t border-ink-950/10 bg-paper/95 px-4 py-4 backdrop-blur sm:mx-0 sm:flex-row sm:items-center sm:justify-between sm:rounded-xl sm:border sm:bg-white/95 sm:px-5">
                    <p class="text-sm" aria-live="polite">
                        <span x-show="dirty" x-cloak class="font-medium text-amber-700">Ada perubahan yang belum disimpan.</span>
                        <span x-show="!dirty" class="text-muted">Belum ada perubahan.</span>
                    </p>
                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        <a href="{{ route('admin.students.show', $student) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold text-ink-800 transition hover:bg-paper">Batal</a>
                        <button type="submit" :disabled="submitting" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                            <span x-show="!submitting">Simpan jadwal individual</span>
                            <span x-cloak x-show="submitting">Menyimpan&hellip;</span>
                        </button>
                    </div>
                </div>
            </form>

            @if ($hasOwnSchedule)
                <section class="rounded-xl border border-ink-950/10 bg-white p-5" aria-labelledby="hapus-title">
                    <h2 id="hapus-title" class="text-base font-semibold">Hapus jadwal individual</h2>
                    <p class="mt-1 text-sm text-muted">Siswa kembali memakai jadwal perusahaan, atau default jika perusahaan belum punya jadwal.</p>
                    <form class="mt-4" method="POST" action="{{ route('students.schedule.destroy', $student) }}" x-data="{ submitting: false }" @submit="if (! confirm('Hapus jadwal khusus siswa dan gunakan jadwal yang berlaku dari perusahaan atau default?')) { $event.preventDefault() } else { submitting = true }">
                        @csrf
                        @method('DELETE')
                        <button type="submit" :disabled="submitting" class="inline-flex min-h-11 items-center rounded-lg border border-red-700/30 bg-white px-4 text-sm font-semibold text-red-700 transition hover:bg-red-700/5 disabled:cursor-wait disabled:opacity-70">
                            <span x-show="!submitting">Hapus jadwal individual</span>
                            <span x-cloak x-show="submitting">Menghapus&hellip;</span>
                        </button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection
