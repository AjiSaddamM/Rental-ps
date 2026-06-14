<?php
// app/models/BaseModel.php
// ============================================================
//  OOP PILLARS IMPLEMENTATION
//  - Abstraction  : BaseModel mendefinisikan kontrak abstract
//  - Inheritance  : Semua Model mewarisi BaseModel
//  - Encapsulation: Properti $db protected, akses via method
//  - Polymorphism : Setiap subclass override getTableName() & getAll()
// ============================================================

require_once __DIR__ . '/../../config/config.php';

/**
 * ABSTRACTION: Abstract base class yang mendefinisikan kontrak
 * untuk semua model. Subclass wajib mengimplementasikan method abstract.
 */
abstract class BaseModel {
    /** ENCAPSULATION: $db dibuat protected, tidak bisa diakses langsung dari luar */
    protected Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** ABSTRACTION: Method abstract — subclass wajib implementasi */
    abstract public function getTableName(): string;

    /** ABSTRACTION: Kontrak CRUD dasar */
    abstract public function getAll(): array;
    abstract public function getById(int $id): array|false;
    abstract public function delete(int $id): bool;

    /**
     * ENCAPSULATION: Helper protected untuk sanitasi string,
     * hanya bisa dipakai oleh kelas ini dan turunannya
     */
    protected function sanitize(string $value): string {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }

    /**
     * ENCAPSULATION: Helper protected untuk prepared statement
     */
    protected function fetchOne(string $sql, string $types, ...$params): array|false {
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: false;
    }

    protected function fetchAll(string $sql, string $types = '', ...$params): array {
        if ($types === '') {
            return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    protected function execute(string $sql, string $types, ...$params): bool {
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }

    protected function lastId(): int {
        return $this->db->lastInsertId();
    }

    /**
     * POLYMORPHISM: Method ini bisa di-override di subclass
     * untuk memberikan perilaku berbeda (soft delete vs hard delete)
     */
    public function softDelete(int $id): bool {
        // Default: hard delete, tapi subclass bisa override ke soft delete
        return $this->execute(
            "DELETE FROM {$this->getTableName()} WHERE id=?",
            'i', $id
        );
    }

    /**
     * Count total records (dapat di-override oleh subclass)
     */
    public function count(): int {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM {$this->getTableName()}"
        )->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }
}

// ============================================================
//  ABSTRACTION: Interface untuk transaksi pembayaran
//  Mendefinisikan kontrak yang harus diimplementasikan
// ============================================================
interface Pembayaran {
    public function hitungTotal(): float;
    public function hitungDP(int $persen = 50): float;
    public function hitungSisa(): float;
    public function getStatusBayar(): string;
}

// ============================================================
//  ABSTRACTION: Interface untuk entitas yang bisa dibooking
// ============================================================
interface Bookable {
    public function isAvailable(string $tanggal, string $jamMulai, string $jamSelesai): bool;
    public function reservasi(): bool;
    public function bebaskan(): bool;
}
