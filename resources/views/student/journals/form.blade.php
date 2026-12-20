@extends('layouts.student')

@section('title', ($journal ? ($journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED ? 'Perbaiki' : 'Edit') : 'Tambah').' Jurnal | PKL BEDEH')

@section('content')
    @php
        $ideas = [
            'Membuat konten Instagram',
            'Desain promosi di Canva',
            'Mengelola toko marketplace',
            'Memotret produk',
            'Membalas chat pelanggan',
            'Menyusun jadwal posting',
        ];
    @endphp

    <style>
        .jf { max-width: 46rem; margin: 0 auto; color: #102B46; }
        .jf-back { display: inline-flex; align-items: center; gap: .35rem; min-height: 2.75rem; font-size: .875rem; font-weight: 600; color: #0B7A70; text-decoration: none; }
        .jf-back:hover { color: #09665E; }
        .jf-title { margin: .25rem 0 0; font-size: 1.75rem; line-height: 1.2; font-weight: 600; letter-spacing: -.01em; color: #102B46; }
        .jf-sub { margin: .5rem 0 0; font-size: .9rem; line-height: 1.5; color: #617080; }
        .jf-alert { margin-top: 1rem; padding: .875rem 1rem; border-radius: .75rem; font-size: .875rem; }
        .jf-alert-warn { background: #FFF7ED; border: 1px solid #FED7AA; color: #7C2D12; }
        .jf-alert-err { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }

        .jf-card { margin-top: 1.5rem; background: #fff; border: 1px solid rgba(16,43,70,.1); border-radius: 1rem; }
        .jf-sec { padding: 1.5rem; border-bottom: 1px solid rgba(16,43,70,.08); }
        .jf-sec:last-of-type { border-bottom: 0; }
        .jf-sec-head { display: flex; align-items: flex-start; gap: .75rem; }
        .jf-step { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 9999px; background: #102B46; color: #fff; font-size: .8rem; font-weight: 600; }
        .jf-h { margin: 0; font-size: 1rem; line-height: 1.75rem; font-weight: 600; color: #102B46; }
        .jf-hint { margin: .1rem 0 0; font-size: .85rem; line-height: 1.45; color: #617080; }
        .jf-tag { margin-left: auto; flex: none; padding: .15rem .55rem; border-radius: .4rem; background: #F5F7F8; font-size: .72rem; font-weight: 600; color: #617080; }
        .jf-body { margin-top: 1.1rem; }

        .jf-label { display: block; font-size: .875rem; font-weight: 600; color: #1B3D5B; }
        .jf-req { color: #DC2626; }
        .jf-input { display: block; width: 100%; box-sizing: border-box; margin-top: .45rem; padding: .75rem .9rem; font: inherit; font-size: .925rem; line-height: 1.5; color: #102B46; background: #fff; border: 1px solid rgba(16,43,70,.18); border-radius: .75rem; outline: none; transition: border-color .15s, box-shadow .15s; }
        .jf-input::placeholder { color: #8A97A5; }
        .jf-input:focus { border-color: #12A99B; box-shadow: 0 0 0 3px rgba(18,169,155,.2); }
        .jf-input.is-error { border-color: #DC2626; }
        textarea.jf-input { resize: vertical; min-height: 5.5rem; }
        .jf-note { margin: .4rem 0 0; font-size: .78rem; color: #617080; }
        .jf-error { margin: .4rem 0 0; font-size: .85rem; color: #B91C1C; }
        .jf-row { display: flex; align-items: baseline; justify-content: space-between; gap: .75rem; }
        .jf-count { font-size: .75rem; color: #617080; font-variant-numeric: tabular-nums; }
        .jf-field + .jf-field { margin-top: 1.25rem; }

        .jf-date { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .jf-daybadge { flex: none; width: 4.25rem; height: 4.25rem; border-radius: .9rem; background: #E6F6F4; color: #0B5F57; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1; }
        .jf-daybadge b { font-size: 1.6rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .jf-daybadge span { margin-top: .3rem; font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .jf-date-fields { flex: 1 1 14rem; min-width: 0; }
        .jf-date-fields .jf-input { max-width: 16rem; }
        .jf-dayline { margin: .5rem 0 0; min-height: 1.25rem; font-size: .9rem; font-weight: 600; color: #0B7A70; }

        .jf-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .75rem; align-items: center; }
        .jf-chips-label { font-size: .78rem; color: #617080; }
        .jf-chip { min-height: 2.25rem; padding: .3rem .8rem; font: inherit; font-size: .8rem; font-weight: 500; color: #1B3D5B; background: #F5F7F8; border: 1px solid rgba(16,43,70,.12); border-radius: 9999px; cursor: pointer; transition: background .15s, border-color .15s; }
        .jf-chip:hover { background: #E6F6F4; border-color: #12A99B; }

        .jf-two { display: grid; grid-template-columns: 1fr; gap: 1.25rem; }
        @media (min-width: 40rem) { .jf-two { grid-template-columns: 1fr 1fr; } }

        .jf-drop { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .35rem; padding: 1.75rem 1rem; text-align: center; background: #F5F7F8; border: 2px dashed rgba(16,43,70,.22); border-radius: .9rem; cursor: pointer; transition: border-color .15s, background .15s; }
        .jf-drop:hover, .jf-drop.is-drag { border-color: #12A99B; background: #E6F6F4; }
        .jf-drop:focus-within { outline: 2px solid #12A99B; outline-offset: 2px; }
        .jf-drop-icon { display: inline-flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 9999px; background: #fff; color: #0B7A70; border: 1px solid rgba(16,43,70,.1); }
        .jf-drop-icon svg { width: 1.3rem; height: 1.3rem; }
        .jf-drop strong { font-size: .925rem; color: #102B46; }
        .jf-drop small { font-size: .78rem; color: #617080; }
        .jf-file { max-width: 100%; margin-top: .5rem; padding: .25rem .65rem; border-radius: .4rem; background: #E6F6F4; color: #0B5F57; font-size: .85rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .jf-preview { display: block; max-width: 100%; max-height: 18rem; margin-top: .5rem; border: 1px solid rgba(16,43,70,.1); border-radius: .75rem; object-fit: contain; }
        .jf-link-btn { min-height: 2.75rem; padding: 0 .5rem; font: inherit; font-size: .85rem; font-weight: 600; color: #617080; background: none; border: 0; cursor: pointer; }
        .jf-link-btn:hover { color: #102B46; }
        .jf-cap { margin: 1rem 0 0; font-size: .78rem; font-weight: 600; color: #617080; }

        .jf-foot { display: flex; flex-direction: column; gap: 1rem; padding: 1.25rem 1.5rem; background: #F5F7F8; border-top: 1px solid rgba(16,43,70,.08); border-radius: 0 0 1rem 1rem; }
        .jf-progress { display: flex; align-items: center; gap: .75rem; font-size: .82rem; color: #617080; }
        .jf-bar { flex: none; width: 6rem; height: .4rem; border-radius: 9999px; background: rgba(16,43,70,.1); overflow: hidden; }
        .jf-bar i { display: block; height: 100%; background: #12A99B; border-radius: 9999px; transition: width .25s; }
        .jf-actions { display: flex; flex-direction: column-reverse; gap: .75rem; }
        .jf-btn { min-height: 3rem; padding: 0 1.4rem; font: inherit; font-size: .9rem; font-weight: 600; border-radius: .75rem; cursor: pointer; transition: background .15s, opacity .15s; }
        .jf-btn:focus-visible { outline: 2px solid #12A99B; outline-offset: 2px; }
        .jf-btn:disabled { cursor: wait; opacity: .6; }
        .jf-btn-secondary { color: #102B46; background: #fff; border: 1px solid rgba(16,43,70,.22); }
        .jf-btn-secondary:hover:not(:disabled) { background: #F5F7F8; }
        .jf-btn-primary { color: #fff; background: #0B7A70; border: 1px solid #0B7A70; }
        .jf-btn-primary:hover:not(:disabled) { background: #09665E; }
        @media (min-width: 40rem) {
            .jf-foot { flex-direction: row; align-items: center; justify-content: space-between; }
            .jf-actions { flex-direction: row; }
            .jf-sec { padding: 1.75rem; }
        }
    </style>

    <div class="jf">
        <a href="{{ $journal ? route('student.journals.show', $journal) : route('student.journals.index') }}" class="jf-back">
            <span aria-hidden="true">&larr;</span> Kembali
        </a>
        <h1 class="jf-title">{{ $journal ? ($journal->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED ? 'Perbaiki' : 'Edit') : 'Tambah' }} Jurnal</h1>
        <p class="jf-sub">Catat kegiatan PKL Anda dalam tiga bagian sesuai format sekolah: hari/tanggal, uraian pekerjaan, dan catatan.</p>

        @if ($journal?->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED)
            <div class="jf-alert jf-alert-warn">
                <p class="font-semibold">Jurnal ini memerlukan revisi. Perbarui isinya, lalu kirim ulang untuk ditinjau.</p>
                @if ($latestRevision?->note)
                    <p class="mt-2 whitespace-pre-line">{{ $latestRevision->note }}</p>
                @else
                    <p class="mt-2">Catatan revisi belum tersedia. Hubungi pemeriksa untuk meminta penjelasan.</p>
                @endif
            </div>
        @endif

        @error('journal')
            <p role="alert" class="jf-alert jf-alert-err">{{ $message }}</p>
        @enderror

        <form
            method="POST"
            enctype="multipart/form-data"
            action="{{ $journal ? route('student.journals.update', $journal) : route('student.journals.store') }}"
            class="jf-card"
            x-data="{
                date: @js(old('activity_date', $journal?->activity_date?->format('Y-m-d') ?? ($initialDate ?? ''))),
                title: @js(old('title', $journal?->title ?? '')),
                description: @js(old('description', $journal?->description ?? '')),
                previewUrl: null,
                fileName: '',
                dragging: false,
                submitting: false,
                intent: 'draft',
                get parsed() {
                    if (!this.date) return null;
                    const d = new Date(this.date + 'T00:00:00');
                    return isNaN(d) ? null : d;
                },
                get dayLabel() {
                    return this.parsed ? this.parsed.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : 'Pilih tanggal kegiatan';
                },
                get dayNum() { return this.parsed ? this.parsed.getDate() : '--'; },
                get monthShort() { return this.parsed ? this.parsed.toLocaleDateString('id-ID', { month: 'short' }) : '---'; },
                get hasTitle() { return this.title.trim() !== ''; },
                get filled() {
                    return [!!this.parsed, this.hasTitle, this.description.trim() !== ''].filter(Boolean).length;
                },
                pick(file) {
                    if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                    this.previewUrl = file ? URL.createObjectURL(file) : null;
                    this.fileName = file ? file.name : '';
                },
                drop(event) {
                    this.dragging = false;
                    if (!event.dataTransfer?.files?.length) return;
                    this.$refs.photo.files = event.dataTransfer.files;
                    this.pick(this.$refs.photo.files[0]);
                },
                clearPhoto() {
                    this.$refs.photo.value = '';
                    this.pick(null);
                }
            }"
            x-on:submit="intent = $event.submitter ? $event.submitter.value : 'draft'; submitting = true"
        >
            @csrf
            @if ($journal)
                @method('PUT')
            @endif
            <input type="hidden" name="_intent" x-bind:value="intent">

            {{-- 1. HARI / TANGGAL --}}
            <section class="jf-sec" aria-labelledby="jf-h-tanggal">
                <div class="jf-sec-head">
                    <span class="jf-step" aria-hidden="true">1</span>
                    <div>
                        <h2 id="jf-h-tanggal" class="jf-h">Hari / Tanggal</h2>
                        <p class="jf-hint">Pilih tanggal kegiatan PKL yang ingin dicatat.</p>
                    </div>
                </div>
                <div class="jf-body jf-date">
                    <div class="jf-daybadge" aria-hidden="true">
                        <b x-text="dayNum"></b>
                        <span x-text="monthShort"></span>
                    </div>
                    <div class="jf-date-fields">
                        <label for="activity_date" class="jf-label">Tanggal kegiatan <span class="jf-req" aria-hidden="true">*</span><span class="sr-only">wajib diisi</span></label>
                        <input
                            id="activity_date"
                            type="date"
                            name="activity_date"
                            required
                            x-model="date"
                            value="{{ old('activity_date', $journal?->activity_date?->format('Y-m-d') ?? ($initialDate ?? null)) }}"
                            aria-invalid="{{ $errors->has('activity_date') ? 'true' : 'false' }}"
                            aria-describedby="activity_date_day activity_date_error"
                            class="jf-input @error('activity_date') is-error @enderror"
                        >
                        <p id="activity_date_day" class="jf-dayline" x-text="dayLabel" aria-live="polite"></p>
                        @error('activity_date')
                            <p id="activity_date_error" role="alert" class="jf-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- 2. URAIAN PEKERJAAN --}}
            <section class="jf-sec" aria-labelledby="jf-h-uraian">
                <div class="jf-sec-head">
                    <span class="jf-step" aria-hidden="true">2</span>
                    <div>
                        <h2 id="jf-h-uraian" class="jf-h">Uraian pekerjaan</h2>
                        <p class="jf-hint">Bagian utama jurnal: apa yang Anda kerjakan hari ini.</p>
                    </div>
                </div>
                <div class="jf-body">
                    <div class="jf-field">
                        <label for="title" class="jf-label">Judul singkat <span class="jf-req" aria-hidden="true">*</span><span class="sr-only">wajib diisi</span></label>
                        <input
                            id="title"
                            name="title"
                            required
                            maxlength="160"
                            x-model="title"
                            value="{{ old('title', $journal?->title) }}"
                            placeholder="Contoh: Membuat konten promo Instagram"
                            aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}"
                            aria-describedby="title_help title_error"
                            class="jf-input @error('title') is-error @enderror"
                        >
                        <p id="title_help" class="jf-note">Satu baris agar jurnal mudah dikenali di daftar dan kalender.</p>
                        <div class="jf-chips" x-cloak x-show="!hasTitle">
                            <span class="jf-chips-label">Ide cepat:</span>
                            @foreach ($ideas as $idea)
                                <button type="button" class="jf-chip" x-on:click="title = @js($idea)">{{ $idea }}</button>
                            @endforeach
                        </div>
                        @error('title')
                            <p id="title_error" role="alert" class="jf-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="jf-field">
                        <div class="jf-row">
                            <label for="description" class="jf-label">Uraian pekerjaan <span class="jf-req" aria-hidden="true">*</span><span class="sr-only">wajib diisi</span></label>
                            <span class="jf-count" aria-hidden="true" x-text="description.length.toLocaleString('id-ID') + ' / 10.000'"></span>
                        </div>
                        <textarea
                            id="description"
                            name="description"
                            required
                            maxlength="10000"
                            rows="7"
                            x-model="description"
                            placeholder="Contoh: Membuat desain feed Instagram di Canva, menjadwalkan posting, lalu membalas pesan pelanggan di WhatsApp Business."
                            aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                            aria-describedby="description_error"
                            class="jf-input @error('description') is-error @enderror"
                        >{{ old('description', $journal?->description) }}</textarea>
                        @error('description')
                            <p id="description_error" role="alert" class="jf-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- 3. CATATAN --}}
            <section class="jf-sec" aria-labelledby="jf-h-catatan">
                <div class="jf-sec-head">
                    <span class="jf-step" aria-hidden="true">3</span>
                    <div>
                        <h2 id="jf-h-catatan" class="jf-h">Catatan</h2>
                        <p class="jf-hint">Hasil pekerjaan, pengalaman, kendala, atau hal penting lainnya.</p>
                    </div>
                    <span class="jf-tag">Opsional</span>
                </div>
                <div class="jf-body jf-two">
                    <div>
                        <label for="competencies" class="jf-label">Kompetensi atau pengalaman</label>
                        <textarea
                            id="competencies"
                            name="competencies"
                            maxlength="5000"
                            rows="4"
                            placeholder="Contoh: memahami cara menulis caption dan memilih hashtag."
                            aria-invalid="{{ $errors->has('competencies') ? 'true' : 'false' }}"
                            aria-describedby="competencies_error"
                            class="jf-input @error('competencies') is-error @enderror"
                        >{{ old('competencies', $journal?->competencies) }}</textarea>
                        @error('competencies')
                            <p id="competencies_error" role="alert" class="jf-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="obstacles" class="jf-label">Kendala yang dihadapi</label>
                        <textarea
                            id="obstacles"
                            name="obstacles"
                            maxlength="5000"
                            rows="4"
                            placeholder="Contoh: jangkauan postingan masih rendah, jam posting perlu diuji."
                            aria-invalid="{{ $errors->has('obstacles') ? 'true' : 'false' }}"
                            aria-describedby="obstacles_error"
                            class="jf-input @error('obstacles') is-error @enderror"
                        >{{ old('obstacles', $journal?->obstacles) }}</textarea>
                        @error('obstacles')
                            <p id="obstacles_error" role="alert" class="jf-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- 4. DOKUMENTASI --}}
            <section class="jf-sec" aria-labelledby="jf-h-foto">
                <div class="jf-sec-head">
                    <span class="jf-step" aria-hidden="true">4</span>
                    <div>
                        <h2 id="jf-h-foto" class="jf-h">Dokumentasi foto</h2>
                        <p class="jf-hint">Lampirkan foto kegiatan, misalnya tangkapan layar hasil desain atau foto di tempat PKL.</p>
                    </div>
                    <span class="jf-tag">Opsional</span>
                </div>
                <div class="jf-body">
                    <input
                        id="photo"
                        type="file"
                        name="photo"
                        x-ref="photo"
                        accept="image/jpeg,image/png,image/webp"
                        x-on:change="pick($event.target.files[0])"
                        aria-invalid="{{ $errors->has('photo') ? 'true' : 'false' }}"
                        aria-describedby="photo_help photo_error"
                        class="sr-only"
                    >
                    <label for="photo" class="jf-drop"
                        x-on:dragover.prevent="dragging = true"
                        x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="drop($event)"
                        x-bind:class="dragging ? 'is-drag' : ''">
                        <span class="jf-drop-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                        </span>
                        <strong>Pilih foto atau tarik ke sini</strong>
                        <small id="photo_help">JPG, PNG, atau WEBP; ukuran maksimal 5 MB.</small>
                        <span class="jf-file" x-cloak x-show="fileName" x-text="fileName"></span>
                    </label>

                    @error('photo')
                        <p id="photo_error" role="alert" class="jf-error">{{ $message }}</p>
                    @enderror

                    @if ($journal?->photo_path)
                        <div x-show="!previewUrl">
                            <p class="jf-cap">Foto tersimpan</p>
                            <img src="{{ route('student.journals.photo', $journal) }}" alt="Dokumentasi jurnal yang tersimpan" class="jf-preview">
                        </div>
                    @endif

                    <div x-cloak x-show="previewUrl">
                        <div class="jf-row" style="margin-top:1rem">
                            <p class="jf-cap" style="margin:0">Pratinjau foto baru</p>
                            <button type="button" class="jf-link-btn" x-on:click="clearPhoto()">Hapus pilihan</button>
                        </div>
                        <img x-bind:src="previewUrl" alt="Pratinjau dokumentasi baru" class="jf-preview">
                    </div>
                </div>
            </section>

            {{-- AKSI --}}
            <div class="jf-foot">
                <div class="jf-progress" aria-live="polite">
                    <span class="jf-bar" aria-hidden="true"><i x-bind:style="'width:' + (filled / 3 * 100) + '%'"></i></span>
                    <span x-text="filled + ' dari 3 isian wajib terisi'"></span>
                </div>
                <div class="jf-actions">
                    <button type="submit" value="draft" class="jf-btn jf-btn-secondary" x-bind:disabled="submitting">
                        <span x-show="!(submitting && intent === 'draft')">Simpan Draft</span>
                        <span x-cloak x-show="submitting && intent === 'draft'">Menyimpan...</span>
                    </button>
                    <button type="submit" value="submit" class="jf-btn jf-btn-primary" x-bind:disabled="submitting">
                        <span x-show="!(submitting && intent === 'submit')">{{ $journal?->status === \App\Modules\Journal\Models\StudentJournal::STATUS_REVISION_REQUIRED ? 'Kirim Ulang' : 'Kirim Jurnal' }}</span>
                        <span x-cloak x-show="submitting && intent === 'submit'">Mengirim...</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection