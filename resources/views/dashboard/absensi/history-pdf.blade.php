<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Log Absensi Magang</title>
    <style>
        @page { margin: 36pt 40pt; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #172a36; }
        h1 { margin: 0 0 6pt; font-size: 22pt; }
        p { margin: 3pt 0; }
        .metadata { color: #475569; margin-bottom: 16pt; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 8pt; border: 1px solid #cbd5e1; text-align: left; vertical-align: top; word-wrap: break-word; }
        th { background: #e9f3f4; font-size: 9pt; }
        tr { page-break-inside: avoid; }
        .photo { max-height: 64pt; max-width: 112pt; margin-top: 4pt; }
        .muted { color: #475569; }
    </style>
</head>
<body>
    <h1>Log Absensi Magang</h1>
    <div class="metadata">
        <p>{{ $user->name }}@if ($user->mahasiswaProfile?->nim) &middot; NIM {{ $user->mahasiswaProfile->nim }}@endif</p>
        <p>{{ $filters['dari'] ?? 'Awal riwayat' }} s.d. {{ $filters['sampai'] ?? 'Akhir riwayat' }} &middot; {{ $riwayats->count() }} catatan</p>
    </div>

    @if ($riwayats->isEmpty())
        <p>Belum ada catatan absensi pada periode ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width: 24%">Tanggal dan status</th>
                    <th style="width: 24%">Masuk</th>
                    <th style="width: 24%">Pulang</th>
                    <th style="width: 28%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($riwayats as $absensi)
                    <tr>
                        <td>
                            <strong>{{ $absensi->tanggal->format('d/m/Y') }}</strong>
                            <p>{{ ucfirst($absensi->tipe_kehadiran) }} &middot; {{ $absensi->jam_diperoleh }} jam</p>
                            <p>@include('dashboard.absensi.verification-label')</p>
                        </td>
                        @foreach (['masuk', 'pulang'] as $tipe)
                            @php
                                $foto = $absensi->{"foto_$tipe"};
                                $latitude = $absensi->{"latitude_$tipe"};
                                $longitude = $absensi->{"longitude_$tipe"};
                            @endphp
                            <td>
                                <strong>{{ $absensi->{"waktu_$tipe"} ?? '-' }} {{ $absensi->{"zona_waktu_$tipe"} }}</strong>
                                @if (is_numeric($latitude) && is_numeric($longitude))
                                    <p>{{ $latitude }}, {{ $longitude }}</p>
                                @else
                                    <p class="muted">Lokasi belum tercatat</p>
                                @endif
                                @if ($foto && $disk->exists($foto))
                                    <img class="photo" src="{{ $disk->path($foto) }}" alt="Foto absen {{ $tipe }}">
                                @else
                                    <p class="muted">Foto belum tersedia</p>
                                @endif
                            </td>
                        @endforeach
                        <td>
                            <p>{{ $absensi->alasan_izin ?: '-' }}</p>
                            @if ($absensi->surat_izin)
                                <p class="muted">Surat pendukung tercatat</p>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
