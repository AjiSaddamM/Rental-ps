-- ============================================================
-- Migration v6 Bugfix
-- Jalankan sekali di database yang sudah ada (bukan fresh install)
-- ============================================================

-- 1. Tambah kolom booking_sewa_id di tabel sewa_harian (jika belum ada)
ALTER TABLE sewa_harian
    ADD COLUMN IF NOT EXISTS booking_sewa_id INT NULL
        COMMENT 'Link ke booking_sewa jika sewa berasal dari booking member'
        AFTER user_id;

-- 2. (Opsional) Tambah foreign key jika diinginkan
-- ALTER TABLE sewa_harian
--     ADD CONSTRAINT fk_sh_booking_sewa
--     FOREIGN KEY (booking_sewa_id) REFERENCES booking_sewa(id)
--     ON DELETE SET NULL;

-- Selesai
SELECT 'Migration v6 bugfix berhasil dijalankan.' AS info;
