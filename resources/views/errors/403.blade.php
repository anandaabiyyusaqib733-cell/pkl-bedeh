<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Akses Ditolak — PKL BEDEH</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="grid min-h-screen place-items-center bg-paper px-6 font-sans text-ink-950">
        <main class="max-w-md text-center">
            <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">403</p>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight">Akses ditolak</h1>
            <p class="mt-3 text-sm leading-6 text-muted">Anda tidak memiliki kewenangan untuk membuka halaman ini.</p>
            <form class="mt-6" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-lg border border-ink-950/15 bg-white px-4 py-2.5 text-sm font-semibold" type="submit">Logout</button>
            </form>
        </main>
    </body>
</html>
