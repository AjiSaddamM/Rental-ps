<?php
// app/controllers/BookingController.php
// ============================================================
//  INHERITANCE  : BookingController (controller booking)
//  POLYMORPHISM : Method index() berbeda tergantung role
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../models/BookingModel.php';

class BookingController {
    private BookingModel $model;

    public function __construct() {
        $this->model = new BookingModel();
    }

    /**
     * POLYMORPHISM: index() menampilkan halaman berbeda tergantung role
     */
    public function index(): void {
        requireLogin();

        if ($_SESSION['role'] === 'member') {
            $this->memberIndex();
        } else {
            $this->adminIndex();
        }
    }

    private function adminIndex(): void {
        requireAdmin();
        $data['menunggu_konfirmasi'] = $this->model->getMenungguKonfirmasi();
        $data['booking_hari_ini']    = $this->model->getHariIni();
        $data['semua_booking']       = $this->model->getAll();
        require_once __DIR__ . '/../views/admin/booking_list.php';
    }

    private function memberIndex(): void {
        $data['booking_list'] = $this->model->getByUser((int)$_SESSION['user_id']);
        require_once __DIR__ . '/../views/member/booking_list.php';
    }

    public function create(): void {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processCreate();
            return;
        }

        // GET: tampilkan form
        $db  = Database::getInstance();
        // Ambil tanggal yang dipilih (dari query string atau hari ini)
        $tglForm = $_GET['tgl'] ?? date('Y-m-d');

        // Tampilkan semua konsol kecuali maintenance,
        // lalu filter di view mana yang sudah ada booking pada tgl & jam tertentu
        // sehingga konsol yang dipakai hari lain tetap muncul
        $data['konsol_semua'] = $db->query(
            "SELECT * FROM konsol WHERE status != 'maintenance' ORDER BY ruangan, tipe, nomor"
        )->fetch_all(MYSQLI_ASSOC);

        // Booking yang sudah ada di tanggal tersebut (untuk highlight slot terpakai)
        $stmtBk = $db->prepare(
            "SELECT konsol_id, jam_mulai, jam_selesai, status
             FROM booking
             WHERE tgl_booking = ? AND status NOT IN ('batal','no_show')"
        );
        $stmtBk->bind_param('s', $tglForm);
        $stmtBk->execute();
        $bookingHariItu = $stmtBk->get_result()->fetch_all(MYSQLI_ASSOC);

        // Index: konsol_id => array booking
        $data['booking_tgl'] = [];
        foreach ($bookingHariItu as $bRow) {
            $data['booking_tgl'][$bRow['konsol_id']][] = $bRow;
        }
        $data['tgl_form'] = $tglForm;

        // Backward-compat alias (kalau view masih pakai konsol_tersedia)
        $data['konsol_tersedia'] = $data['konsol_semua'];

        $data['paket_list'] = $db->query(
            "SELECT * FROM paket_harga WHERE aktif=1 ORDER BY ruangan, tipe_ps, tipe_paket"
        )->fetch_all(MYSQLI_ASSOC);

        // Jika member, sudah ada user_id
        $data['members'] = [];
        if ($_SESSION['role'] === 'admin') {
            $data['members'] = $db->query(
                "SELECT id, nama, email, no_hp FROM users WHERE role='member' ORDER BY nama"
            )->fetch_all(MYSQLI_ASSOC);
        }

