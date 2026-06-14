<?php
// app/models/SesiModel.php
require_once __DIR__ . '/../../config/config.php';

class SesiModel {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function getAktif(): array {
        return $this->db->query(
            "SELECT sb.*,
                k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                COALESCE(u.nama, sb.nama_tamu, 'Tamu') AS nama_player,
                ph.nama_paket, ph.tipe_paket, ph.durasi_jam, ph.harga,
                TIMESTAMPDIFF(MINUTE, sb.waktu_mulai, NOW()) AS elapsed_menit
             FROM sesi_bermain sb
             JOIN konsol k ON sb.konsol_id = k.id
             JOIN paket_harga ph ON sb.paket_id = ph.id
             LEFT JOIN users u ON sb.user_id = u.id
             WHERE sb.status = 'aktif'
             ORDER BY sb.waktu_mulai ASC"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare(
            "SELECT sb.*,
                k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                COALESCE(u.nama, sb.nama_tamu, 'Tamu') AS nama_player,
                ph.nama_paket, ph.tipe_paket, ph.durasi_jam, ph.harga
             FROM sesi_bermain sb
             JOIN konsol k ON sb.konsol_id = k.id
             JOIN paket_harga ph ON sb.paket_id = ph.id
             LEFT JOIN users u ON sb.user_id = u.id
             WHERE sb.id = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    public function getByKonsol(int $konsolId): array|false {
        $stmt = $this->db->prepare(
            "SELECT sb.*,
                COALESCE(u.nama, sb.nama_tamu, 'Tamu') AS nama_player,
                ph.nama_paket, ph.harga
             FROM sesi_bermain sb
             JOIN paket_harga ph ON sb.paket_id = ph.id
             LEFT JOIN users u ON sb.user_id = u.id
             WHERE sb.konsol_id = ? AND sb.status = 'aktif'
             LIMIT 1"
        );
        $stmt->bind_param('i', $konsolId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    public function getHariIni(): array {
        return $this->db->query(
            "SELECT sb.*,
                k.kode AS kode_konsol, k.tipe AS tipe_ps,
                COALESCE(u.nama, sb.nama_tamu, 'Tamu') AS nama_player,
                ph.nama_paket, ph.harga
             FROM sesi_bermain sb
             JOIN konsol k ON sb.konsol_id = k.id
             JOIN paket_harga ph ON sb.paket_id = ph.id
             LEFT JOIN users u ON sb.user_id = u.id
             WHERE DATE(sb.created_at) = CURDATE()
             ORDER BY sb.created_at DESC"
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function mulai(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO sesi_bermain
                (konsol_id, user_id, nama_tamu, paket_id, waktu_mulai, status, created_by)
             VALUES (?,?,?,?,NOW(),'aktif',?)"
        );
        // Semua variabel terpisah
        $konsolId  = (int)$data['konsol_id'];
        $userId    = !empty($data['user_id'])   ? (int)$data['user_id']   : null;
        $namaTamu  = !empty($data['nama_tamu']) ? $data['nama_tamu']      : null;
        $paketId   = (int)$data['paket_id'];
        $createdBy = (int)$data['created_by'];

        $stmt->bind_param('iisii', $konsolId, $userId, $namaTamu, $paketId, $createdBy);
        $stmt->execute();
        $sesiId = $this->db->lastInsertId();

        $km = new KonsolModel();
        $km->updateStatus($konsolId, 'dipakai');

        return $sesiId;
    }

    public function selesai(int $sesiId, array $opts = []): array {
        $sesi = $this->getById($sesiId);
        if (!$sesi || $sesi['status'] !== 'aktif') return ['error' => 'Sesi tidak ditemukan'];

        // Gunakan TIMESTAMPDIFF MySQL agar konsisten dengan timezone server MySQL
        // (menghindari bug negatif akibat perbedaan timezone PHP vs MySQL)
        $res   = $this->db->query(
            "SELECT GREATEST(1, TIMESTAMPDIFF(MINUTE, waktu_mulai, NOW())) AS menit
             FROM sesi_bermain WHERE id = $sesiId"
        )->fetch_assoc();
        $menit = (int)($res['menit'] ?? 1);

        $biaya   = $this->hitungBiaya($sesi, $menit);
        $diskon  = (float)($opts['diskon_poin'] ?? 0);
        $bayar   = max(0, $biaya - $diskon);
        $metode  = $opts['metode_bayar'] ?? 'cash';

        $stmt = $this->db->prepare(
            "UPDATE sesi_bermain
             SET waktu_selesai=NOW(), durasi_menit=?, total_biaya=?,
                 diskon_poin=?, total_bayar=?, metode_bayar=?, status='selesai',
                 updated_at=NOW()
             WHERE id=?"
        );
        $stmt->bind_param('idddsi', $menit, $biaya, $diskon, $bayar, $metode, $sesiId);
        $stmt->execute();

        $km = new KonsolModel();
        $km->updateStatus((int)$sesi['konsol_id'], 'tersedia');

        // Poin
        if (!empty($sesi['user_id'])) {
            $pm   = new PoinModel();
            $uid  = (int)$sesi['user_id'];
            $jam  = (int)floor($menit / 60);
            $poin = $jam * POIN_PER_JAM;
            if ($poin > 0) {
                $ket = "Bermain {$jam} jam";
                $pm->tambah($uid, $poin, $sesiId, $ket);
            }
            if (!empty($opts['poin_dipakai']) && (int)$opts['poin_dipakai'] > 0) {
                $poinDipakai = (int)$opts['poin_dipakai'];
                $pm->kurangi($uid, $poinDipakai, "Diskon sesi #{$sesiId}");
            }
        }

        return [
            'sesi_id'      => $sesiId,
            'durasi_menit' => $menit,
            'total_biaya'  => $biaya,
            'diskon_poin'  => $diskon,
            'total_bayar'  => $bayar,
        ];
    }

    public function hitungBiaya(array $sesi, int $menit): float {
        if ($menit <= 0) $menit = 1;
        return match($sesi['tipe_paket']) {
            'perjam' => max(1, (int)ceil($menit / 60)) * (float)$sesi['harga'],
            'paket'  => (float)$sesi['harga'],   // flat — sudah termasuk durasi
            'lossss' => (float)$sesi['harga'],   // flat open-hour
            default  => (float)$sesi['harga'],
        };
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare(
            "DELETE FROM sesi_bermain WHERE id=? AND status != 'aktif'"
        );
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }
}
