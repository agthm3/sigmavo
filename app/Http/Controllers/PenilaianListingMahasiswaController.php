<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Models\Penilaian;
use App\Models\PenilaianDetail;
use App\Models\Prodi;
use App\Models\RubrikPenilaian;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class PenilaianListingMahasiswaController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        $rubriks = RubrikPenilaian::where('is_active', true)->orderBy('no_urut')->get();
        $prodis = Prodi::orderBy('nama_prodi')->get();
        $minJamMagang = (int) Setting::getByKey('min_jam_magang', '900');

        // ============================================================
        // MODE DOSEN: Form Pilih Mahasiswa (Prodi -> Mahasiswa & Instansi)
        // + Riwayat Penilaian yang Diinput oleh Dosen Tersebut
        // ============================================================
        $isDosenView = $currentUser->hasRole('dosen') && !$currentUser->hasAnyRole(['admin', 'superadmin']);

        if ($isDosenView) {
            // Semua mahasiswa aktif magang (tidak terikat dosen_id) untuk searchable dropdown
            $allMahasiswaOptions = Pendaftaran::with(['user.mahasiswaProfile.prodi', 'lowongan.perusahaan'])
                ->where('status_seleksi', 'diterima')
                ->get()
                ->filter(fn($p) => $p->user !== null)
                ->map(function ($p) {
                    $instansi = $p->lowongan?->perusahaan?->nama_perusahaan
                        ?? $p->nama_instansi_mandiri
                        ?? '-';
                    return [
                        'id'         => $p->id,
                        'nama'       => $p->user->name,
                        'nim'        => $p->user->mahasiswaProfile?->nim ?? '-',
                        'prodi_id'   => $p->user->mahasiswaProfile?->prodi_id,
                        'prodi_nama' => $p->user->mahasiswaProfile?->prodi?->nama_prodi ?? '-',
                        'instansi'   => $instansi,
                        'posisi'     => $p->lowongan?->judul_posisi ?? 'Magang Mandiri',
                    ];
                })
                ->sortBy('nama')
                ->values();

            // Riwayat penilaian yang sudah diinput oleh dosen ini
            $myPenilaianQuery = Penilaian::with([
                'pendaftaran.user.mahasiswaProfile.prodi',
                'pendaftaran.lowongan.perusahaan',
                'details',
            ])
                ->where('penilai_id', $currentUser->id)
                ->where('tipe_penilai', 'dosen');

            if ($request->filled('search')) {
                $search = $request->search;
                $myPenilaianQuery->whereHas('pendaftaran', function ($q) use ($search) {
                    $q->whereHas('user', fn($sq) => $sq->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('user.mahasiswaProfile', fn($sq) => $sq->where('nim', 'like', "%{$search}%"))
                      ->orWhereHas('lowongan.perusahaan', fn($sq) => $sq->where('nama_perusahaan', 'like', "%{$search}%"))
                      ->orWhere('nama_instansi_mandiri', 'like', "%{$search}%");
                });
            }

            if ($request->filled('prodi_id') && $request->prodi_id !== 'semua') {
                $myPenilaianQuery->whereHas('pendaftaran.user.mahasiswaProfile', fn($q) => $q->where('prodi_id', $request->prodi_id));
            }

            $myPenilaians = $myPenilaianQuery->latest('updated_at')->paginate(15)->withQueryString();

            // Map existing scores milik dosen ini berdasarkan pendaftaran_id (untuk auto-fill jika memilih mahasiswa yg sudah pernah dinilai)
            $existingByPendaftaran = Penilaian::with('details')
                ->where('penilai_id', $currentUser->id)
                ->where('tipe_penilai', 'dosen')
                ->get()
                ->mapWithKeys(function ($pen) {
                    return [
                        $pen->pendaftaran_id => [
                            'is_locked' => (bool) $pen->is_locked,
                            'scores'    => $pen->details->pluck('nilai_mentah', 'rubrik_id')->toArray(),
                        ],
                    ];
                });

            $pendaftarans = collect();

            return view('dashboard.listing-mahasiswa.index', compact(
                'isDosenView',
                'allMahasiswaOptions',
                'myPenilaians',
                'existingByPendaftaran',
                'pendaftarans',
                'rubriks',
                'prodis',
                'currentUser',
                'minJamMagang'
            ));
        }

        // ============================================================
        // MODE ADMIN / SUPERADMIN / ADMIN PRODI: Rekapitulasi Semua Mahasiswa
        // ============================================================
        $query = Pendaftaran::with([
            'user.mahasiswaProfile.prodi',
            'lowongan.perusahaan',
            'penilaians.details',
            'penilaians.penilai',
            'user.logbooks'
        ])->where('status_seleksi', 'diterima');

        if ($currentUser->hasRole('admin_prodi')) {
            $prodiId = $currentUser->adminProdiProfile?->prodi_id ?? $currentUser->prodi_id;
            if ($prodiId) {
                $query->whereHas('user.mahasiswaProfile', fn($q) => $q->where('prodi_id', $prodiId));
            }
        }

        // Filter Pencarian Teks (Nama, NIM, Perusahaan)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn($sq) => $sq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('user.mahasiswaProfile', fn($sq) => $sq->where('nim', 'like', "%{$search}%"))
                  ->orWhereHas('lowongan.perusahaan', fn($sq) => $sq->where('nama_perusahaan', 'like', "%{$search}%"))
                  ->orWhere('nama_instansi_mandiri', 'like', "%{$search}%");
            });
        }

        // Filter Program Studi
        if ($request->filled('prodi_id') && $request->prodi_id !== 'semua') {
            $query->whereHas('user.mahasiswaProfile', fn($q) => $q->where('prodi_id', $request->prodi_id));
        }

        // Filter Status Penilaian Dosen
        if ($request->filled('status_nilai') && $request->status_nilai !== 'semua') {
            if ($request->status_nilai === 'lengkap') {
                $query->whereHas('penilaians', fn($q) => $q->where('tipe_penilai', 'dosen'));
            } elseif ($request->status_nilai === 'belum') {
                $query->whereDoesntHave('penilaians', fn($q) => $q->where('tipe_penilai', 'dosen'));
            }
        }

        $pendaftarans = $query->paginate(15)->withQueryString();

        // Filter Syarat Jam Magang (Post-Paginator / Collection Filter)
        if ($request->filled('status_jam') && $request->status_jam !== 'semua') {
            $filteredItems = $pendaftarans->getCollection()->filter(function ($pendaftaran) use ($minJamMagang, $request) {
                $totalJam = $pendaftaran->user->logbooks->sum('durasi') ?: ($pendaftaran->user->logbooks->count() * 8);

                if ($request->status_jam === 'selesai') {
                    return $totalJam >= $minJamMagang;
                } elseif ($request->status_jam === 'belum') {
                    return $totalJam < $minJamMagang;
                }
                return true;
            });
            $pendaftarans->setCollection($filteredItems);
        }

        $allMahasiswaOptions = collect();
        $myPenilaians = collect();
        $existingByPendaftaran = collect();

        return view('dashboard.listing-mahasiswa.index', compact(
            'isDosenView',
            'allMahasiswaOptions',
            'myPenilaians',
            'existingByPendaftaran',
            'pendaftarans',
            'rubriks',
            'prodis',
            'currentUser',
            'minJamMagang'
        ));
    }

    public function storePenilaian(Request $request, $pendaftaran_id)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        if ($currentUser->hasAnyRole(['admin_prodi', 'admin-prodi'])) {
            return redirect()->back()->with('error', 'Akses ditolak. Input dan edit nilai hanya dapat dilakukan oleh Dosen.');
        }

        if (!$currentUser->hasAnyRole(['dosen', 'admin', 'superadmin'])) {
            return redirect()->back()->with('error', 'Akses ditolak. Anda tidak memiliki wewenang untuk memberikan nilai.');
        }

        $request->validate([
            'nilai'   => 'required|array',
            'nilai.*' => 'required|numeric|min:0|max:100',
        ]);

        $pendaftaran = Pendaftaran::with('user')->findOrFail($pendaftaran_id);
        $rubriks = RubrikPenilaian::where('is_active', true)->get();

        // Kunci unik per (pendaftaran_id, penilai_id, tipe_penilai) agar 2+ dosen tidak saling menimpa
        $penilaian = Penilaian::firstOrCreate(
            [
                'pendaftaran_id' => $pendaftaran->id,
                'penilai_id'     => $currentUser->id,
                'tipe_penilai'   => 'dosen',
            ],
            [
                'nilai_akhir' => 0,
                'is_locked'   => false,
            ]
        );

        // Proteksi Lock: jika sudah dikunci, dosen tidak bisa mengedit lagi
        if ($penilaian->is_locked && !$currentUser->hasAnyRole(['admin', 'superadmin'])) {
            return redirect()->back()->with('error', "Penilaian untuk {$pendaftaran->user->name} sudah dikunci dan tidak dapat diedit lagi. Hubungi Admin jika perlu membuka kunci.");
        }

        $totalNilaiAkhir = 0;

        foreach ($rubriks as $rubrik) {
            $nilaiMentah = $request->nilai[$rubrik->id] ?? 0;
            $nilaiTertimbang = $nilaiMentah * ($rubrik->bobot / 100);
            $totalNilaiAkhir += $nilaiTertimbang;

            PenilaianDetail::updateOrCreate(
                ['penilaian_id' => $penilaian->id, 'rubrik_id' => $rubrik->id],
                ['nilai_mentah' => $nilaiMentah]
            );
        }

        $updateData = [
            'nilai_akhir' => $totalNilaiAkhir,
        ];

        if ($request->boolean('lock_after_save')) {
            $updateData['is_locked'] = true;
        }

        $penilaian->update($updateData);

        $lockMsg = $request->boolean('lock_after_save') ? ' dan dikunci' : '';
        return redirect()->back()->with('success', "Berhasil menyimpan penilaian akhir{$lockMsg} untuk {$pendaftaran->user->name}.");
    }

    /**
     * Fitur Lock / Unlock Penilaian (Opsional)
     */
    public function toggleLock(Request $request, $penilaian_id)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        $penilaian = Penilaian::with('pendaftaran.user')->findOrFail($penilaian_id);
        $isAdmin = $currentUser->hasAnyRole(['admin', 'superadmin']);

        if (!$isAdmin && $penilaian->penilai_id !== $currentUser->id) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk mengubah status kunci penilaian ini.');
        }

        // Dosen hanya bisa mengunci, tidak bisa membuka kunci sendiri
        if ($penilaian->is_locked && !$isAdmin) {
            return redirect()->back()->with('error', 'Penilaian yang sudah dikunci hanya dapat dibuka kembali oleh Admin.');
        }

        $newState = !$penilaian->is_locked;
        $penilaian->update(['is_locked' => $newState]);

        $namaMhs = $penilaian->pendaftaran?->user?->name ?? 'mahasiswa';
        $statusText = $newState ? 'dikunci (tidak dapat diedit lagi)' : 'dibuka kuncinya';

        return redirect()->back()->with('success', "Penilaian untuk {$namaMhs} berhasil {$statusText}.");
    }

    /**
     * Export PDF dengan Filter Komprehensif
     */
    public function exportPdf(Request $request)
    {
        ini_set('memory_limit', '512M');
        ini_set('max_execution_time', 300);

        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        $query = Pendaftaran::with([
            'user.mahasiswaProfile.prodi',
            'lowongan.perusahaan',
            'penilaians.details.rubrik',
            'penilaians.penilai',
            'user.logbooks'
        ])->where('status_seleksi', 'diterima');

        // Filter Scope Role
        if ($currentUser->hasRole('admin_prodi')) {
            $prodiId = $currentUser->adminProdiProfile?->prodi_id ?? $currentUser->prodi_id;
            if ($prodiId) {
                $query->whereHas('user.mahasiswaProfile', fn($q) => $q->where('prodi_id', $prodiId));
            }
        } elseif ($currentUser->hasRole('dosen') && !$currentUser->hasAnyRole(['admin', 'superadmin'])) {
            // Dosen: export mahasiswa yang sudah dinilai oleh dosen tersebut
            $query->whereHas('penilaians', fn($q) => $q->where('penilai_id', $currentUser->id)->where('tipe_penilai', 'dosen'));
        }

        // Filter Search Teks
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn($sq) => $sq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('user.mahasiswaProfile', fn($sq) => $sq->where('nim', 'like', "%{$search}%"))
                  ->orWhereHas('lowongan.perusahaan', fn($sq) => $sq->where('nama_perusahaan', 'like', "%{$search}%"))
                  ->orWhere('nama_instansi_mandiri', 'like', "%{$search}%");
            });
        }

        // Filter Program Studi
        if ($request->filled('prodi_id') && $request->prodi_id !== 'semua') {
            $query->whereHas('user.mahasiswaProfile', fn($q) => $q->where('prodi_id', $request->prodi_id));
        }

        // Filter Status Penilaian Dosen
        if ($request->filled('status_nilai') && $request->status_nilai !== 'semua') {
            if ($request->status_nilai === 'lengkap') {
                $query->whereHas('penilaians', fn($q) => $q->where('tipe_penilai', 'dosen'));
            } elseif ($request->status_nilai === 'belum') {
                $query->whereDoesntHave('penilaians', fn($q) => $q->where('tipe_penilai', 'dosen'));
            }
        }

        $pendaftarans = $query->get();

        // Filter Syarat Jam Magang
        $minJamMagang = (int) Setting::getByKey('min_jam_magang', '900');

        if ($request->filled('status_jam') && $request->status_jam !== 'semua') {
            $pendaftarans = $pendaftarans->filter(function ($pendaftaran) use ($minJamMagang, $request) {
                $totalJam = $pendaftaran->user->logbooks->sum('durasi') ?: ($pendaftaran->user->logbooks->count() * 8);

                if ($request->status_jam === 'selesai') {
                    return $totalJam >= $minJamMagang;
                } elseif ($request->status_jam === 'belum') {
                    return $totalJam < $minJamMagang;
                }
                return true;
            });
        }

        if ($pendaftarans->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data mahasiswa yang memenuhi kriteria filter untuk di-export.');
        }

        // Pre-Processing Base64 Foto Logbook
        foreach ($pendaftarans as $pendaftaran) {
            if ($pendaftaran->user && $pendaftaran->user->logbooks) {
                foreach ($pendaftaran->user->logbooks as $logbook) {
                    $logbook->foto_base64 = null;

                    if (!empty($logbook->foto_dokumentasi)) {
                        if (Storage::disk('public')->exists($logbook->foto_dokumentasi)) {
                            $fileContents = Storage::disk('public')->get($logbook->foto_dokumentasi);
                            $mimeType = Storage::disk('public')->mimeType($logbook->foto_dokumentasi);
                            $logbook->foto_base64 = 'data:' . $mimeType . ';base64,' . base64_encode($fileContents);
                        } else {
                            $localPath = storage_path('app/public/' . ltrim($logbook->foto_dokumentasi, '/'));
                            if (file_exists($localPath)) {
                                $fileContents = file_get_contents($localPath);
                                $mimeType = mime_content_type($localPath);
                                $logbook->foto_base64 = 'data:' . $mimeType . ';base64,' . base64_encode($fileContents);
                            }
                        }
                    }
                }
            }
        }

        $pdf = Pdf::loadView('dashboard.listing-mahasiswa.pdf-transkrip', compact('pendaftarans', 'minJamMagang'))
                  ->setPaper('a4', 'portrait')
                  ->setOptions([
                      'isHtml5ParserEnabled' => true,
                      'isRemoteEnabled'      => false,
                      'chroot'               => [public_path(), storage_path(), base_path()],
                  ]);

        return $pdf->stream('Laporan_Evaluasi_dan_Logbook_Magang.pdf');
    }
}
