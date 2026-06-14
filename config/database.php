<?php
// config/database.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rental_ps');
define('PENALTI_PER_JAM', 15000);   // Rp 15.000 per jam telat sewa harian
define('POIN_PER_JAM', 20);         // 20 poin per jam bermain

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->conn->connect_error) {
            die(json_encode(['error' => 'Koneksi database gagal: ' . $this->conn->connect_error]));
        }
        $this->conn->set_charset('utf8mb4');
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConn(): mysqli { return $this->conn; }

    public function query(string $sql): mysqli_result|bool {
        $result = $this->conn->query($sql);
        if ($this->conn->error) error_log("DB Error: " . $this->conn->error . " | SQL: $sql");
        return $result;
    }

    public function prepare(string $sql): mysqli_stmt|false {
        return $this->conn->prepare($sql);
    }

    public function lastInsertId(): int { return $this->conn->insert_id; }
    public function affectedRows(): int { return $this->conn->affected_rows; }
    public function escape(string $val): string { return $this->conn->real_escape_string($val); }
}
