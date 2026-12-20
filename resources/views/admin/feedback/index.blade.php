@extends('layouts.admin')

@section('title', 'Hasil Kritik & Saran | PKL BEDEH')

@section('content')
    <div class="space-y-6">
        <header>
            <p class="text-sm font-semibold text-teal-600">Umpan balik siswa</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight">Hasil Kritik &amp; Saran</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-muted">
                Kelola dan pantau seluruh masukan dari siswa untuk meningkatkan kualitas pelaksanaan PKL.
            </p>
        </header>

        <section class="grid gap-3 sm:grid-cols-2" aria-label="Ringkasan masukan">
            <article class="rounded-xl border border-ink-950/10 bg-white p-4">
                <p class="text-sm text-muted">Total masukan</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums">{{ number_format($summary['total']) }}</p>
            </article>
            <article class="rounded-xl border border-ink-950/10 bg-white p-4">
                <p class="text-sm text-muted">Masukan terbaru</p>
                <p class="mt-2 text-lg font-semibold tabular-nums">
                    @if ($summary['latest_at'])
                        <time datetime="{{ $summary['latest_at']->toIso8601String() }}">
                            {{ $summary['latest_at']->copy()->timezone(config('app.timezone'))->format('d-m-Y H:i') }} WIB
                        </time>
                    @else
                        Belum ada masukan
                    @endif
                </p>
            </article>
        </section>

        <section class="rounded-xl border border-ink-950/10 bg-white p-4" aria-label="Jumlah masukan berdasarkan kategori">
            <h2 class="text-sm font-semibold">Jumlah berdasarkan kategori</h2>
            @if ($summary['categories'] !== [])
                <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-4">
                    @foreach ($summary['categories'] as $category)
                        <div>
                            <dt class="text-xs text-muted">{{ $category['label'] }}</dt>
                            <dd class="mt-1 text-lg font-semibold tabular-nums">{{ number_format($category['count']) }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="mt-2 text-sm text-muted">Belum ada data kategori.</p>
            @endif
        </section>

        @if ($errors->any())
            <div class="rounded-lg border border-red-700/20 bg-red-700/5 px-4 py-3 text-sm text-red-700" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.feedback.index') }}" class="rounded-xl border border-ink-950/10 bg-white p-4 sm:p-5" role="search" aria-label="Filter kritik dan saran">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-7">
                <label for="feedback-search" class="text-xs font-medium text-muted xl:col-span-2">
                    Cari nama siswa atau NIS
                    <input
                        id="feedback-search"
                        type="search"
                        name="search"
                        value="{{ old('search', $filters['search'] ?? '') }}"
                        maxlength="255"
                        placeholder="Nama atau NIS"
                        class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition placeholder:text-muted/70 hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15"
                    >
                    @error('search')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>

                <label for="feedback-class" class="text-xs font-medium text-muted">
                    Kelas
                    <select id="feedback-class" name="class_id" class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) ($filters['class_id'] ?? '') === (string) $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                    @error('class_id')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>

                <label for="feedback-category" class="text-xs font-medium text-muted">
                    Kategori
                    <select id="feedback-category" name="category" class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15">
                        <option value="">Semua kategori</option>
                        @foreach (\App\Modules\Feedback\Models\StudentFeedback::CATEGORIES as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>

                <label for="feedback-status" class="text-xs font-medium text-muted">
                    Status
                    <select id="feedback-status" name="status" class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15">
                        <option value="">Semua status</option>
                        @foreach (\App\Modules\Feedback\Models\StudentFeedback::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>

                <label for="feedback-date-from" class="text-xs font-medium text-muted">
                    Dari tanggal
                    <input
                        id="feedback-date-from"
                        type="date"
                        name="date_from"
                        value="{{ old('date_from', $filters['date_from'] ?? '') }}"
                        class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15"
                    >
                    @error('date_from')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>

                <label for="feedback-date-to" class="text-xs font-medium text-muted">
                    Sampai tanggal
                    <input
                        id="feedback-date-to"
                        type="date"
                        name="date_to"
                        value="{{ old('date_to', $filters['date_to'] ?? '') }}"
                        class="mt-1.5 h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm font-normal text-ink-950 outline-none transition hover:border-ink-950/30 focus:border-teal-600 focus:ring-4 focus:ring-teal-500/15"
                    >
                    @error('date_to')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800">
                    Terapkan filter
                </button>
                <a href="{{ route('admin.feedback.index') }}" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-muted transition hover:text-ink-950">
                    Reset filter
                </a>
            </div>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-muted" aria-live="polite">
                <span class="font-semibold tabular-nums text-ink-950">{{ number_format($feedbackItems->total()) }}</span>
                masukan{{ $hasFilters ? ' sesuai filter' : '' }}
            </p>
            @if ($feedbackItems->total() > 0)
                <p class="text-sm tabular-nums text-muted">
                    Menampilkan {{ $feedbackItems->firstItem() }}&ndash;{{ $feedbackItems->lastItem() }} dari {{ $feedbackItems->total() }}
                </p>
            @endif
        </div>

        @if ($feedbackItems->isEmpty())
            <div class="rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-ink-950">{{ $hasFilters ? 'Tidak ada masukan yang cocok' : 'Belum ada kritik dan saran' }}</p>
                <p class="mt-1 text-sm text-muted">
                    {{ $hasFilters ? 'Ubah atau reset filter untuk melihat masukan lainnya.' : 'Masukan yang dikirim siswa akan muncul di sini.' }}
                </p>
                @if ($hasFilters)
                    <a href="{{ route('admin.feedback.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-ink-950/15 px-4 text-sm font-semibold transition hover:bg-paper">
                        Reset filter
                    </a>
                @endif
            </div>
        @else
            <div class="hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-ink-950/10 bg-paper text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Siswa</th>
                            <th scope="col" class="px-4 py-3 font-medium">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 font-medium">Tanggal</th>
                            <th scope="col" class="px-4 py-3 font-medium">Masukan</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-950/5">
                        @foreach ($feedbackItems as $feedback)
                            <tr class="align-top">
                                <td class="px-4 py-4">
                                    <span class="block font-semibold">{{ $feedback->studentProfile?->full_name ?: $feedback->studentProfile?->user?->name ?: 'Identitas siswa tidak tersedia' }}</span>
                                    <span class="mt-1 block text-xs tabular-nums text-muted">NIS {{ $feedback->studentProfile?->nis ?: '—' }}</span>
                                </td>
                                <td class="px-4 py-4 text-sm">{{ $feedback->studentProfile?->schoolClass?->name ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <x-feedback-status-badge :status="$feedback->status" />
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs tabular-nums text-muted">
                                    <time datetime="{{ $feedback->created_at->toIso8601String() }}">
                                        {{ $feedback->created_at->copy()->timezone(config('app.timezone'))->format('d-m-Y H:i') }} WIB
                                    </time>
                                </td>
                                <td class="max-w-md px-4 py-4">
                                    <span class="inline-flex rounded-full bg-teal-500/10 px-2.5 py-1 text-xs font-semibold text-teal-700">{{ $feedback->categoryLabel() }}</span>
                                    <p class="mt-2 font-semibold">{{ $feedback->subject }}</p>
                                    <p class="mt-1 text-xs leading-5 text-muted">{{ \Illuminate\Support\Str::limit($feedback->message, 140) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right">
                                    <a href="{{ route('admin.feedback.show', $feedback) }}" class="inline-flex min-h-10 items-center rounded-lg border border-ink-950/15 px-3 text-xs font-semibold transition hover:bg-paper">
                                        Lihat detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid gap-3 lg:hidden">
                @foreach ($feedbackItems as $feedback)
                    <article class="rounded-xl border border-ink-950/10 bg-white p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="inline-flex rounded-full bg-teal-500/10 px-2.5 py-1 text-xs font-semibold text-teal-700">{{ $feedback->categoryLabel() }}</span>
                                <h2 class="mt-2 break-words font-semibold">{{ $feedback->subject }}</h2>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-2">
                                <x-feedback-status-badge :status="$feedback->status" />
                                <time datetime="{{ $feedback->created_at->toIso8601String() }}" class="text-right text-xs tabular-nums text-muted">
                                    {{ $feedback->created_at->copy()->timezone(config('app.timezone'))->format('d-m-Y H:i') }} WIB
                                </time>
                            </div>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-ink-800">{{ \Illuminate\Support\Str::limit($feedback->message, 140) }}</p>
                        <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-ink-950/5 pt-3 text-xs">
                            <div>
                                <dt class="text-muted">Siswa</dt>
                                <dd class="mt-1 font-semibold">{{ $feedback->studentProfile?->full_name ?: $feedback->studentProfile?->user?->name ?: 'Identitas tidak tersedia' }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted">NIS</dt>
                                <dd class="mt-1 font-medium tabular-nums">{{ $feedback->studentProfile?->nis ?: '—' }}</dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-muted">Kelas</dt>
                                <dd class="mt-1 font-medium">{{ $feedback->studentProfile?->schoolClass?->name ?: '—' }}</dd>
                            </div>
                        </dl>
                        <a href="{{ route('admin.feedback.show', $feedback) }}" class="mt-4 inline-flex min-h-10 items-center text-sm font-semibold text-teal-700 hover:text-ink-950">
                            Baca masukan lengkap
                        </a>
                    </article>
                @endforeach
            </div>

            @if ($feedbackItems->hasPages())
                <div>{{ $feedbackItems->links() }}</div>
            @endif
        @endif
    </div>
@endsection
