@extends('layouts.admin')

@section('title', 'Guru Pembimbing Sekolah | PKL BEDEH')

@section('content')
    @php $max = max(1, (int) $advisors->getCollection()->max('active_students_count')); @endphp

    <header>
        <h1 class="text-2xl font-semibold tracking-tight">Guru pembimbing sekolah</h1>
        <p class="mt-1 max-w-2xl text-sm text-muted">Data ini terpisah dari pembimbing industri dan tidak memiliki akun login guru.</p>
    </header>

    <p class="mt-6 text-sm text-muted">{{ $advisors->total() }} guru pembimbing</p>

    @if ($advisors->isEmpty())
        <div class="mt-3 rounded-xl border border-dashed border-ink-950/20 bg-white px-6 py-14 text-center">
            <p class="font-semibold">Belum ada data guru pembimbing</p>
            <p class="mt-1 text-sm text-muted">Guru pembimbing akan tampil di sini setelah datanya tersedia.</p>
        </div>
    @else
        {{-- Tablet / desktop --}}
        <div class="mt-3 hidden overflow-hidden rounded-xl border border-ink-950/10 bg-white md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-ink-950/10 bg-paper text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Nama guru pembimbing</th>
                        <th scope="col" class="w-64 px-4 py-3 font-medium">Siswa dibimbing</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-950/5">
                    @foreach ($advisors as $advisor)
                        <tr class="transition hover:bg-paper/70">
                            <td class="px-4 py-3.5"><a href="{{ route('school-advisors.show', $advisor) }}" class="font-semibold hover:text-teal-700">{{ $advisor->full_name }}</a></td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="w-6 text-right font-semibold tabular-nums">{{ $advisor->active_students_count }}</span>
                                    <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-ink-950/5" aria-hidden="true"><span class="block h-full rounded-full bg-teal-500" style="width: {{ round($advisor->active_students_count / $max * 100) }}%"></span></span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right"><a class="whitespace-nowrap font-semibold text-teal-700 hover:underline" href="{{ route('school-advisors.show', $advisor) }}">Lihat siswa<span class="sr-only"> {{ $advisor->full_name }}</span> &rarr;</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile --}}
        <ul class="mt-3 grid gap-3 md:hidden">
            @foreach ($advisors as $advisor)
                <li>
                    <a href="{{ route('school-advisors.show', $advisor) }}" class="flex items-center justify-between gap-4 rounded-xl border border-ink-950/10 bg-white p-4 transition hover:bg-paper">
                        <span class="min-w-0">
                            <span class="block font-semibold">{{ $advisor->full_name }}</span>
                            <span class="mt-0.5 block text-sm text-muted"><span class="font-semibold tabular-nums text-ink-950">{{ $advisor->active_students_count }}</span> siswa dibimbing</span>
                        </span>
                        <span class="shrink-0 text-sm font-semibold text-teal-700">Lihat siswa &rarr;</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-5">{{ $advisors->links() }}</div>
@endsection
