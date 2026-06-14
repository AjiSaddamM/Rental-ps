-- ============================================================
--  rental_ps UPDATE SCRIPT
--  Jalankan file ini jika sudah punya database lama
--  Aman dijalankan berkali-kali (IF NOT EXISTS / IGNORE)
-- ============================================================

-- 1. Tabel pengaturan (QRIS, rekening bank)
CREATE TABLE IF NOT EXISTS pengaturan (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    kunci       VARCHAR(100) NOT NULL UNIQUE,
    nilai       TEXT,
    keterangan  VARCHAR(255),
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT IGNORE INTO pengaturan (kunci, nilai, keterangan) VALUES
('qris_gambar',       '',                  'Path gambar QRIS'),
('rekening_nama',     'GameZone PS Rental','Nama rental'),
('rekening_bank',     'BCA',               'Nama bank'),
('rekening_nomor',    '1234567890',        'Nomor rekening'),
('rekening_atas_nama','PT GameZone',       'Atas nama rekening');

-- 2. Kolom bukti_dp & catatan_admin di tabel booking
ALTER TABLE booking
    ADD COLUMN IF NOT EXISTS bukti_dp      VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS catatan_admin VARCHAR(500) NULL;

-- 3. Tabel booking_sewa (booking PS sewa harian)
CREATE TABLE IF NOT EXISTS booking_sewa (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    kode_booking     VARCHAR(20) NOT NULL UNIQUE,
    user_id          INT NOT NULL,
    konsol_harian_id INT NOT NULL,
    tgl_booking      DATE NOT NULL,
    jumlah_hari      INT NOT NULL DEFAULT 1,
    harga_per_hari   DECIMAL(10,2) NOT NULL,
    total_estimasi   DECIMAL(10,2) NOT NULL,
    dp_persen        INT DEFAULT 50,
    jumlah_dp        DECIMAL(10,2) NOT NULL,
    sisa_bayar       DECIMAL(10,2) NOT NULL,
    metode_dp        ENUM('cash','qris','transfer') DEFAULT 'cash',
    bukti_dp         VARCHAR(255) NULL,
    status           ENUM('menunggu','dikonfirmasi','aktif','selesai','batal') DEFAULT 'menunggu',
    catatan          TEXT,
    catatan_admin    VARCHAR(500) NULL,
    created_by       INT,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)            REFERENCES users(id),
    FOREIGN KEY (konsol_harian_id)   REFERENCES konsol_harian(id)
);

-- 4. Tabel booking PS reguler (booking slot jam)
CREATE TABLE IF NOT EXISTS booking (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_booking    VARCHAR(20) NOT NULL UNIQUE,
    user_id         INT NOT NULL,
    konsol_id       INT NOT NULL,
    paket_id        INT NOT NULL,
    tgl_booking     DATE NOT NULL,
    jam_mulai       TIME NOT NULL,
    jam_selesai     TIME NULL,
    total_estimasi  DECIMAL(10,2) NOT NULL,
    dp_persen       INT DEFAULT 50,
    jumlah_dp       DECIMAL(10,2) NOT NULL,
    sisa_bayar      DECIMAL(10,2) NOT NULL,
    metode_dp       ENUM('cash','qris','transfer') DEFAULT 'cash',
    bukti_dp        VARCHAR(255) NULL,
    catatan_admin   VARCHAR(500) NULL,
    status          ENUM('menunggu','dikonfirmasi','aktif','selesai','batal','no_show') DEFAULT 'menunggu',
    catatan         TEXT,
    created_by      INT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id),
    FOREIGN KEY (konsol_id) REFERENCES konsol(id),
    FOREIGN KEY (paket_id)  REFERENCES paket_harga(id)
);

-- 5. Pastikan status maintenance ada di konsol
-- (Jalankan hanya jika belum ada nilai 'maintenance' di ENUM)
-- ALTER TABLE konsol MODIFY COLUMN status ENUM('tersedia','dipakai','dipesan','maintenance') DEFAULT 'tersedia';
