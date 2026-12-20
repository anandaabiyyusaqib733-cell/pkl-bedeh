@extends($isStudent ? 'layouts.student' : (request()->user()->isRole('wali_kelas') ? 'layouts.wali' : 'layouts.admin'))
@section('title', 'Detail Koreksi Presensi | PKL BEDEH')
@section('content')
@php
    $requestedEvent = $correction->auditEvents->firstWhere('action', \App\Modules\Attendance\Models\AttendanceAuditEvent::ACTION_REQUESTED);
    $field = $correction->correction_field;
    $oldValue = $requestedEvent?->before_values[$field] ?? null;
    $newValue = $correction->requested_changes[$field] ?? null;
    $statusLabel = ['pending' => 'Menunggu review', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'stale' => 'Kedaluwarsa'][$correction->status] ?? $correction->status;
    $eventLabels = [
        'correction_requested' => 'Permintaan diajukan',
        'correction_approved' => 'Permintaan disetujui',
        'correction_rejected' => 'Permintaan ditolak',
        'correction_applied' => 'Koreksi diterapkan',
        'correction_staled' => 'Permintaan kedaluwarsa',
    ];
@endphp
<div class="mx-auto max-w-4xl space-y-6">
    <a href="{{ $isStudent ? route('student.attendance.corrections.index') : route('monitoring.attendance.corrections.index') }}" class="text-sm font-semibold text-teal-700">← Kembali ke permintaan koreksi</a>
    <header><p class="text-sm text-muted">Referensi {{ $correction->reference }}</p><h1 class="mt-1 text-3xl font-semibold tracking-tight">Detail koreksi presensi</h1><p class="mt-2 text-sm text-muted">{{ $correction->attendanceRecord->studentProfile->user->name }} · {{ $correction->attendanceRecord->attendance_date->format('d-m-Y') }} · {{ $correction->attendanceRecord->studentPlacement->company->name }}</p></header>

    @if (session('status'))<p class="rounded-lg border border-teal-700/20 bg-teal-50 p-3 text-sm text-teal-900" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="rounded-lg border border-red-700/20 bg-red-50 p-4 text-sm text-red-900" role="alert"><ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-4"><div><p class="text-sm text-muted">Status</p><p class="mt-1 font-semibold">{{ $statusLabel }}</p></div><div class="text-sm text-muted">Diajukan {{ $correction->submitted_at->timezone(config('app.timezone'))->format('d-m-Y H:i:s') }}</div></div>
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <div class="rounded-lg border border-ink-950/10 p-4"><p class="text-sm text-muted">Nilai saat diajukan</p><p class="mt-2 font-semibold">{{ $oldValue ? \Carbon\CarbonImmutable::parse($oldValue)->timezone(config('app.timezone'))->format('d-m-Y H:i:s') : 'Belum tercatat' }}</p></div>
            <div class="rounded-lg border border-teal-700/20 bg-teal-50 p-4"><p class="text-sm text-muted">Nilai yang diusulkan</p><p class="mt-2 font-semibold">{{ $newValue ? \Carbon\CarbonImmutable::parse($newValue)->timezone(config('app.timezone'))->format('d-m-Y H:i:s') : '—' }}</p></div>
        </div>
        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-muted">Field</dt><dd class="mt-1 font-semibold">{{ $field === 'checked_in_at' ? 'Check-in' : 'Check-out' }}</dd></div>
            <div><dt class="text-muted">Pengaju</dt><dd class="mt-1 font-semibold">{{ $correction->requester->name }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-muted">Alasan</dt><dd class="mt-1 whitespace-pre-line">{{ $correction->reason }}</dd></div>
            @if ($correction->supporting_reference)<div class="sm:col-span-2"><dt class="text-muted">Referensi pendukung</dt><dd class="mt-1">{{ $correction->supporting_reference }}</dd></div>@endif
            @if ($correction->reviewer)<div><dt class="text-muted">Reviewer</dt><dd class="mt-1 font-semibold">{{ $correction->reviewer->name }}</dd></div>@endif
            @if ($correction->review_note)<div class="sm:col-span-2"><dt class="text-muted">Catatan keputusan</dt><dd class="mt-1 whitespace-pre-line">{{ $correction->review_note }}</dd></div>@endif
        </dl>
    </section>

    @if (! $isStudent && $correction->status === 'pending')
        @if ($correction->requester_user_id === $user->getKey())
            <p class="rounded-lg border border-amber-700/20 bg-amber-50 p-4 text-sm text-amber-900">Anda mengajukan permintaan ini dan tidak dapat meninjau permintaan sendiri.</p>
        @else
            <section class="grid gap-5 rounded-xl border border-ink-950/10 bg-white p-5 sm:grid-cols-2 sm:p-7">
                <form method="POST" action="{{ route('monitoring.attendance.corrections.approve', $correction) }}" class="space-y-3">
                    @csrf
                    <label class="block text-sm"><span class="font-medium">Catatan persetujuan <span class="font-normal text-muted">(opsional)</span></span><textarea name="review_note" rows="3" maxlength="2000" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"></textarea></label>
                    <button class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white">Setujui dan terapkan</button>
                </form>
                <form method="POST" action="{{ route('monitoring.attendance.corrections.reject', $correction) }}" class="space-y-3">
                    @csrf
                    <label class="block text-sm"><span class="font-medium">Alasan penolakan</span><textarea name="review_note" rows="3" required maxlength="2000" class="mt-1 w-full rounded-lg border border-ink-950/15 px-3 py-2"></textarea></label>
                    <button class="rounded-lg border border-red-700/30 px-4 py-2.5 text-sm font-semibold text-red-800">Tolak permintaan</button>
                </form>
            </section>
        @endif
    @endif

    <section class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-semibold">Riwayat audit</h2><p class="mt-1 text-sm text-muted">Event tidak dapat diedit atau dihapus melalui aplikasi.</p></div>@unless ($isStudent)<a href="{{ route('monitoring.attendance.audit', $correction->attendanceRecord) }}" class="text-sm font-semibold text-teal-700">Semua riwayat record</a>@else<a href="{{ route('student.attendance.audit', $correction->attendanceRecord) }}" class="text-sm font-semibold text-teal-700">Semua riwayat record</a>@endunless</div>
            <ol class="mt-5 space-y-4">
                @forelse ($correction->auditEvents as $event)
                    <li class="border-l-2 border-ink-950/15 pl-4">
                        <p class="font-semibold">{{ $eventLabels[$event->action] ?? $event->action }}</p>
                        <p class="mt-1 text-sm text-muted">{{ $event->actor->name }} · {{ $event->occurred_at->timezone(config('app.timezone'))->format('d-m-Y H:i:s') }}</p>
                        @if ($event->reason)<p class="mt-1 text-sm">{{ $event->reason }}</p>@endif
                    </li>
                @empty
                    <li class="text-sm text-muted">Belum ada event audit.</li>
                @endforelse
            </ol>
        </section>
</div>
@endsection
