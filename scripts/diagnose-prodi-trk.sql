-- MySQL 8+. Pemeriksaan baca-saja untuk menjelaskan konflik pada cleanup-prodi-trk.sql.
WITH target_prodi AS (
    SELECT id FROM prodis
    WHERE id = 1 AND kode_prodi = 'TRK' AND nama_prodi = 'D4 Teknologi Rekayasa Komputer'
), target_users AS (
    SELECT user_id AS id FROM mahasiswa_profiles WHERE prodi_id = (SELECT id FROM target_prodi)
    UNION SELECT user_id FROM dosen_profiles WHERE prodi_id = (SELECT id FROM target_prodi)
    UNION SELECT user_id FROM admin_prodi_profiles WHERE prodi_id = (SELECT id FROM target_prodi)
    UNION SELECT user_id FROM spv_profiles WHERE prodi_id = (SELECT id FROM target_prodi)
)
SELECT 'mahasiswa_profiles' AS pemeriksaan, p.id AS id_baris, t.id AS id_akun FROM mahasiswa_profiles p JOIN target_users t ON t.id = p.user_id WHERE NOT (p.prodi_id <=> (SELECT id FROM target_prodi))
UNION ALL
SELECT 'dosen_profiles' AS pemeriksaan, p.id AS id_baris, t.id AS id_akun FROM dosen_profiles p JOIN target_users t ON t.id = p.user_id WHERE NOT (p.prodi_id <=> (SELECT id FROM target_prodi))
UNION ALL
SELECT 'admin_prodi_profiles' AS pemeriksaan, p.id AS id_baris, t.id AS id_akun FROM admin_prodi_profiles p JOIN target_users t ON t.id = p.user_id WHERE NOT (p.prodi_id <=> (SELECT id FROM target_prodi))
UNION ALL
SELECT 'spv_profiles' AS pemeriksaan, p.id AS id_baris, t.id AS id_akun FROM spv_profiles p JOIN target_users t ON t.id = p.user_id WHERE NOT (p.prodi_id <=> (SELECT id FROM target_prodi))
UNION ALL
SELECT 'mitra_profiles' AS pemeriksaan, p.id AS id_baris, t.id AS id_akun FROM mitra_profiles p JOIN target_users t ON t.id = p.user_id
UNION ALL
SELECT 'model_has_roles' AS pemeriksaan, m.role_id AS id_baris, t.id AS id_akun FROM model_has_roles m JOIN roles r ON r.id = m.role_id
            JOIN target_users t ON t.id = m.model_id
            WHERE m.model_type = CONCAT('App', CHAR(92), 'Models', CHAR(92), 'User')
              AND r.name NOT IN ('mahasiswa', 'dosen', 'admin_prodi', 'spv')
UNION ALL
SELECT 'pendaftarans.lowongan_id' AS pemeriksaan, p.id AS id_baris, p.user_id AS id_akun FROM pendaftarans p JOIN lowongans l ON l.id = p.lowongan_id
            LEFT JOIN target_users t ON t.id = p.user_id WHERE l.prodi_id = (SELECT id FROM target_prodi) AND t.id IS NULL
UNION ALL
SELECT 'pendaftarans.dosen_id' AS pemeriksaan, p.id AS id_baris, t.id AS id_akun FROM pendaftarans p JOIN target_users t ON t.id = p.dosen_id
            WHERE p.user_id NOT IN (SELECT id FROM target_users)
UNION ALL
SELECT 'lowongans.spv_id' AS pemeriksaan, l.id AS id_baris, t.id AS id_akun FROM lowongans l JOIN target_users t ON t.id = l.spv_id WHERE NOT (l.prodi_id <=> (SELECT id FROM target_prodi))
UNION ALL
SELECT 'pembekalan_presensis' AS pemeriksaan, p.id AS id_baris, p.user_id AS id_akun FROM pembekalan_presensis p JOIN pembekalans b ON b.id = p.pembekalan_id
            LEFT JOIN target_users t ON t.id = p.user_id WHERE b.prodi_id = (SELECT id FROM target_prodi) AND t.id IS NULL
UNION ALL
SELECT 'logbooks.verifikator_id' AS pemeriksaan, l.id AS id_baris, t.id AS id_akun FROM logbooks l JOIN target_users t ON t.id = l.verifikator_id
            WHERE l.user_id NOT IN (SELECT id FROM target_users)
UNION ALL
SELECT 'laporan_akhirs.verifikator_id' AS pemeriksaan, l.id AS id_baris, t.id AS id_akun FROM laporan_akhirs l JOIN target_users t ON t.id = l.verifikator_id
            WHERE l.user_id NOT IN (SELECT id FROM target_users)
UNION ALL
SELECT 'seminars.pembimbing_atau_penguji' AS pemeriksaan, s.id AS id_baris, t.id AS id_akun FROM seminars s JOIN target_users t ON t.id IN (s.pembimbing_id, s.penguji_1_id, s.penguji_2_id)
            WHERE s.user_id NOT IN (SELECT id FROM target_users)
UNION ALL
SELECT 'penilaians.penilai_id' AS pemeriksaan, n.id AS id_baris, t.id AS id_akun FROM penilaians n JOIN target_users t ON t.id = n.penilai_id
            JOIN pendaftarans p ON p.id = n.pendaftaran_id WHERE p.user_id NOT IN (SELECT id FROM target_users)
UNION ALL
SELECT 'logbooks.pendaftaran_id' AS pemeriksaan, l.id AS id_baris, t.id AS id_akun FROM logbooks l JOIN pendaftarans p ON p.id = l.pendaftaran_id
            JOIN target_users t ON t.id = p.user_id WHERE l.user_id NOT IN (SELECT id FROM target_users)
UNION ALL
SELECT 'absensis.pendaftaran_id' AS pemeriksaan, a.id AS id_baris, t.id AS id_akun FROM absensis a JOIN pendaftarans p ON p.id = a.pendaftaran_id
            JOIN target_users t ON t.id = p.user_id WHERE a.user_id NOT IN (SELECT id FROM target_users)
UNION ALL
SELECT 'seminars.pendaftaran_id' AS pemeriksaan, s.id AS id_baris, t.id AS id_akun FROM seminars s JOIN pendaftarans p ON p.id = s.pendaftaran_id
            JOIN target_users t ON t.id = p.user_id WHERE s.user_id NOT IN (SELECT id FROM target_users)
UNION ALL
SELECT 'laporan_akhirs.pendaftaran_id' AS pemeriksaan, l.id AS id_baris, t.id AS id_akun FROM laporan_akhirs l JOIN pendaftarans p ON p.id = l.pendaftaran_id
            JOIN target_users t ON t.id = p.user_id WHERE l.user_id NOT IN (SELECT id FROM target_users)
ORDER BY pemeriksaan, id_baris, id_akun;
