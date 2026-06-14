<?php
// app/models/KonsolModel.php
require_once __DIR__ . '/../../config/config.php';

class KonsolModel {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function getAll(): array {
        // Auto-sync: reset status konsol yang nyangkut 'dipakai' tapi sudah tidak ada sesi aktif
        $this->db->query(
            "UPDATE konsol k
             SET k.status = 'tersedia'
             WHERE k.status = 'dipakai'
               AND NOT EXISTS (
                   SELECT 1 FROM sesi_bermain sb
                   WHERE sb.konsol_id = k.id AND sb.status = 'aktif'
               )"
        );

        return $this->db->query(
            "SELECT k.*,
                sb.id AS sesi_id, sb.waktu_mulai, sb.paket_id,
                u.nama AS nama_player,
                ph.nama_paket, ph.harga
             FROM konsol k
             LEFT JOIN sesi_bermain sb ON k.id = sb.konsol_id AND sb.status = 'aktif'
             LEFT JOIN users u ON sb.user_id = u.id
             LEFT JOIN paket_harga ph ON sb.paket_id = ph.id
             ORDER BY k.tipe, k.ruangan, k.nomor"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function getByRuangan(string $ruangan): array {
        // Auto-sync: reset status konsol yang nyangkut 'dipakai' tanpa sesi aktif
        $this->db->query(
            "UPDATE konsol k
             SET k.status = 'tersedia'
             WHERE k.status = 'dipakai'
               AND NOT EXISTS (
                   SELECT 1 FROM sesi_bermain sb
                   WHERE sb.konsol_id = k.id AND sb.status = 'aktif'
               )"
        );

        $stmt = $this->db->prepare(
            "SELECT k.*,
                sb.id AS sesi_id, sb.waktu_mulai,
                u.nama AS nama_player,
                ph.nama_paket
             FROM konsol k
             LEFT JOIN sesi_bermain sb ON k.id = sb.konsol_id AND sb.status='aktif'
             LEFT JOIN users u ON sb.user_id = u.id
             LEFT JOIN paket_harga ph ON sb.paket_id = ph.id
             WHERE k.ruangan = ?
             ORDER BY k.tipe, k.nomor"
        );
        $stmt->bind_param('s', $ruangan);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM konsol WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    public function create(array $d): int {
        $stmt = $this->db->prepare(
            "INSERT INTO konsol (kode, tipe, ruangan, nomor, kondisi) VALUES (?,?,?,?,?)"
        );
        $kode    = $d['kode'];
        $tipe    = $d['tipe'];
        $ruangan = $d['ruangan'];
        $nomor   = (int)$d['nomor'];
        $kondisi = $d['kondisi'] ?? 'Baik';

        $stmt->bind_param('sssis', $kode, $tipe, $ruangan, $nomor, $kondisi);
        $stmt->execute();
        return $this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status): bool {
        $stmt = $this->db->prepare(
            "UPDATE konsol SET status=?, updated_at=NOW() WHERE id=?"
        );
        $stmt->bind_param('si', $status, $id);
        return $stmt->execute();
    }

    public function update(int $id, array $d): bool {
        $stmt = $this->db->prepare(
            "UPDATE konsol SET kode=?,tipe=?,ruangan=?,nomor=?,kondisi=?,status=?,updated_at=NOW() WHERE id=?"
        );
        $kode    = $d['kode'];
        $tipe    = $d['tipe'];
        $ruangan = $d['ruangan'];
        $nomor   = (int)$d['nomor'];
        $kondisi = $d['kondisi'];
        $status  = $d['status'];

        $stmt->bind_param('sssissi', $kode, $tipe, $ruangan, $nomor, $kondisi, $status, $id);
        return $stmt->execute();
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare(
            "DELETE FROM konsol WHERE id=? AND status != 'dipakai'"
        );
        $stmt->bind_param('i', $id);
        return $stmt->execute() && $this->db->affectedRows() > 0;
    }

    public function getSummary(): array {
        $result  = $this->db->query(
            "SELECT status, COUNT(*) AS jumlah FROM konsol GROUP BY status"
        );
        $summary = ['tersedia'=>0,'dipakai'=>0,'dipesan'=>0,'maintenance'=>0,'total'=>0];
        while ($row = $result->fetch_assoc()) {
            $summary[$row['status']] = (int)$row['jumlah'];
            $summary['total'] += (int)$row['jumlah'];
        }
        return $summary;
    }
}
