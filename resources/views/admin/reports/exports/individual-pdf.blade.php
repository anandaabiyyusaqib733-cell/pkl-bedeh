<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 26px 30px 44px; }
        body { color: #17212b; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.45; }
        .header { border-bottom: 2px solid #102b46; padding-bottom: 8px; margin-bottom: 12px; }
        .school { font-size: 9px; font-weight: bold; color: #0e9185; text-transform: uppercase; letter-spacing: .4px; }
        h1 { font-size: 15px; margin: 3px 0 2px; color: #102b46; }
        .meta { color: #617080; font-size: 8.5px; }
        h2 { font-size: 10px; color: #102b46; margin: 14px 0 5px; padding-bottom: 3px; border-bottom: 1px solid #d5dce1; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #d5dce1; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f0f4f6; font-weight: bold; color: #102b46; }
        .kv td:first-child { width: 27%; color: #617080; background: #fafbfc; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .muted { color: #617080; }
        .note { margin-top: 5px; color: #617080; font-size: 8px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .avoid-break { page-break-inside: avoid; }
        .footer { position: fixed; bottom: -30px; left: 0; right: 0; color: #617080; font-size: 7.5px; text-align: center; border-top: 1px solid #d5dce1; padding-top: 4px; }
        .page:before { content: counter(page); }
    </style>
</head>
<body>
    <div class="header">
        <p class="school">SMK Negeri 20 Jakarta</p>
        <h1>Laporan Individual Praktik Kerja Lapangan</h1>
        <p class="meta">Tahun ajaran {{ $report['placement']?->academicYear?->name ?? $report['academic_year']?->name ?? 'Belum tersedia' }} &middot; Disusun dari data yang tercatat pada PKL BEDEH</p>
    </div>

    <div class="avoid-break">
        <h2>Identitas siswa</h2>
        <table class="kv">
            <tbody>
                <tr><td>Nama lengkap</td><td>{{ $studentName }}</td></tr>
                <tr><td>NIS</td><td>{{ $report['student']->nis ?: 'Belum tersedia' }}</td></tr>
                <tr><td>NISN</td><td>{{ $report['student']->nisn ?: 'Belum tersedia' }}</td></tr>
                <tr><td>Kelas</td><td>{{ $report['student']->schoolClass?->name ?? 'Belum tersedia' }}</td></tr>
                <tr><td>Program keahlian</td><td>{{ $report['student']->schoolClass?->program_keahlian ?: 'Belum diisi' }}</td></tr>
                <tr><td>Wali kelas</td><td>{{ $report['student']->schoolClass?->wali?->name ?? 'Belum tersedia' }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="avoid-break">
        <h2>Informasi penempatan PKL</h2>
        <table class="kv">
            <tbody>
                <tr><td>Perusahaan</td><td>{{ $report['placement']?->company?->name ?? 'Belum tersedia' }}</td></tr>
                <tr><td>Alamat perusahaan</td><td>{{ $report['placement']?->company?->address ?: 'Belum tersedia' }}</td></tr>
                <tr><td>Periode PKL</td><td>{{ $report['placement']?->starts_on?->format('d-m-Y') ?? '-' }} s.d. {{ $report['placement']?->ends_on?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><td>Status penempatan</td><td>{{ ['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$report['placement']?->status ?? ''] ?? 'Belum tersedia' }}</td></tr>
                <tr><td>Pembimbing sekolah</td><td>{{ $report['placement']?->schoolAdvisor?->full_name ?? 'Belum tersedia' }}</td></tr>
                <tr><td>Pembimbing industri</td><td>{{ $report['placement']?->industrial_supervisor_name ?: 'Belum tersedia' }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="avoid-break">
        <h2>Rekapitulasi presensi</h2>
        <table>
            <tbody>
                <tr>
                    <td>Total hari tercatat</td><td class="num">{{ $report['attendance_summary']['total_days'] }}</td>
                    <td>Check-in</td><td class="num">{{ $report['attendance_summary']['checked_in'] }}</td>
                    <td>Presensi lengkap</td><td class="num">{{ $report['attendance_summary']['completed'] }}</td>
                </tr>
                <tr>
                    <td>Total check-in</td><td class="num">{{ $report['attendance_summary']['check_ins'] }}</td>
                    <td>Total check-out</td><td class="num">{{ $report['attendance_summary']['check_outs'] }}</td>
                    <td>Koreksi menunggu</td><td class="num">{{ $report['attendance_summary']['pending_corrections'] }}</td>
                </tr>
                <tr>
                    <td>Izin disetujui</td><td class="num">{{ $report['attendance_summary']['permit_izin'] }}</td>
                    <td>Sakit disetujui</td><td class="num">{{ $report['attendance_summary']['permit_sakit'] }}</td>
                    <td></td><td></td>
                </tr>
            </tbody>
        </table>
        <p class="note">Hari izin dan sakit dihitung hanya dari pengajuan yang disetujui. Permintaan koreksi dihitung terpisah dari catatan presensi.</p>
    </div>

    <h2>Izin/sakit disetujui</h2>
    <table>
        <thead>
            <tr><th style="width:22%">Tanggal</th><th style="width:20%">Kategori</th><th>Rentang pengajuan</th></tr>
        </thead>
        <tbody>
            @forelse ($report['permit_days'] as $day)
                <tr>
                    <td>{{ $day['attendance_date']->format('d-m-Y') }}</td>
                    <td>{{ $day['type'] === 'izin' ? 'Izin' : 'Sakit' }}</td>
                    <td>{{ $day['permit']->start_date->format('d-m-Y') }} – {{ $day['permit']->end_date->format('d-m-Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada izin atau sakit disetujui pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="avoid-break">
        <h2>Rekapitulasi jurnal</h2>
        <table>
            <tbody>
                <tr>
                    <td>Total</td><td class="num">{{ $report['journal_summary']['total'] }}</td>
                    <td>Draft</td><td class="num">{{ $report['journal_summary']['draft'] }}</td>
                    <td>Submitted</td><td class="num">{{ $report['journal_summary']['submitted'] }}</td>
                </tr>
                <tr>
                    <td>Under Review</td><td class="num">{{ $report['journal_summary']['under_review'] }}</td>
                    <td>Revision Required</td><td class="num">{{ $report['journal_summary']['revision_required'] }}</td>
                    <td>Approved</td><td class="num">{{ $report['journal_summary']['approved'] }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <h2>Riwayat jurnal kegiatan</h2>
    <table>
        <thead>
            <tr><th style="width:17%">Tanggal kegiatan</th><th>Judul kegiatan</th><th style="width:20%">Status</th><th style="width:21%">Terakhir diperbarui</th></tr>
        </thead>
        <tbody>
            @forelse ($journals as $journal)
                <tr>
                    <td class="nowrap">{{ $journal->activity_date?->format('d-m-Y') }}</td>
                    <td>{{ $journal->title }}</td>
                    <td>{{ \App\Modules\Journal\Models\StudentJournal::STATUS_LABELS[$journal->status] ?? $journal->status }}</td>
                    <td class="nowrap">{{ $journal->updated_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Belum ada jurnal kegiatan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="note">Indikator ketersediaan data hanya menunjukkan apakah data tercatat. Bukan penilaian kelengkapan atau pengesahan laporan PKL.</p>

    <div class="footer">Dibuat {{ $generatedAt->format('d-m-Y H:i') }} WIB &middot; Sumber: data PKL BEDEH &middot; Halaman <span class="page"></span></div>
</body>
</html>