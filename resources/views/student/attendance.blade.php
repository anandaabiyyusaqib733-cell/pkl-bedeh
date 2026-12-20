@extends('layouts.student')

@section('title', 'Presensi | PKL BEDEH')
@section('title-short', 'Presensi')

@section('content')
@php
    $permitStatusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
    $locationStatusLabels = ['pending' => 'Menunggu', 'valid' => 'Valid', 'invalid' => 'Tidak valid', 'manual_review' => 'Perlu tinjauan'];
    $openPermitTab = $errors->any() || old('type') || str_contains((string) session('status'), 'Pengajuan izin');
    $showActionColumn = $todayPermit || ! $todayRecord?->checked_out_at;
@endphp

<div x-data="{
        tab: '{{ $openPermitTab ? 'izin' : 'presensi' }}',
        permitType: @js(old('type', 'izin')),
    }"
    x-init="
        const h = location.hash.replace('#', '');
        if (! {{ $openPermitTab ? 'true' : 'false' }} && (h === 'izin-sakit' || h === 'presensi')) { tab = h === 'izin-sakit' ? 'izin' : 'presensi'; }
        $watch('tab', (v) => history.replaceState(null, '', '#' + (v === 'izin' ? 'izin-sakit' : 'presensi')));
    "
    class="mx-auto max-w-5xl space-y-6">

    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Aktivitas siswa</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink-950">Presensi</h1>
        </div>
        <p class="text-sm tabular-nums text-muted">{{ now(config('app.timezone'))->translatedFormat('l, d F Y') }}</p>
    </header>

    @if (session('status'))
        <p class="rounded-lg border border-teal-600/20 bg-teal-500/10 px-4 py-3 text-sm text-ink-950" role="status">{{ session('status') }}</p>
    @endif

    {{-- Tab utama --}}
    <div role="tablist" aria-label="Menu presensi"
        class="flex gap-1 border-b border-ink-950/10"
        @keydown.arrow-right.prevent="tab = 'izin'; $nextTick(() => $refs.mainIzin.focus())"
        @keydown.arrow-left.prevent="tab = 'presensi'; $nextTick(() => $refs.mainPresensi.focus())">
        <button type="button" role="tab" id="main-tab-presensi" x-ref="mainPresensi" aria-controls="panel-presensi"
            @click="tab = 'presensi'"
            :aria-selected="(tab === 'presensi').toString()" :tabindex="tab === 'presensi' ? 0 : -1"
            :class="tab === 'presensi' ? 'border-teal-600 text-ink-950' : 'border-transparent text-muted hover:text-ink-950'"
            class="-mb-px min-h-11 border-b-2 px-4 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">Presensi</button>
        <button type="button" role="tab" id="main-tab-izin" x-ref="mainIzin" aria-controls="panel-izin"
            @click="tab = 'izin'"
            :aria-selected="(tab === 'izin').toString()" :tabindex="tab === 'izin' ? 0 : -1"
            :class="tab === 'izin' ? 'border-teal-600 text-ink-950' : 'border-transparent text-muted hover:text-ink-950'"
            class="-mb-px min-h-11 border-b-2 px-4 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">Izin &amp; Sakit</button>
    </div>

    {{-- ===================== TAB 1: PRESENSI ===================== --}}
    <div id="panel-presensi" role="tabpanel" aria-labelledby="main-tab-presensi" x-show="tab === 'presensi'" class="space-y-6">

        <div
            x-data="attendancePage(JSON.parse($el.dataset.record), $el.dataset.checkInUrl, $el.dataset.checkOutUrl, {}, JSON.parse($el.dataset.companyLocation), Number($el.dataset.maxGpsAccuracy))"
            data-record="{{ json_encode($todayRecord ? [
                'checked_in_at' => $todayRecord->checked_in_at?->toISOString(),
                'checked_out_at' => $todayRecord->checked_out_at?->toISOString(),
                'check_in_location_status' => $todayRecord->check_in_location_status,
                'check_out_location_status' => $todayRecord->check_out_location_status,
            ] : null) }}"
            data-company-location="{{ json_encode($companyLocation) }}"
            data-max-gps-accuracy="{{ $maximumGpsAccuracyMeters }}"
            data-check-in-url="{{ route('student.attendance.check-in') }}"
            data-check-out-url="{{ route('student.attendance.check-out') }}"
            class="space-y-6"
        >
            {{-- Ringkasan hari ini + lokasi perusahaan --}}
            <section aria-labelledby="judul-hari-ini" class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
                <div class="grid {{ $showActionColumn ? 'lg:grid-cols-[minmax(0,1fr)_18rem]' : '' }}">
                    <div class="p-5 sm:p-6">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="judul-hari-ini" class="text-base font-semibold text-ink-950">Presensi hari ini</h2>
                            <span class="rounded-md bg-paper px-2.5 py-1 text-xs font-semibold text-ink-950" x-text="statusLabel"></span>
                        </div>
                        <p class="mt-1 text-sm text-muted">Pastikan foto wajah terlihat jelas dan posisi Anda berada dalam radius perusahaan.</p>

                        <dl class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div class="rounded-lg bg-paper px-4 py-3">
                                <dt class="text-xs font-medium text-muted">Jam masuk</dt>
                                <dd class="mt-1 text-lg font-semibold tabular-nums text-ink-950" x-text="checkInAt"></dd>
                            </div>
                            <div class="rounded-lg bg-paper px-4 py-3">
                                <dt class="text-xs font-medium text-muted">Jam pulang</dt>
                                <dd class="mt-1 text-lg font-semibold tabular-nums text-ink-950" x-text="checkOutAt"></dd>
                            </div>
                            <div class="rounded-lg bg-paper px-4 py-3">
                                <dt class="text-xs font-medium text-muted">Validasi lokasi</dt>
                                <dd class="mt-1 text-lg font-semibold text-ink-950"
                                    x-text="({ pending: 'Menunggu', valid: 'Valid', invalid: 'Tidak valid', manual_review: 'Perlu tinjauan' })[locationLabel] ?? locationLabel"></dd>
                            </div>
                        </dl>

                        <div x-show="submissionUnknown" x-cloak class="mt-5 rounded-lg border border-amber-700/30 bg-amber-50 p-4 text-sm" role="alert">
                            <p x-text="submitError"></p>
                            <button type="button" @click="refreshStatus()" class="mt-3 min-h-11 rounded-lg border border-ink-950/20 bg-white px-4 font-semibold hover:bg-paper">Periksa status terbaru</button>
                        </div>

                        <p x-show="completed" x-cloak class="mt-5 text-sm font-medium text-teal-700">Presensi hari ini sudah lengkap.</p>
                        <p x-show="message" x-cloak x-text="message" class="mt-4 rounded-lg border border-ink-950/10 bg-paper p-3 text-sm" role="status"></p>
                    </div>

                    @if ($showActionColumn)
                        <div class="flex flex-col justify-center gap-3 border-t border-ink-950/10 bg-paper p-5 sm:p-6 lg:border-l lg:border-t-0">
                            @unless ($todayPermit)
                                <button type="button" @click="openCapture(action)" :disabled="!canOpenCapture" x-show="!completed && !submissionUnknown"
                                    class="min-h-11 w-full rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-not-allowed disabled:opacity-50"
                                    x-text="action === 'checkIn' ? 'Check-in sekarang' : 'Check-out sekarang'"></button>
                                <p class="text-sm text-muted" x-show="!completed && !submissionUnknown" x-text="canOpenCapture ? 'Siapkan kamera dan izin lokasi sebelum memulai.' : companyLocationMessage"></p>
                            @else
                                <p class="rounded-lg border border-amber-700/20 bg-amber-50 p-3 text-sm text-amber-900" role="status">
                                    Check-in tidak tersedia karena ada pengajuan {{ $todayPermit->type === 'izin' ? 'izin' : 'sakit' }} {{ $todayPermit->status === 'pending' ? 'yang menunggu keputusan' : 'yang disetujui' }} untuk hari ini.
                                </p>
                            @endunless
                        </div>
                    @endif
                </div>

                <div class="border-t border-ink-950/10 px-5 py-4 sm:px-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-ink-950">Lokasi perusahaan untuk presensi</h3>
                        <span class="text-xs font-medium text-ink-800">{{ $companyLocation['status'] === 'no_active_placement' ? 'Penempatan belum aktif' : ($companyLocation['status'] === 'configured' ? 'Siap digunakan' : 'Belum dikonfigurasi') }}</span>
                    </div>

                    @if ($companyLocation['status'] === 'no_active_placement')
                        <p class="mt-3 rounded-lg border border-dashed border-ink-950/20 px-4 py-3 text-sm text-muted">Belum ada penempatan PKL yang berlaku pada tanggal ini. Presensi belum dapat dilakukan.</p>
                    @else
                        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                            <div>
                                <dt class="text-xs text-muted">Perusahaan</dt>
                                <dd class="mt-0.5 break-words font-semibold text-ink-950">{{ $companyLocation['name'] ?: '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Alamat</dt>
                                <dd class="mt-0.5 break-words text-ink-800">{{ $companyLocation['address'] ?: 'Alamat belum tersedia' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Radius presensi</dt>
                                <dd class="mt-0.5 font-medium tabular-nums text-ink-950">{{ $companyLocation['radius_meters'] ? $companyLocation['radius_meters'].' meter' : 'Belum dikonfigurasi' }}</dd>
                            </div>
                        </dl>
                    @endif
                    <p class="mt-3 text-sm text-muted" role="status" x-text="companyLocationMessage" x-show="!completed"></p>
                </div>
            </section>

            {{-- Dokumentasi check-in / check-out --}}
            @unless ($todayPermit)
            <section x-show="captureOpen" x-cloak aria-labelledby="judul-dokumentasi" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="judul-dokumentasi" class="text-base font-semibold text-ink-950">Dokumentasi <span x-text="action === 'checkIn' ? 'check-in' : 'check-out'"></span></h2>
                        <p class="mt-1 text-sm text-muted">Ambil foto dan pastikan lokasi siap, lalu kirim presensi.</p>
                    </div>
                    <button type="button" @click="closeCapture()" :disabled="submitting" class="min-h-11 shrink-0 px-2 text-sm font-semibold text-muted hover:text-ink-950 disabled:cursor-not-allowed disabled:opacity-50">Tutup</button>
                </div>

                <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                    <div>
                        <div class="relative aspect-video overflow-hidden rounded-lg bg-ink-950">
                            <video x-ref="video" autoplay muted playsinline class="h-full w-full object-cover" x-show="!photoPreview"></video>
                            <img x-show="photoPreview" x-cloak :src="photoPreview" alt="Pratinjau foto presensi" class="h-full w-full object-cover">
                            <canvas x-ref="canvas" class="hidden"></canvas>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" @click="takePhoto()" x-show="!photoPreview" class="min-h-11 rounded-lg border border-ink-950/20 bg-white px-4 text-sm font-semibold hover:bg-paper">Ambil foto</button>
                            <button type="button" @click="retake()" x-show="photoPreview" x-cloak class="min-h-11 rounded-lg border border-ink-950/20 bg-white px-4 text-sm font-semibold hover:bg-paper">Ambil ulang</button>
                        </div>
                        <p x-show="cameraError" x-cloak x-text="cameraError" class="mt-3 text-sm text-red-700" role="alert"></p>
                    </div>

                    <div class="space-y-4">
                        <div class="rounded-lg border border-ink-950/10 bg-paper p-4">
                            <p class="text-sm font-semibold text-ink-950">Status GPS</p>
                            <p class="mt-1 text-sm font-medium" role="status" x-text="gpsStatus"></p>
                            <p class="mt-1 text-sm text-muted" x-text="locationMessage"></p>
                            <dl x-show="coordinates" x-cloak class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                <div><dt class="text-xs text-muted">Jarak dari perusahaan</dt><dd class="font-medium tabular-nums" x-text="distanceLabel"></dd></div>
                                <div><dt class="text-xs text-muted">Akurasi GPS</dt><dd class="font-medium tabular-nums" x-text="accuracyLabel"></dd></div>
                                <div class="col-span-2"><dt class="text-xs text-muted">Radius presensi</dt><dd class="font-medium tabular-nums" x-text="companyLocation.radius_meters ? companyLocation.radius_meters + ' meter' : 'Belum dikonfigurasi'"></dd></div>
                            </dl>
                            <p class="mt-3 text-sm font-medium" x-text="geofenceStatusMessage"></p>
                            <button type="button" @click="requestLocation()" :disabled="submitting || !captureOpen" class="mt-3 min-h-11 rounded-lg border border-ink-950/20 bg-white px-4 text-sm font-semibold hover:bg-paper disabled:cursor-not-allowed disabled:opacity-50">Ambil lokasi ulang</button>
                        </div>

                        <div class="rounded-lg border border-ink-950/10 p-4 text-sm">
                            <p class="font-semibold text-ink-950">Ringkasan</p>
                            <ul class="mt-3 space-y-2">
                                <li class="flex items-center justify-between gap-3"><span class="text-muted">Foto</span><span class="font-medium" x-text="photoPreview ? 'Siap' : 'Belum diambil'"></span></li>
                                <li class="flex items-center justify-between gap-3"><span class="text-muted">Geofence</span><span class="font-medium" x-text="locationAllowed ? 'Di dalam radius' : 'Belum siap'"></span></li>
                            </ul>
                            <p class="mt-3 text-xs text-muted" x-text="(photoPreview && locationAllowed) ? 'Siap dikirim.' : 'Lengkapi foto dan pastikan lokasi berada di dalam radius.'"></p>
                        </div>

                        <button type="button" @click="submit()" :disabled="submitting || submissionUnknown || !photoPreview || !locationAllowed"
                            class="min-h-11 w-full rounded-lg bg-teal-600 px-4 text-sm font-semibold text-white transition hover:bg-teal-500 disabled:cursor-not-allowed disabled:opacity-50">
                            <span x-text="submitting ? 'Mengirim...' : 'Kirim presensi'"></span>
                        </button>
                        <p x-show="submitError && !submissionUnknown" x-cloak x-text="submitError" class="text-sm text-red-700" role="alert"></p>
                    </div>
                </div>
            </section>
            @endunless

            {{-- Modal motivasi setelah presensi berhasil --}}
            <div x-show="motivationOpen" x-cloak x-transition.opacity @keydown.escape.window="if (motivationOpen) dismissMotivation()"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-ink-950/30 p-4" role="presentation">
                <section x-show="motivationOpen"
                    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-2 opacity-0"
                    role="dialog" aria-modal="true" aria-labelledby="daily-motivation-title"
                    class="w-full max-w-sm rounded-xl border border-ink-950/10 bg-white p-6 text-center shadow-xl sm:p-7">
                    <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Daily Motivation</p>
                    <h2 id="daily-motivation-title" class="mt-3 text-lg font-semibold text-ink-950" x-text="motivation?.title"></h2>
                    <p class="mt-4 text-base leading-7 text-ink-800" x-text="motivation?.message"></p>
                    <button type="button" x-ref="motivationButton" @click="dismissMotivation()"
                        class="mt-6 min-h-11 w-full rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600"
                        x-text="motivation?.button_label"></button>
                </section>
            </div>
        </div>

        {{-- Riwayat presensi --}}
        <section aria-labelledby="judul-riwayat-presensi" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="judul-riwayat-presensi" class="text-base font-semibold text-ink-950">Riwayat presensi</h2>
                    <p class="mt-1 max-w-xl text-sm text-muted">Jika jam masuk atau pulang tercatat keliru, pilih <span class="font-semibold text-ink-950">Perbaiki jam presensi</span> pada tanggal tersebut. Fitur ini hanya memperbaiki waktu pada presensi yang sudah tercatat.</p>
                </div>
                <a href="{{ route('student.attendance.corrections.index') }}" class="min-h-11 shrink-0 text-sm font-semibold text-teal-700 hover:underline">Status pengajuan perbaikan</a>
            </div>

            @if ($history->isEmpty())
                <div class="mt-5 rounded-lg border border-dashed border-ink-950/20 px-4 py-10 text-center">
                    <p class="font-medium text-ink-950">Belum ada riwayat presensi</p>
                    <p class="mt-1 text-sm text-muted">Riwayat akan muncul setelah check-in pertama Anda tercatat.</p>
                </div>
            @else
                <ul class="mt-4 divide-y divide-ink-950/10">
                    @foreach ($history as $record)
                        @php $gps = $record->check_out_location_status ?: $record->check_in_location_status; @endphp
                        <li class="py-3 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-semibold tabular-nums text-ink-950">{{ $record->attendance_date->format('d-m-Y') }}</p>
                                <p class="text-xs text-muted">{{ $record->status === 'completed' ? 'Lengkap' : 'Belum lengkap' }}</p>
                            </div>
                            <dl class="mt-2 grid grid-cols-3 gap-2 text-xs">
                                <div><dt class="text-muted">Masuk</dt><dd class="mt-0.5 font-medium tabular-nums text-ink-950">{{ $record->checked_in_at?->timezone(config('app.timezone'))->format('H:i') ?: '-' }}</dd></div>
                                <div><dt class="text-muted">Pulang</dt><dd class="mt-0.5 font-medium tabular-nums text-ink-950">{{ $record->checked_out_at?->timezone(config('app.timezone'))->format('H:i') ?: '-' }}</dd></div>
                                <div><dt class="text-muted">GPS</dt><dd class="mt-0.5 font-medium text-ink-950">{{ $gps ? ($locationStatusLabels[$gps] ?? $gps) : '-' }}</dd></div>
                            </dl>
                            <a href="{{ route('student.attendance.corrections.create', $record) }}" class="mt-2 inline-flex min-h-11 items-center font-semibold text-teal-700 hover:underline">Perbaiki jam presensi<span class="sr-only"> untuk {{ $record->attendance_date->format('d-m-Y') }}</span></a>
                        </li>
                    @endforeach
                </ul>
                @if ($history->hasPages())
                    <div class="mt-4">{{ $history->fragment('presensi')->links() }}</div>
                @endif
            @endif
        </section>
    </div>

    {{-- ===================== TAB 2: IZIN & SAKIT ===================== --}}
    <div id="panel-izin" role="tabpanel" aria-labelledby="main-tab-izin" x-show="tab === 'izin'" x-cloak
        class="grid gap-6 lg:grid-cols-2 lg:items-start">

        <section aria-labelledby="judul-izin-sakit" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
            <div>
                <h2 id="judul-izin-sakit" class="text-base font-semibold text-ink-950">Pengajuan izin atau sakit</h2>
                <p class="mt-1 text-sm text-muted">Ajukan ketidakhadiran mulai hari ini.</p>
            </div>

            @if (session('status_permit'))
                <p class="mt-4 rounded-lg border border-teal-600/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status_permit') }}</p>
            @endif
            @if ($errors->has('permit'))
                <p class="mt-4 rounded-lg border border-red-700/20 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->first('permit') }}</p>
            @endif

            @unless ($todayPermit)
                <form method="POST" action="{{ route('student.attendance.permits.store') }}" enctype="multipart/form-data"
                    class="mt-5 space-y-5" x-data="{ submitting: false, fileName: '' }" @submit="submitting = true">
                    @csrf

                    <div>
                        <input type="hidden" name="type" :value="permitType">
                        <div role="tablist" aria-label="Jenis pengajuan"
                            class="grid grid-cols-2 gap-1 rounded-lg bg-paper p-1"
                            @keydown.arrow-right.prevent="permitType = 'sakit'; $nextTick(() => $refs.tabSakit.focus())"
                            @keydown.arrow-left.prevent="permitType = 'izin'; $nextTick(() => $refs.tabIzin.focus())">
                            <button type="button" role="tab" id="permit-tab-izin" x-ref="tabIzin"
                                @click="permitType = 'izin'"
                                :aria-selected="(permitType === 'izin').toString()"
                                :tabindex="permitType === 'izin' ? 0 : -1"
                                :class="permitType === 'izin' ? 'bg-white text-ink-950 shadow-sm ring-1 ring-ink-950/10' : 'text-muted hover:text-ink-950'"
                                class="min-h-11 rounded-md text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">Izin</button>
                            <button type="button" role="tab" id="permit-tab-sakit" x-ref="tabSakit"
                                @click="permitType = 'sakit'"
                                :aria-selected="(permitType === 'sakit').toString()"
                                :tabindex="permitType === 'sakit' ? 0 : -1"
                                :class="permitType === 'sakit' ? 'bg-white text-ink-950 shadow-sm ring-1 ring-ink-950/10' : 'text-muted hover:text-ink-950'"
                                class="min-h-11 rounded-md text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">Sakit</button>
                        </div>
                        <p class="mt-3 text-sm text-muted" role="status"
                            x-text="permitType === 'izin'
                                ? 'Ajukan izin jika Anda berhalangan hadir karena keperluan lain.'
                                : 'Ajukan sakit jika Anda tidak dapat hadir karena kondisi kesehatan. Lampirkan surat dokter bila ada.'"></p>
                        @error('type')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="mb-1.5 text-sm font-medium text-ink-950">Tanggal mulai</p>
                            <div class="flex min-h-11 items-center justify-between rounded-lg border border-ink-950/10 bg-paper px-3 text-sm">
                                <span class="tabular-nums text-ink-950">{{ \Carbon\CarbonImmutable::parse($todayDate)->translatedFormat('d F Y') }}</span>
                                <span class="text-xs text-muted">Hari ini</span>
                            </div>
                            <input type="hidden" name="start_date" value="{{ $todayDate }}">
                            @error('start_date')<p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="permit-end" class="mb-1.5 block text-sm font-medium text-ink-950">Tanggal akhir</label>
                            <input id="permit-end" type="date" name="end_date" value="{{ old('end_date', $todayDate) }}" min="{{ $todayDate }}" required
                                aria-describedby="permit-end-help permit-end-error"
                                class="min-h-11 w-full rounded-lg border border-ink-950/15 bg-white px-3 text-sm text-ink-950">
                            <p id="permit-end-help" class="mt-1.5 text-xs text-muted">Samakan dengan tanggal mulai untuk pengajuan satu hari.</p>
                            @error('end_date')<p id="permit-end-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="permit-reason" class="mb-1.5 block text-sm font-medium text-ink-950">Alasan</label>
                        <textarea id="permit-reason" name="reason" rows="3" maxlength="2000" required aria-describedby="permit-reason-error"
                            :placeholder="permitType === 'izin' ? 'Jelaskan keperluan Anda' : 'Jelaskan kondisi kesehatan Anda'"
                            class="w-full rounded-lg border border-ink-950/15 bg-white px-3 py-2.5 text-sm leading-6 text-ink-950">{{ old('reason') }}</textarea>
                        @error('reason')<p id="permit-reason-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="permit-evidence" class="mb-1.5 block text-sm font-medium text-ink-950">Bukti pendukung <span class="font-normal text-muted">(opsional)</span></label>
                        <div class="flex min-h-11 items-center gap-3 rounded-lg border border-ink-950/15 bg-white px-3">
                            <label for="permit-evidence" class="shrink-0 cursor-pointer rounded-md border border-ink-950/15 bg-paper px-3 py-1.5 text-sm font-semibold text-ink-950 hover:bg-white">Pilih berkas</label>
                            <span class="min-w-0 truncate text-sm text-muted" x-text="fileName || 'Belum ada berkas dipilih'"></span>
                            <input id="permit-evidence" type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="sr-only"
                                aria-describedby="permit-evidence-help permit-evidence-error" @change="fileName = $event.target.files[0]?.name ?? ''">
                        </div>
                        <p id="permit-evidence-help" class="mt-1.5 text-xs text-muted">PDF, JPG, atau PNG, maksimal 5 MB.</p>
                        @error('evidence')<p id="permit-evidence-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="border-t border-ink-950/10 pt-5">
                        <button type="submit" :disabled="submitting"
                            class="min-h-11 w-full rounded-lg bg-ink-950 px-5 text-sm font-semibold text-white transition hover:bg-ink-800 disabled:cursor-not-allowed disabled:opacity-60">
                            <span x-show="!submitting" x-text="permitType === 'izin' ? 'Ajukan Izin' : 'Ajukan Sakit'"></span>
                            <span x-cloak x-show="submitting">Mengirim pengajuan&hellip;</span>
                        </button>
                        <p class="mt-2 text-center text-xs text-muted">Pengajuan yang sudah diproses tidak dapat diubah.</p>
                    </div>
                </form>
            @else
                <p class="mt-5 rounded-lg bg-paper p-4 text-sm text-muted">Pengajuan baru tidak dapat dibuat selama rentang pengajuan aktif mencakup hari ini.</p>
            @endunless
        </section>

        {{-- Riwayat izin dan sakit --}}
        <section aria-labelledby="judul-riwayat-izin" class="rounded-xl border border-ink-950/10 bg-white p-5 sm:p-6">
            <h2 id="judul-riwayat-izin" class="text-base font-semibold text-ink-950">Riwayat izin dan sakit</h2>

            @if ($permitRequests->isEmpty())
                <div class="mt-4 rounded-lg border border-dashed border-ink-950/20 px-4 py-10 text-center">
                    <p class="font-medium text-ink-950">Belum ada pengajuan izin atau sakit</p>
                    <p class="mt-1 text-sm text-muted">Pengajuan yang Anda kirim akan tampil di sini beserta statusnya.</p>
                </div>
            @else
                <ul class="mt-4 divide-y divide-ink-950/10">
                    @foreach ($permitRequests as $permit)
                        <li class="py-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-ink-950">{{ $permit->type === 'izin' ? 'Izin' : 'Sakit' }}</p>
                                    <p class="text-xs tabular-nums text-muted">{{ $permit->start_date->format('d-m-Y') }}{{ $permit->end_date->toDateString() !== $permit->start_date->toDateString() ? ' s.d. '.$permit->end_date->format('d-m-Y') : '' }}</p>
                                </div>
                                <p class="shrink-0 font-semibold {{ $permit->status === 'approved' ? 'text-teal-700' : ($permit->status === 'rejected' ? 'text-red-700' : 'text-ink-950') }}">{{ $permitStatusLabels[$permit->status] ?? $permit->status }}</p>
                            </div>
                            <p class="mt-2 break-words text-ink-800">{{ $permit->reason }}</p>
                            <p class="mt-1 text-xs text-muted">Diajukan {{ $permit->created_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') }} · Reviewer: {{ $permit->reviewer?->name ?? '-' }}</p>
                            @if ($permit->review_note)
                                <p class="mt-1 break-words text-xs text-muted">Catatan: {{ $permit->review_note }}</p>
                            @endif
                            @if ($permit->evidence_path)
                                <a href="{{ route('student.attendance.permits.evidence', $permit) }}" class="mt-1 inline-flex min-h-11 items-center text-xs font-semibold text-teal-700 hover:underline">Unduh bukti<span class="sr-only"> pengajuan {{ $permit->start_date->format('d-m-Y') }}</span></a>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($permitRequests->hasPages())
                    <div class="mt-4">{{ $permitRequests->fragment('izin-sakit')->links() }}</div>
                @endif
            @endif

            @if ($permitDays->isNotEmpty())
                <div class="mt-6 border-t border-ink-950/10 pt-5">
                    <h3 class="text-sm font-semibold text-ink-950">Hari izin atau sakit yang disetujui</h3>
                    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($permitDays as $day)
                            <li class="rounded-lg border border-ink-950/10 px-3 py-2 text-sm">
                                <span class="font-semibold text-ink-950">{{ $day['type'] === 'izin' ? 'Izin' : 'Sakit' }}</span>
                                <span class="tabular-nums text-muted"> · {{ $day['attendance_date']->format('d-m-Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection