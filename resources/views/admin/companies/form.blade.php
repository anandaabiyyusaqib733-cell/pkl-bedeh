@extends('layouts.admin')

@section('title', ($company ? 'Edit' : 'Tambah').' Perusahaan | PKL BEDEH')

@section('content')
    @php
        $inputClass = 'min-h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3.5 py-2.5 text-sm';
        $backUrl = $company ? route('companies.show', $company) : route('companies.index');
        $val = fn (string $field) => old($field, $company?->{$field});
    @endphp

    <div class="max-w-3xl">
        <a href="{{ $backUrl }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke {{ $company ? 'detail perusahaan' : 'daftar perusahaan' }}</a>

        <header class="mt-3">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $company ? 'Edit' : 'Tambah' }} perusahaan</h1>
            <p class="mt-1 text-sm text-muted">Informasi perusahaan dan narahubung. Kolom bertanda <span class="text-red-700">*</span> wajib diisi.</p>
        </header>

        <form class="mt-6 grid gap-5" method="POST" action="{{ $company ? route('companies.update', $company) : route('companies.store') }}" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @if ($company)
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
                <legend class="sr-only">Identitas perusahaan</legend>
                <h2 class="text-base font-semibold" aria-hidden="true">Identitas perusahaan</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <p class="mb-1.5 text-sm font-medium">Kode perusahaan</p>
                        @if ($company)
                            <p class="flex min-h-11 items-center rounded-lg border border-ink-950/10 bg-paper px-3.5 font-mono text-sm text-ink-800">{{ $company->code }}</p>
                            <p class="mt-1 text-xs text-muted">Kode dibuat otomatis oleh sistem dan tidak dapat diubah.</p>
                        @else
                            <p class="flex min-h-11 items-center rounded-lg border border-dashed border-ink-950/20 bg-paper px-3.5 text-sm text-muted">Dibuat otomatis saat perusahaan disimpan</p>
                            <p class="mt-1 text-xs text-muted">Kode ditampilkan setelah perusahaan tersimpan dan tidak dapat diubah.</p>
                        @endif
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium" for="name">Nama perusahaan <span class="text-red-700" aria-hidden="true">*</span></label>
                        <input id="name" name="name" value="{{ $val('name') }}" required maxlength="255" autocomplete="off" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror class="{{ $inputClass }}">
                        @error('name')<p id="name-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium" for="status">Status perusahaan <span class="text-red-700" aria-hidden="true">*</span></label>
                        <select id="status" name="status" required @error('status') aria-invalid="true" aria-describedby="status-error" @enderror class="{{ $inputClass }}">
                            <option value="active" @selected(old('status', $company?->status) === 'active')>Aktif</option>
                            <option value="inactive" @selected(old('status', $company?->status) === 'inactive')>Tidak aktif</option>
                        </select>
                        @error('status')<p id="status-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium" for="address">Alamat</label>
                        <textarea id="address" name="address" rows="3" maxlength="2000" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror class="{{ $inputClass }}">{{ $val('address') }}</textarea>
                        @error('address')<p id="address-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <fieldset class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
                <legend class="sr-only">Kontak dan PIC</legend>
                <h2 class="text-base font-semibold" aria-hidden="true">Kontak dan PIC</h2>
                <p class="mt-0.5 text-sm text-muted" aria-hidden="true">Narahubung perusahaan dan penanggung jawab siswa PKL.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ([['contact_name', 'Nama kontak', 'text', ''], ['contact_phone', 'Nomor kontak', 'tel', 'inputmode="tel"'], ['pic_name', 'Nama PIC', 'text', ''], ['pic_phone', 'Nomor PIC', 'tel', 'inputmode="tel"']] as [$field, $label, $type, $extra])
                        <div>
                            <label class="mb-1.5 block text-sm font-medium" for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $val($field) }}" {!! $extra !!} maxlength="{{ str_ends_with($field, 'phone') ? 30 : 255 }}" autocomplete="off" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror class="{{ $inputClass }}">
                            @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
                <legend class="sr-only">Catatan</legend>
                <h2 class="text-base font-semibold" aria-hidden="true">Catatan</h2>
                <div class="mt-4">
                    <label class="mb-1.5 block text-sm font-medium" for="additional_info">Informasi tambahan</label>
                    <textarea id="additional_info" name="additional_info" rows="3" maxlength="2000" @error('additional_info') aria-invalid="true" aria-describedby="additional_info-error" @enderror class="{{ $inputClass }}">{{ $val('additional_info') }}</textarea>
                    @error('additional_info')<p id="additional_info-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            </fieldset>

            {{-- Bar aksi statis (bukan sticky/fixed) agar tidak pernah menutupi isian form --}}
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ $backUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold text-ink-800 transition hover:bg-paper">Batal</a>
                <button type="submit" :disabled="submitting" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!submitting">Simpan perusahaan</span>
                    <span x-cloak x-show="submitting">Menyimpan&hellip;</span>
                </button>
            </div>
        </form>
    </div>
@endsection
