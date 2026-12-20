@extends(\Illuminate\Support\Facades\Gate::allows('manage-users') ? 'layouts.admin' : 'layouts.wali')

@section('title', 'Profil siswa | PKL BEDEH')
@section('title-short', 'Profil siswa')

@section('breadcrumb')
    <span>Profil siswa</span>
@endsection

@section('content')
    <div class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold tracking-tight">Profil siswa</h1>
        </header>

        <section class="rounded-xl border border-ink-950/10 bg-white p-6">
            <dl class="grid gap-5 text-sm sm:grid-cols-3">
                <div><dt class="text-muted">Nama</dt><dd class="mt-1 font-medium">{{ $student->name }}</dd></div>
                <div><dt class="text-muted">NIS</dt><dd class="mt-1 font-medium tabular-nums">{{ $profile?->nis ?? $student->nis }}</dd></div>
                <div><dt class="text-muted">Status</dt><dd class="mt-1 font-medium">{{ $student->is_active ? 'Aktif' : 'Belum aktif' }}</dd></div>
            </dl>
        </section>

        <section>
            <x-effective-schedule :schedule="$effectiveSchedule" title="Jadwal PKL" />
        </section>
    </div>
@endsection