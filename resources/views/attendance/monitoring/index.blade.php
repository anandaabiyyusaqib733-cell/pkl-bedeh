@extends(request()->user()->isRole('admin') ? 'layouts.admin' : 'layouts.wali')
@section('title', 'Monitoring Presensi | PKL BEDEH')
@section('content')
<div class="space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm text-muted">Monitoring dan koreksi terkontrol</p><h1 class="mt-1 text-3xl font-semibold tracking-tight">Presensi siswa</h1><p class="mt-2 text-sm text-muted">Cakupan seluruh siswa PKL untuk Admin dan Wali Kelas.</p></div><a href="{{ route('monitoring.attendance.corrections.index') }}" class="rounded-lg border border-ink-950/15 bg-white px-4 py-2.5 text-sm font-semibold">Permintaan koreksi</a></header>
    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5" aria-label="Ringkasan presensi">
        @foreach ([['Total siswa', 'total_students'], ['Sudah check-in', 'checked_in'], ['Sudah check-out', 'checked_out'], ['Belum check-in', 'not_checked_in'], ['Belum lengkap', 'incomplete'], ['Lokasi pending', 'location_pending']] as [$label, $key])
            <div class="rounded-xl border border-ink-950/10 bg-white p-4"><p class="text-sm text-muted">{{ $label }}</p><p class="mt-2 text-2xl font-semibold tabular-nums">{{ number_format($stats[$key]) }}</p></div>
        @endforeach
    </section>
    <form method="GET" class="rounded-xl border border-ink-950/10 bg-white p-5">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
            <label class="text-sm"><span class="font-medium">Tanggal</span><input type="date" name="date" value="{{ $filters['date'] }}" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"></label>
            <label class="text-sm"><span class="font-medium">Dari tanggal</span><input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"></label>
            <label class="text-sm"><span class="font-medium">Sampai tanggal</span><input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"></label>
            <label class="text-sm"><span class="font-medium">Siswa / NIS</span><input type="search" name="student" value="{{ $filters['student'] }}" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"></label>
            <label class="text-sm"><span class="font-medium">Perusahaan</span><select name="company_id" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"><option value="">Semua</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) $filters['company_id'] === (string) $company->id)>{{ $company->name }}</option>@endforeach</select></label>
            <label class="text-sm"><span class="font-medium">Status</span><select name="status" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"><option value="">Semua</option><option value="checked_in" @selected($filters['status'] === 'checked_in')>Belum lengkap</option><option value="completed" @selected($filters['status'] === 'completed')>Lengkap</option></select></label>
            <label class="text-sm"><span class="font-medium">Status lokasi</span><select name="location_status" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"><option value="">Semua</option>@foreach(['pending', 'valid', 'invalid', 'manual_review'] as $status)<option value="{{ $status }}" @selected($filters['location_status'] === $status)>{{ $status }}</option>@endforeach</select></label>
            <label class="text-sm"><span class="font-medium">Jenis izin/sakit</span><select name="permit_type" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"><option value="">Semua</option><option value="izin" @selected($filters['permit_type'] === 'izin')>Izin</option><option value="sakit" @selected($filters['permit_type'] === 'sakit')>Sakit</option></select></label>
            <label class="text-sm"><span class="font-medium">Status pengajuan</span><select name="permit_status" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"><option value="">Semua</option><option value="pending" @selected($filters['permit_status'] === 'pending')>Menunggu</option><option value="approved" @selected($filters['permit_status'] === 'approved')>Disetujui</option><option value="rejected" @selected($filters['permit_status'] === 'rejected')>Ditolak</option></select></label>
        </div>
        <div class="mt-4 flex gap-3"><button class="rounded-lg bg-ink-950 px-4 py-2.5 text-sm font-semibold text-white">Terapkan filter</button><a href="{{ route('monitoring.attendance.index') }}" class="rounded-lg border border-ink-950/15 px-4 py-2.5 text-sm font-semibold">Reset</a></div>
    </form>
    @if (session('status'))
        <p class="rounded-lg border border-teal-700/20 bg-teal-50 p-3 text-sm text-teal-900" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->has('permit'))
        <p class="rounded-lg border border-red-700/20 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->first('permit') }}</p>
    @endif
    @if ($errors->has('review_note') || $errors->has('decision'))
        <p class="rounded-lg border border-red-700/20 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->first('review_note') ?: $errors->first('decision') }}</p>
    @endif
    <section class="overflow-hidden rounded-xl border border-ink-950/10 bg-white"><div class="overflow-x-auto"><table class="w-full min-w-[70rem] text-left text-sm"><thead class="border-b border-ink-950/10 text-muted"><tr><th class="px-5 py-3 font-medium">Siswa</th><th class="px-5 py-3 font-medium">Kelas</th><th class="px-5 py-3 font-medium">Perusahaan</th><th class="px-5 py-3 font-medium">Tanggal</th><th class="px-5 py-3 font-medium">Check-in</th><th class="px-5 py-3 font-medium">Check-out</th><th class="px-5 py-3 font-medium">Kelengkapan</th><th class="px-5 py-3 font-medium">Lokasi</th></tr></thead><tbody class="divide-y divide-ink-950/10">@forelse($records as $record)<tr class="hover:bg-paper"><td class="px-5 py-3"><a href="{{ route('monitoring.attendance.show', $record) }}" class="font-semibold text-ink-950 hover:text-teal-600">{{ $record->studentProfile->user->name }}</a><div class="text-xs text-muted">{{ $record->studentProfile->nis }}</div></td><td class="px-5 py-3">{{ $record->studentProfile->schoolClass?->name ?: '-' }}</td><td class="px-5 py-3">{{ $record->studentPlacement->company->name }}</td><td class="px-5 py-3">{{ $record->attendance_date->format('d-m-Y') }}</td><td class="px-5 py-3">{{ $record->checked_in_at?->timezone(config('app.timezone'))->format('H:i') ?: '-' }}</td><td class="px-5 py-3">{{ $record->checked_out_at?->timezone(config('app.timezone'))->format('H:i') ?: '-' }}</td><td class="px-5 py-3">{{ $record->status === 'completed' ? 'Lengkap' : 'Belum lengkap' }}</td><td class="px-5 py-3">{{ $record->check_out_location_status ?: $record->check_in_location_status ?: 'Belum divalidasi' }}</td></tr>@empty<tr><td colspan="8" class="px-5 py-10 text-center text-muted">Tidak ada data presensi untuk filter ini.</td></tr>@endforelse</tbody></table></div><div class="border-t border-ink-950/10 px-5 py-4">{{ $records->links() }}</div></section>

    <section aria-labelledby="judul-permit-review" class="space-y-4">
        <div>
            <h2 id="judul-permit-review" class="text-xl font-semibold">Pengajuan izin & sakit</h2>
            <p class="mt-1 text-sm text-muted">Pengajuan dapat diproses satu kali oleh Admin atau Wali Kelas. Keputusan pertama bersifat final.</p>
        </div>
        <div class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[75rem] text-left text-sm">
                    <caption class="sr-only">Daftar pengajuan izin dan sakit siswa</caption>
                    <thead class="border-b border-ink-950/10 bg-paper text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Siswa</th>
                            <th scope="col" class="px-5 py-3 font-medium">Pengajuan</th>
                            <th scope="col" class="px-5 py-3 font-medium">Alasan & bukti</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status / reviewer</th>
                            <th scope="col" class="px-5 py-3 font-medium">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/10">
                        @forelse ($permitRequests as $permit)
                            <tr class="align-top">
                                <td class="px-5 py-4">
                                    <p class="font-semibold">{{ $permit->studentProfile->user->name }}</p>
                                    <p class="text-xs text-muted">{{ $permit->studentProfile->nis }} · {{ $permit->studentProfile->schoolClass?->name ?: 'Kelas belum tersedia' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold">{{ $permit->type === 'izin' ? 'Izin' : 'Sakit' }}</p>
                                    <p class="text-xs text-muted">{{ $permit->start_date->format('d-m-Y') }}{{ $permit->end_date->toDateString() !== $permit->start_date->toDateString() ? ' – '.$permit->end_date->format('d-m-Y') : '' }}</p>
                                    <p class="mt-1 text-xs text-muted">Diajukan {{ $permit->created_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</p>
                                </td>
                                <td class="max-w-sm px-5 py-4">
                                    <p class="whitespace-pre-line break-words">{{ $permit->reason }}</p>
                                    @if ($permit->evidence_path)
                                        <a href="{{ route('monitoring.attendance.permits.evidence', array_merge(request()->query(), ['permit' => $permit->id])) }}" class="mt-2 inline-flex min-h-11 items-center font-semibold text-teal-700 hover:underline">Unduh bukti privat</a>
                                    @endif
                                    @if ($permit->review_note)
                                        <p class="mt-2 text-xs text-muted">Catatan keputusan: {{ $permit->review_note }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold">{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$permit->status] ?? $permit->status }}</p>
                                    @if ($permit->reviewer)
                                        <p class="text-xs text-muted">{{ $permit->reviewer->name }} · {{ $permit->reviewed_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if ($permit->status === 'pending')
                                        <form method="POST" action="{{ route('monitoring.attendance.permits.review', array_merge(request()->query(), ['permit' => $permit->id])) }}" class="space-y-2" x-data="{ submitting: false }" @submit="submitting = true">
                                            @csrf
                                            <label class="sr-only" for="decision-{{ $permit->id }}">Keputusan</label>
                                            <select id="decision-{{ $permit->id }}" name="decision" required class="min-h-11 w-full rounded-lg border border-ink-950/15 px-3 py-2">
                                                <option value="approved">Setujui</option>
                                                <option value="rejected">Tolak</option>
                                            </select>
                                            <label class="sr-only" for="note-{{ $permit->id }}">Catatan keputusan</label>
                                            <textarea id="note-{{ $permit->id }}" name="review_note" rows="2" maxlength="2000" placeholder="Catatan, wajib untuk penolakan" class="w-full rounded-lg border border-ink-950/15 px-3 py-2"></textarea>
                                            <button type="submit" :disabled="submitting" class="min-h-11 rounded-lg bg-ink-950 px-3 text-sm font-semibold text-white hover:bg-ink-800 disabled:cursor-wait disabled:opacity-60">
                                                <span x-show="!submitting">Simpan keputusan</span>
                                                <span x-cloak x-show="submitting">Menyimpan...</span>
                                            </button>
                                        </form>
                                    @else
                                        <p class="text-sm text-muted">Keputusan sudah final.</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-muted">Belum ada pengajuan yang sesuai dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-ink-950/10 px-5 py-4">{{ $permitRequests->links() }}</div>
        </div>
    </section>

    <section aria-labelledby="judul-approved-permit-days" class="space-y-4">
        <div>
            <h2 id="judul-approved-permit-days" class="text-xl font-semibold">Kategori Izin/Sakit disetujui per tanggal</h2>
            <p class="mt-1 text-sm text-muted">Hanya pengajuan disetujui yang ditampilkan sebagai kategori harian. Catatan presensi asli tidak diubah.</p>
        </div>
        <div class="overflow-x-auto rounded-xl border border-ink-950/10 bg-white">
            <table class="w-full min-w-[42rem] text-left text-sm">
                <caption class="sr-only">Pengajuan disetujui yang diterapkan per tanggal</caption>
                <thead class="border-b border-ink-950/10 bg-paper text-xs text-muted">
                    <tr><th scope="col" class="px-5 py-3 font-medium">Siswa</th><th scope="col" class="px-5 py-3 font-medium">Tanggal</th><th scope="col" class="px-5 py-3 font-medium">Kategori</th><th scope="col" class="px-5 py-3 font-medium">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-ink-950/10">
                    @forelse ($permitDays as $day)
                        <tr>
                            <td class="px-5 py-3">{{ $day['student_profile']->user->name }} <span class="text-xs text-muted">({{ $day['student_profile']->nis }})</span></td>
                            <td class="px-5 py-3 tabular-nums">{{ $day['attendance_date']->format('d-m-Y') }}</td>
                            <td class="px-5 py-3">{{ $day['type'] === 'izin' ? 'Izin' : 'Sakit' }}</td>
                            <td class="px-5 py-3">Disetujui</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-muted">Tidak ada izin atau sakit disetujui pada tanggal yang dipilih (atau hari ini jika tanpa filter tanggal).</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
