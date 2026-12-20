@extends('layouts.admin')
@section('title','Import Siswa — PKL BEDEH')
@section('content')
<div class="max-w-3xl">
<div class="flex items-center justify-between"><h1 class="text-2xl font-semibold">Import data siswa</h1><a href="{{ route('students.index') }}" class="text-sm font-semibold">Kembali</a></div>
<p class="mt-2 text-sm text-muted">Unggah file .xlsx atau .xls maksimal 5 MB.</p>
<a href="{{ route('students.import.template') }}" class="mt-4 inline-block text-sm font-semibold text-teal-600">Unduh template Excel</a>
<form class="mt-5" method="POST" enctype="multipart/form-data" action="{{ route('students.import.store') }}">@csrf<input type="file" name="file" accept=".xlsx,.xls" required class="block w-full rounded-lg border border-ink-950/15 bg-white p-3 text-sm">@error('file')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror<button class="mt-4 w-full rounded-lg bg-ink-950 px-4 py-3 text-sm font-semibold text-white">Proses import</button></form>
@if(session('import_report'))@php($report=session('import_report'))<div class="mt-6 rounded-xl border border-ink-950/10 bg-white p-5"><p class="text-sm font-medium">{{ $report['success'] }} berhasil · {{ $report['failed'] }} gagal</p><div class="mt-3 divide-y">@foreach($report['rows'] as $row)<div class="py-2 text-sm"><span class="font-medium">Baris {{ $row['row'] }}:</span> {{ ucfirst($row['status']) }}@if($row['errors'])<span class="text-red-700"> — {{ implode('; ', $row['errors']) }}</span>@endif</div>@endforeach</div></div>@endif
</div>
@endsection
