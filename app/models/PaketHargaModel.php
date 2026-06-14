<?php
// app/models/PaketHargaModel.php
require_once __DIR__ . '/../../config/config.php';

class PaketHargaModel {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function getAll(): array {
        return $this->db->query(
            "SELECT * FROM paket_harga ORDER BY tipe_ps, ruangan, tipe_paket, durasi_jam"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function getAktif(): array {
        return $this->db->query(
            "SELECT * FROM paket_harga WHERE aktif=1
             ORDER BY tipe_ps, ruangan, tipe_paket, durasi_jam"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function getByFilter(string $tipePs, string $ruangan): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM paket_harga
             WHERE aktif=1
               AND (tipe_ps=? OR tipe_ps='semua')
               AND (ruangan=? OR ruangan='semua')
             ORDER BY tipe_paket, durasi_jam"
        );
        $stmt->bind_param('ss', $tipePs, $ruangan);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM paket_harga WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    public function create(array $d): int {
        $stmt = $this->db->prepare(
            "INSERT INTO paket_harga
                (nama_paket, tipe_paket, tipe_ps, ruangan, durasi_jam, harga, deskripsi, aktif)
             VALUES (?,?,?,?,?,?,?,1)"
        );
        // Wajib pakai variabel terpisah - bind_param butuh reference
        $namaPaket  = $d['nama_paket'];
        $tipePaket  = $d['tipe_paket'];
        $tipePs     = $d['tipe_ps'];
        $ruangan    = $d['ruangan'];
        $durasi     = !empty($d['durasi_jam']) ? (int)$d['durasi_jam'] : null;
        $harga      = (float)$d['harga'];
        $deskripsi  = $d['deskripsi'] ?? '';

        $stmt->bind_param('ssssiis',
            $namaPaket, $tipePaket, $tipePs, $ruangan, $durasi, $harga, $deskripsi
        );
        $stmt->execute();
        return $this->db->lastInsertId();
    }

    public function update(int $id, array $d): bool {
        $stmt = $this->db->prepare(
            "UPDATE paket_harga
             SET nama_paket=?, tipe_paket=?, tipe_ps=?, ruangan=?,
                 durasi_jam=?, harga=?, deskripsi=?
             WHERE id=?"
        );
        $namaPaket  = $d['nama_paket'];
        $tipePaket  = $d['tipe_paket'];
        $tipePs     = $d['tipe_ps'];
        $ruangan    = $d['ruangan'];
        $durasi     = !empty($d['durasi_jam']) ? (int)$d['durasi_jam'] : null;
        $harga      = (float)$d['harga'];
        $deskripsi  = $d['deskripsi'] ?? '';

        $stmt->bind_param('ssssiisi',
            $namaPaket, $tipePaket, $tipePs, $ruangan, $durasi, $harga, $deskripsi, $id
        );
        return $stmt->execute();
    }

    public function toggleAktif(int $id): bool {
        $stmt = $this->db->prepare(
            "UPDATE paket_harga SET aktif = IF(aktif=1,0,1) WHERE id=?"
        );
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS c FROM sesi_bermain WHERE paket_id=? AND status='aktif'"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        if ((int)$stmt->get_result()->fetch_assoc()['c'] > 0) return false;

        $stmt2 = $this->db->prepare("DELETE FROM paket_harga WHERE id=?");
        $stmt2->bind_param('i', $id);
        return $stmt2->execute();
    }
}
