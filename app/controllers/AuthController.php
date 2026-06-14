<?php
// app/controllers/AuthController.php
require_once __DIR__ . '/../../config/config.php';

class AuthController {
    private UserModel $userModel;

    public function __construct() { $this->userModel = new UserModel(); }

    public function showLogin(): void {
        if (isset($_SESSION['user_id'])) redirect('dashboard');
        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->showLogin(); return; }

        $role  = $_POST['role']  ?? 'member';
        $email = trim($_POST['email'] ?? '');

        if ($role === 'admin') {
            $pw   = $_POST['password'] ?? '';
            $user = $this->userModel->loginAdmin($email, $pw);
            if (!$user) {
                $_SESSION['error'] = 'Username atau password salah.';
                $this->showLogin();
                return;
            }
        } else {
            $user = $this->userModel->loginMember($email);
            if (!$user) {
                $_SESSION['error'] = 'Email tidak terdaftar sebagai member.';
                $this->showLogin();
                return;
            }
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
        unset($_SESSION['error']);

        redirect('dashboard');
    }

    public function logout(): void {
        session_destroy();
        redirect('login');
    }
}

// ============================================================
// app/controllers/DashboardController.php
class DashboardController {
    public function index(): void {
        requireLogin();

        // Member hanya lihat dashboard terbatas (poin & status PS)
        if ($_SESSION['role'] === 'member') {
            $this->memberDashboard();
            return;
        }

        $konsolModel = new KonsolModel();
        $sesiModel   = new SesiModel();

        $data = [
            'summary_konsol' => $konsolModel->getSummary(),
            'sesi_aktif'     => $sesiModel->getAktif(),
            'konsol_normal'  => $konsolModel->getByRuangan('Normal'),
            'konsol_vip'     => $konsolModel->getByRuangan('VIP'),
            'konsol_private' => $konsolModel->getByRuangan('Private'),
        ];

        // Pendapatan hari ini
        $result = Database::getInstance()->query(
            "SELECT COALESCE(SUM(total_bayar),0) AS total
             FROM sesi_bermain WHERE DATE(created_at)=CURDATE() AND status='selesai'"
        );
        $data['pendapatan_hari_ini'] = $result->fetch_assoc()['total'];

        // Sewa harian aktif
        $sewaModel = new SewaHarianModel();
        $data['sewa_aktif'] = $sewaModel->getAktif();

        // Member count
        $res2 = Database::getInstance()->query(
            "SELECT COUNT(*) AS total FROM users WHERE role='member'"
        );
        $data['total_member'] = $res2->fetch_assoc()['total'];

        require_once __DIR__ . '/../views/admin/dashboard.php';
    }

    private function memberDashboard(): void {
        $db     = Database::getInstance();
        $userId = (int)$_SESSION['user_id'];
        $pm     = new PoinModel();

        $data['saldo_poin']   = $pm->getSaldo($userId);
        $data['riwayat_poin'] = $pm->getRiwayat($userId);

        // Status PS (publik, boleh lihat)
        $km = new KonsolModel();
        $data['summary_konsol'] = $km->getSummary();

        // Riwayat sesi sendiri
        $stmt = $db->prepare(
            "SELECT sb.*, k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                ph.nama_paket, ph.tipe_paket
             FROM sesi_bermain sb
             JOIN konsol k ON sb.konsol_id = k.id
             JOIN paket_harga ph ON sb.paket_id = ph.id
             WHERE sb.user_id = ? AND sb.status='selesai'
             ORDER BY sb.created_at DESC LIMIT 10"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $data['riwayat_sesi'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Booking aktif milik member ini
        $stmt2 = $db->prepare(
            "SELECT b.*, k.kode AS kode_konsol, k.tipe AS tipe_ps, k.ruangan,
                ph.nama_paket, ph.harga
             FROM booking b
             JOIN konsol k ON b.konsol_id = k.id
             JOIN paket_harga ph ON b.paket_id = ph.id
             WHERE b.user_id = ? AND b.status IN ('menunggu','dikonfirmasi')
             ORDER BY b.tgl_booking ASC"
        );
        $stmt2->bind_param('i', $userId);
        $stmt2->execute();
        $data['booking_aktif'] = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

        require_once __DIR__ . '/../views/member/dashboard.php';
    }
}
