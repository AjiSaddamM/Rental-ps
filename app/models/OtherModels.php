<?php
// app/models/OtherModels.php
// Berisi: PoinModel, SewaHarianModel, KaryawanModel, AbsensiModel
require_once __DIR__ . '/../../config/config.php';

// ============================================================
// PoinModel
// ============================================================
class PoinModel {
    private Database $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function getSaldo(int $userId): int {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(poin),0) AS saldo FROM poin_member WHERE user_id=?"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        return (int)$stmt->get_result()->fetch_assoc()['saldo'];
    }

    public function tambah(int $userId, int $poin, ?int $sesiId, string $ket): int {
        $stmt = $this->db->prepare(
            "INSERT INTO poin_member (user_id, sesi_id, poin, keterangan) VALUES (?,?,?,?)"
        );
        $stmt->bind_param('iiis', $userId, $sesiId, $poin, $ket);
        $stmt->execute();
        return $this->db->lastInsertId();
    }

    public function kurangi(int $userId, int $poin, string $ket): bool {
        if ($this->getSaldo($userId) < $poin) return false;
        $poinNegatif = -$poin;
        $stmt = $this->db->prepare(
            "INSERT INTO poin_member (user_id, poin, keterangan) VALUES (?,?,?)"
        );
        $stmt->bind_param('iis', $userId, $poinNegatif, $ket);
        return $stmt->execute();
    }

    public function getRiwayat(int $userId): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM poin_member WHERE user_id=? ORDER BY created_at DESC LIMIT 50"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function tukar(int $userId, int $rewardId): array {
        $stmt = $this->db->prepare("SELECT * FROM reward_poin WHERE id=? AND aktif=1");
        $stmt->bind_param('i', $rewardId);
        $stmt->execute();
        $reward = $stmt->get_result()->fetch_assoc();
        if (!$reward) return ['error' => 'Reward tidak ditemukan'];
        if ($this->getSaldo($userId) < $reward['poin_dibutuhkan'])
            return ['error' => 'Poin tidak cukup'];

        $this->kurangi($userId, $reward['poin_dibutuhkan'], "Tukar: {$reward['nama_reward']}");

        $stmt2 = $this->db->prepare(
            "INSERT INTO penukaran_reward (user_id, reward_id, poin_ditukar) VALUES (?,?,?)"
        );
        $poinDitukar = (int)$reward['poin_dibutuhkan'];
        $stmt2->bind_param('iii', $userId, $rewardId, $poinDitukar);
        $stmt2->execute();

        return ['success' => true, 'reward' => $reward['nama_reward']];
    }
}

