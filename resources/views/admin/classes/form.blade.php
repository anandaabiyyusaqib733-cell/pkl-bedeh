@extends('layouts.admin')

@php
    $isEdit = $class !== null;
@endphp

@section('title', ($isEdit ? 'Edit Kelas' : 'Tambah Kelas').' | PKL BEDEH')

@section('content')
    @php
        $field = fn (string $f) => 'mt-1.5 min-h-11 w-full rounded-lg border bg-white px-3 py-2.5 text-sm font-normal '.($errors->has($f) ? 'border-red-600' : 'border-ink-950/15');
        $action = $isEdit ? route('classes.update', $class) : route('classes.store');
        $selectedWali = (string) old('wali_user_id', $class?->wali_user_id);
        $waliData = $waliClasses->mapWithKeys(fn ($w) => [
            (string) $w->id => [
                'name' => $w->name,
                'nip' => $w->getAttributes()['nip'] ?? null,
                'taken' => $assignedWali[$w->id] ?? null,
            ],
        ]);
    @endphp

    <div class="max-w-4xl">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-x-2 text-sm">
            <a href="{{ route('classes.index') }}" class="inline-flex min-h-11 items-center font-semibold text-teal-700 hover:underline">Kelas</a>
            <span class="text-muted" aria-hidden="true">/</span>
            <span class="text-muted" aria-current="page">{{ $isEdit ? 'Edit kelas' : 'Tambah kelas' }}</span>
        </nav>

        <header class="mt-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $isEdit ? 'Edit kelas' : 'Tambah kelas' }}</h1>
            <p class="mt-1 max-w-2xl text-sm leading-6 text-muted">Kelola identitas kelas dan penugasan wali kelas. Kolom bertanda <span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">bintang</span> wajib diisi.</p>
        </header>

        @if ($errors->any())
            <div class="mt-5 rounded-lg border border-red-500/20 bg-red-500/10 px-4 py-3 text-sm" role="alert">
                <p class="font-semibold">Kelas belum dapat disimpan.</p>
                <p class="mt-0.5">Periksa kolom yang ditandai di bawah.</p>
            </div>
        @endif

        <form method="POST" action="{{ $action }}" novalidate
              x-data="{ saving: false, copied: false, sel: @js($selectedWali), wali: @js($waliData) }"
              @submit="if (saving) { $event.preventDefault(); return; } saving = true"
              @pageshow.window="if ($event.persisted) saving = false"
              class="mt-6">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="divide-y divide-ink-950/10 rounded-xl border border-ink-950/10 bg-white">
                {{-- Identitas kelas --}}
                <section class="grid gap-5 p-5 sm:p-6 lg:grid-cols-[14rem_1fr] lg:gap-8" aria-labelledby="h-identitas">
                    <div>
                        <h2 id="h-identitas" class="text-sm font-semibold">Identitas kelas</h2>
                        <p class="mt-1 text-xs leading-5 text-muted">Nama dan tahun ajaran kelas.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm font-medium sm:col-span-2">
                            Nama kelas <span class="text-red-700">*</span>
                            <input type="text" name="name" required maxlength="100" autocomplete="off" value="{{ old('name', $class?->name) }}" @if ($errors->has('name')) aria-invalid="true" @endif class="{{ $field('name') }}">
                            @error('name')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                        </label>

                        <label class="block text-sm font-medium">
                            Tahun ajaran <span class="text-red-700">*</span>
                            <select name="academic_year_id" required @if ($errors->has('academic_year_id')) aria-invalid="true" @endif class="{{ $field('academic_year_id') }}">
                                <option value="">Pilih tahun ajaran</option>
                                @foreach ($years as $year)
                                    <option value="{{ $year->id }}" @selected((string) old('academic_year_id', $class?->academic_year_id) === (string) $year->id)>{{ $year->name }}</option>
                                @endforeach
                            </select>
                            @error('academic_year_id')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                        </label>

                        {{-- Kode kelas: hanya tampil, tanpa atribut name sehingga tidak dikirim --}}
                        <div>
                            <label for="kode-kelas" class="block text-sm font-medium">Kode kelas</label>
                            @if ($isEdit && filled($class->code))
                                <div class="mt-1.5 flex gap-2">
                                    <input id="kode-kelas" x-ref="code" type="text" readonly value="{{ $class->code }}" aria-describedby="kode-bantuan" class="min-h-11 min-w-0 flex-1 rounded-lg border border-ink-950/15 bg-paper px-3 py-2.5 font-mono text-sm font-semibold">
                                    <button type="button" @click="$refs.code.select(); (navigator.clipboard && window.isSecureContext) ? navigator.clipboard.writeText($refs.code.value) : document.execCommand('copy'); copied = true; setTimeout(() => copied = false, 1800)" class="min-h-11 shrink-0 rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold transition hover:bg-paper">
                                        <span x-show="!copied">Salin</span>
                                        <span x-cloak x-show="copied">Tersalin</span>
                                    </button>
                                </div>
                                <p id="kode-bantuan" class="mt-1.5 text-xs leading-5 text-muted">Dibuat sistem dan tidak berubah saat kelas diedit.</p>
                            @elseif ($isEdit)
                                <input id="kode-kelas" type="text" readonly value="Dibuat saat perubahan disimpan" aria-describedby="kode-bantuan" class="mt-1.5 min-h-11 w-full rounded-lg border border-dashed border-ink-950/20 bg-paper px-3 py-2.5 text-sm italic text-muted">
                                <p id="kode-bantuan" class="mt-1.5 text-xs leading-5 text-muted">Kelas ini belum memiliki kode. Kode dibuat otomatis ketika Anda menyimpan perubahan, bukan saat halaman dibuka.</p>
                            @else
                                <input id="kode-kelas" type="text" readonly value="Dibuat otomatis saat disimpan" aria-describedby="kode-bantuan" class="mt-1.5 min-h-11 w-full rounded-lg border border-dashed border-ink-950/20 bg-paper px-3 py-2.5 text-sm italic text-muted">
                                <p id="kode-bantuan" class="mt-1.5 text-xs leading-5 text-muted">Contoh format: <span class="font-mono font-semibold text-ink-800">XII-BD-2627</span>.</p>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- Wali kelas --}}
                <section class="grid gap-5 p-5 sm:p-6 lg:grid-cols-[14rem_1fr] lg:gap-8" aria-labelledby="h-wali">
                    <div>
                        <h2 id="h-wali" class="text-sm font-semibold">Wali kelas</h2>
                        <p class="mt-1 text-xs leading-5 text-muted">Opsional. Satu wali kelas hanya dapat memegang satu kelas.</p>
                    </div>
                    <div>
                        @if ($waliClasses->isEmpty())
                            <div class="rounded-lg border border-dashed border-ink-950/20 bg-paper px-4 py-4 text-sm">
                                <p class="font-semibold">Belum ada akun wali kelas yang aktif</p>
                                <p class="mt-1 leading-6 text-muted">Akun wali kelas dikelola di menu Akun staf. Kelas tetap dapat disimpan tanpa wali dan wali dapat ditetapkan nanti.</p>
                                <a href="{{ route('admin.users.index') }}" class="mt-2 inline-flex min-h-11 items-center font-semibold text-teal-700 hover:underline">Buka Akun staf</a>
                            </div>
                            <input type="hidden" name="wali_user_id" value="">
                        @else
                            <label class="block text-sm font-medium">
                                Pilih wali kelas
                                <select name="wali_user_id" x-model="sel" @if ($errors->has('wali_user_id')) aria-invalid="true" @endif aria-describedby="wali-info" class="{{ $field('wali_user_id') }}">
                                    <option value="">Belum ditetapkan</option>
                                    @foreach ($waliClasses as $wali)
                                        @php
                                            $taken = $assignedWali[$wali->id] ?? null;
                                            $nip = $wali->getAttributes()['nip'] ?? null;
                                        @endphp
                                        <option value="{{ $wali->id }}" @selected($selectedWali === (string) $wali->id) @disabled($taken !== null)>{{ $wali->name }}@if (filled($nip)) &middot; NIP {{ $nip }}@endif @if ($taken !== null) &mdash; wali {{ $taken }}@endif</option>
                                    @endforeach
                                </select>
                                @error('wali_user_id')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                            </label>
                            <div id="wali-info" class="mt-2 min-h-5 text-xs leading-5" aria-live="polite">
                                <template x-if="sel && wali[sel]">
                                    <p><span class="font-semibold" x-text="wali[sel].name"></span><span x-show="wali[sel].nip" class="text-muted"> &middot; NIP <span class="tabular-nums" x-text="wali[sel].nip"></span></span></p>
                                </template>
                                <p x-show="!sel" class="text-muted">Wali kelas belum ditetapkan. Status ini tampil di daftar kelas.</p>
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <div class="sticky bottom-0 z-10 -mx-4 mt-6 flex flex-col-reverse gap-2 border-t border-ink-950/10 bg-paper/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:flex-row sm:justify-end sm:border-0 sm:bg-transparent sm:p-0">
                <a href="{{ route('classes.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ink-950/15 bg-white px-5 text-sm font-semibold text-ink-800 transition hover:bg-paper">Batal</a>
                <button type="submit" :disabled="saving" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!saving">{{ $isEdit ? 'Simpan perubahan' : 'Simpan kelas' }}</span>
                    <span x-cloak x-show="saving">Menyimpan&hellip;</span>
                </button>
            </div>
        </form>
    </div>
@endsection