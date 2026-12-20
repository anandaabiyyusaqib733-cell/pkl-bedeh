<div>
    <!-- Order your soul. Reduce your wants. - Augustine -->
</div>
@props(['status'])

@php
    $labels = \App\Modules\Feedback\Models\StudentFeedback::STATUSES;
    $statusClasses = match ($status) {
        'new' => 'bg-sky-500/10 text-sky-700',
        'under_review' => 'bg-amber-500/10 text-amber-700',
        'followed_up' => 'bg-emerald-500/10 text-emerald-700',
        'not_actionable' => 'bg-ink-950/5 text-ink-800',
        default => 'bg-ink-950/5 text-ink-800',
    };
@endphp

<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
    {{ $labels[$status] ?? $status }}
</span>