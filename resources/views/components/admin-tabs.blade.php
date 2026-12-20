@props(['label', 'tabs'])

<nav aria-label="Navigasi {{ $label }}" class="mb-6 overflow-x-auto">
    <div class="flex min-w-max gap-6 border-b border-ink-950/10">
        @foreach ($tabs as $tab)
            @php
                $active = request()->routeIs(...$tab['active']);
                $query = ($tab['preserve_query'] ?? false) ? request()->except('page') : [];
            @endphp
            <a href="{{ route($tab['route'], $query) }}"
                @if ($active) aria-current="page" @endif
                class="border-b-2 px-1 pb-3 text-sm font-semibold transition {{ $active ? 'border-ink-950 text-ink-950' : 'border-transparent text-muted hover:border-ink-950/20 hover:text-ink-950' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
</nav>
