@extends('layouts.admin')

@php
    $editing = $placement !== null;
@endphp

@section('title', ($editing ? 'Edit Penempatan' : 'Tambah Penempatan').' | PKL BEDEH')

@section('content')
    @php
        $toDate = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '';
        $yearLabel = function ($y) {
            $a = $y->getAttributes();
            return $a['name'] ?? $a['label'] ?? ($a['starts_on'] ?? ('#'.$y->id));
        };
        $field = fn (string $f) => 'mt-1.5 min-h-11 w-full rounded-lg border bg-white px-3 py-2.5 text-sm font-normal '.($errors->has($f) ? 'border-red-600' : 'border-ink-950/15');
        $statuses = ['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
        $action = $editing ? route('placements.update', $placement) : route('placements.store');
        $backUrl = $editing ? route('placements.show', $placement) : route('placements.index');
    @endphp

    <div class="max-w-3xl">
        <a class="text-sm font-semibold text-teal-700 hover:underline" href="{{ $backUrl }}">&larr; {{ $editing ? 'Kembali ke detail' : 'Kembali ke daftar' }}</a>

        <header class="mt-4">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $editing ? 'Edit penempatan' : 'Tambah penempatan' }}</h1>
            <p class="mt-1 text-sm leading-6 text-muted">Kolom bertanda <span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">bintang</span> wajib diisi.</p>
        </header>

        @if ($errors->any())
            <div class="mt-5 rounded-lg border border-red-500/20 bg-red-500/10 px-4 py-3 text-sm" role="alert">
                <p class="font-semibold">Penempatan belum dapat disimpan.</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $action }}" novalidate
              x-data="{ saving: false, start: @js(old('starts_on', $toDate($placement?->starts_on))) }"
              @submit="saving = true" class="mt-6">
            @csrf
            @if ($editing) @method('PUT') @endif

            <fieldset class="rounded-xl border border-ink-950/10 bg-white p-5">
                <legend class="px-1 text-sm font-semibold">Siswa &amp; perusahaan</legend>
                <div class="mt-2 grid gap-4">
                    <label class="block text-sm font-medium">
                        Siswa <span class="text-red-700">*</span>
                        <select name="student_profile_id" required class="{{ $field('student_profile_id') }}">
                            <option value="">Pilih siswa</option>
                            @foreach ($students as $s)
                                <option value="{{ $s->id }}" @selected((string) old('student_profile_id', $placement?->student_profile_id) === (string) $s->id)>{{ $s->nis }} &mdash; {{ $s->full_name }}</option>
                            @endforeach
                        </select>
                        @error('student_profile_id')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm font-medium">
                        Perusahaan <span class="text-red-700">*</span>
                        <select name="company_id" required class="{{ $field('company_id') }}">
                            <option value="">Pilih perusahaan</option>
                            @foreach ($companies as $c)
                                <option value="{{ $c->id }}" @selected((string) old('company_id', $placement?->company_id) === (string) $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('company_id')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                </div>
            </fieldset>

            <fieldset class="mt-5 rounded-xl border border-ink-950/10 bg-white p-5">
                <legend class="px-1 text-sm font-semibold">Periode &amp; status</legend>
                <div class="mt-2 grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-medium">
                        Tahun ajaran <span class="text-red-700">*</span>
                        <select name="academic_year_id" required class="{{ $field('academic_year_id') }}">
                            <option value="">Pilih tahun ajaran</option>
                            @foreach ($years as $y)
                                <option value="{{ $y->id }}" @selected((string) old('academic_year_id', $placement?->academic_year_id) === (string) $y->id)>{{ $yearLabel($y) }}</option>
                            @endforeach
                        </select>
                        @error('academic_year_id')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm font-medium">
                        Status <span class="text-red-700">*</span>
                        <select name="status" required class="{{ $field('status') }}">
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $placement?->status ?? 'active') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm font-medium">
                        Tanggal mulai <span class="text-red-700">*</span>
                        <input type="date" name="starts_on" required x-model="start" class="{{ $field('starts_on') }}">
                        @error('starts_on')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm font-medium">
                        Tanggal selesai <span class="text-red-700">*</span>
                        <input type="date" name="ends_on" required :min="start" value="{{ old('ends_on', $toDate($placement?->ends_on)) }}" class="{{ $field('ends_on') }}">
                        @error('ends_on')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                </div>
                <p class="mt-3 text-xs leading-5 text-muted">Siswa hanya boleh memiliki satu penempatan berstatus Aktif pada satu tahun ajaran.</p>
            </fieldset>

            <fieldset class="mt-5 rounded-xl border border-ink-950/10 bg-white p-5">
                <legend class="px-1 text-sm font-semibold">Pembimbing industri</legend>
                <div class="mt-2 grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-medium">
                        Nama pembimbing
                        <input type="text" name="industrial_supervisor_name" maxlength="255" value="{{ old('industrial_supervisor_name', $placement?->industrial_supervisor_name) }}" class="{{ $field('industrial_supervisor_name') }}">
                        @error('industrial_supervisor_name')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm font-medium">
                        Jabatan
                        <input type="text" name="industrial_supervisor_position" maxlength="255" value="{{ old('industrial_supervisor_position', $placement?->industrial_supervisor_position) }}" class="{{ $field('industrial_supervisor_position') }}">
                        @error('industrial_supervisor_position')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm font-medium">
                        Kontak pembimbing
                        <input type="tel" inputmode="tel" name="industrial_supervisor_phone" maxlength="30" value="{{ old('industrial_supervisor_phone', $placement?->industrial_supervisor_phone) }}" class="{{ $field('industrial_supervisor_phone') }}">
                        @error('industrial_supervisor_phone')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm font-medium">
                        Email pembimbing
                        <input type="email" name="industrial_supervisor_email" maxlength="255" value="{{ old('industrial_supervisor_email', $placement?->industrial_supervisor_email) }}" class="{{ $field('industrial_supervisor_email') }}">
                        @error('industrial_supervisor_email')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                </div>
            </fieldset>

            <fieldset class="mt-5 rounded-xl border border-ink-950/10 bg-white p-5" x-data="{ n: 0 }" x-init="n = $refs.notes.value.length">
                <legend class="px-1 text-sm font-semibold">Catatan</legend>
                <label class="mt-2 block text-sm font-medium">
                    <span class="sr-only">Catatan</span>
                    <textarea x-ref="notes" name="notes" rows="4" maxlength="2000" @input="n = $event.target.value.length" class="{{ $field('notes') }}">{{ old('notes', $placement?->notes) }}</textarea>
                    @error('notes')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                </label>
                <p class="mt-1 text-right text-xs text-muted tabular-nums"><span x-text="n">0</span>/2000</p>
            </fieldset>

            <div class="sticky bottom-0 z-10 -mx-4 mt-6 flex flex-col-reverse gap-2 border-t border-ink-950/10 bg-paper/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:flex-row sm:justify-end sm:border-0 sm:bg-transparent sm:p-0">
                <a href="{{ $backUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold text-ink-800 transition hover:bg-paper">Batal</a>
                <button type="submit" :disabled="saving" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!saving">{{ $editing ? 'Simpan perubahan' : 'Simpan penempatan' }}</span>
                    <span x-cloak x-show="saving">Menyimpan&hellip;</span>
                </button>
            </div>
        </form>
    </div>
@endsection