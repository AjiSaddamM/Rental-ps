<?php
// app/models/BookingModel.php
// ============================================================
//  INHERITANCE  : BookingModel extends BaseModel
//  ENCAPSULATION: Semua properti private/protected
//  POLYMORPHISM : Override softDelete() dengan logika khusus
//  ABSTRACTION  : Implements interface Pembayaran
// ============================================================

require_once __DIR__ . '/BaseModel.php';

/**
 * INHERITANCE: BookingModel mewarisi semua method dari BaseModel
 * ABSTRACTION: Mengimplementasikan interface Pembayaran
 */
class BookingModel extends BaseModel implements Pembayaran {

    /** ENCAPSULATION: Konstanta private, hanya diketahui kelas ini */
    private const DP_DEFAULT_PERSEN = 50;
    private const STATUS_MENUNGGU   = 'menunggu';
    private const STATUS_DIKONFIRM  = 'dikonfirmasi';
    private const STATUS_AKTIF      = 'aktif';
    private const STATUS_SELESAI    = 'selesai';
    private const STATUS_BATAL      = 'batal';
    private const STATUS_NOSHOW     = 'no_show';

    /** ENCAPSULATION: State internal yang di-cache */
    private ?array $currentBooking = null;

    // --------------------------------------------------------
    //  ABSTRACTION: Implementasi method abstract dari BaseModel
    // --------------------------------------------------------

    public function getTableName(): string { return 'booking'; }

    public function getAll(): array {
        return $this->fetchAll(
            "SELECT b.*, k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                u.nama AS nama_member, u.no_hp,
                ph.nama_paket, ph.harga
             FROM booking b
             JOIN konsol k ON b.konsol_id = k.id
             JOIN users u ON b.user_id = u.id
             JOIN paket_harga ph ON b.paket_id = ph.id
             ORDER BY b.tgl_booking DESC, b.jam_mulai ASC"
        );
    }

    public function getById(int $id): array|false {
        $row = $this->fetchOne(
            "SELECT b.*, k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                u.nama AS nama_member, u.no_hp, u.email,
                ph.nama_paket, ph.tipe_paket, ph.durasi_jam, ph.harga
             FROM booking b
             JOIN konsol k ON b.konsol_id = k.id
             JOIN users u ON b.user_id = u.id
             JOIN paket_harga ph ON b.paket_id = ph.id
             WHERE b.id = ?",
            'i', $id
        );
        if ($row) $this->currentBooking = $row;
        return $row;
    }

    /**
     * POLYMORPHISM: Override softDelete — booking dibatalkan (bukan dihapus fisik)
     * karena butuh histori untuk laporan keuangan
     */
    public function delete(int $id): bool {
        return $this->softDelete($id);
    }

    public function softDelete(int $id): bool {
        $bk = $this->getById($id);
        if (!$bk || !in_array($bk['status'], [self::STATUS_MENUNGGU, self::STATUS_DIKONFIRM])) {
            return false;
        }
        // Bebaskan konsol hanya jika booking untuk hari ini
        if ($bk['tgl_booking'] === date('Y-m-d')) {
            $km = new KonsolModel();
            $km->updateStatus((int)$bk['konsol_id'], 'tersedia');
        }

        return $this->execute(
            "UPDATE booking SET status=?, updated_at=NOW() WHERE id=?",
            'si', self::STATUS_BATAL, $id
        );
    }

    // --------------------------------------------------------
    //  ABSTRACTION: Implementasi interface Pembayaran
    //  ENCAPSULATION: Logic perhitungan tersembunyi di dalam kelas
    // --------------------------------------------------------

    public function hitungTotal(): float {
        if (!$this->currentBooking) return 0.0;
        return (float)$this->currentBooking['total_estimasi'];
    }

    public function hitungDP(int $persen = self::DP_DEFAULT_PERSEN): float {
        return ceil($this->hitungTotal() * $persen / 100);
    }

    public function hitungSisa(): float {
        return max(0, $this->hitungTotal() - $this->hitungDP());
    }

