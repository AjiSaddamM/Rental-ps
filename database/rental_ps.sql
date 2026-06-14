-- ============================================================
--  DATABASE: rental_ps
--  Sistem Manajemen Rental PlayStation
-- ============================================================

CREATE DATABASE IF NOT EXISTS rental_ps CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rental_ps;

-- ------------------------------------------------------------
-- 1. USERS (Admin & Member)
-- ------------------------------------------------------------
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NULL,             -- NULL untuk member (login tanpa pw)
    role        ENUM('admin','member') DEFAULT 'member',
    no_hp       VARCHAR(20),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- 2. KONSOL (Unit PS di Tempat)
-- ------------------------------------------------------------
CREATE TABLE konsol (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    kode        VARCHAR(20) NOT NULL UNIQUE,   -- contoh: PS5-01
    tipe        ENUM('PS3','PS4','PS5') NOT NULL,
    ruangan     ENUM('Normal','VIP','Private') NOT NULL,
    nomor       INT NOT NULL,
    status      ENUM('tersedia','dipakai','dipesan','maintenance') DEFAULT 'tersedia',
    kondisi     VARCHAR(100) DEFAULT 'Baik',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- 3. PAKET HARGA (Per Jam & Paket Lossss)
-- ------------------------------------------------------------
CREATE TABLE paket_harga (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nama_paket      VARCHAR(100) NOT NULL,       -- contoh: Per Jam, Paket 3 Jam, Lossss
    tipe_paket      ENUM('perjam','paket','lossss') NOT NULL,
    tipe_ps         ENUM('PS3','PS4','PS5','semua') DEFAULT 'semua',
    ruangan         ENUM('Normal','VIP','Private','semua') DEFAULT 'semua',
    durasi_jam      INT NULL,                    -- NULL untuk per jam & lossss
    harga           DECIMAL(10,2) NOT NULL,
    deskripsi       TEXT,
    aktif           TINYINT(1) DEFAULT 1,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- 4. SESI BERMAIN
-- ------------------------------------------------------------
CREATE TABLE sesi_bermain (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    konsol_id       INT NOT NULL,
    user_id         INT NULL,                    -- NULL jika tamu
    nama_tamu       VARCHAR(100) NULL,
    paket_id        INT NOT NULL,
    waktu_mulai     DATETIME NOT NULL,
    waktu_selesai   DATETIME NULL,
    durasi_menit    INT NULL,
    total_biaya     DECIMAL(10,2) NULL,
    diskon_poin     DECIMAL(10,2) DEFAULT 0,
    total_bayar     DECIMAL(10,2) NULL,
    metode_bayar    ENUM('cash','qris','transfer') DEFAULT 'cash',
    status          ENUM('aktif','selesai','dibatalkan') DEFAULT 'aktif',
    catatan         TEXT,
    created_by      INT,                         -- admin yang memulai sesi
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (konsol_id) REFERENCES konsol(id),
    FOREIGN KEY (user_id)   REFERENCES users(id),
    FOREIGN KEY (paket_id)  REFERENCES paket_harga(id)
);

-- ------------------------------------------------------------
-- 5. POIN MEMBER
-- ------------------------------------------------------------
CREATE TABLE poin_member (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    sesi_id         INT NULL,
    poin            INT NOT NULL,                -- + tambah, - kurang
    keterangan      VARCHAR(200),
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (sesi_id) REFERENCES sesi_bermain(id)
);

-- ------------------------------------------------------------
-- 6. REWARD POIN
-- ------------------------------------------------------------
CREATE TABLE reward_poin (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nama_reward     VARCHAR(100) NOT NULL,       -- Gratis Minum, Gratis 1 Jam, dll
    poin_dibutuhkan INT NOT NULL,
    tipe            ENUM('minuman','makanan','diskon_persen','gratis_jam') NOT NULL,
    nilai           DECIMAL(10,2) NULL,          -- nominal diskon / jam gratis
    stok            INT DEFAULT 999,
    aktif           TINYINT(1) DEFAULT 1,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- 7. PENUKARAN REWARD
-- ------------------------------------------------------------
CREATE TABLE penukaran_reward (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    reward_id       INT NOT NULL,
    poin_ditukar    INT NOT NULL,
    status          ENUM('menunggu','diklaim','kadaluarsa') DEFAULT 'menunggu',
    tgl_klaim       DATETIME NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id),
    FOREIGN KEY (reward_id) REFERENCES reward_poin(id)
);

-- ------------------------------------------------------------
-- 8. KONSOL SEWA HARIAN (Unit terpisah dari tempat)
-- ------------------------------------------------------------
CREATE TABLE konsol_harian (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    kode        VARCHAR(20) NOT NULL UNIQUE,     -- contoh: PS5-H1
    tipe        ENUM('PS3','PS4','PS5') NOT NULL,
    nama_unit   VARCHAR(100),
    kondisi     ENUM('Baik','Perlu Servis','Rusak') DEFAULT 'Baik',
    harga_hari  DECIMAL(10,2) NOT NULL,
    status      ENUM('tersedia','disewa') DEFAULT 'tersedia',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- 9. TRANSAKSI SEWA HARIAN
-- ------------------------------------------------------------
CREATE TABLE sewa_harian (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    konsol_harian_id INT NOT NULL,
    user_id         INT NOT NULL,
    booking_sewa_id INT NULL,          -- link ke booking_sewa jika dari booking member
    tgl_sewa        DATE NOT NULL,
    tgl_jatuh_tempo DATE NOT NULL,
    tgl_kembali     DATETIME NULL,
    jumlah_hari     INT NOT NULL,
    harga_per_hari  DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    jam_telat       INT DEFAULT 0,
    biaya_penalti   DECIMAL(10,2) DEFAULT 0,     -- Rp 15.000 per jam telat
    total_bayar     DECIMAL(10,2) NULL,
    metode_bayar    ENUM('cash','qris','transfer') DEFAULT 'cash',
    status          ENUM('aktif','kembali','terlambat') DEFAULT 'aktif',
    catatan         TEXT,
    created_by      INT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (konsol_harian_id) REFERENCES konsol_harian(id),
    FOREIGN KEY (user_id)          REFERENCES users(id)
);

-- ------------------------------------------------------------
-- 10. KARYAWAN
-- ------------------------------------------------------------
CREATE TABLE karyawan (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL,
    jabatan     ENUM('Kasir','Operator','Teknisi','Manajer') NOT NULL,
    no_hp       VARCHAR(20),
    alamat      TEXT,
    tgl_masuk   DATE,
    status      ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- 11. JADWAL SHIFT
-- ------------------------------------------------------------
CREATE TABLE jadwal_shift (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    karyawan_id     INT NOT NULL,
    tgl_shift       DATE NOT NULL,
    shift           ENUM('Pagi','Siang','Malam') NOT NULL,  -- Pagi:07-15, Siang:15-23, Malam:23-07
    jam_mulai       TIME NOT NULL,
    jam_selesai     TIME NOT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (karyawan_id) REFERENCES karyawan(id)
);

-- ------------------------------------------------------------
-- 12. ABSENSI
-- ------------------------------------------------------------
CREATE TABLE absensi (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    karyawan_id     INT NOT NULL,
    tgl_absen       DATE NOT NULL,
    jam_masuk       TIME NULL,
    jam_keluar      TIME NULL,
    status          ENUM('hadir','izin','sakit','alpha') DEFAULT 'hadir',
    catatan         VARCHAR(255),
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_absen (karyawan_id, tgl_absen),
    FOREIGN KEY (karyawan_id) REFERENCES karyawan(id)
);

-- ============================================================
--  DATA AWAL (Seed Data)
-- ============================================================

-- Admin
INSERT INTO users (nama, email, password, role) VALUES
('Super Admin', 'admin@gamezone.com', 'admin123', 'admin');
-- Password default: admin123
-- Akan otomatis di-hash bcrypt saat login pertama kali
-- Atau jalankan public/setup.php?key=gamezone2025 untuk reset manual

-- Konsol Normal
INSERT INTO konsol (kode, tipe, ruangan, nomor) VALUES
('PS3-01','PS3','Normal',1),('PS3-02','PS3','Normal',2),
('PS4-01','PS4','Normal',1),('PS4-02','PS4','Normal',2),
('PS5-01','PS5','Normal',1),('PS5-02','PS5','Normal',2);
-- Konsol VIP
INSERT INTO konsol (kode, tipe, ruangan, nomor) VALUES
('PS3-V1','PS3','VIP',1),
('PS4-V1','PS4','VIP',1),('PS4-V2','PS4','VIP',2),
('PS5-V1','PS5','VIP',1),('PS5-V2','PS5','VIP',2);
-- Konsol Private
INSERT INTO konsol (kode, tipe, ruangan, nomor) VALUES
('PS4-P1','PS4','Private',1),
('PS5-P1','PS5','Private',1),('PS5-P2','PS5','Private',2);

-- Paket Harga
INSERT INTO paket_harga (nama_paket, tipe_paket, tipe_ps, ruangan, durasi_jam, harga) VALUES
-- Normal Per Jam
('Per Jam PS3 Normal','perjam','PS3','Normal',NULL,9000),
('Per Jam PS4 Normal','perjam','PS4','Normal',NULL,12000),
('Per Jam PS5 Normal','perjam','PS5','Normal',NULL,15000),
-- Paket Normal
('Paket 3 Jam PS3','paket','PS3','Normal',3,25000),
('Paket 5 Jam PS3','paket','PS3','Normal',5,40000),
('Paket 3 Jam PS4','paket','PS4','Normal',3,32000),
('Paket 5 Jam PS4','paket','PS4','Normal',5,50000),
('Paket 3 Jam PS5','paket','PS5','Normal',3,40000),
('Paket 5 Jam PS5','paket','PS5','Normal',5,65000),
-- Lossss Normal (open hour)
('Lossss PS3 Normal','lossss','PS3','Normal',NULL,50000),
('Lossss PS4 Normal','lossss','PS4','Normal',NULL,65000),
('Lossss PS5 Normal','lossss','PS5','Normal',NULL,80000),
-- VIP Per Jam
('Per Jam PS4 VIP','perjam','PS4','VIP',NULL,18000),
('Per Jam PS5 VIP','perjam','PS5','VIP',NULL,22000),
-- VIP Paket
('Paket 3 Jam PS4 VIP','paket','PS4','VIP',3,48000),
('Paket 3 Jam PS5 VIP','paket','PS5','VIP',3,58000),
-- Lossss VIP
('Lossss PS4 VIP','lossss','PS4','VIP',NULL,85000),
('Lossss PS5 VIP','lossss','PS5','VIP',NULL,100000),
-- Private Per Jam
('Per Jam PS4 Private','perjam','PS4','Private',NULL,25000),
('Per Jam PS5 Private','perjam','PS5','Private',NULL,30000),
-- Lossss Private
('Lossss PS4 Private','lossss','PS4','Private',NULL,120000),
('Lossss PS5 Private','lossss','PS5','Private',NULL,150000);

-- Reward Poin
INSERT INTO reward_poin (nama_reward, poin_dibutuhkan, tipe, nilai) VALUES
('Gratis Minum',   200, 'minuman',       10000),
('Gratis Snack',   150, 'makanan',       8000),
('Diskon 20%',     300, 'diskon_persen', 20),
('Diskon 30%',     450, 'diskon_persen', 30),
('Gratis 1 Jam',   500, 'gratis_jam',    1);

-- Konsol Harian
INSERT INTO konsol_harian (kode, tipe, nama_unit, harga_hari) VALUES
('PS4-H1','PS4','PS4 Slim Bundle',  100000),
('PS4-H2','PS4','PS4 Pro Bundle',   120000),
('PS5-H1','PS5','PS5 Digital',      175000),
('PS5-H2','PS5','PS5 Disc Edition', 200000),
('PS3-H1','PS3','PS3 Fat Bundle',    60000);

-- Karyawan
INSERT INTO karyawan (nama, jabatan, no_hp, tgl_masuk) VALUES
('Andi Saputra',  'Kasir',    '081234567890', '2023-01-15'),
('Benny Kurnia',  'Teknisi',  '081234567891', '2023-03-01'),
('Cindy Lestari', 'Operator', '081234567892', '2023-05-10'),
('Dimas Rizaldi', 'Operator', '081234567893', '2024-01-20');

-- ============================================================
--  TABEL TAMBAHAN: BOOKING (dengan DP 50%)
-- ============================================================
CREATE TABLE IF NOT EXISTS booking (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_booking    VARCHAR(20) NOT NULL UNIQUE,     -- contoh: BK-20240609-001
    user_id         INT NOT NULL,
    konsol_id       INT NOT NULL,
    paket_id        INT NOT NULL,
    tgl_booking     DATE NOT NULL,
    jam_mulai       TIME NOT NULL,
    jam_selesai     TIME NULL,
    total_estimasi  DECIMAL(10,2) NOT NULL,
    dp_persen       INT DEFAULT 50,                  -- persentase DP (default 50%)
    jumlah_dp       DECIMAL(10,2) NOT NULL,          -- nominal DP dibayar
    sisa_bayar      DECIMAL(10,2) NOT NULL,          -- sisa yang dibayar saat bermain
    metode_dp       ENUM('cash','qris','transfer') DEFAULT 'cash',
    status          ENUM('menunggu','dikonfirmasi','aktif','selesai','batal','no_show') DEFAULT 'menunggu',
    catatan         TEXT,
    created_by      INT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id),
    FOREIGN KEY (konsol_id) REFERENCES konsol(id),
    FOREIGN KEY (paket_id)  REFERENCES paket_harga(id)
);

-- ============================================================
--  TAMBAHAN TABEL: pengaturan (QRIS, rekening, dsb)
-- ============================================================
CREATE TABLE IF NOT EXISTS pengaturan (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    kunci       VARCHAR(100) NOT NULL UNIQUE,
    nilai       TEXT,
    keterangan  VARCHAR(255),
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT IGNORE INTO pengaturan (kunci, nilai, keterangan) VALUES
('qris_gambar',    '', 'Path gambar QRIS'),
('rekening_nama',  'GameZone PS Rental', 'Nama rekening tujuan'),
('rekening_bank',  'BCA', 'Nama bank'),
('rekening_nomor', '1234567890', 'Nomor rekening'),
('rekening_atas_nama', 'PT GameZone Indonesia', 'Atas nama rekening');

-- Kolom bukti pembayaran di tabel booking
ALTER TABLE booking
    ADD COLUMN IF NOT EXISTS bukti_dp      VARCHAR(255) NULL COMMENT 'Path foto bukti DP',
    ADD COLUMN IF NOT EXISTS catatan_admin VARCHAR(500) NULL;

-- Status maintenance sudah ada di ENUM konsol — pastikan include
-- ALTER TABLE konsol MODIFY status ENUM('tersedia','dipakai','dipesan','maintenance');
-- (sudah ada di schema awal, skip jika error)

-- Booking sewa harian
CREATE TABLE IF NOT EXISTS booking_sewa (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_booking    VARCHAR(20) NOT NULL UNIQUE,
    user_id         INT NOT NULL,
    konsol_harian_id INT NOT NULL,
    tgl_booking     DATE NOT NULL,    -- tanggal mulai sewa
    jumlah_hari     INT NOT NULL DEFAULT 1,
    harga_per_hari  DECIMAL(10,2) NOT NULL,
    total_estimasi  DECIMAL(10,2) NOT NULL,
    dp_persen       INT DEFAULT 50,
    jumlah_dp       DECIMAL(10,2) NOT NULL,
    sisa_bayar      DECIMAL(10,2) NOT NULL,
    metode_dp       ENUM('cash','qris','transfer') DEFAULT 'cash',
    bukti_dp        VARCHAR(255) NULL,
    status          ENUM('menunggu','dikonfirmasi','aktif','selesai','batal') DEFAULT 'menunggu',
    catatan         TEXT,
    catatan_admin   VARCHAR(500) NULL,
    created_by      INT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)            REFERENCES users(id),
    FOREIGN KEY (konsol_harian_id)   REFERENCES konsol_harian(id)
);
