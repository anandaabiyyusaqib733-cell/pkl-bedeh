@php
    $role = config('navigation.'.$navKey);
    $authUser = request()->user();
    $activeDomain = null;
    $initials = collect(preg_split('/\s+/', trim((string) $authUser?->name)))
        ->filter()->take(2)
        ->map(fn (string $w): string => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: '?';

    if ($navKey === 'admin') {
        foreach ($role['domains'] ?? [] as $domain) {
            if (request()->routeIs(...$domain['routes'])) {
                $activeDomain = $domain;
                break;
            }
        }
    }

    $itemBase = 'group flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102b46">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PKL BEDEH')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-paper font-sans text-ink-950 antialiased">
<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 rounded-lg bg-ink-950 px-4 py-2 text-sm font-semibold text-white">Lewati ke konten</a>

<div x-data="navShell()" @keydown.escape.window="if (open) close()"
     class="min-h-dvh lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">

    <aside id="sidebar" x-ref="sidebar"
           :class="open ? 'translate-x-0 shadow-xl' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-ink-950/10 bg-white transition-transform duration-200 motion-reduce:transition-none lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0 lg:shadow-none"
           aria-label="Navigasi utama">

        {{-- Identitas aplikasi --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-ink-950/10 px-5">
            <a href="{{ route($role['home']) }}" class="flex min-w-0 items-center gap-2.5 rounded-lg">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white shadow-sm ring-1 ring-ink-950/10">
                    <img src="{{ asset('images/pkl-bedeh-mark.svg') }}" alt="" aria-hidden="true" class="h-8 w-8">
                </span>
                <span class="min-w-0 leading-tight">
                    <span class="block text-[15px] font-extrabold tracking-tight">PKL <span class="text-teal-600">BEDEH</span></span>
                    <span class="block truncate text-xs text-muted">SMK Negeri 20 Jakarta</span>
                </span>
            </a>
            <button type="button" @click="close()" aria-label="Tutup menu"
                    class="-mr-2 grid h-11 w-11 place-items-center rounded-lg text-ink-800 transition-colors hover:bg-paper lg:hidden">
                <x-nav-icon name="x" />
            </button>
        </div>

        {{-- Navigasi --}}
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Navigasi {{ $role['label'] }}">
            @foreach ($role['sections'] as $section)
                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $section['label'] }}</p>
                    <div class="space-y-0.5">
                        @foreach ($section['items'] as $item)
                            @if (isset($item['children']))
                                @php
                                    $hasActiveChild = collect($item['children'])
                                        ->contains(fn (array $child): bool => request()->routeIs(...$child['active']));
                                @endphp
                                <div x-data="{ expanded: {{ $hasActiveChild ? 'true' : 'false' }} }">
                                    <button type="button"
                                            @click="expanded = !expanded"
                                            :aria-expanded="expanded.toString()"
                                            aria-controls="{{ $item['id'] }}"
                                            class="{{ $itemBase }} w-full text-left {{ $hasActiveChild ? 'text-ink-950' : 'text-ink-800 hover:bg-paper hover:text-ink-950' }}">
                                        <x-nav-icon :name="$item['icon']" class="h-[18px] w-[18px] shrink-0 {{ $hasActiveChild ? 'text-teal-600' : 'text-muted group-hover:text-ink-950' }}" />
                                        <span class="flex-1 {{ $hasActiveChild ? 'font-semibold' : '' }}">{{ $item['label'] }}</span>
                                        <x-nav-icon name="chevron-down" class="h-4 w-4 shrink-0 text-muted transition-transform duration-200 motion-reduce:transition-none" ::class="expanded ? 'rotate-180' : ''" />
                                    </button>
                                    <div id="{{ $item['id'] }}" x-show="expanded" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 -translate-y-1"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100"
                                         x-transition:leave-end="opacity-0"
                                         class="mt-0.5 pb-1 pl-[1.4rem] motion-reduce:transition-none">
                                        <div class="space-y-0.5 border-l border-ink-950/10 pl-3">
                                            @foreach ($item['children'] as $child)
                                                @php $childActive = request()->routeIs(...$child['active']); @endphp
                                                <a href="{{ route($child['route']) }}"
                                                   @if ($childActive) aria-current="page" @endif
                                                   class="flex h-9 items-center rounded-lg px-3 text-[13px] font-medium transition-colors {{ $childActive ? 'bg-ink-950 text-white' : 'text-ink-800 hover:bg-paper hover:text-ink-950' }}">
                                                    {{ $child['label'] }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @else
                                @php $active = request()->routeIs(...$item['active']); @endphp
                                <a href="{{ route($item['route']) }}"
                                   @if ($active) aria-current="page" @endif
                                   class="{{ $itemBase }} {{ $active ? 'bg-ink-950 text-white' : 'text-ink-800 hover:bg-paper hover:text-ink-950' }}">
                                    <x-nav-icon :name="$item['icon']" class="h-[18px] w-[18px] shrink-0 {{ $active ? 'text-white' : 'text-muted group-hover:text-ink-950' }}" />
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Pengguna --}}
        <div class="shrink-0 border-t border-ink-950/10 p-3">
            <div class="flex items-center gap-3 px-2 py-2">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-paper text-xs font-semibold text-ink-950 ring-1 ring-ink-950/10" aria-hidden="true">{{ $initials }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ $authUser?->name }}</p>
                    <p class="text-xs text-muted">{{ $role['label'] }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-1" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <button type="submit" :disabled="loading"
                        class="group flex h-10 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-ink-800 transition-colors hover:bg-paper hover:text-ink-950 disabled:cursor-wait disabled:opacity-70">
                    <x-nav-icon name="log-out" class="h-[18px] w-[18px] shrink-0 text-muted group-hover:text-ink-950" />
                    <span x-show="!loading">Logout</span>
                    <span x-cloak x-show="loading">Keluar&hellip;</span>
                </button>
            </form>
        </div>
    </aside>

    <div x-cloak x-show="open" @click="close()" class="fixed inset-0 z-30 bg-ink-950/30 lg:hidden" aria-hidden="true"></div>

    <div class="min-w-0 flex min-h-dvh flex-col">
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-ink-950/10 bg-white px-4 sm:px-6 lg:hidden">
            <button type="button" x-ref="toggle" @click="show()" :aria-expanded="open.toString()" aria-controls="sidebar"
                    class="inline-flex h-11 items-center gap-2 rounded-lg border border-ink-950/15 px-3 text-sm font-semibold transition-colors hover:bg-paper">
                <x-nav-icon name="menu" />
                Menu
            </button>
            <span class="flex min-w-0 items-center gap-2">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white shadow-sm ring-1 ring-ink-950/10">
                    <img src="{{ asset('images/pkl-bedeh-mark.svg') }}" alt="" aria-hidden="true" class="h-6 w-6">
                </span>
                <span class="truncate text-sm font-semibold">@yield('title-short', 'PKL BEDEH')</span>
            </span>
            <span class="w-20" aria-hidden="true"></span>
        </header>

        <main id="konten" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:py-10">
            @hasSection('breadcrumb')
                <nav aria-label="Breadcrumb" class="mb-4 text-sm text-muted">@yield('breadcrumb')</nav>
            @endif
            @if ($activeDomain)
                <x-admin-tabs :label="$activeDomain['label']" :tabs="$activeDomain['tabs']" />
            @endif
            @yield('content')
        </main>
        <footer class="border-t border-ink-950/10 bg-white px-4 py-3 text-right sm:px-6 lg:py-4" aria-label="Informasi pengembang">
            <div class="mx-auto max-w-6xl">
                <x-developer-watermark />
            </div>
        </footer>
    </div>
</div>
</body>
</html>