    public function getStatusBayar(): string {
        if (!$this->currentBooking) return 'unknown';
        return match($this->currentBooking['status']) {
            self::STATUS_MENUNGGU   => 'Menunggu Konfirmasi',
            self::STATUS_DIKONFIRM  => 'DP Lunas - Menunggu Bermain',
            self::STATUS_AKTIF      => 'Sedang Bermain',
            self::STATUS_SELESAI    => 'Lunas',
            self::STATUS_BATAL      => 'Dibatalkan',
            self::STATUS_NOSHOW     => 'No Show',
            default                 => 'Tidak Diketahui',
        };
    }

    // --------------------------------------------------------
    //  BUSINESS LOGIC: Method spesifik BookingModel
    // --------------------------------------------------------

    public function create(array $data): array|false {
        $kode = $this->generateKode();

        // Hitung DP
        $totalEstimasi = (float)($data['total_estimasi'] ?? 0);
        $dpPersen      = (int)($data['dp_persen'] ?? self::DP_DEFAULT_PERSEN);
        $jumlahDp      = ceil($totalEstimasi * $dpPersen / 100);
        $sisaBayar     = $totalEstimasi - $jumlahDp;

        $konsolId  = (int)$data['konsol_id'];
        $userId    = (int)$data['user_id'];
        $paketId   = (int)$data['paket_id'];
        $tgl       = $data['tgl_booking'];
        $jamMulai  = $data['jam_mulai'];
        $jamSelesai = $data['jam_selesai'] ?? null;
        $metode    = $data['metode_dp'] ?? 'cash';
        $catatan   = $data['catatan'] ?? '';
        $createdBy = (int)($data['created_by'] ?? 0);

        $autoConfirm = (bool)($data['auto_confirm'] ?? false);
        $statusVal   = $autoConfirm ? self::STATUS_DIKONFIRM : self::STATUS_MENUNGGU;
        $buktiFn   = $data['bukti_dp'] ?? null;

        // Gunakan prepared statement langsung untuk support nilai NULL (jam_selesai, bukti_dp)
        $stmt = $this->db->prepare(
            "INSERT INTO booking
                (kode_booking, user_id, konsol_id, paket_id, tgl_booking, jam_mulai,
                 jam_selesai, total_estimasi, dp_persen, jumlah_dp, sisa_bayar,
                 metode_dp, status, catatan, bukti_dp, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        // s i i i s s s d i d d s s s s i  = 16 params
        $stmt->bind_param('siiisssdiddssssi',
            $kode, $userId, $konsolId, $paketId, $tgl, $jamMulai,
            $jamSelesai, $totalEstimasi, $dpPersen, $jumlahDp, $sisaBayar,
            $metode, $statusVal, $catatan, $buktiFn, $createdBy
        );
        $ok = $stmt->execute();

        if (!$ok) return false;

        // Update status konsol → dipesan HANYA jika booking untuk hari ini
        // Booking H+1 dst tidak mengunci tampilan monitor hari ini
        if ($tgl === date('Y-m-d')) {
            $km = new KonsolModel();
            $km->updateStatus($konsolId, 'dipesan');
        }

        return [
            'id'           => $this->lastId(),
            'kode_booking' => $kode,
            'jumlah_dp'    => $jumlahDp,
            'sisa_bayar'   => $sisaBayar,
        ];
    }

    public function konfirmasi(int $id): bool {
        return $this->execute(
            "UPDATE booking SET status=?, updated_at=NOW() WHERE id=? AND status=?",
            'sis', self::STATUS_DIKONFIRM, $id, self::STATUS_MENUNGGU
        );
    }

    /**
     * Ubah booking menjadi sesi bermain aktif
     */
    public function aktivasiKeSession(int $bookingId): int|false {
        $bk = $this->getById($bookingId);
        if (!$bk || $bk['status'] !== self::STATUS_DIKONFIRM) return false;

        $sm = new SesiModel();
        $sesiId = $sm->mulai([
            'konsol_id'  => (int)$bk['konsol_id'],
            'user_id'    => (int)$bk['user_id'],
            'nama_tamu'  => null,
            'paket_id'   => (int)$bk['paket_id'],
            'created_by' => (int)($bk['created_by'] ?? 0),
        ]);

        // Tandai booking jadi aktif + link ke sesi
        $this->execute(
            "UPDATE booking SET status=?, updated_at=NOW() WHERE id=?",
            'si', self::STATUS_AKTIF, $bookingId
        );

        return $sesiId;
    }

    public function getHariIni(): array {
        return $this->fetchAll(
            "SELECT b.*, k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                u.nama AS nama_member, u.no_hp,
                ph.nama_paket
             FROM booking b
             JOIN konsol k ON b.konsol_id = k.id
             JOIN users u ON b.user_id = u.id
             JOIN paket_harga ph ON b.paket_id = ph.id
             WHERE b.tgl_booking = CURDATE()
             ORDER BY b.jam_mulai ASC"
        );
    }

    public function getByUser(int $userId): array {
        return $this->fetchAll(
            "SELECT b.*, k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                ph.nama_paket, ph.harga
             FROM booking b
             JOIN konsol k ON b.konsol_id = k.id
             JOIN paket_harga ph ON b.paket_id = ph.id
             WHERE b.user_id = ? AND b.status NOT IN ('selesai','batal')
             ORDER BY b.tgl_booking ASC",
            'i', $userId
        );
    }

    public function noShow(int $id): bool {
        $bk = $this->getById($id);
        if (!$bk) return false;

        if ($bk['tgl_booking'] === date('Y-m-d')) {
            $km = new KonsolModel();
            $km->updateStatus((int)$bk['konsol_id'], 'tersedia');
        }

        return $this->execute(
            "UPDATE booking SET status=?, updated_at=NOW() WHERE id=?",
            'si', self::STATUS_NOSHOW, $id
        );
    }

    // --------------------------------------------------------
    //  ENCAPSULATION: Method private — hanya untuk internal
    // --------------------------------------------------------

    private function generateKode(): string {
        $prefix = 'BK-' . date('Ymd') . '-';
        $row = $this->db->query(
            "SELECT COUNT(*) AS c FROM booking WHERE kode_booking LIKE '{$prefix}%'"
        )->fetch_assoc();
        $seq = str_pad((int)$row['c'] + 1, 3, '0', STR_PAD_LEFT);
        return $prefix . $seq;
    }

    /**
     * Cek apakah konsol tersedia di tanggal & jam tertentu
     * ENCAPSULATION: logika bisnis tersembunyi, dipanggil dari create()
     */
    public function cekKetersediaan(int $konsolId, string $tgl, string $jamMulai, string $jamSelesai = '23:59'): bool {
        // Cek konsol tidak sedang maintenance
        $km = new KonsolModel();
        $k  = $km->getById($konsolId);
        if (!$k || $k['status'] === 'maintenance') return false;

        // Cek tidak ada booking lain yang overlap di tanggal & jam yang sama
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS c FROM booking
             WHERE konsol_id = ? AND tgl_booking = ?
               AND status IN ('menunggu','dikonfirmasi','aktif')
               AND jam_mulai < ? AND (jam_selesai > ? OR jam_selesai IS NULL)",
            'isss', $konsolId, $tgl, $jamSelesai, $jamMulai
        );
        return ((int)($row['c'] ?? 0)) === 0;
    }

    // Semua booking menunggu konfirmasi DP dari admin
    public function getMenungguKonfirmasi(): array {
        return $this->fetchAll(
            "SELECT b.*, k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                u.nama AS nama_member, u.no_hp, u.email,
                ph.nama_paket, ph.harga
             FROM booking b
             JOIN konsol k  ON b.konsol_id = k.id
             JOIN users u   ON b.user_id   = u.id
             JOIN paket_harga ph ON b.paket_id = ph.id
             WHERE b.status = 'menunggu'
             ORDER BY b.created_at ASC"
        );
    }
}
