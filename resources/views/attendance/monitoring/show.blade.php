@extends(request()->user()->isRole('admin') ? 'layouts.admin' : 'layouts.wali')
@section('title', 'Detail Presensi | PKL BEDEH')
@section('content')
<div class="max-w-4xl space-y-6"><div class="flex flex-wrap items-center justify-between gap-3"><a href="{{ route('monitoring.attendance.index') }}" class="text-sm font-semibold text-teal-600">← Kembali ke monitoring</a><div class="flex flex-wrap gap-2"><a href="{{ route('monitoring.attendance.audit', $attendance) }}" class="rounded-lg border border-ink-950/15 px-3 py-2 text-sm font-semibold">Riwayat audit</a><a href="{{ route('monitoring.attendance.corrections.create', $attendance) }}" class="rounded-lg bg-ink-950 px-3 py-2 text-sm font-semibold text-white">Ajukan koreksi</a></div></div><header><p class="text-sm text-muted">Detail presensi</p><h1 class="mt-1 text-3xl font-semibold">{{ $attendance->studentProfile->user->name }}</h1><p class="mt-2 text-sm text-muted">NIS {{ $attendance->studentProfile->nis }} · {{ $attendance->studentProfile->schoolClass?->name ?: 'Kelas belum tersedia' }}</p></header>
    <section class="grid gap-4 rounded-xl border border-ink-950/10 bg-white p-5 sm:grid-cols-2"><div><p class="text-sm text-muted">Perusahaan</p><p class="mt-1 font-semibold">{{ $attendance->studentPlacement->company->name }}</p></div><div><p class="text-sm text-muted">Tanggal</p><p class="mt-1 font-semibold">{{ $attendance->attendance_date->format('d-m-Y') }}</p></div><div><p class="text-sm text-muted">Check-in</p><p class="mt-1 font-semibold">{{ $attendance->checked_in_at?->timezone(config('app.timezone'))->format('d-m-Y H:i:s') ?: '-' }}</p><p class="mt-1 text-sm text-muted">GPS: {{ $attendance->check_in_latitude ?: '-' }}, {{ $attendance->check_in_longitude ?: '-' }} · Akurasi {{ $attendance->check_in_gps_accuracy ?: '-' }}</p></div><div><p class="text-sm text-muted">Check-out</p><p class="mt-1 font-semibold">{{ $attendance->checked_out_at?->timezone(config('app.timezone'))->format('d-m-Y H:i:s') ?: '-' }}</p><p class="mt-1 text-sm text-muted">GPS: {{ $attendance->check_out_latitude ?: '-' }}, {{ $attendance->check_out_longitude ?: '-' }} · Akurasi {{ $attendance->check_out_gps_accuracy ?: '-' }}</p></div><div><p class="text-sm text-muted">Kelengkapan</p><p class="mt-1 font-semibold">{{ $attendance->status === 'completed' ? 'Lengkap' : 'Belum lengkap' }}</p></div><div><p class="text-sm text-muted">Validasi lokasi</p><p class="mt-1 font-semibold">{{ $attendance->check_out_location_status ?: $attendance->check_in_location_status ?: 'Belum divalidasi' }}</p></div></section>
    <section class="rounded-xl border border-ink-950/10 bg-white p-5">
        <h2 class="font-semibold">Pengajuan izin/sakit yang mencakup tanggal ini</h2>
        <div class="mt-3 divide-y divide-ink-950/10">
            @forelse ($permitRequests as $permit)
                <article class="py-3 first:pt-0 last:pb-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium">{{ $permit->type === 'izin' ? 'Izin' : 'Sakit' }} · {{ $permit->status === 'pending' ? 'Menunggu' : ($permit->status === 'approved' ? 'Disetujui' : 'Ditolak') }}</p>
                        <p class="text-sm text-muted">{{ $permit->start_date->format('d-m-Y') }} – {{ $permit->end_date->format('d-m-Y') }}</p>
                    </div>
                    <p class="mt-2 whitespace-pre-line text-sm">{{ $permit->reason }}</p>
                    @if ($permit->review_note)
                        <p class="mt-1 text-sm text-muted">Catatan keputusan: {{ $permit->review_note }}</p>
                    @endif
                    @if ($permit->evidence_path)
                        <a href="{{ route('monitoring.attendance.permits.evidence', $permit) }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-teal-700 hover:underline">Unduh bukti privat</a>
                    @endif
                    @if ($permit->reviewer)
                        <p class="mt-1 text-xs text-muted">Diproses oleh {{ $permit->reviewer->name }} pada {{ $permit->reviewed_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</p>
                    @endif
                </article>
            @empty
                <p class="pt-3 text-sm text-muted">Tidak ada pengajuan yang mencakup tanggal presensi ini.</p>
            @endforelse
        </div>
    </section>
    <section class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900"><p class="font-semibold">Dokumentasi foto</p><p class="mt-1">Foto tersimpan private. Preview belum dibuka karena mekanisme akses terotorisasi belum tersedia.</p></section>
</div>
@endsection
