@extends($isStudent ? 'layouts.student' : (request()->user()->isRole('wali_kelas') ? 'layouts.wali' : 'layouts.admin'))
@section('title', 'Riwayat Audit Presensi | PKL BEDEH')
@section('content')
@php
    $eventLabels = [
        'correction_requested' => 'Permintaan diajukan',
        'correction_approved' => 'Permintaan disetujui',
        'correction_rejected' => 'Permintaan ditolak',
        'correction_applied' => 'Koreksi diterapkan',
        'correction_staled' => 'Permintaan kedaluwarsa',
    ];
@endphp
<div class="space-y-6">
    <a href="{{ $isStudent ? route('student.attendance.index') : route('monitoring.attendance.show', $attendance) }}" class="text-sm font-semibold text-teal-700">← Kembali</a>
    <header><p class="text-sm text-muted">Audit append-only</p><h1 class="mt-1 text-3xl font-semibold tracking-tight">Riwayat presensi</h1><p class="mt-2 text-sm text-muted">{{ $attendance->studentProfile->user->name }} · {{ $attendance->attendance_date->format('d-m-Y') }} · {{ $attendance->studentPlacement->company->name }}</p></header>
    <section class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-7">
        <ol class="space-y-5">
            @forelse ($events as $event)
                <li class="border-l-2 border-ink-950/15 pl-4">
                    <div class="flex flex-wrap items-start justify-between gap-2"><p class="font-semibold">{{ $eventLabels[$event->action] ?? $event->action }}</p><time class="text-sm text-muted">{{ $event->occurred_at->timezone(config('app.timezone'))->format('d-m-Y H:i:s') }}</time></div>
                    <p class="mt-1 text-sm text-muted">Pelaku: {{ $event->actor->name }} · Peran saat tindakan: {{ implode(', ', $event->actor_role_snapshot ?? []) }}</p>
                    @if ($event->correctionRequest)<p class="mt-1 text-sm">Permintaan {{ $event->correctionRequest->reference }} oleh {{ $event->correctionRequest->requester->name }}</p>@endif
                    @if ($event->before_values || $event->after_values)
                        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                            <div class="rounded-lg bg-paper p-3"><dt class="text-muted">Sebelum</dt><dd class="mt-1 break-words">{{ json_encode($event->before_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—' }}</dd></div>
                            <div class="rounded-lg bg-paper p-3"><dt class="text-muted">Sesudah / diusulkan</dt><dd class="mt-1 break-words">{{ json_encode($event->after_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—' }}</dd></div>
                        </dl>
                    @endif
                    @if ($event->reason)<p class="mt-2 whitespace-pre-line text-sm">{{ $event->reason }}</p>@endif
                </li>
            @empty
                <li class="text-sm text-muted">Belum ada event audit untuk presensi ini.</li>
            @endforelse
        </ol>
        <div class="mt-6">{{ $events->links() }}</div>
    </section>
</div>
@endsection
