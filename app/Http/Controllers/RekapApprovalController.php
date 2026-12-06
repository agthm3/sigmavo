<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\Pendaftaran;
use App\Models\Setting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class RekapApprovalController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.rekap-approval.index', $this->report($request, false));
    }

    public function exportPdf(Request $request)
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        return Pdf::loadView('dashboard.rekap-approval.pdf', $this->report($request, true))
            ->setPaper('a4', 'landscape')
            ->download('rekap-approval-logbook.pdf');
    }

    private function report(Request $request, bool $export): array
    {
        $filters = $request->validate(['mahasiswa_id' => ['nullable', 'integer', 'min:1']]);
        $pembimbing = $request->user();
        $isSpv = $pembimbing->hasRole('spv');
        $statusColumn = $isSpv ? 'status_spv' : 'status_dosen';
        $catatanColumn = $isSpv ? 'catatan_spv' : 'catatan_dosen';

        $pendaftaran = Pendaftaran::query()->whereIn('status_seleksi', ['diterima', 'selesai']);
        if ($isSpv) {
            $pendaftaran->whereHas('lowongan', fn ($query) => $query->where('spv_id', $pembimbing->id));
        } else {
            $pendaftaran->where('dosen_id', $pembimbing->id);
        }

        $mahasiswa = User::query()
            ->with('mahasiswaProfile')
            ->whereIn('users.id', (clone $pendaftaran)->select('user_id'))
            ->orderBy('name')
            ->orderBy('users.id');

        $selected = isset($filters['mahasiswa_id'])
            ? (clone $mahasiswa)->findOrFail($filters['mahasiswa_id'])
            : null;

        $logbooks = Logbook::query()->whereHas('pendaftaran', fn ($query) => $query
            ->whereIn('pendaftarans.id', (clone $pendaftaran)->select('id'))
            ->whereColumn('pendaftarans.user_id', 'logbooks.user_id'));

        $counts = (clone $logbooks)->select('user_id')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN {$statusColumn} = ? THEN 1 ELSE 0 END) AS disetujui", ['approved'])
            ->selectRaw("SUM(CASE WHEN {$statusColumn} = ? THEN 1 ELSE 0 END) AS revisi", ['revisi'])
            ->selectRaw("SUM(CASE WHEN {$statusColumn} = ? THEN 1 ELSE 0 END) AS menunggu", ['pending'])
            ->groupBy('user_id');

        $rekap = (clone $mahasiswa)->leftJoinSub($counts, 'approval_counts', 'approval_counts.user_id', '=', 'users.id')
            ->select('users.*', 'approval_counts.total', 'approval_counts.disetujui', 'approval_counts.revisi', 'approval_counts.menunggu');
        if ($selected) {
            $rekap->where('users.id', $selected->id);
            $logbooks->where('user_id', $selected->id);
        }

        $placements = (!$export || $selected)
            ? (clone $pendaftaran)
                ->when($selected, fn ($query) => $query->where('user_id', $selected->id))
                ->with(['lowongan.perusahaan', 'lowongan.spv:id,name'])
                ->orderByDesc('id')
                ->get()
                ->groupBy('user_id')
            : collect();

        $logbooks->orderByDesc('tanggal')->orderByDesc('id');
        $entries = $export
            ? $logbooks
                ->select(['logbooks.id', 'logbooks.user_id', 'logbooks.pendaftaran_id', 'logbooks.tanggal', 'logbooks.uraian_kegiatan', 'logbooks.status_spv', 'logbooks.status_dosen'])
                ->with(['user:id,name', 'pendaftaran:id,lowongan_id', 'pendaftaran.lowongan:id,perusahaan_id,spv_id', 'pendaftaran.lowongan.perusahaan:id,nama_perusahaan', 'pendaftaran.lowongan.spv:id,name'])
                ->get()
            : ($selected ? $logbooks->paginate(20)->appends($filters) : null);

        $reportMetadata = [];
        if ($export) {
            $reportStudents = $selected
                ? collect([$selected->loadMissing('mahasiswaProfile.prodi')])
                : $mahasiswa->with('mahasiswaProfile.prodi')->get();

            $academicPeriod = trim((string) Setting::getByKey('tahun_akademik'));
            if (preg_match('/^(\d{4}\s*\/\s*\d{4})\s+(ganjil|genap)$/i', $academicPeriod, $period)) {
                $academicPeriod = 'Semester '.ucfirst(strtolower($period[2])).' '.$period[1];
            }

            $reportMetadata = [
                'academicPeriod' => $academicPeriod,
                'studentCount' => $reportStudents->count(),
                'programNames' => $reportStudents->pluck('mahasiswaProfile.prodi.nama_prodi')
                    ->filter()->unique()->sort()->implode(', '),
            ];
        }

        return $reportMetadata + [
            'pembimbing' => $pembimbing,
            'roleLabel' => $isSpv ? 'SPV' : 'Dosen',
            'statusColumn' => $statusColumn,
            'catatanColumn' => $catatanColumn,
            'statusLabels' => ['approved' => 'Disetujui', 'revisi' => 'Revisi', 'pending' => 'Menunggu'],
            'selected' => $selected,
            'placements' => $placements,
            'mahasiswa' => $export ? null : $mahasiswa->get(),
            'rekap' => $export ? null : $rekap->get(),
            'entries' => $entries,
        ];
    }
}
