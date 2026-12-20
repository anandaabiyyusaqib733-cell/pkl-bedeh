@extends($isStudent ? 'layouts.student' : (request()->user()->isRole('wali_kelas') ? 'layouts.wali' : 'layouts.admin'))
@section('title', 'Permintaan Koreksi Presensi | PKL BEDEH')
@section('content')
<div class="space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-muted">{{ $isStudent ? 'Riwayat pengajuan' : 'Review presensi' }}</p><h1 class="mt-1 text-3xl font-semibold tracking-tight">Permintaan koreksi</h1><p class="mt-2 text-sm text-muted">{{ $isStudent ? 'Pantau status perbaikan jam check-in atau check-out. Data hanya berubah setelah pengajuan disetujui.' : 'Permintaan timestamp check-in/check-out siswa.' }}</p></div>
        @unless ($isStudent)<a href="{{ route('monitoring.attendance.index') }}" class="rounded-lg border border-ink-950/15 px-4 py-2.5 text-sm font-semibold">Kembali ke monitoring</a>@endunless
    </header>

    @if ($isStudent)
        <section aria-labelledby="panduan-permintaan-koreksi" class="rounded-xl border border-teal-700/20 bg-teal-50 p-5 text-sm text-teal-950">
            <h2 id="panduan-permintaan-koreksi" class="font-semibold">Kapan menggunakan fitur ini?</h2>
            <p class="mt-2">Ajukan koreksi jika presensi pada tanggal tersebut sudah tercatat, tetapi jam check-in atau check-out-nya keliru. Pengajuan tidak langsung mengubah catatan; Wali Kelas atau Admin akan meninjaunya terlebih dahulu.</p>

            <h3 class="mt-4 font-semibold">Cara mengajukan</h3>
            <ol class="mt-2 list-decimal space-y-1.5 pl-5">
                <li>Buka menu <span class="font-semibold">Presensi &amp; Koreksi → Presensi</span>, cari tanggal yang keliru, lalu pilih <span class="font-semibold">Perbaiki jam presensi</span>.</li>
                <li>Pilih Check-in atau Check-out, isi waktu yang benar, dan jelaskan alasannya. Referensi pendukung boleh diisi jika ada.</li>
                <li>Kirim pengajuan, lalu pantau hasilnya di halaman ini. Waktu baru diterapkan hanya jika pengajuan disetujui.</li>
            </ol>

            <p class="mt-4"><span class="font-semibold">Batas koreksi:</span> fitur ini hanya untuk memperbaiki jam pada presensi yang sudah ada. Fitur ini tidak membuat presensi yang belum tercatat dan tidak mengubah tanggal, lokasi GPS, foto, atau status kehadiran. Jika presensi tidak muncul, hubungi Wali Kelas atau Admin sesuai arahan sekolah.</p>

            <h3 class="mt-4 font-semibold">Arti status</h3>
            <dl class="mt-2 grid gap-2 sm:grid-cols-2">
                <div><dt class="font-semibold">Menunggu</dt><dd>Belum ditinjau; catatan presensi masih seperti semula.</dd></div>
                <div><dt class="font-semibold">Disetujui</dt><dd>Jam presensi sudah diperbarui sesuai pengajuan.</dd></div>
                <div><dt class="font-semibold">Ditolak</dt><dd>Perubahan tidak diterapkan. Buka Detail untuk membaca catatan keputusan.</dd></div>
                <div><dt class="font-semibold">Kedaluwarsa</dt><dd>Catatan berubah sebelum ditinjau. Periksa data terbaru dan ajukan kembali jika masih perlu.</dd></div>
            </dl>
        </section>
    @endif

    @if (session('status'))<p class="rounded-lg border border-teal-700/20 bg-teal-50 p-3 text-sm text-teal-900" role="status">{{ session('status') }}</p>@endif

    @unless ($isStudent)
        <form method="GET" class="grid gap-4 rounded-xl border border-ink-950/10 bg-white p-5 sm:grid-cols-4">
            <label class="text-sm"><span class="font-medium">Status</span><select name="status" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"><option value="">Semua</option>@foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'stale' => 'Kedaluwarsa'] as $value => $label)<option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="text-sm"><span class="font-medium">Diajukan dari</span><input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"></label>
            <label class="text-sm"><span class="font-medium">Diajukan sampai</span><input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"></label>
            <div class="flex items-end gap-2"><button class="rounded-lg bg-ink-950 px-4 py-2 text-sm font-semibold text-white">Filter</button><a href="{{ route('monitoring.attendance.corrections.index') }}" class="rounded-lg border border-ink-950/15 px-4 py-2 text-sm font-semibold">Reset</a></div>
        </form>
    @endunless

    <section class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[58rem] text-left text-sm">
                <thead class="border-b border-ink-950/10 text-muted"><tr>@unless ($isStudent)<th class="px-5 py-3 font-medium">Siswa</th>@endunless<th class="px-5 py-3 font-medium">Tanggal presensi</th><th class="px-5 py-3 font-medium">Field</th><th class="px-5 py-3 font-medium">Diajukan</th><th class="px-5 py-3 font-medium">Alasan</th><th class="px-5 py-3 font-medium">Status</th><th class="px-5 py-3 font-medium">Aksi</th></tr></thead>
                <tbody class="divide-y divide-ink-950/10">
                    @forelse ($corrections as $correction)
                        <tr>
                            @unless ($isStudent)<td class="px-5 py-3"><span class="font-semibold">{{ $correction->attendanceRecord->studentProfile->user->name }}</span><div class="text-xs text-muted">{{ $correction->attendanceRecord->studentProfile->nis }}</div></td>@endunless
                            <td class="px-5 py-3">{{ $correction->attendanceRecord->attendance_date->format('d-m-Y') }}</td>
                            <td class="px-5 py-3">{{ $correction->correction_field === 'checked_in_at' ? 'Check-in' : 'Check-out' }}</td>
                            <td class="px-5 py-3">{{ $correction->submitted_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</td>
                            <td class="max-w-xs truncate px-5 py-3" title="{{ $correction->reason }}">{{ $correction->reason }}</td>
                            <td class="px-5 py-3">
                                @php($statusLabel = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'stale' => 'Kedaluwarsa'][$correction->status] ?? $correction->status)
                                <span class="rounded-full border border-ink-950/15 px-2.5 py-1 text-xs font-medium">{{ $statusLabel }}</span>
                            </td>
                            <td class="px-5 py-3"><a href="{{ $isStudent ? route('student.attendance.corrections.show', $correction) : route('monitoring.attendance.corrections.show', $correction) }}" class="font-semibold text-teal-700 hover:text-teal-900">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isStudent ? 6 : 7 }}" class="px-5 py-10 text-center text-muted">
                            <p>Belum ada permintaan perbaikan waktu presensi.</p>
                            @if ($isStudent)
                                <p class="mt-1 text-sm">Untuk mengajukan, kembali ke Presensi lalu pilih “Perbaiki jam presensi” pada tanggal yang catatannya keliru.</p>
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-ink-950/10 px-5 py-4">{{ $corrections->links() }}</div>
    </section>
</div>
@endsection