// ============================================================
// SewaHarianModel
// ============================================================
class SewaHarianModel {
    private Database $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function getAll(): array {
        return $this->db->query(
            "SELECT sh.*,
                kh.kode, kh.tipe AS tipe_ps, kh.nama_unit,
                u.nama AS nama_penyewa, u.no_hp,
                CASE
                  WHEN sh.status != 'kembali'
                  THEN GREATEST(0, TIMESTAMPDIFF(HOUR, CONCAT(sh.tgl_jatuh_tempo,' 23:59:59'), NOW()))
                  ELSE sh.jam_telat
                END AS jam_telat
             FROM sewa_harian sh
             JOIN konsol_harian kh ON sh.konsol_harian_id = kh.id
             JOIN users u ON sh.user_id = u.id
             ORDER BY sh.created_at DESC"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function getRiwayat(int $limit = 10): array {
        $stmt = $this->db->prepare(
            "SELECT sh.*,
                kh.kode, kh.tipe AS tipe_ps, kh.nama_unit,
                u.nama AS nama_penyewa
             FROM sewa_harian sh
             JOIN konsol_harian kh ON sh.konsol_harian_id = kh.id
             JOIN users u ON sh.user_id = u.id
             WHERE sh.status IN ('kembali','terlambat_kembali')
             ORDER BY sh.tgl_kembali DESC
             LIMIT ?"
        );
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAktif(): array {
        return $this->db->query(
            "SELECT sh.*,
                kh.kode, kh.tipe AS tipe_ps, kh.nama_unit,
                u.nama AS nama_penyewa,
                GREATEST(0, TIMESTAMPDIFF(HOUR, CONCAT(sh.tgl_jatuh_tempo,' 23:59:59'), NOW())) AS jam_telat
             FROM sewa_harian sh
             JOIN konsol_harian kh ON sh.konsol_harian_id = kh.id
             JOIN users u ON sh.user_id = u.id
             WHERE sh.status IN ('aktif','terlambat')
             ORDER BY sh.tgl_jatuh_tempo ASC"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function create(array $d): int {
        $stmt = $this->db->prepare(
            "INSERT INTO sewa_harian
                (konsol_harian_id, user_id, tgl_sewa, tgl_jatuh_tempo,
                 jumlah_hari, harga_per_hari, subtotal, metode_bayar, created_by)
             VALUES (?,?,?,?,?,?,?,?,?)"
        );
        $konsolHarianId = (int)$d['konsol_harian_id'];
        $userId         = (int)$d['user_id'];
        $tglSewa        = $d['tgl_sewa'];
        $tglTempo       = $d['tgl_jatuh_tempo'];
        $jumlahHari     = (int)$d['jumlah_hari'];
        $hargaPerHari   = (float)$d['harga_per_hari'];
        $subtotal       = $hargaPerHari * $jumlahHari;
        $metodeBayar    = $d['metode_bayar'] ?? 'cash';
        $createdBy      = (int)($d['created_by'] ?? 0);

        $stmt->bind_param('iissiddsi',
            $konsolHarianId, $userId, $tglSewa, $tglTempo,
            $jumlahHari, $hargaPerHari, $subtotal, $metodeBayar, $createdBy
        );
        $stmt->execute();
        $id = $this->db->lastInsertId();

        $kId  = $konsolHarianId;
        $stmt2 = $this->db->prepare("UPDATE konsol_harian SET status='disewa' WHERE id=?");
        $stmt2->bind_param('i', $kId);
        $stmt2->execute();

        return $id;
    }

    public function kembalikan(int $id): array {
        $stmt = $this->db->prepare(
            "SELECT sh.*, kh.harga_hari FROM sewa_harian sh
             JOIN konsol_harian kh ON sh.konsol_harian_id = kh.id
             WHERE sh.id=?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) return ['error' => 'Data tidak ditemukan'];

        $jamTelat   = max(0, (int)ceil(
            (time() - strtotime($row['tgl_jatuh_tempo'] . ' 23:59:59')) / 3600
        ));
        $penalti    = $jamTelat * PENALTI_PER_JAM;
        $totalBayar = (float)$row['subtotal'] + $penalti;
        $status     = $jamTelat > 0 ? 'terlambat' : 'kembali';

        $stmt2 = $this->db->prepare(
            "UPDATE sewa_harian
             SET tgl_kembali=NOW(), jam_telat=?, biaya_penalti=?,
                 total_bayar=?, status=?, updated_at=NOW()
             WHERE id=?"
        );
        $stmt2->bind_param('iddsi', $jamTelat, $penalti, $totalBayar, $status, $id);
        $stmt2->execute();

        $kId   = (int)$row['konsol_harian_id'];
        $stmt3 = $this->db->prepare("UPDATE konsol_harian SET status='tersedia' WHERE id=?");
        $stmt3->bind_param('i', $kId);
        $stmt3->execute();

        return ['jam_telat' => $jamTelat, 'penalti' => $penalti, 'total_bayar' => $totalBayar];
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare(
            "DELETE FROM sewa_harian WHERE id=? AND status='aktif'"
        );
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }
}

// ============================================================
// KaryawanModel
// ============================================================
class KaryawanModel {
    private Database $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function getAll(): array {
        return $this->db->query(
            "SELECT * FROM karyawan WHERE status='aktif' ORDER BY nama"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM karyawan WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    public function create(array $d): int {
        $stmt = $this->db->prepare(
            "INSERT INTO karyawan (nama, jabatan, no_hp, alamat, tgl_masuk) VALUES (?,?,?,?,?)"
        );
        $nama     = $d['nama'];
        $jabatan  = $d['jabatan'];
        $noHp     = $d['no_hp']     ?? null;
        $alamat   = $d['alamat']    ?? null;
        $tglMasuk = $d['tgl_masuk'] ?? null;

        $stmt->bind_param('sssss', $nama, $jabatan, $noHp, $alamat, $tglMasuk);
        $stmt->execute();
        return $this->db->lastInsertId();
    }

    public function update(int $id, array $d): bool {
        $stmt = $this->db->prepare(
            "UPDATE karyawan SET nama=?,jabatan=?,no_hp=?,alamat=? WHERE id=?"
        );
        $nama    = $d['nama'];
        $jabatan = $d['jabatan'];
        $noHp    = $d['no_hp']  ?? null;
        $alamat  = $d['alamat'] ?? null;

        $stmt->bind_param('ssssi', $nama, $jabatan, $noHp, $alamat, $id);
        return $stmt->execute();
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("UPDATE karyawan SET status='nonaktif' WHERE id=?");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public function getJadwalMingguIni(): array {
        return $this->db->query(
            "SELECT js.*, k.nama, k.jabatan
             FROM jadwal_shift js
             JOIN karyawan k ON js.karyawan_id = k.id
             WHERE js.tgl_shift BETWEEN
                DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
                AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY)
             ORDER BY js.tgl_shift, js.shift"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function setShift(int $karyawanId, string $tanggal, string $shift): void {
        $jamMulai   = ['Pagi'=>'07:00:00','Siang'=>'15:00:00','Malam'=>'23:00:00'][$shift] ?? '07:00:00';
        $jamSelesai = ['Pagi'=>'15:00:00','Siang'=>'23:00:00','Malam'=>'07:00:00'][$shift] ?? '15:00:00';

        $stmt = $this->db->prepare(
            "INSERT INTO jadwal_shift (karyawan_id, tgl_shift, shift, jam_mulai, jam_selesai)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE shift=VALUES(shift),
                jam_mulai=VALUES(jam_mulai), jam_selesai=VALUES(jam_selesai)"
        );
        $stmt->bind_param('issss', $karyawanId, $tanggal, $shift, $jamMulai, $jamSelesai);
        $stmt->execute();
    }
}

// ============================================================
// AbsensiModel
// ============================================================
class AbsensiModel {
    private Database $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function getHariIni(): array {
        return $this->db->query(
            "SELECT a.*, k.id AS karyawan_id, k.nama, k.jabatan,
                js.shift, js.jam_mulai, js.jam_selesai
             FROM karyawan k
             LEFT JOIN absensi a ON k.id = a.karyawan_id AND a.tgl_absen = CURDATE()
             LEFT JOIN jadwal_shift js ON k.id = js.karyawan_id AND js.tgl_shift = CURDATE()
             WHERE k.status='aktif'
             ORDER BY k.nama"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function checkIn(int $karyawanId): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO absensi (karyawan_id, tgl_absen, jam_masuk, status)
             VALUES (?, CURDATE(), CURTIME(), 'hadir')
             ON DUPLICATE KEY UPDATE jam_masuk=CURTIME(), status='hadir'"
        );
        $stmt->bind_param('i', $karyawanId);
        return $stmt->execute();
    }

    public function checkOut(int $karyawanId): bool {
        $stmt = $this->db->prepare(
            "UPDATE absensi SET jam_keluar=CURTIME()
             WHERE karyawan_id=? AND tgl_absen=CURDATE()"
        );
        $stmt->bind_param('i', $karyawanId);
        return $stmt->execute();
    }

    public function tandaiIzin(int $karyawanId, string $status, string $catatan = ''): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO absensi (karyawan_id, tgl_absen, status, catatan)
             VALUES (?, CURDATE(), ?, ?)
             ON DUPLICATE KEY UPDATE status=VALUES(status), catatan=VALUES(catatan)"
        );
        $stmt->bind_param('iss', $karyawanId, $status, $catatan);
        return $stmt->execute();
    }

    public function getRekap(int $karyawanId, string $bulan): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM absensi
             WHERE karyawan_id=? AND DATE_FORMAT(tgl_absen,'%Y-%m')=?
             ORDER BY tgl_absen"
        );
        $stmt->bind_param('is', $karyawanId, $bulan);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
