@props(['schedule', 'title' => 'Jadwal efektif'])

@php
    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $isDefault = $schedule['source'] === 'default';
@endphp

<section class="h-full rounded-xl border border-ink-950/10 bg-white p-5">
    <h2 class="text-lg font-semibold">{{ $title }}</h2>
    <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-muted">
        <span>Sumber jadwal</span>
        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $isDefault ? 'bg-ink-950/5 text-ink-800' : 'bg-teal-500/10 text-teal-700' }}">{{ $schedule['source_label'] }}</span>
    </p>

    @if ($isDefault)
        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-lg bg-paper px-4 py-3"><p class="text-muted">Jam masuk</p><p class="mt-1 text-xl font-semibold tabular-nums">09.00</p></div>
            <div class="rounded-lg bg-paper px-4 py-3"><p class="text-muted">Jam pulang</p><p class="mt-1 text-xl font-semibold tabular-nums">17.30</p></div>
        </div>
        <p class="mt-3 text-sm text-muted">Hari operasional dan jam istirahat belum ditentukan.</p>
    @else
        <ul class="mt-4 divide-y divide-ink-950/10 text-sm">
            @foreach ($schedule['days'] as $day)
                <li class="grid grid-cols-[5rem_1fr] items-start gap-3 py-3 sm:grid-cols-[6rem_1fr]">
                    <span class="font-medium">{{ $dayNames[$day['day_of_week']] }}</span>
                    <div class="flex flex-col gap-1">
                        @if ($day['is_operational'] === true)
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-teal-600" aria-hidden="true"></span>
                                <span class="font-medium tabular-nums">{!! $day['clock_in'] && $day['clock_out'] ? e(str_replace(':', '.', $day['clock_in'])).' &ndash; '.e(str_replace(':', '.', $day['clock_out'])) : 'Jam belum diatur' !!}</span>
                            </span>
                            @if ($day['break_start'] || $day['break_end'])
                                <span class="text-muted tabular-nums">Istirahat: {!! $day['break_start'] && $day['break_end'] ? e(str_replace(':', '.', $day['break_start'])).' &ndash; '.e(str_replace(':', '.', $day['break_end'])) : 'belum lengkap' !!}</span>
                            @endif
                        @elseif ($day['is_operational'] === false)
                            <span class="text-muted">Tidak operasional</span>
                        @else
                            <span class="italic text-muted">Hari operasional belum ditentukan</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
