@extends('layouts.admin')

@section('title', 'Detail Siswa — PKL BEDEH')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('students.index') }}" class="text-sm font-semibold text-teal-700">Kembali ke data siswa</a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">{{ $student->full_name ?: $student->user->name }}</h1>
            <p class="mt-1 text-sm text-muted">Profil siswa dan penempatan PKL.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('students.schedule.edit', $student) }}" class="rounded-lg border border-ink-950/15 bg-white px-4 py-2.5 text-sm font-semibold">Jadwal individual</a>
            <a href="{{ route('students.edit', $student) }}" class="rounded-lg border border-ink-950/15 bg-white px-4 py-2.5 text-sm font-semibold">Edit data</a>
        </div>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-lg border border-teal-500/20 bg-teal-500/10 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
    @endif

    <div class="mt-6">
        <x-effective-schedule :schedule="$effectiveSchedule" title="Jadwal efektif siswa" />
    </div>

    <section class="mt-6">
        <h2 class="text-lg font-semibold">Profil siswa</h2>
        <dl class="mt-3 grid gap-4 border-y border-ink-950/10 py-5 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-muted">Nama lengkap</dt><dd class="mt-1 font-medium">{{ $student->full_name ?: $student->user->name }}</dd></div>
            <div><dt class="text-muted">NIS</dt><dd class="mt-1 font-medium">{{ $student->nis }}</dd></div>
            <div><dt class="text-muted">NISN</dt><dd class="mt-1 font-medium tabular-nums">{{ $student->nisn ?: '—' }}</dd></div>
            <div><dt class="text-muted">Kelas</dt><dd class="mt-1 font-medium">{{ $student->schoolClass?->name ?: '—' }}</dd></div>
            <div><dt class="text-muted">Status akun</dt><dd class="mt-1 font-medium">{{ $student->user->activated_at ? 'Sudah aktif' : 'Belum aktif' }}</dd></div>
            <div><dt class="text-muted">Tanggal aktivasi</dt><dd class="mt-1 font-medium">{{ $student->user->activated_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?: '—' }}</dd></div>
            <div><dt class="text-muted">Email</dt><dd class="mt-1 font-medium">{{ $student->email ?: '—' }}</dd></div>
            <div><dt class="text-muted">Telepon</dt><dd class="mt-1 font-medium">{{ $student->phone ?: '—' }}</dd></div>
            <div class="sm:col-span-2 lg:col-span-3"><dt class="text-muted">Alamat</dt><dd class="mt-1 font-medium">{{ $student->address ?: '—' }}</dd></div>
        </dl>
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-semibold">Penempatan PKL</h2>
        <div class="mt-3 overflow-x-auto border-y border-ink-950/10">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="border-b border-ink-950/10 text-muted">
                    <tr>
                        <th scope="col" class="px-3 py-3 font-medium">Perusahaan</th>
                        <th scope="col" class="px-3 py-3 font-medium">Alamat</th>
                        <th scope="col" class="px-3 py-3 font-medium">Guru pembimbing sekolah</th>
                        <th scope="col" class="px-3 py-3 font-medium">Periode</th>
                        <th scope="col" class="px-3 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($student->placements as $placement)
                        <tr class="border-b border-ink-950/5 last:border-0">
                            <td class="px-3 py-3 font-medium">{{ $placement->company->name }}</td>
                            <td class="px-3 py-3">{{ $placement->company->address ?: 'Tidak tersedia' }}</td>
                            <td class="px-3 py-3">{{ $placement->schoolAdvisor?->full_name ?: '—' }}</td>
                            <td class="px-3 py-3 whitespace-nowrap">{{ $placement->starts_on->format('d-m-Y') }} – {{ $placement->ends_on->format('d-m-Y') }}</td>
                            <td class="px-3 py-3">{{ $placement->status === 'active' ? 'Aktif' : $placement->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-8 text-center text-muted">Belum ada data penempatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
