@extends('layouts.admin')

@section('title', 'Jadwal Perusahaan | PKL BEDEH')

@section('content')
    <div class="max-w-4xl">
        <a href="{{ route('companies.show', $company) }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke perusahaan</a>
        <header class="mt-3">
            <h1 class="text-2xl font-semibold tracking-tight">Jadwal {{ $company->name }}</h1>
            <p class="mt-1 text-sm text-muted">Atur hari operasional, jam kerja, dan waktu istirahat berdasarkan informasi resmi perusahaan.</p>
        </header>

        @if (session('status'))
            <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mt-5 rounded-lg border border-red-700/20 bg-red-700/5 px-4 py-3 text-sm text-red-700" role="alert">Periksa kembali hari dan jam yang ditandai.</div>
        @endif

        <div class="mt-6">
            <x-effective-schedule :schedule="$effectiveSchedule" title="Jadwal efektif perusahaan" />
        </div>

        <form class="mt-8" method="POST" action="{{ route('companies.schedule.update', $company) }}" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <h2 class="text-lg font-semibold">Ubah jadwal mingguan</h2>
                <p class="text-sm text-muted">Hari yang tidak ditandai operasional akan disimpan sebagai tidak operasional.</p>
            </div>

            <div class="mt-4">
                <x-weekly-schedule-fields :schedule-rows="$scheduleRows" />
            </div>

            <div class="sticky bottom-0 -mx-4 mt-5 border-t border-ink-950/10 bg-paper/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-xl sm:border sm:bg-white/95 sm:px-5">
                <button type="submit" :disabled="submitting" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                    <span x-show="!submitting">Simpan jadwal perusahaan</span>
                    <span x-cloak x-show="submitting">Menyimpan&hellip;</span>
                </button>
            </div>
        </form>

        @if ($company->schedules->isNotEmpty())
            <section class="mt-8 rounded-xl border border-ink-950/10 bg-white p-5" aria-labelledby="reset-title">
                <h2 id="reset-title" class="text-base font-semibold">Kembalikan ke jadwal default</h2>
                <p class="mt-1 text-sm text-muted">Menghapus jadwal perusahaan. Jadwal khusus siswa tidak ikut berubah.</p>
                <form class="mt-4" method="POST" action="{{ route('companies.schedule.destroy', $company) }}" x-data="{ submitting: false }" @submit="if (! confirm('Kembalikan jadwal perusahaan ke pengaturan default?')) { $event.preventDefault() } else { submitting = true }">
                    @csrf
                    @method('DELETE')
                    <button type="submit" :disabled="submitting" class="inline-flex min-h-11 items-center rounded-lg border border-red-700/30 bg-white px-4 text-sm font-semibold text-red-700 transition hover:bg-red-700/5 disabled:cursor-wait disabled:opacity-70">
                        <span x-show="!submitting">Kembalikan ke jadwal default</span>
                        <span x-cloak x-show="submitting">Memproses&hellip;</span>
                    </button>
                </form>
            </section>
        @endif
    </div>
@endsection
