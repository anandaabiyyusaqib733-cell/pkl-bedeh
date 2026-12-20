@extends('layouts.student')

@section('title', 'Kritik & Saran | PKL BEDEH')
@section('title-short', 'Kritik & Saran')

@section('content')
<div class="mx-auto max-w-5xl space-y-8">

    <header class="border-b border-ink-950/10 pb-6">
        <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Suara siswa</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink-950">Kritik &amp; Saran</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Sampaikan masukan atau kendala seputar pelaksanaan PKL dan penggunaan sistem. Masukan ini tercatat atas nama Anda.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-teal-600/20 bg-teal-500/10 px-4 py-3 text-sm text-ink-950">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-700/20 bg-red-700/5 px-4 py-3 text-sm text-red-700">Periksa kembali isian yang ditandai sebelum mengirim.</div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">

        {{-- Kolom kiri: identitas dan panduan --}}
        <aside class="space-y-5">
            <dl class="space-y-4 rounded-xl border border-ink-950/10 bg-white p-5 text-sm">
                <div>
                    <dt class="text-xs font-medium text-muted">Pengirim</dt>
                    <dd class="mt-1 font-semibold text-ink-950">{{ $profile->full_name ?: request()->user()->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted">NIS</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-ink-950">{{ $profile->nis }}</dd>
                </div>
            </dl>

            <div class="rounded-xl bg-ink-950 p-5 text-sm text-white">
                <p class="font-semibold">Sebelum mengirim</p>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-white/80">
                    <li>Tulis subjek singkat yang menggambarkan masukan.</li>
                    <li>Jelaskan kendala atau saran secara spesifik.</li>
                    <li>Jangan sertakan kata sandi atau informasi rahasia.</li>
                </ul>
            </div>

            <p class="px-1 text-xs text-muted">Masukan yang dikirim hanya dapat dilihat oleh Anda pada halaman ini.</p>
        </aside>

        {{-- Kolom kanan: formulir --}}
        <section aria-labelledby="judul-kirim" class="space-y-4">
            <h2 id="judul-kirim" class="sr-only">Kirim masukan</h2>

            <form
                method="POST"
                action="{{ route('student.feedback.store') }}"
                class="space-y-6 rounded-xl border border-ink-950/10 bg-white p-5 sm:p-7"
                x-data="{
                    submitting: false,
                    subject: @js(old('subject', '')),
                    message: @js(old('message', '')),
                    subjectMax: 160,
                    messageMax: 10000,
                    get subjectPct() { return Math.min(100, Math.round(this.subject.length / this.subjectMax * 100)); },
                    get messagePct() { return Math.min(100, Math.round(this.message.length / this.messageMax * 100)); }
                }"
                x-on:submit="if (submitting) { $event.preventDefault(); return; } submitting = true"
            >
                @csrf

                <fieldset>
                    <legend class="mb-3 text-sm font-medium text-ink-950">
                        Kategori <span class="text-red-700" aria-hidden="true">*</span>
                        <span class="sr-only">(wajib)</span>
                    </legend>
                    <div class="grid gap-2 sm:grid-cols-2" role="radiogroup" aria-describedby="category-error">
                        @foreach (\App\Modules\Feedback\Models\StudentFeedback::CATEGORIES as $value => $label)
                            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-ink-950/15 px-3.5 py-2.5 text-sm transition has-[:checked]:border-teal-600 has-[:checked]:bg-teal-500/5 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-teal-600 hover:bg-paper">
                                <input type="radio" name="category" value="{{ $value }}" required class="h-4 w-4 accent-teal-600" @checked(old('category') === $value)>
                                <span class="font-medium text-ink-950">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('category')
                        <p id="category-error" role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <div class="flex items-baseline justify-between gap-3">
                        <label for="subject" class="text-sm font-medium text-ink-950">
                            Subjek <span class="text-red-700" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib)</span>
                        </label>
                        <span class="text-xs tabular-nums text-muted" aria-live="polite"><span x-text="subject.length"></span>/160</span>
                    </div>
                    <input
                        id="subject"
                        name="subject"
                        type="text"
                        required
                        maxlength="160"
                        x-model="subject"
                        value="{{ old('subject') }}"
                        aria-describedby="subject-help subject-error"
                        @if ($errors->has('subject')) aria-invalid="true" @endif
                        class="mt-2 min-h-11 w-full rounded-lg border border-ink-950/15 px-3.5 text-sm text-ink-950 focus:border-teal-600"
                    >
                    <div class="mt-2 h-1 overflow-hidden rounded-full bg-ink-950/10" aria-hidden="true">
                        <div class="h-full rounded-full bg-teal-500 transition-all" :style="'width:' + subjectPct + '%'"></div>
                    </div>
                    <p id="subject-help" class="mt-1.5 text-xs text-muted">Maksimal 160 karakter.</p>
                    @error('subject')
                        <p id="subject-error" role="alert" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-baseline justify-between gap-3">
                        <label for="message" class="text-sm font-medium text-ink-950">
                            Pesan <span class="text-red-700" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib)</span>
                        </label>
                        <span class="text-xs tabular-nums text-muted" aria-live="polite"><span x-text="message.length.toLocaleString('id-ID')"></span>/10.000</span>
                    </div>
                    <textarea
                        id="message"
                        name="message"
                        required
                        maxlength="10000"
                        rows="9"
                        x-model="message"
                        aria-describedby="message-help message-error"
                        @if ($errors->has('message')) aria-invalid="true" @endif
                        class="mt-2 w-full rounded-lg border border-ink-950/15 px-3.5 py-3 text-sm leading-6 text-ink-950 focus:border-teal-600"
                    >{{ old('message') }}</textarea>
                    <div class="mt-2 h-1 overflow-hidden rounded-full bg-ink-950/10" aria-hidden="true">
                        <div class="h-full rounded-full bg-teal-500 transition-all" :style="'width:' + messagePct + '%'"></div>
                    </div>
                    <p id="message-help" class="mt-1.5 text-xs text-muted">Maksimal 10.000 karakter. Jangan sertakan kata sandi atau informasi rahasia.</p>
                    @error('message')
                        <p id="message-error" role="alert" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-ink-950/10 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-muted">Pastikan pesan sudah sesuai sebelum dikirim.</p>
                    <button
                        type="submit"
                        x-bind:disabled="submitting"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-wait disabled:opacity-70"
                    >
                        <svg x-cloak x-show="submitting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <span x-show="!submitting">Kirim kritik &amp; saran</span>
                        <span x-cloak x-show="submitting">Mengirim&hellip;</span>
                    </button>
                </div>
            </form>
        </section>
    </div>

    <section aria-labelledby="judul-riwayat" class="space-y-4">
        <div>
            <h2 id="judul-riwayat" class="text-base font-semibold text-ink-950">Riwayat masukan</h2>
            <p class="mt-1 text-sm text-muted">Hanya Anda yang dapat melihat daftar masukan yang dikirim dari akun ini.</p>
        </div>

        @forelse ($feedbackItems as $feedback)
            <article class="flex gap-4 rounded-xl border border-ink-950/10 bg-white p-5">
                <span class="mt-1 w-1 shrink-0 self-stretch rounded-full bg-teal-500" aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">{{ $feedback->categoryLabel() }}</p>
                        <time datetime="{{ $feedback->created_at->toIso8601String() }}" class="text-xs tabular-nums text-muted">
                            {{ $feedback->created_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB
                        </time>
                    </div>
                    <h3 class="mt-2 break-words text-base font-semibold text-ink-950">{{ $feedback->subject }}</h3>
                    <details class="group mt-2">
                        <summary class="inline-flex min-h-9 cursor-pointer list-none items-center text-sm font-semibold text-ink-950 hover:text-teal-700">
                            <span class="group-open:hidden">Lihat isi masukan</span>
                            <span class="hidden group-open:inline">Tutup isi masukan</span>
                        </summary>
                        <div class="mt-2 whitespace-pre-line break-words rounded-lg bg-paper p-4 text-sm leading-6 text-ink-800">{{ $feedback->message }}</div>
                    </details>
                </div>
            </article>
        @empty
            <div class="flex flex-col items-center rounded-xl border border-dashed border-ink-950/20 bg-white px-5 py-12 text-center">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-paper text-muted" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </span>
                <p class="mt-3 text-sm font-semibold text-ink-950">Belum ada masukan yang dikirim.</p>
                <p class="mt-1 text-sm text-muted">Masukan Anda akan muncul di sini setelah berhasil dikirim.</p>
            </div>
        @endforelse

        @if ($feedbackItems->hasPages())
            <div>{{ $feedbackItems->links() }}</div>
        @endif
    </section>
</div>
@endsection