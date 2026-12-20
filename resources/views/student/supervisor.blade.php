@extends('layouts.student')
@section('title','Pembimbing Industri — PKL BEDEH')
@section('content')
<div class="max-w-2xl">
    <header><p class="text-sm text-muted">Penempatan aktif</p><h1 class="mt-1 text-3xl font-semibold tracking-tight">Pembimbing Industri</h1></header>
    @if(session('status'))<div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>@endif
    @if(!$placement)
        <div class="mt-6 rounded-xl border border-dashed border-ink-950/20 bg-white px-5 py-10"><p class="font-medium">Form tidak dapat digunakan</p><p class="mt-1 text-sm text-muted">Siswa belum memiliki penempatan aktif.</p></div>
    @else
        @if($errors->any())<div class="mt-5 rounded-lg border border-red-700/20 bg-red-700/5 px-4 py-3 text-sm text-red-700" role="alert">Periksa kembali isian pembimbing industri.</div>@endif
        <form method="POST" action="{{ route('student.supervisor.update') }}" class="mt-6 grid gap-5 rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf @method('PUT')
            <div><label for="industrial_supervisor_name" class="mb-2 block text-sm font-medium">Nama lengkap pembimbing <span class="text-red-700" aria-hidden="true">*</span></label><input id="industrial_supervisor_name" name="industrial_supervisor_name" value="{{ old('industrial_supervisor_name',$placement->industrial_supervisor_name) }}" required @if($errors->has('industrial_supervisor_name')) aria-invalid="true" aria-describedby="industrial-supervisor-name-error" @endif class="w-full rounded-lg border border-ink-950/15 px-3.5 py-3 text-sm">@error('industrial_supervisor_name')<p id="industrial-supervisor-name-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            <div><label for="industrial_supervisor_position" class="mb-2 block text-sm font-medium">Jabatan</label><input id="industrial_supervisor_position" name="industrial_supervisor_position" value="{{ old('industrial_supervisor_position',$placement->industrial_supervisor_position) }}" @if($errors->has('industrial_supervisor_position')) aria-invalid="true" aria-describedby="industrial-supervisor-position-error" @endif class="w-full rounded-lg border border-ink-950/15 px-3.5 py-3 text-sm">@error('industrial_supervisor_position')<p id="industrial-supervisor-position-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            <div><label for="industrial_supervisor_phone" class="mb-2 block text-sm font-medium">Nomor telepon</label><input id="industrial_supervisor_phone" name="industrial_supervisor_phone" value="{{ old('industrial_supervisor_phone',$placement->industrial_supervisor_phone) }}" @if($errors->has('industrial_supervisor_phone')) aria-invalid="true" aria-describedby="industrial-supervisor-phone-error" @endif class="w-full rounded-lg border border-ink-950/15 px-3.5 py-3 text-sm">@error('industrial_supervisor_phone')<p id="industrial-supervisor-phone-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            <div><label for="industrial_supervisor_email" class="mb-2 block text-sm font-medium">Email (opsional)</label><input id="industrial_supervisor_email" type="email" name="industrial_supervisor_email" value="{{ old('industrial_supervisor_email',$placement->industrial_supervisor_email) }}" @if($errors->has('industrial_supervisor_email')) aria-invalid="true" aria-describedby="industrial-supervisor-email-error" @endif class="w-full rounded-lg border border-ink-950/15 px-3.5 py-3 text-sm">@error('industrial_supervisor_email')<p id="industrial-supervisor-email-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            <div class="border-t border-ink-950/10 pt-5">
                <button type="submit" :disabled="submitting" class="min-h-11 rounded-lg bg-ink-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!submitting">Simpan pembimbing</span>
                    <span x-cloak x-show="submitting">Menyimpan…</span>
                </button>
            </div>
        </form>
    @endif
</div>
@endsection
