@extends($isStudent ? 'layouts.student' : (request()->user()->isRole('wali_kelas') ? 'layouts.wali' : 'layouts.admin'))
@section('title', 'Ajukan Koreksi Presensi | PKL BEDEH')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <a href="{{ $isStudent ? route('student.attendance.index') : route('monitoring.attendance.show', $attendance) }}" class="text-sm font-semibold text-teal-700">← Kembali</a>
    <header>
        <p class="text-sm text-muted">Permintaan koreksi</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Ajukan koreksi presensi</h1>
        <p class="mt-2 text-sm text-muted">{{ $attendance->studentProfile->user->name }} · {{ $attendance->attendance_date->format('d-m-Y') }} · {{ $attendance->studentPlacement->company->name }}</p>
    </header>

    <section aria-labelledby="correction-help-title" class="rounded-xl border border-teal-700/20 bg-teal-50 p-4 text-sm text-teal-950">
        <h2 id="correction-help-title" class="font-semibold">Apa fungsi koreksi?</h2>
        <p class="mt-2">Gunakan jika jam check-in atau check-out pada catatan ini berbeda dari waktu sebenarnya. Contoh: tercatat pukul 07.00, padahal seharusnya pukul 07.15.</p>
        <p class="mt-2">Permintaan akan ditinjau Wali Kelas atau Admin. Waktu presensi hanya berubah jika disetujui. Koreksi tidak membuat presensi baru; formulir ini hanya untuk mengajukan perubahan waktu, bukan tanggal, GPS, foto, atau status.</p>
    </section>

    @if (session('status'))
        <p class="rounded-lg border border-teal-700/20 bg-teal-50 p-3 text-sm text-teal-900" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-red-700/20 bg-red-50 p-4 text-sm text-red-900" role="alert">
            <p class="font-semibold">Periksa kembali data permintaan.</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-7">
        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-muted">Check-in saat ini</dt><dd class="mt-1 font-semibold">{{ $attendance->checked_in_at?->timezone(config('app.timezone'))->format('d-m-Y H:i:s') ?: 'Belum tercatat' }}</dd></div>
            <div><dt class="text-muted">Check-out saat ini</dt><dd class="mt-1 font-semibold">{{ $attendance->checked_out_at?->timezone(config('app.timezone'))->format('d-m-Y H:i:s') ?: 'Belum tercatat' }}</dd></div>
        </dl>

        <form method="POST" action="{{ $isStudent ? route('student.attendance.corrections.store', $attendance) : route('monitoring.attendance.corrections.store', $attendance) }}" class="mt-6 space-y-5">
            @csrf
            <label class="block text-sm">
                <span class="font-medium">Waktu yang dikoreksi</span>
                <select name="field" required class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2.5">
                    <option value="checked_in_at" @selected(old('field') === 'checked_in_at')>Check-in</option>
                    <option value="checked_out_at" @selected(old('field') === 'checked_out_at')>Check-out</option>
                </select>
                <span class="mt-1 block text-xs text-muted">Pilih bagian waktu yang tercatat keliru.</span>
                @error('field')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm">
                <span class="font-medium">Waktu yang diusulkan (WIB)</span>
                <input type="datetime-local" name="value" step="1" value="{{ old('value') }}" required class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2.5">
                <span class="mt-1 block text-xs text-muted">Masukkan waktu yang seharusnya pada tanggal presensi di atas. Tanggal tidak dapat diubah.</span>
                @error('value')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm">
                <span class="font-medium">Alasan koreksi</span>
                <textarea name="reason" rows="4" required maxlength="2000" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2.5">{{ old('reason') }}</textarea>
                <span class="mt-1 block text-xs text-muted">Jelaskan waktu yang tercatat dan waktu yang benar agar permintaan mudah ditinjau.</span>
                @error('reason')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm">
                <span class="font-medium">Referensi pendukung <span class="font-normal text-muted">(opsional)</span></span>
                <input type="text" name="reference" maxlength="100" value="{{ old('reference') }}" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2.5">
                @error('reference')<span class="mt-1 block text-red-700">{{ $message }}</span>@enderror
            </label>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-lg bg-ink-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-800">Kirim permintaan</button>
                <a href="{{ $isStudent ? route('student.attendance.index') : route('monitoring.attendance.show', $attendance) }}" class="rounded-lg border border-ink-950/15 px-4 py-2.5 text-sm font-semibold">Batal</a>
            </div>
        </form>
    </section>
</div>
@endsection