        require_once __DIR__ . '/../views/booking/booking_form.php';
    }

    private function processCreate(): void {
        $konsolId  = (int)$_POST['konsol_id'];
        $paketId   = (int)$_POST['paket_id'];
        $tgl       = $_POST['tgl_booking'] ?? date('Y-m-d');
        $jamMulai  = $_POST['jam_mulai'] ?? '00:00';
        $jamSelesai = !empty($_POST['jam_selesai']) ? $_POST['jam_selesai'] : null;

        // Estimasi harga
        $db    = Database::getInstance();
        $paket = $db->prepare("SELECT * FROM paket_harga WHERE id=?");
        $paket->bind_param('i', $paketId);
        $paket->execute();
        $paketData = $paket->get_result()->fetch_assoc();

        if (!$paketData) {
            $_SESSION['error'] = 'Paket tidak ditemukan.';
            redirect('booking','create');
            return;
        }

        // Hitung estimasi
        $totalEstimasi = (float)$paketData['harga'];
        if ($paketData['tipe_paket'] === 'perjam' && $jamSelesai) {
            $durMenit = (strtotime($jamSelesai) - strtotime($jamMulai)) / 60;
            $durJam   = max(1, ceil($durMenit / 60));
            $totalEstimasi = $durJam * (float)$paketData['harga'];
        }

        // Cek ketersediaan
        if (!$this->model->cekKetersediaan($konsolId, $tgl, $jamMulai, $jamSelesai ?? '23:59')) {
            $_SESSION['error'] = 'Konsol sudah dipesan pada jam tersebut.';
            redirect('booking','create');
            return;
        }

        // Tentukan user_id
        $userId = $_SESSION['role'] === 'admin'
            ? (int)($_POST['user_id'] ?? 0)
            : (int)$_SESSION['user_id'];

        if (!$userId) {
            $_SESSION['error'] = 'Pilih member terlebih dahulu.';
            redirect('booking','create');
            return;
        }

        $isAdmin = $_SESSION['role'] === 'admin';

        // Handle upload bukti DP
        $buktiFn = null;
        if (!empty($_FILES['bukti_dp']['tmp_name'])) {
            $ext     = strtolower(pathinfo($_FILES['bukti_dp']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (in_array($ext, $allowed) && $_FILES['bukti_dp']['size'] <= 2*1024*1024) {
                $buktiFn = 'bukti_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                move_uploaded_file($_FILES['bukti_dp']['tmp_name'],
                    __DIR__ . '/../../public/uploads/' . $buktiFn);
            }
        }

        $result = $this->model->create([
            'user_id'        => $userId,
            'konsol_id'      => $konsolId,
            'paket_id'       => $paketId,
            'tgl_booking'    => $tgl,
            'jam_mulai'      => $jamMulai,
            'jam_selesai'    => $jamSelesai,
            'total_estimasi' => $totalEstimasi,
            'dp_persen'      => 50,
            'metode_dp'      => $_POST['metode_dp'] ?? 'cash',
            'bukti_dp'       => $buktiFn,
            'catatan'        => trim($_POST['catatan'] ?? ''),
            'created_by'     => (int)$_SESSION['user_id'],
            'auto_confirm'   => $isAdmin,  // admin langsung konfirmasi DP
        ]);

        if (!$result) {
            $_SESSION['error'] = 'Gagal membuat booking.';
            redirect('booking','create');
            return;
        }

        if ($isAdmin) {
            $_SESSION['success'] = "Booking {$result['kode_booking']} dibuat & dikonfirmasi. " .
                "DP: Rp " . number_format($result['jumlah_dp'], 0, ',', '.') .
                " | Sisa: Rp " . number_format($result['sisa_bayar'], 0, ',', '.');
        } else {
            $_SESSION['success'] = "Booking {$result['kode_booking']} berhasil! " .
                "DP Rp " . number_format($result['jumlah_dp'], 0, ',', '.') .
                " menunggu konfirmasi admin.";
        }
        $_SESSION['booking_baru'] = $result;
        redirect('booking');
    }

    public function konfirmasi(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $ok = $this->model->konfirmasi($id);
            $_SESSION[$ok ? 'success' : 'error'] = $ok
                ? 'Booking dikonfirmasi. DP diterima.'
                : 'Gagal konfirmasi booking.';
        }
        redirect('booking');
    }

    public function aktivasi(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id     = (int)($_POST['id'] ?? 0);
            $sesiId = $this->model->aktivasiKeSession($id);
            if ($sesiId) {
                $_SESSION['success'] = "Booking diaktivasi → Sesi #{$sesiId} dimulai.";
            } else {
                $_SESSION['error'] = 'Gagal aktivasi. Pastikan booking sudah dikonfirmasi.';
            }
        }
        redirect('booking');
    }

    public function jadwal(): void {
        requireLogin();
        require_once __DIR__ . '/../views/booking/jadwal.php';
    }

    public function batal(): void {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            // Member hanya bisa batalkan booking sendiri
            if ($_SESSION['role'] === 'member') {
                $bk = $this->model->getById($id);
                if (!$bk || (int)$bk['user_id'] !== (int)$_SESSION['user_id']) {
                    $_SESSION['error'] = 'Akses ditolak.';
                    redirect('booking');
                    return;
                }
            }
            $ok = $this->model->delete($id);
            $_SESSION[$ok ? 'success' : 'error'] = $ok
                ? 'Booking dibatalkan.'
                : 'Gagal membatalkan booking.';
        }
        redirect('booking');
    }

    public function noShow(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ok = $this->model->noShow((int)($_POST['id'] ?? 0));
            $_SESSION[$ok ? 'success' : 'error'] = $ok
                ? 'Status diubah ke No Show.'
                : 'Gagal mengubah status.';
        }
        redirect('booking');
    }
}
