@extends('layouts.admin')

@section('title', ($profile ? 'Edit' : 'Tambah').' Siswa | PKL BEDEH')

@section('content')
    @php
        $backUrl = $profile ? route('admin.students.show', $profile) : route('students.index');
        $inputClass = 'min-h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3.5 py-2.5 text-sm';
        $value = fn (string $field) => old($field, $profile ? ($field === 'name' ? $profile->full_name : $profile->{$field}) : '');

        $identityFields = [];
        if (! $profile) {
            $identityFields[] = ['nis', 'NIS', 'text', true, 'Huruf, angka, atau tanda hubung. Tidak dapat diubah dari form edit.', 'maxlength="20" autocomplete="off"', ''];
        }
        $identityFields[] = ['nisn', 'NISN', 'text', true, '10 digit angka.', 'maxlength="10" inputmode="numeric" autocomplete="off"', ''];
        $identityFields[] = ['name', 'Nama lengkap', 'text', true, '', 'maxlength="255" autocomplete="off"', $profile ? 'sm:col-span-2' : ''];

        $contactFields = [
            ['phone', 'Nomor telepon', 'tel', false, '', 'maxlength="30" inputmode="tel" autocomplete="off"', ''],
            ['email', 'Email', 'email', false, '', 'maxlength="255" autocomplete="off"', ''],
        ];
    @endphp

    <div class="max-w-3xl">
        <a href="{{ $backUrl }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke {{ $profile ? 'profil siswa' : 'daftar siswa' }}</a>

        <header class="mt-3">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $profile ? 'Edit' : 'Tambah' }} siswa</h1>
            <p class="mt-1 text-sm text-muted">
                @if ($profile)
                    Perbarui data siswa <span class="font-medium text-ink-950">{{ $profile->full_name }}</span> &middot; NIS {{ $profile->nis }}. Kolom bertanda <span class="text-red-700">*</span> wajib diisi.
                @else
                    Lengkapi data siswa. Akun siswa dibuat dalam status belum aktif. Kolom bertanda <span class="text-red-700">*</span> wajib diisi.
                @endif
            </p>
        </header>

        <form class="mt-6 grid gap-5" method="POST" action="{{ $profile ? route('students.update', $profile) : route('students.store') }}" x-data="{ submitting: false, dirty: false }" @input="dirty = true" @change="dirty = true" @submit="submitting = true">
            @csrf
            @if ($profile)
                @method('PUT')
            @endif

            @if ($errors->any())
                <div x-ref="errs" tabindex="-1" x-init="$nextTick(() => $refs.errs.focus())" class="rounded-lg border border-red-700/20 bg-red-700/5 px-4 py-3 text-sm text-red-700" role="alert">
                    <p class="font-semibold">Data belum dapat disimpan. Periksa {{ count($errors->keys()) }} isian berikut:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->keys() as $key)
                            <li><a href="#{{ $key }}" class="underline">{{ $errors->first($key) }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <fieldset class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
                <legend class="sr-only">Identitas siswa</legend>
                <h2 class="text-base font-semibold" aria-hidden="true">Identitas siswa</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($identityFields as [$field, $label, $type, $required, $hint, $attrs, $span])
                        <div class="{{ $span }}">
                            <label class="mb-1.5 block text-sm font-medium" for="{{ $field }}">{{ $label }} @if ($required)<span class="text-red-700" aria-hidden="true">*</span>@endif</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value($field) }}" {!! $attrs !!} @required($required) aria-describedby="{{ $field }}-hint @error($field){{ $field }}-error @enderror" @error($field) aria-invalid="true" @enderror class="{{ $inputClass }}">
                            @if ($hint)<p id="{{ $field }}-hint" class="mt-1 text-xs text-muted">{{ $hint }}</p>@endif
                            @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    @if ($profile)
                        <div>
                            <p class="mb-1.5 text-sm font-medium">NIS</p>
                            <p class="flex min-h-11 items-center rounded-lg border border-ink-950/10 bg-paper px-3.5 text-sm tabular-nums text-ink-800">{{ $profile->nis }}</p>
                            <p class="mt-1 text-xs text-muted">NIS tidak dapat diubah dari form ini.</p>
                        </div>
                    @endif

                    <div>
                        <label class="mb-1.5 block text-sm font-medium" for="gender">Jenis kelamin <span class="text-red-700" aria-hidden="true">*</span></label>
                        <select id="gender" name="gender" required @error('gender') aria-invalid="true" aria-describedby="gender-error" @enderror class="{{ $inputClass }}">
                            <option value="">Pilih jenis kelamin</option>
                            <option value="laki-laki" @selected(old('gender', $profile?->gender) === 'laki-laki')>Laki-laki</option>
                            <option value="perempuan" @selected(old('gender', $profile?->gender) === 'perempuan')>Perempuan</option>
                        </select>
                        @error('gender')<p id="gender-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium" for="school_class_id">Kelas <span class="text-red-700" aria-hidden="true">*</span></label>
                        <select id="school_class_id" name="school_class_id" required @error('school_class_id') aria-invalid="true" aria-describedby="school_class_id-error" @enderror class="{{ $inputClass }}">
                            <option value="">Pilih kelas</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected(old('school_class_id', $profile?->school_class_id) == $class->id)>{{ $class->name }}</option>
                            @endforeach
                        </select>
                        @error('school_class_id')<p id="school_class_id-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <fieldset class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
                <legend class="sr-only">Kontak dan alamat</legend>
                <h2 class="text-base font-semibold" aria-hidden="true">Kontak dan alamat</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($contactFields as [$field, $label, $type, $required, $hint, $attrs, $span])
                        <div class="{{ $span }}">
                            <label class="mb-1.5 block text-sm font-medium" for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value($field) }}" {!! $attrs !!} @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror class="{{ $inputClass }}">
                            @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium" for="address">Alamat</label>
                        <textarea id="address" name="address" rows="4" maxlength="2000" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror class="{{ $inputClass }}">{{ old('address', $profile?->address) }}</textarea>
                        @error('address')<p id="address-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <div class="sticky bottom-0 -mx-4 flex flex-col gap-3 border-t border-ink-950/10 bg-paper/95 px-4 py-4 backdrop-blur sm:mx-0 sm:flex-row sm:items-center sm:justify-between sm:rounded-xl sm:border sm:bg-white/95 sm:px-5">
                <p class="text-sm" aria-live="polite">
                    <span x-show="dirty" x-cloak class="font-medium text-amber-700">Ada perubahan yang belum disimpan.</span>
                    <span x-show="!dirty" class="text-muted">Belum ada perubahan.</span>
                </p>
                <div class="flex flex-col-reverse gap-3 sm:flex-row">
                    <a href="{{ $backUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold text-ink-800 transition hover:bg-paper">Batal</a>
                    <button type="submit" :disabled="submitting" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                        <span x-show="!submitting">{{ $profile ? 'Simpan perubahan' : 'Tambah siswa' }}</span>
                        <span x-cloak x-show="submitting">Menyimpan&hellip;</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
