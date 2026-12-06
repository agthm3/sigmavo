<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $selected ? 'Rekap Approval Logbook Per Mahasiswa' : 'Rekap Approval Logbook Seluruh Mahasiswa Bimbingan' }}</title>
    <style>
        @page { margin: 34pt 36pt 56pt; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            line-height: 1.45;
            color: #1e293b;
            margin: 0;
        }
        p { margin: 0; }

        /* Header */
        .report-header {
            border-bottom: 2pt solid #0f766e;
            padding-bottom: 10pt;
            margin-bottom: 14pt;
        }
        .brand-row {
            margin-bottom: 6pt;
        }
        .brand-pill {
            display: inline-block;
            background: #0f766e;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 1pt;
            padding: 2.5pt 7pt;
            border-radius: 3pt;
            text-transform: uppercase;
        }
        .print-date {
            float: right;
            font-size: 8pt;
            color: #64748b;
            padding-top: 2pt;
        }
        h1 {
            margin: 0 0 3pt;
            font-size: 16pt;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: -0.2pt;
        }
        .subtitle {
            font-size: 9pt;
            color: #475569;
        }

        /* Metadata & Summary Cards */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12pt;
            background: #f8fafc;
            border: 1pt solid #e2e8f0;
        }
        .meta-table td {
            padding: 7pt 10pt;
            border: 1pt solid #e2e8f0;
            vertical-align: top;
            width: 50%;
        }
        .meta-label {
            font-size: 7.5pt;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            color: #64748b;
            font-weight: bold;
            margin-bottom: 2pt;
        }
        .meta-value {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
        }

        /* Student Identity Box */
        .identity-box {
            background: #f0fdfa;
            border: 1pt solid #99f6e4;
            border-left: 3.5pt solid #0f766e;
            padding: 8pt 10pt;
            margin-bottom: 12pt;
        }
        .identity-name {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0f172a;
        }
        .identity-nim {
            font-size: 9pt;
            color: #0f766e;
            font-weight: normal;
        }
        .placement-details {
            font-size: 8pt;
            color: #475569;
            margin-top: 3pt;
        }

        /* Stats Strip */
        .stats-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14pt;
        }
        .stats-table td {
            width: 25%;
            padding: 6pt 8pt;
            border: 1pt solid #e2e8f0;
            background: #ffffff;
            text-align: center;
        }
        .stat-num {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
        }
        .stat-num.approved { color: #15803d; }
        .stat-num.revisi { color: #c2410c; }
        .stat-num.pending { color: #475569; }
        .stat-label {
            font-size: 7.5pt;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            margin-top: 1pt;
        }

        /* Main Data Table */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            margin-bottom: 6pt;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table th {
            background: #0f766e;
            color: #ffffff;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            padding: 7pt 6pt;
            border: 1pt solid #0f766e;
            text-align: left;
            vertical-align: middle;
        }
        .data-table th.number {
            text-align: center;
        }
        .data-table td {
            padding: 6.5pt 6pt;
            border: 1pt solid #e2e8f0;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
            font-size: 8.5pt;
        }
        .data-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .number {
            text-align: center !important;
            color: #64748b;
            font-weight: bold;
        }
        .date-cell {
            white-space: nowrap;
            color: #334155;
        }
        .student-name {
            font-weight: bold;
            color: #0f172a;
        }
        .activity {
            white-space: pre-wrap;
            color: #1e293b;
        }

        /* Status Badges */
        .badge {
            display: inline-block;
            padding: 2pt 5pt;
            border-radius: 3pt;
            font-size: 7.5pt;
            font-weight: bold;
            text-align: center;
        }
        .badge.approved {
            background: #dcfce7;
            color: #166534;
            border: 0.5pt solid #bbf7d0;
        }
        .badge.revisi {
            background: #ffedd5;
            color: #9a3412;
            border: 0.5pt solid #fed7aa;
        }
        .badge.pending {
            background: #f1f5f9;
            color: #475569;
            border: 0.5pt solid #cbd5e1;
        }

        .empty-state {
            padding: 20pt;
            text-align: center;
            background: #f8fafc;
            border: 1pt dashed #cbd5e1;
            color: #64748b;
            font-size: 9.5pt;
        }

        /* Footer */
        .watermark {
            position: fixed;
            bottom: -34pt;
            left: 0;
            right: 0;
            border-top: 1pt solid #cbd5e1;
            padding-top: 6pt;
            font-size: 7.5pt;
            color: #64748b;
        }
        .watermark strong {
            color: #0f766e;
            letter-spacing: 0.8pt;
            margin-right: 6pt;
        }
        .watermark-right {
            float: right;
        }
    </style>
</head>
<body>
    @php
        $approvedCount = $entries->where($statusColumn, 'approved')->count();
        $revisiCount = $entries->where($statusColumn, 'revisi')->count();
        $pendingCount = $entries->where($statusColumn, 'pending')->count();
    @endphp

    <footer class="watermark">
        <span><strong>SIGMAVO</strong> Rekap Verifikasi Logbook Magang</span>
        <span class="watermark-right">Dicetak pada {{ now()->format('d/m/Y H:i') }}</span>
    </footer>

    <header class="report-header">
        <div class="brand-row">
            <span class="brand-pill">SIGMAVO</span>
            <span class="print-date">Dicetak: {{ now()->format('d M Y, H:i') }}</span>
        </div>
        <h1>{{ $selected ? 'Rekap Approval Logbook Per Mahasiswa' : 'Rekap Approval Logbook Mahasiswa Bimbingan' }}</h1>
        <p class="subtitle">
            {{ $selected ? 'Laporan Rekapitulasi Aktivitas & Verifikasi Per Mahasiswa' : 'Laporan Rekapitulasi Aktivitas & Verifikasi Keseluruhan' }}
            @if($academicPeriod)
                &middot; Periode {{ $academicPeriod }}
            @endif
        </p>
    </header>

    <table class="meta-table">
        <tr>
            <td>
                <div class="meta-label">{{ $roleLabel === 'Dosen' ? 'Dosen Pembimbing' : 'SPV Pembimbing' }}</div>
                <div class="meta-value">{{ $pembimbing->name }}</div>
            </td>
            <td>
                <div class="meta-label">Program Studi</div>
                <div class="meta-value">{{ $programNames ?: 'Belum tercatat' }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="meta-label">{{ $selected ? 'Cakupan Laporan' : 'Total Mahasiswa Bimbingan' }}</div>
                <div class="meta-value">{{ $selected ? '1 Mahasiswa (Individual)' : $studentCount.' Mahasiswa' }}</div>
            </td>
            <td>
                <div class="meta-label">Total Baris Logbook</div>
                <div class="meta-value">{{ $entries->count() }} Aktivitas</div>
            </td>
        </tr>
    </table>

    @if($selected)
        <div class="identity-box">
            <div class="identity-name">
                {{ $selected->name }}
                @if($selected->mahasiswaProfile?->nim)
                    <span class="identity-nim">&middot; NIM {{ $selected->mahasiswaProfile->nim }}</span>
                @endif
            </div>
            @include('dashboard.rekap-approval.penempatan', ['assignments' => $placements->get($selected->id, collect())])
        </div>
    @endif

    <table class="stats-table">
        <tr>
            <td>
                <div class="stat-num">{{ $entries->count() }}</div>
                <div class="stat-label">Total Logbook</div>
            </td>
            <td>
                <div class="stat-num approved">{{ $approvedCount }}</div>
                <div class="stat-label">Disetujui ({{ $roleLabel }})</div>
            </td>
            <td>
                <div class="stat-num revisi">{{ $revisiCount }}</div>
                <div class="stat-label">Revisi ({{ $roleLabel }})</div>
            </td>
            <td>
                <div class="stat-num pending">{{ $pendingCount }}</div>
                <div class="stat-label">Menunggu ({{ $roleLabel }})</div>
            </td>
        </tr>
    </table>

    @if($entries->isEmpty())
        <div class="empty-state">
            Belum ada catatan logbook yang tercatat pada periode ini.
        </div>
    @else
        @foreach($entries->chunk(50) as $chunk)
            <table class="data-table">
                @if($loop->first)
                    <thead>
                        <tr>
                            <th class="number" style="width: 5%">No</th>
                            <th style="width: 11%">Tanggal</th>
                            <th style="width: 20%">Mahasiswa</th>
                            <th style="width: 38%">Uraian Aktivitas</th>
                            <th style="width: 13%">Approval SPV</th>
                            <th style="width: 13%">Approval Dosen</th>
                        </tr>
                    </thead>
                @endif
                <tbody>
                    @foreach($chunk as $entry)
                        <tr>
                            <td class="number">{{ ($loop->parent->index * 50) + $loop->iteration }}</td>
                            <td class="date-cell">{{ $entry->tanggal?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <div class="student-name">{{ $entry->user?->name ?? '—' }}</div>
                                @unless($selected)
                                    @if($entry->pendaftaran)
                                        <div class="placement-details mt-1 text-xs text-gray-600">
                                            <div>Instansi &middot; {{ $entry->pendaftaran->nama_perusahaan }}</div>
                                            <div>SPV &middot; {{ $entry->pendaftaran->lowongan?->spv?->name ?? 'Belum ditetapkan' }}</div>
                                        </div>
                                    @endif
                                @endunless
                            </td>
                            <td class="activity">{{ $entry->uraian_kegiatan }}</td>
                            <td>
                                <span class="badge {{ $entry->status_spv }}">
                                    {{ $statusLabels[$entry->status_spv] ?? '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $entry->status_dosen }}">
                                    {{ $statusLabels[$entry->status_dosen] ?? '—' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @endif
</body>
</html>
