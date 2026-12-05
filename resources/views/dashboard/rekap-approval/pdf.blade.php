<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $selected ? 'Rekap Approval Logbook Per Mahasiswa' : 'Rekap Approval Logbook Seluruh Mahasiswa Bimbingan' }}</title>
    <style>
        @page { margin: 36pt 40pt 64pt; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #172a36; }
        h1 { margin: 0 0 6pt; font-size: 19pt; text-transform: uppercase; }
        .report-header { border-bottom: 1.5pt solid #0d9488; padding-bottom: 10pt; margin-bottom: 10pt; }
        .subtitle { color: #475569; }
        p { margin: 3pt 0; }
        .metadata { color: #475569; margin-bottom: 16pt; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        th, td { padding: 8pt; border: 1px solid #cbd5e1; text-align: left; vertical-align: top; word-wrap: break-word; }
        th { background: #e9f3f4; font-size: 9pt; }
        tr { page-break-inside: avoid; }
        .number { text-align: center; }
        .approved { color: #166534; }
        .revisi { color: #9a3412; }
        .pending { color: #475569; }
        .activity { white-space: pre-wrap; }
        .identity { background: #e9f3f4; border: 1px solid #cbd5e1; padding: 8pt; margin: 8pt 0; }
        .placement-details { font-size: 8pt; color: #475569; margin-top: 3pt; }
        .watermark {
            position: fixed;
            bottom: -35pt;
            left: 0;
            right: 0;
            border-top: 1.5pt solid #0d9488;
            padding-top: 8pt;
            font-size: 8pt;
            line-height: 12pt;
            color: #475569;
        }
        .watermark strong {
            margin-right: 8pt;
            color: #0f766e;
            letter-spacing: 1pt;
        }
    </style>
</head>
<body>
    <footer class="watermark">
        <strong>SIGMAVO</strong> Rekap verifikasi logbook magang
    </footer>
    <header class="report-header">
        <h1>{{ $selected ? 'Rekap Approval Logbook Per Mahasiswa' : 'Rekap Approval Logbook Seluruh Mahasiswa Bimbingan' }}</h1>
        <p class="subtitle">
            {{ $selected ? 'Laporan Rekapitulasi Per Mahasiswa' : 'Laporan Rekapitulasi Keseluruhan' }}
            @if($academicPeriod)
                &mdash; Periode Akademik Aktif {{ $academicPeriod }}
            @endif
        </p>
    </header>
    <div class="metadata">
        <p><strong>{{ $roleLabel === 'Dosen' ? 'Dosen Pembimbing' : 'SPV Pembimbing' }}:</strong> {{ $pembimbing->name }}</p>
        @unless($selected)
            <p><strong>Total Bimbingan:</strong> {{ $studentCount }} mahasiswa</p>
        @endunless
        <p><strong>Program Studi:</strong> {{ $programNames ?: 'Belum tercatat' }}</p>
        <p><strong>Jumlah Baris Logbook:</strong> {{ $entries->count() }} aktivitas</p>
        @if($selected)
            <div class="identity">
                <strong>{{ $selected->name }}</strong>@if($selected->mahasiswaProfile?->nim) &middot; NIM {{ $selected->mahasiswaProfile->nim }}@endif
                @include('dashboard.rekap-approval.penempatan', ['assignments' => $placements->get($selected->id, collect())])
            </div>
        @endif
    </div>

    @if($entries->isEmpty())
        <p>Belum ada catatan logbook.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th class="number" style="width: 5%">No</th>
                    <th style="width: 12%">Tanggal</th>
                    <th style="width: 19%">Nama Mahasiswa</th>
                    <th style="width: 38%">Aktivitas</th>
                    <th style="width: 12%">Approval SPV</th>
                    <th style="width: 14%">Approval Dosen</th>
                </tr>
            </thead>
            <tbody>
                @foreach($entries as $entry)
                    <tr>
                        <td class="number">{{ $loop->iteration }}</td>
                        <td>{{ $entry->tanggal?->format('d/m/Y') ?? '—' }}</td>
                        <td>
                            <strong>{{ $entry->user?->name ?? '—' }}</strong>
                            @unless($selected)
                                @include('dashboard.rekap-approval.penempatan', ['assignments' => collect([$entry->pendaftaran])])
                            @endunless
                        </td>
                        <td class="activity">{{ $entry->uraian_kegiatan }}</td>
                        <td class="{{ $entry->status_spv }}">{{ $statusLabels[$entry->status_spv] ?? '—' }}</td>
                        <td class="{{ $entry->status_dosen }}">{{ $statusLabels[$entry->status_dosen] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
