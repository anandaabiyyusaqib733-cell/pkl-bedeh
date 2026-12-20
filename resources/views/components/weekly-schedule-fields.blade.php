@props(['scheduleRows'])

@php
    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $timeFields = [
        'clock_in' => 'Jam masuk',
        'clock_out' => 'Jam pulang',
        'break_start' => 'Mulai istirahat',
        'break_end' => 'Selesai istirahat',
    ];
@endphp

<div class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
    <div class="hidden grid-cols-[11rem_repeat(4,minmax(0,1fr))] gap-3 border-b border-ink-950/10 bg-paper px-4 py-2.5 text-xs uppercase tracking-wide text-muted lg:grid" aria-hidden="true">
        <span>Hari</span>
        @foreach ($timeFields as $label)
            <span>{{ $label }}</span>
        @endforeach
    </div>

    <div class="divide-y divide-ink-950/10">
        @foreach ($dayNames as $day => $dayName)
            @php
                $schedule = $scheduleRows->get($day);
                $isOn = (bool) old("days.$day.is_operational", $schedule?->is_operational ?? false);
            @endphp
            <fieldset class="grid gap-3 px-4 py-4 lg:grid-cols-[11rem_repeat(4,minmax(0,1fr))] lg:items-start" x-data="{ on: {{ $isOn ? 'true' : 'false' }} }">
                <legend class="sr-only">{{ $dayName }}</legend>

                <label class="flex cursor-pointer items-center gap-3 lg:min-h-11">
                    <input type="checkbox" class="peer sr-only" name="days[{{ $day }}][is_operational]" value="1" aria-label="Hari operasional {{ $dayName }}" @checked($isOn) @change="on = $event.target.checked">
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-ink-950/20 transition peer-checked:bg-teal-600 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-teal-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-5" aria-hidden="true"></span>
                    <span>
                        <span class="block text-base font-semibold">{{ $dayName }}</span>
                        <span class="block text-xs text-muted" x-text="on ? 'Operasional' : 'Tidak operasional'">{{ $isOn ? 'Operasional' : 'Tidak operasional' }}</span>
                    </span>
                </label>

                <div class="grid grid-cols-2 gap-3 lg:contents">
                    @foreach ($timeFields as $key => $label)
                        <label class="grid gap-1 text-sm transition" :class="on ? '' : 'opacity-60'">
                            <span class="text-muted lg:sr-only">{{ $label }}</span>
                            <input type="time" name="days[{{ $day }}][{{ $key }}]" value="{{ old("days.$day.$key", $schedule?->{$key} ? substr((string) $schedule->{$key}, 0, 5) : '') }}" :readonly="!on" :aria-readonly="!on" :tabindex="on ? 0 : -1" @error("days.$day.$key") aria-invalid="true" aria-describedby="err-{{ $day }}-{{ $key }}" @enderror class="min-h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 py-2 read-only:cursor-not-allowed read-only:bg-paper read-only:text-muted">
                            @error("days.$day.$key")<span id="err-{{ $day }}-{{ $key }}" class="text-red-700">{{ $message }}</span>@enderror
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>
</div>
