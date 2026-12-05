# SIGMAVO

**Sistem Informasi Manajemen Magang Vokasi Universitas Hasanuddin** mengelola magang dan PKL mahasiswa, dari pengajuan hingga penilaian akhir.

## Fitur utama

- **Pendaftaran dan seleksi** melalui lowongan mitra atau jalur mandiri, termasuk surat pengantar dan verifikasi surat balasan.
- **Pembekalan dan pelaksanaan magang** dengan presensi pembekalan, absensi masuk dan pulang, serta pengajuan izin dan sakit.
- **Logbook harian dan susulan** dengan persetujuan paralel oleh dosen pembimbing dan SPV. Logbook berstatus disetujui setelah keduanya menyetujui.
- **Pelaporan dan penilaian** untuk seminar, laporan akhir, rubrik, dan transkrip nilai.
- **Ekspor dokumen** untuk logbook Word, riwayat absensi PDF dengan foto, dan rekap approval logbook PDF.

## Rekap Approval Logbook

Dosen dan SPV dapat membuka **Pemeriksaan & Bimbingan → Rekap Approval** untuk melihat seluruh mahasiswa bimbingannya atau memilih satu mahasiswa melalui pencarian nama dan NIM. Ringkasan di layar menghitung status disetujui, revisi, dan menunggu sesuai peran pembimbing yang masuk.

Ekspor PDF mengikuti pilihan mahasiswa di layar dan memuat **No**, **Tanggal**, **Nama Mahasiswa**, **Aktivitas**, **Approval SPV**, dan **Approval Dosen**. PDF memakai format A4 lanskap dengan footer SIGMAVO di setiap halaman.

## Teknologi dan kebutuhan lokal

- PHP 8.3 atau lebih baru dalam seri 8.x, Composer 2, dan MySQL dengan ekstensi PHP `pdo_mysql`.
- Node.js 20.19+ pada seri 20.x atau Node.js 22.12+, serta npm.
- Laravel 13, Blade, Alpine.js, Tailwind CSS, dan Vite.
- Spatie Laravel Permission untuk akses berdasarkan peran, Dompdf untuk PDF, PHPWord untuk Word, serta PhpSpreadsheet untuk impor data.

## Menjalankan proyek

1. Dari direktori repo, pasang dependensi PHP dan salin konfigurasi awal jika file `.env` belum tersedia.

   ```bash
   composer install
   test -f .env || cp .env.example .env
   ```

2. Buat database MySQL lokal, lalu sesuaikan koneksi di `.env`. Gunakan MySQL untuk instalasi baru karena beberapa migrasi memakai sintaks khusus MySQL, sementara `.env.example` masih memakai SQLite sebagai bawaan.

   ```dotenv
   APP_NAME=SIGMAVO
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sigmavo
   DB_USERNAME=nama_user_mysql
   DB_PASSWORD=
   ```

3. Buat kunci aplikasi pada instalasi baru, jalankan migrasi, dan siapkan penyimpanan serta aset frontend.

   ```bash
   php artisan key:generate
   php artisan migrate
   php artisan storage:link
   npm ci
   ```

4. Jalankan Laravel dan Vite dari dua terminal terpisah.

   ```bash
   php artisan serve
   ```

   ```bash
   npm run dev
   ```

   Buka `http://127.0.0.1:8000`. Untuk membuat aset siap distribusi, jalankan `npm run build`.

Untuk data contoh di database lokal yang masih kosong, jalankan `php artisan db:seed --class=UserSeeder`. Seeder ini membuat akun dan data awal. Untuk menguji Rekap Approval, siapkan pendaftaran berstatus diterima atau selesai yang terhubung ke dosen pembimbing atau ke lowongan dengan SPV terdaftar.

## Pengujian dan struktur kode

Jalankan `php artisan test` setelah memasang dependensi pengembangan. Konfigurasi tes bawaan memakai SQLite dalam memori. Tes yang menjalankan seluruh migrasi memerlukan database MySQL khusus pengujian karena beberapa migrasi memakai sintaks MySQL.

| Lokasi | Isi |
| --- | --- |
| [`app/Http/Controllers`](app/Http/Controllers) | Alur aplikasi dan ekspor |
| [`app/Models`](app/Models) | Model dan relasi Eloquent |
| [`resources/views`](resources/views) | Halaman Blade dan template dokumen |
| [`routes/web.php`](routes/web.php) | Rute aplikasi dan pembatasan akses |
| [`database`](database) | Migrasi, factory, dan seeder |
| [`CONTEXT.md`](CONTEXT.md) | Arsitektur dan aturan bisnis |
