<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Pendaftaran;
use App\Models\Setting;
use App\Models\Pembekalan;
use App\Models\PembekalanPresensi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AbsensiController extends Controller
{
    public function history(Request $request)
    {
        $filters = $this->historyFilters($request);
        $riwayats = $this->historyQuery($request, $filters)->paginate(15)->appends($filters);
        $disk = Storage::disk('public');

        return view('dashboard.absensi.history', compact('filters', 'riwayats', 'disk'));
    }

    public function exportHistoryPdf(Request $request)
    {
        $filters = $this->historyFilters($request);
        $riwayats = $this->historyQuery($request, $filters)->get();
        $user = $request->user();
        $disk = Storage::disk('public');
        $photos = $riwayats->pluck('foto_masuk')
            ->merge($riwayats->pluck('foto_pulang'))
            ->filter()
            ->unique()
            ->mapWithKeys(fn (string $path) => [$path => $this->attendancePhotoDataUri($disk, $path)]);

        return Pdf::loadView('dashboard.absensi.history-pdf', compact('filters', 'riwayats', 'user', 'photos'))
            ->setPaper('a4')
            ->download('log-absensi.pdf');
    }

    private function attendancePhotoDataUri(Filesystem $disk, string $path): ?string
    {
        $contents = $disk->get($path);
        if (!$contents) {
            return null;
        }

        $image = @getimagesizefromstring($contents);
        $mime = $image['mime'] ?? null;
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    private function historyFilters(Request $request): array
    {
        return array_filter($request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]));
    }

    private function historyQuery(Request $request, array $filters): Builder
    {
        return Absensi::where('user_id', $request->user()->id)
            ->when($filters['dari'] ?? null, fn (Builder $query, string $date) => $query->whereDate('tanggal', '>=', $date))
            ->when($filters['sampai'] ?? null, fn (Builder $query, string $date) => $query->whereDate('tanggal', '<=', $date))
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }

    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // 1. Ambil pendaftaran magang aktif yang sudah DITERIMA
        $pendaftaran = Pendaftaran::where('user_id', $user->id)
            ->where('status_seleksi', 'diterima')
            ->latest()
            ->first();

        // 2. Cek apakah ada Agenda Pembekalan & apakah mahasiswa sudah Presensi Hadir
        $latestPembekalan = Pembekalan::latest()->first();
        $sudahPembekalan = true; // Default true jika admin belum pernah membuat agenda sama sekali

        if ($latestPembekalan) {
            $cekPresensi = PembekalanPresensi::where('pembekalan_id', $latestPembekalan->id)
                ->where('user_id', $user->id)
                ->where('is_hadir', true)
                ->exists();
            
            if (!$cekPresensi) {
                $sudahPembekalan = false;
            }
        }

        // 3. Kunci Absensi jika belum diterima magang ATAU belum ikut pembekalan
        $isLocked = !$pendaftaran || !$sudahPembekalan;

        // 4. Ambil parameter target jam dari Setting Global (Default: 900 Jam)
        $targetJam = (int) Setting::getByKey('min_jam_magang', 900);

        // 5. Hitung total jam yang telah diapprove dosen
        $jamTercapai = Absensi::where('user_id', $user->id)
            ->where('status_verifikasi', 'approved')
            ->sum('jam_diperoleh');

        $sisaJam = max(0, $targetJam - $jamTercapai);
        $persentase = $targetJam > 0 ? min(100, round(($jamTercapai / $targetJam) * 100, 1)) : 0;

        // 6. Data absensi hari ini
        $today = now()->toDateString();
        $absensiHariIni = Absensi::where('user_id', $user->id)
            ->where('tanggal', $today)
            ->first();

        // 7. Riwayat Absensi
        $riwayats = Absensi::where('user_id', $user->id)
            ->orderBy('tanggal', 'desc')
            ->take(10)
            ->get();

        return view('dashboard.absensi.index', compact(
            'pendaftaran',
            'isLocked',
            'sudahPembekalan', // Variabel baru untuk blade
            'targetJam',
            'jamTercapai',
            'sisaJam',
            'persentase',
            'absensiHariIni',
            'riwayats',
            'user'
        ));
    }

    /**
     * Proses Absen Masuk & Pulang (Base64 Camera WebRTC + GPS)
     */
    public function storeAbsensi(Request $request)
    {
        $user = Auth::user();

        // Proteksi Backend 1: Cek Pendaftaran Aktif
        $pendaftaran = Pendaftaran::where('user_id', $user->id)
            ->where('status_seleksi', 'diterima')
            ->latest()
            ->first();

        if (!$pendaftaran) {
            return redirect()->back()->with('error', 'Akses Ditolak. Anda belum diterima pada program magang aktif.');
        }

        // Proteksi Backend 2: Cek Kehadiran Pembekalan
        $latestPembekalan = Pembekalan::latest()->first();
        if ($latestPembekalan) {
            $cekPresensi = PembekalanPresensi::where('pembekalan_id', $latestPembekalan->id)
                ->where('user_id', $user->id)
                ->where('is_hadir', true)
                ->exists();
                
            if (!$cekPresensi) {
                return redirect()->back()->with('error', 'Akses Ditolak. Anda wajib melakukan konfirmasi kehadiran pada menu Pembekalan Magang terlebih dahulu.');
            }
        }

        $today = now()->toDateString();

        $request->validate([
            'tipe'         => 'required|in:masuk,pulang',
            'image'        => 'required|string', 
            'latitude'     => 'nullable|string',
            'longitude'    => 'nullable|string',
            'waktu_lokal'  => 'required|string', // <-- Menangkap waktu lokal dari frontend
            'zona_waktu'   => 'nullable|string|in:WIB,WITA,WIT',
        ]);

        // Ambil status Mode Testing dari Setting Global (Default: 'true')
        $isTestingMode = Setting::getByKey('mode_testing', 'true') === 'true';

        // Tentukan zona waktu: prioritaskan input frontend, jika tidak ada hitung dari longitude
        $zonaWaktu = $request->zona_waktu;
        if (!$zonaWaktu && $request->filled('longitude')) {
            $lon = (float) $request->longitude;
            $zonaWaktu = $lon < 114.5 ? 'WIB' : ($lon < 126.0 ? 'WITA' : 'WIT');
        }
        $zonaWaktu = $zonaWaktu ?: 'WITA';

        // Gunakan Waktu Lokal yang dikirim perangkat mahasiswa
        $waktuAbsen = $request->waktu_lokal;

        $errorMessage = DB::transaction(function () use ($request, $user, $pendaftaran, $today, $zonaWaktu, $waktuAbsen) {
            $absensi = Absensi::where('user_id', $user->id)
                ->where('tanggal', $today)
                ->lockForUpdate()
                ->first();

            if (!$absensi) {
                $absensi = new Absensi([
                    'user_id' => $user->id,
                    'tanggal' => $today,
                ]);
            }

            if ($absensi->exists && in_array($absensi->tipe_kehadiran, ['izin', 'sakit'], true)) {
                return 'Anda sudah mengajukan ' . $absensi->tipe_kehadiran . ' untuk hari ini.';
            }

            if ($request->tipe === 'masuk') {
                if ($absensi->waktu_masuk) {
                    return 'Anda sudah melakukan Absen Masuk hari ini pada pukul ' . $absensi->waktu_masuk . '.';
                }
            } else {
                if (!$absensi->waktu_masuk) {
                    return 'Gagal Absen Pulang: Anda belum melakukan Absen Masuk hari ini.';
                }
                if ($absensi->waktu_pulang) {
                    return 'Anda sudah melakukan Absen Pulang hari ini pada pukul ' . $absensi->waktu_pulang . '.';
                }
            }

            // Decode & simpan Base64 Image setelah validasi lolos
            $imageParts = explode(";base64,", $request->image);
            $imageBuffer = base64_decode($imageParts[1] ?? '');
            $fileName = 'absensi/' . $user->id . '_' . time() . '_' . $request->tipe . '.jpg';
            Storage::disk('public')->put($fileName, $imageBuffer);

            $absensi->pendaftaran_id = $pendaftaran->id;

            if ($request->tipe === 'masuk') {
                $absensi->waktu_masuk       = $waktuAbsen;
                $absensi->foto_masuk        = $fileName;
                $absensi->latitude_masuk    = $request->latitude;
                $absensi->longitude_masuk   = $request->longitude;
                $absensi->zona_waktu_masuk  = $zonaWaktu;
            } else {
                $absensi->waktu_pulang       = $waktuAbsen;
                $absensi->foto_pulang        = $fileName;
                $absensi->latitude_pulang    = $request->latitude;
                $absensi->longitude_pulang   = $request->longitude;
                $absensi->zona_waktu_pulang  = $zonaWaktu;
                $absensi->jam_diperoleh      = 8;
            }

            $absensi->save();

            return null;
        });

        if ($errorMessage) {
            return redirect()->back()->with('error', $errorMessage);
        }

        $pesanMode = $isTestingMode ? ' [MODE TESTING]' : '';
        return redirect()->back()->with('success', 'Absensi ' . ucfirst($request->tipe) . ' berhasil dicatat' . $pesanMode . '.');
    }

    /**
     * Pengajuan Izin / Sakit
     */
    public function storeIzin(Request $request)
    {
        $user = Auth::user();

        // Proteksi Backend 1: Cek Pendaftaran Aktif
        $pendaftaran = Pendaftaran::where('user_id', $user->id)
            ->where('status_seleksi', 'diterima')
            ->latest()
            ->first();

        if (!$pendaftaran) {
            return redirect()->back()->with('error', 'Akses Ditolak. Anda belum diterima pada program magang aktif.');
        }

        // Proteksi Backend 2: Cek Kehadiran Pembekalan
        $latestPembekalan = Pembekalan::latest()->first();
        if ($latestPembekalan) {
            $cekPresensi = PembekalanPresensi::where('pembekalan_id', $latestPembekalan->id)
                ->where('user_id', $user->id)
                ->where('is_hadir', true)
                ->exists();
                
            if (!$cekPresensi) {
                return redirect()->back()->with('error', 'Akses Ditolak. Anda wajib melakukan konfirmasi kehadiran pada menu Pembekalan Magang terlebih dahulu.');
            }
        }

        $today = now()->toDateString();

        $request->validate([
            'tipe_kehadiran' => 'required|in:izin,sakit',
            'alasan_izin'    => 'required|string',
            'surat_izin'     => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240', // Maksimal 10MB
        ]);

        $suratPath = null;
        if ($request->hasFile('surat_izin')) {
            $suratPath = $request->file('surat_izin')->store('surat_izin', 'public');
        }

        Absensi::updateOrCreate(
            ['user_id' => $user->id, 'tanggal' => $today],
            [
                'pendaftaran_id'    => $pendaftaran->id,
                'tipe_kehadiran'    => $request->tipe_kehadiran,
                'alasan_izin'       => $request->alasan_izin,
                'surat_izin'        => $suratPath,
                'status_verifikasi' => 'pending',
                'jam_diperoleh'     => 0,
            ]
        );

        return redirect()->back()->with('success', 'Pengajuan ' . $request->tipe_kehadiran . ' berhasil dikirim.');
    }
}
