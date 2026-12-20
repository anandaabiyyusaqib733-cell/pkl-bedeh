@extends('layouts.wali')

@section('title', 'Siswa binaan | PKL BEDEH')
@section('title-short', 'Siswa binaan')

@section('breadcrumb')
    <span>Kelas saya</span> <span aria-hidden="true">/</span> <span class="text-ink-950">Siswa binaan</span>
@endsection

@section('content')
    <div class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold tracking-tight">Siswa binaan</h1>
            <p class="mt-1 text-sm text-muted">{{ $schoolClass->name }}</p>
        </header>

        <div class="overflow-hidden rounded-xl border border-ink-950/10 bg-white">
            @forelse ($profiles as $profile)
                <div class="grid gap-3 border-b border-ink-950/10 px-4 py-4 last:border-b-0">
                    <a class="flex items-center justify-between gap-3 rounded-md text-sm" href="{{ route('students.show', $profile->user) }}">
                        <span class="font-medium">{{ $profile->user->name }}</span>
                        <span class="tabular-nums text-muted">{{ $profile->nis }}</span>
                    </a>
                    <details class="text-sm">
                        <summary class="cursor-pointer font-medium text-ink-800">Jadwal efektif &middot; {{ $profile->effective_schedule['source_label'] }}</summary>
                        <div class="mt-3">
                            <x-effective-schedule :schedule="$profile->effective_schedule" title="Jadwal PKL" />
                        </div>
                    </details>
                </div>
            @empty
                <div class="px-4 py-10 text-center">
                    <p class="text-sm font-medium">Belum ada siswa di kelas ini</p>
                    <p class="mt-1 text-sm text-muted">Siswa akan tampil di sini setelah ditetapkan ke kelas Anda.</p>
                </div>
            @endforelse
        </div>

        <div>{{ $profiles->links() }}</div>
    </div>
@endsection