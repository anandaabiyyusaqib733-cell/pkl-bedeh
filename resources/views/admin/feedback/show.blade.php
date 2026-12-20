@extends('layouts.admin')

@section('title', 'Detail Masukan | PKL BEDEH')
@section('title-short', 'Detail Masukan')

@section('breadcrumb')
    <a href="{{ route('admin.feedback.index') }}" class="font-medium text-teal-700 hover:underline">Hasil Kritik &amp; Saran</a>
    <span aria-hidden="true">/</span>
    <span>Detail masukan</span>
@endsection

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <header>
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex rounded-full bg-teal-500/10 px-2.5 py-1 text-xs font-semibold text-teal-700">{{ $feedback->categoryLabel() }}</span>
                <x-feedback-status-badge :status="$feedback->status" />
                <time datetime="{{ $feedback->created_at->toIso8601String() }}" class="text-sm tabular-nums text-muted">
                    {{ $feedback->created_at->copy()->timezone(config('app.timezone'))->format('d-m-Y H:i') }} WIB
                </time>
            </div>
            <h1 class="mt-3 break-words text-3xl font-semibold tracking-tight">{{ $feedback->subject }}</h1>
        </header>

        <section class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6" aria-labelledby="student-identity">
            <h2 id="student-identity" class="text-base font-semibold">Identitas siswa</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-muted">Nama siswa</dt>
                    <dd class="mt-1 font-semibold">{{ $feedback->studentProfile?->full_name ?: $feedback->studentProfile?->user?->name ?: 'Identitas siswa tidak tersedia' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted">NIS</dt>
                    <dd class="mt-1 font-semibold tabular-nums">{{ $feedback->studentProfile?->nis ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted">Kelas</dt>
                    <dd class="mt-1 font-semibold">{{ $feedback->studentProfile?->schoolClass?->name ?: '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6" aria-labelledby="feedback-message">
            <h2 id="feedback-message" class="text-base font-semibold">Isi kritik dan saran</h2>
            <p class="mt-4 whitespace-pre-line break-words text-sm leading-7 text-ink-800">{{ $feedback->message }}</p>
        </section>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-700/20 bg-emerald-500/5 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-700/20 bg-red-700/5 px-4 py-3 text-sm text-red-700" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6" aria-labelledby="follow-up-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="follow-up-heading" class="text-base font-semibold">Tindak lanjut internal</h2>
                @if ($feedback->status_updated_at)
                    <p class="text-xs text-muted">
                        Diperbarui
                        <time datetime="{{ $feedback->status_updated_at->toIso8601String() }}">
                            {{ $feedback->status_updated_at->copy()->timezone(config('app.timezone'))->format('d-m-Y H:i') }} WIB
                        </time>
                        @if ($feedback->statusUpdater)
                            oleh {{ $feedback->statusUpdater->name }}
                        @endif
                    </p>
                @else
                    <p class="text-xs text-muted">Belum pernah diperbarui</p>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.feedback.status.update', $feedback) }}" class="mt-5 space-y-4">
                @csrf
                @method('PATCH')

                <label for="feedback-status" class="block text-sm font-medium text-ink-800">
                    Status tindak lanjut
                    <select id="feedback-status" name="status" required class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15">
                        @foreach (\App\Modules\Feedback\Models\StudentFeedback::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $feedback->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>

                <label for="feedback-internal-note" class="block text-sm font-medium text-ink-800">
                    Catatan internal Admin
                    <textarea id="feedback-internal-note" name="internal_note" rows="4" maxlength="10000" class="mt-1.5 w-full rounded-lg border border-ink-950/15 bg-white px-3 py-2.5 text-sm font-normal text-ink-950 outline-none transition placeholder:text-muted/70 hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15" placeholder="Catatan ini hanya terlihat oleh Admin">{{ old('internal_note', $feedback->internal_note) }}</textarea>
                    @error('internal_note')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>

                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800">
                    Simpan tindak lanjut
                </button>
            </form>
        </section>

        <a href="{{ route('admin.feedback.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-ink-950/15 bg-white px-4 text-sm font-semibold transition hover:bg-paper">
            Kembali ke daftar
        </a>
    </div>
@endsection
