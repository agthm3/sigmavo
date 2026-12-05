-- MySQL 8+. Jalankan pada koneksi tersendiri, dengan penulisan aplikasi dihentikan.
-- Uji pada salinan produksi dan periksa hasil simulasi sebelum mengaktifkan COMMIT.
-- Perlu CREATE ROUTINE dan EXECUTE. DDL prosedur berjalan di luar transaksi penghapusan.
-- Ambil ID saat kode dan nama sama persis. Jika jumlahnya selain satu, CALL akan berhenti.
SET @target_prodi_id = (
    SELECT CASE WHEN COUNT(*) = 1 THEN MIN(id) END
    FROM prodis
    WHERE kode_prodi = 'TRK' AND nama_prodi = 'D4 Teknologi Rekayasa Komputer'
);
SET @expected_accounts = NULL; -- Isi jumlah akun dari hasil simulasi sebelum COMMIT.
SET @commit_cleanup = 0; -- 0 = simulasi dengan ROLLBACK, 1 = COMMIT.

SELECT id, kode_prodi, nama_prodi
FROM prodis
WHERE kode_prodi = 'TRK' OR nama_prodi = 'D4 Teknologi Rekayasa Komputer';

-- Bersihkan prosedur sementara dari percobaan sebelumnya jika CALL berhenti dengan error.
DROP PROCEDURE IF EXISTS sigmavo_cleanup_test_trk;
DELIMITER //
CREATE PROCEDURE sigmavo_cleanup_test_trk(IN target_id BIGINT UNSIGNED, IN expected_accounts BIGINT UNSIGNED, IN apply_cleanup TINYINT)
BEGIN
    DECLARE account_count BIGINT UNSIGNED;
    DECLARE conflicts BIGINT UNSIGNED;
    DECLARE account_ids JSON;
    DECLARE target_found BIGINT UNSIGNED DEFAULT NULL;
    DECLARE is_transactional INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS sigmavo_trk_users;
        RESIGNAL;
    END;

    IF target_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Target TRK tidak ditemukan secara unik. Periksa hasil SELECT kode dan nama prodi.';
    END IF;
    IF apply_cleanup IS NULL OR apply_cleanup NOT IN (0, 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gunakan mode 0 untuk simulasi atau 1 untuk COMMIT.';
    END IF;

    SELECT COUNT(*) INTO is_transactional
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_TYPE = 'BASE TABLE'
      AND COALESCE(ENGINE, '') <> 'InnoDB';
    IF is_transactional <> 0 OR @@SESSION.foreign_key_checks <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gunakan skema InnoDB dan aktifkan foreign_key_checks.';
    END IF;

    CREATE TEMPORARY TABLE sigmavo_trk_users (id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;

    START TRANSACTION;
    SELECT id INTO target_found FROM prodis
    WHERE id = target_id AND kode_prodi = 'TRK'
      AND nama_prodi = 'D4 Teknologi Rekayasa Komputer'
    FOR UPDATE;
    IF target_found IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ID, kode, atau nama prodi TRK tidak cocok.';
    END IF;

    INSERT INTO sigmavo_trk_users (id)
        SELECT user_id FROM mahasiswa_profiles WHERE prodi_id = target_id
        UNION SELECT user_id FROM dosen_profiles WHERE prodi_id = target_id
        UNION SELECT user_id FROM admin_prodi_profiles WHERE prodi_id = target_id
        UNION SELECT user_id FROM spv_profiles WHERE prodi_id = target_id;

    SELECT COUNT(*), COALESCE(JSON_ARRAYAGG(id), JSON_ARRAY())
        INTO account_count, account_ids FROM sigmavo_trk_users;
    SELECT target_found AS prodi_id, account_count AS akun_target,
        (SELECT COUNT(*) FROM lowongans WHERE prodi_id = target_id) AS lowongan_target,
        (SELECT COUNT(*) FROM pembekalans WHERE prodi_id = target_id) AS pembekalan_target,
        (SELECT COUNT(*) FROM template_dokumens WHERE prodi_id = target_id) AS template_target;
    SELECT u.id, u.name, u.email FROM users u
    JOIN sigmavo_trk_users t ON t.id = u.id ORDER BY u.id;

    -- Referensi lintas prodi atau akun bersama memblokir penghapusan.
    WITH target_users AS (
        SELECT id FROM JSON_TABLE(account_ids, '$[*]' COLUMNS (id BIGINT UNSIGNED PATH '$')) AS ids
    )
    SELECT COALESCE(SUM(jumlah), 0) INTO conflicts FROM (
        SELECT COUNT(*) AS jumlah FROM mahasiswa_profiles p JOIN target_users t ON t.id = p.user_id WHERE NOT (p.prodi_id <=> target_id)
        UNION ALL SELECT COUNT(*) FROM dosen_profiles p JOIN target_users t ON t.id = p.user_id WHERE NOT (p.prodi_id <=> target_id)
        UNION ALL SELECT COUNT(*) FROM admin_prodi_profiles p JOIN target_users t ON t.id = p.user_id WHERE NOT (p.prodi_id <=> target_id)
        UNION ALL SELECT COUNT(*) FROM spv_profiles p JOIN target_users t ON t.id = p.user_id WHERE NOT (p.prodi_id <=> target_id)
        UNION ALL SELECT COUNT(*) FROM mitra_profiles p JOIN target_users t ON t.id = p.user_id
        UNION ALL SELECT COUNT(*) FROM model_has_roles m JOIN roles r ON r.id = m.role_id
            JOIN target_users t ON t.id = m.model_id
            WHERE m.model_type = CONCAT('App', CHAR(92), 'Models', CHAR(92), 'User')
              AND r.name NOT IN ('mahasiswa', 'dosen', 'admin_prodi', 'spv')
        UNION ALL SELECT COUNT(*) FROM pendaftarans p JOIN lowongans l ON l.id = p.lowongan_id
            LEFT JOIN target_users t ON t.id = p.user_id WHERE l.prodi_id = target_id AND t.id IS NULL
        UNION ALL SELECT COUNT(*) FROM pendaftarans p JOIN target_users t ON t.id = p.dosen_id
            WHERE p.user_id NOT IN (SELECT id FROM target_users)
        UNION ALL SELECT COUNT(*) FROM lowongans l JOIN target_users t ON t.id = l.spv_id WHERE NOT (l.prodi_id <=> target_id)
        UNION ALL SELECT COUNT(*) FROM pembekalan_presensis p JOIN pembekalans b ON b.id = p.pembekalan_id
            LEFT JOIN target_users t ON t.id = p.user_id WHERE b.prodi_id = target_id AND t.id IS NULL
        UNION ALL SELECT COUNT(*) FROM logbooks l JOIN target_users t ON t.id = l.verifikator_id
            WHERE l.user_id NOT IN (SELECT id FROM target_users)
        UNION ALL SELECT COUNT(*) FROM laporan_akhirs l JOIN target_users t ON t.id = l.verifikator_id
            WHERE l.user_id NOT IN (SELECT id FROM target_users)
        UNION ALL SELECT COUNT(*) FROM seminars s JOIN target_users t ON t.id IN (s.pembimbing_id, s.penguji_1_id, s.penguji_2_id)
            WHERE s.user_id NOT IN (SELECT id FROM target_users)
        UNION ALL SELECT COUNT(*) FROM penilaians n JOIN target_users t ON t.id = n.penilai_id
            JOIN pendaftarans p ON p.id = n.pendaftaran_id WHERE p.user_id NOT IN (SELECT id FROM target_users)
        UNION ALL SELECT COUNT(*) FROM logbooks l JOIN pendaftarans p ON p.id = l.pendaftaran_id
            JOIN target_users t ON t.id = p.user_id WHERE l.user_id NOT IN (SELECT id FROM target_users)
        UNION ALL SELECT COUNT(*) FROM absensis a JOIN pendaftarans p ON p.id = a.pendaftaran_id
            JOIN target_users t ON t.id = p.user_id WHERE a.user_id NOT IN (SELECT id FROM target_users)
        UNION ALL SELECT COUNT(*) FROM seminars s JOIN pendaftarans p ON p.id = s.pendaftaran_id
            JOIN target_users t ON t.id = p.user_id WHERE s.user_id NOT IN (SELECT id FROM target_users)
        UNION ALL SELECT COUNT(*) FROM laporan_akhirs l JOIN pendaftarans p ON p.id = l.pendaftaran_id
            JOIN target_users t ON t.id = p.user_id WHERE l.user_id NOT IN (SELECT id FROM target_users)
    ) AS dependency_checks;
    SELECT conflicts AS referensi_lintas_prodi_atau_akun_bersama;
    IF conflicts <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ditemukan data lintas prodi atau akun bersama. Penghapusan dibatalkan.';
    END IF;
    IF apply_cleanup = 1 AND NOT (expected_accounts <=> account_count) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah akun berbeda dari hasil simulasi. Penghapusan dibatalkan.';
    END IF;

    DELETE m FROM model_has_permissions m JOIN sigmavo_trk_users t ON t.id = m.model_id
    WHERE m.model_type = CONCAT('App', CHAR(92), 'Models', CHAR(92), 'User');
    DELETE m FROM model_has_roles m JOIN sigmavo_trk_users t ON t.id = m.model_id
    WHERE m.model_type = CONCAT('App', CHAR(92), 'Models', CHAR(92), 'User');
    DELETE s FROM sessions s JOIN sigmavo_trk_users t ON t.id = s.user_id;
    DELETE r FROM password_reset_tokens r JOIN users u ON u.email = r.email JOIN sigmavo_trk_users t ON t.id = u.id;

    DELETE u FROM users u JOIN sigmavo_trk_users t ON t.id = u.id;
    DELETE FROM lowongans WHERE prodi_id = target_id;
    DELETE FROM pembekalans WHERE prodi_id = target_id;
    DELETE FROM template_dokumens WHERE prodi_id = target_id;
    DELETE FROM prodis WHERE id = target_id;

    IF apply_cleanup = 1 THEN
        COMMIT;
        SELECT 'COMMIT' AS hasil, account_count AS akun_dihapus;
    ELSE
        ROLLBACK;
        SELECT 'ROLLBACK (simulasi)' AS hasil, account_count AS akun_target;
    END IF;
    DROP TEMPORARY TABLE sigmavo_trk_users;
END//
DELIMITER ;

-- Jalankan seluruh file dalam satu koneksi. CALL mewarisi variabel dari awal file.
CALL sigmavo_cleanup_test_trk(@target_prodi_id, @expected_accounts, @commit_cleanup);
DROP PROCEDURE sigmavo_cleanup_test_trk;
