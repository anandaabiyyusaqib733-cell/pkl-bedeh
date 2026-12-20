<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#102b46">
        <meta name="description" content="PKL BEDEH, sistem monitoring Praktik Kerja Lapangan SMK Negeri 20 Jakarta.">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}">
        <title>{{ config('app.name') }} &mdash; SMK Negeri 20 Jakarta</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-paper font-sans text-ink-950 antialiased">

        <header x-data="{ open: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 8"
                :class="scrolled ? 'border-ink-950/10 bg-paper/85 backdrop-blur' : 'border-transparent bg-paper'"
                class="sticky top-0 z-40 border-b transition">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4 sm:px-10">
                <a class="flex items-center gap-3" href="/" aria-label="PKL BEDEH &mdash; Beranda">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white shadow-sm ring-1 ring-ink-950/10">
                        <img src="{{ asset('images/pkl-bedeh-mark.svg') }}" alt="" aria-hidden="true" class="h-10 w-10">
                    </span>
                    <span class="leading-tight">
                        <span class="block text-lg font-extrabold tracking-tight">PKL <span class="text-teal-600">BEDEH</span></span>
                        <span class="mt-0.5 block text-[11px] font-medium tracking-widest text-muted">MONITORING PKL</span>
                    </span>
                </a>

                <nav class="hidden items-center gap-8 text-sm font-medium text-ink-800 md:flex" aria-label="Navigasi utama">
                    <a class="transition hover:text-teal-600" href="#tentang">Tentang</a>
                    <a class="transition hover:text-teal-600" href="#fitur">Fitur</a>
                    <a class="transition hover:text-teal-600" href="#kelas">Kelas</a>
                    <a href="{{ route('login') }}" class="inline-flex min-h-10 items-center rounded-lg bg-ink-950 px-4 text-white transition hover:bg-ink-800">Masuk</a>
                </nav>

                <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-ink-950/10 bg-white md:hidden"
                        @click="open = !open" :aria-expanded="open" aria-label="Buka menu">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path x-show="!open" d="M4 7h16M4 12h16M4 17h16"/><path x-show="open" x-cloak d="M6 6l12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>
            <nav x-show="open" x-cloak x-transition class="border-t border-ink-950/10 bg-paper px-6 pb-5 pt-3 md:hidden" aria-label="Navigasi seluler">
                <div class="flex flex-col gap-1 text-sm font-medium text-ink-800">
                    <a class="rounded-lg px-3 py-3 hover:bg-white" href="#tentang" @click="open = false">Tentang</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-white" href="#fitur" @click="open = false">Fitur</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-white" href="#kelas" @click="open = false">Kelas</a>
                    <a href="{{ route('login') }}" class="mt-2 inline-flex min-h-11 items-center justify-center rounded-lg bg-ink-950 text-white">Masuk ke portal</a>
                </div>
            </nav>
        </header>

        <main>
            <section class="relative overflow-hidden">
                <div class="pointer-events-none absolute -right-40 -top-32 h-[28rem] w-[28rem] rounded-full bg-teal-500/10 blur-3xl" aria-hidden="true"></div>
                <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-6 pb-16 pt-10 sm:px-10 lg:grid-cols-[5fr_7fr] lg:gap-14 lg:pb-24 lg:pt-16">
                    <div>
                        <p class="rise inline-flex items-center gap-2 rounded-full border border-teal-600/20 bg-white px-3.5 py-1.5 text-xs font-semibold text-teal-600">
                            <span class="h-1.5 w-1.5 rounded-full bg-teal-500"></span> Portal Praktik Kerja Lapangan
                        </p>
                        <h1 class="rise mt-6 text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl xl:text-6xl" style="--d:.08s">
                            Praktik kerja lapangan, <span class="text-teal-600">lebih terarah.</span>
                        </h1>
                        <p class="rise mt-6 max-w-lg text-base leading-7 text-muted sm:text-lg sm:leading-8" style="--d:.16s">
                            PKL BEDEH adalah ruang kerja digital untuk memantau kegiatan Praktik Kerja Lapangan di SMK Negeri 20 Jakarta, dari data siswa hingga penempatan di tempat praktik.
                        </p>
                        <div class="rise mt-8 flex flex-col gap-3 sm:flex-row sm:items-center" style="--d:.24s">
                            <a href="{{ route('login') }}" class="group inline-flex min-h-12 items-center justify-center gap-2 rounded-lg bg-ink-950 px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-ink-800">
                                Masuk ke portal
                                <svg class="h-4 w-4 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            <a href="#tentang" class="inline-flex min-h-12 items-center justify-center rounded-lg px-4 text-sm font-semibold text-ink-800 transition hover:text-teal-600">Kenali PKL BEDEH</a>
                        </div>
                        <dl class="rise mt-10 flex flex-wrap gap-x-8 gap-y-3 border-t border-ink-950/10 pt-6 text-sm" style="--d:.32s">
                            <div><dt class="text-xs text-muted">Sekolah</dt><dd class="font-semibold">SMK Negeri 20 Jakarta</dd></div>
                            <div><dt class="text-xs text-muted">Kelas</dt><dd class="font-semibold">XII Bisnis Digital</dd></div>
                        </dl>
                    </div>

                    <figure class="rise relative" style="--d:.2s">
                        <div class="absolute -bottom-4 -left-4 hidden h-full w-full rounded-3xl bg-teal-500/15 sm:block" aria-hidden="true"></div>
                        <div class="relative overflow-hidden rounded-3xl bg-white shadow-xl shadow-ink-950/10 ring-1 ring-ink-950/10">
                            <div class="flex aspect-video w-full items-center justify-center bg-gradient-to-br from-teal-50 via-white to-slate-100 p-8">
                                <div class="grid h-32 w-32 place-items-center rounded-3xl bg-white shadow-lg ring-1 ring-ink-950/10">
                                    <img src="{{ asset('images/pkl-bedeh-mark.svg') }}" alt="" aria-hidden="true" class="h-20 w-20">
                                </div>
                            </div>
                            <figcaption class="flex items-center justify-between gap-4 border-t border-ink-950/10 bg-white px-5 py-3.5 text-sm">
                                <span class="font-semibold">Praktik Kerja Lapangan</span>
                                <span class="text-muted">SMK Negeri 20 Jakarta</span>
                            </figcaption>
                        </div>
                    </figure>
                </div>
            </section>

            <section id="tentang" class="scroll-mt-20 border-y border-ink-950/10 bg-white">
                <div class="reveal mx-auto grid max-w-7xl gap-8 px-6 py-16 sm:px-10 lg:grid-cols-2 lg:gap-16 lg:py-24">
                    <div>
                        <p class="text-sm font-semibold text-teal-600">Tentang platform</p>
                        <h2 class="mt-3 text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">Satu tempat untuk memantau seluruh proses PKL.</h2>
                    </div>
                    <p class="text-base leading-8 text-muted sm:text-lg">
                        PKL BEDEH membantu sekolah mengelola data siswa, tempat praktik, penempatan, dan jadwal dalam satu sistem. Admin, wali kelas, dan siswa masuk melalui portal dengan peran masing-masing.
                    </p>
                </div>
            </section>

            <section id="fitur" class="scroll-mt-20">
                <div class="mx-auto max-w-7xl px-6 py-16 sm:px-10 lg:py-24">
                    <div class="reveal max-w-2xl">
                        <p class="text-sm font-semibold text-teal-600">Fitur utama</p>
                        <h2 class="mt-3 text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">Dirancang untuk kebutuhan PKL di sekolah.</h2>
                    </div>
                    @php
                        $features = [
                            ['Data siswa & kelas', 'Kelola data siswa dan kelas, termasuk impor data siswa secara massal.'],
                            ['Penempatan PKL', 'Catat penempatan setiap siswa di tempat praktik secara terstruktur.'],
                            ['Data perusahaan', 'Simpan informasi mitra tempat praktik dan jadwal operasionalnya.'],
                            ['Jadwal PKL', 'Atur jadwal untuk siswa maupun perusahaan dalam satu alur kerja.'],
                            ['Pembimbing sekolah', 'Lihat pembimbing sekolah dan siswa yang berada dalam bimbingannya.'],
                            ['Akses sesuai peran', 'Admin, wali kelas, dan siswa memperoleh tampilan sesuai kebutuhannya.'],
                        ];
                    @endphp
                    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($features as $i => [$title, $text])
                            <article class="reveal group rounded-2xl border border-ink-950/10 bg-white p-6 transition hover:-translate-y-1 hover:border-teal-600/40 hover:shadow-lg hover:shadow-ink-950/5" style="--d: {{ $i * 0.06 }}s">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-ink-950 text-sm font-semibold text-white transition group-hover:bg-teal-600">{{ $i + 1 }}</span>
                                <h3 class="mt-5 text-lg font-semibold">{{ $title }}</h3>
                                <p class="mt-2 text-sm leading-6 text-muted">{{ $text }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <section id="kelas" class="scroll-mt-20 px-6 pb-16 sm:px-10 lg:pb-24">
                <div class="reveal relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-ink-950 px-7 py-14 text-white sm:px-14 lg:px-20">
                    <div class="pointer-events-none absolute -bottom-24 -right-16 h-72 w-72 rounded-full bg-teal-500/20 blur-3xl" aria-hidden="true"></div>
                    <div class="relative grid items-center gap-8 lg:grid-cols-[1fr_auto]">
                        <div class="max-w-2xl">
                            <p class="text-sm font-semibold text-teal-500">Kelas XII Bisnis Digital</p>
                            <h2 class="mt-3 text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">Siap memulai PKL dengan lebih tertata?</h2>
                            <p class="mt-4 text-base leading-7 text-white/70">Masuk ke portal untuk melihat data PKL sesuai peran Anda.</p>
                        </div>
                        <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-white px-6 text-sm font-semibold text-ink-950 transition hover:bg-paper">Masuk ke portal</a>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-ink-950/10">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-6 py-6 text-sm text-muted sm:flex-row sm:items-center sm:justify-between sm:px-10">
                <p>&copy; {{ date('Y') }} SMK Negeri 20 Jakarta</p>
                <p>Dibuat untuk mendukung Praktik Kerja Lapangan.</p>
                <x-developer-watermark />
            </div>
        </footer>
    </body>
</html>