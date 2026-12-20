<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#102b46">
        <meta name="referrer" content="no-referrer">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}">
        <title>@yield('title', 'PKL BEDEH')</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-dvh flex-col bg-paper font-sans text-ink-950 antialiased">
        <main class="mx-auto flex w-full max-w-md flex-1 items-center px-6 py-10">
            <section class="w-full">
                <a class="mb-8 flex items-center gap-3" href="/">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white shadow-sm ring-1 ring-ink-950/10">
                        <img src="{{ asset('images/pkl-bedeh-mark.svg') }}" alt="" aria-hidden="true" class="h-9 w-9">
                    </span>
                    <span>
                        <span class="block font-extrabold tracking-tight">PKL <span class="text-teal-600">BEDEH</span></span>
                        <span class="block text-xs text-muted">SMK Negeri 20 Jakarta</span>
                    </span>
                </a>
                @yield('content')
            </section>
        </main>
        <footer class="w-full border-t border-ink-950/10 bg-white px-6 py-4 text-right" aria-label="Informasi pengembang">
            <div class="mx-auto max-w-md">
                <x-developer-watermark />
            </div>
        </footer>
    </body>
</html>
