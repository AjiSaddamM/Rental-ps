<?php
// app/models/UserModel.php
require_once __DIR__ . '/../../config/config.php';

class UserModel {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function loginAdmin(string $email, string $password): array|false {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) return false;

        $storedPw = $row['password'] ?? '';

        // Cek bcrypt hash
        if (str_starts_with($storedPw, '$2y$') || str_starts_with($storedPw, '$2b$')) {
            if (!password_verify($password, $storedPw)) return false;
        }
        // Fallback plaintext (setup awal dari SQL seed) — auto-rehash setelah login
        elseif ($storedPw !== $password) {
            return false;
        }

        // Auto-rehash jika masih plaintext
        if (!str_starts_with($storedPw, '$2y$') && !str_starts_with($storedPw, '$2b$')) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $updId   = (int)$row['id'];
            $upd     = $this->db->prepare("UPDATE users SET password=? WHERE id=?");
            $upd->bind_param('si', $newHash, $updId);
            $upd->execute();
        }
        return $row;
    }

    public function loginMember(string $email): array|false {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE email = ? AND role = 'member' LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    public function getAll(): array {
        return $this->db->query("SELECT * FROM users ORDER BY created_at DESC")
                        ->fetch_all(MYSQLI_ASSOC);
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    public function getAllMembers(): array {
        $sql = "SELECT u.*,
                    COALESCE(SUM(CASE WHEN pm.poin > 0 THEN pm.poin ELSE 0 END), 0) AS poin_total,
                    COALESCE(SUM(CASE WHEN pm.poin < 0 THEN ABS(pm.poin) ELSE 0 END), 0) AS poin_terpakai,
                    COUNT(DISTINCT sb.id) AS total_sesi,
                    COALESCE(SUM(sb.durasi_menit), 0) AS total_menit
                FROM users u
                LEFT JOIN poin_member pm ON u.id = pm.user_id
                LEFT JOIN sesi_bermain sb ON u.id = sb.user_id AND sb.status = 'selesai'
                WHERE u.role = 'member'
                GROUP BY u.id
                ORDER BY poin_total DESC";
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO users (nama, email, password, role, no_hp) VALUES (?,?,?,?,?)"
        );
        $nama  = $data['nama'];
        $email = $data['email'];
        $hash  = $data['password'] ? password_hash($data['password'], PASSWORD_BCRYPT) : null;
        $role  = $data['role'] ?? 'member';
        $noHp  = $data['no_hp'] ?? null;

        $stmt->bind_param('sssss', $nama, $email, $hash, $role, $noHp);
        $stmt->execute();
        return $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare(
            "UPDATE users SET nama=?, email=?, no_hp=?, updated_at=NOW() WHERE id=?"
        );
        $nama  = $data['nama'];
        $email = $data['email'];
        $noHp  = $data['no_hp'] ?? null;

        $stmt->bind_param('sssi', $nama, $email, $noHp, $id);
        return $stmt->execute();
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id=? AND role='member'");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }
}
