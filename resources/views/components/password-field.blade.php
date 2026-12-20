@props(['name', 'label', 'bag' => 'default', 'autocomplete' => 'off'])
@php
    $errorBag = $errors->getBag($bag);
    $hasError = $errorBag->has($name);
@endphp
<div x-data="{ visible: false }">
    <label for="{{ $name }}" class="mb-2 block text-sm font-medium">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" :type="visible ? 'text' : 'password'" autocomplete="{{ $autocomplete }}" required
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
            class="min-h-11 w-full rounded-lg border border-ink-950/15 py-2.5 pl-3.5 pr-20 text-sm">
        <button type="button" @click="visible = !visible" :aria-pressed="visible.toString()" class="absolute inset-y-0 right-0 min-h-11 px-3 text-sm font-semibold text-muted hover:text-ink-950">
            <span x-text="visible ? 'Sembunyikan' : 'Tampilkan'"></span>
        </button>
    </div>
    @if ($hasError)
        <p id="{{ $name }}-error" class="mt-1 text-sm text-red-700" role="alert">{{ $errorBag->first($name) }}</p>
    @endif
</div>