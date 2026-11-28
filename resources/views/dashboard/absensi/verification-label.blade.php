{{ match ($absensi->status_verifikasi) {
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    default => 'Menunggu verifikasi',
} }}
