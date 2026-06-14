<?php
// public/index.php — Front Controller / Router
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/models/KonsolModel.php';
require_once __DIR__ . '/../app/models/SesiModel.php';
require_once __DIR__ . '/../app/models/OtherModels.php';
require_once __DIR__ . '/../app/models/BaseModel.php';
require_once __DIR__ . '/../app/models/BookingModel.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/OtherControllers.php';
require_once __DIR__ . '/../app/controllers/BookingController.php';

// ── URL routing ─────────────────────────────────────────────
// Support dua gaya URL:
//   Lama : /rental_ps/?page=dashboard&action=index
//   Baru : /rental_ps/dashboard/index
// $page dan $action selalu tersedia setelah blok ini.
$uri        = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base       = '/rental_ps';          // sesuaikan jika subfolder beda
$uriStrip   = preg_replace('#^' . preg_quote($base, '#') . '#', '', $uri);
$uriStrip   = ltrim($uriStrip, '/');
$parts      = array_filter(explode('/', $uriStrip));
$parts      = array_values($parts);

// Segmen pertama = page, kedua = action (jika ada dan bukan file statis)
$pageUri    = $parts[0] ?? '';
$actionUri  = $parts[1] ?? '';

// Jangan treat file statis sebagai page (css, js, img, php, setup)
$isStatic   = preg_match('/\.(css|js|png|jpg|ico|php)$/i', $pageUri);

if (!$isStatic && $pageUri !== '' && $pageUri !== 'index.php') {
    $page   = $pageUri;
    $action = $actionUri !== '' ? $actionUri : ($_GET['action'] ?? 'index');
} else {
    $page   = $_GET['page']   ?? 'login';
    $action = $_GET['action'] ?? 'index';
}

$page   = preg_replace('/[^a-z0-9_]/', '', strtolower($page));
$action = preg_replace('/[^a-z0-9_]/', '', strtolower($action));
// ────────────────────────────────────────────────────────────

switch ($page) {

    case 'login':
        $c = new AuthController();
        $_SERVER['REQUEST_METHOD'] === 'POST' ? $c->login() : $c->showLogin();
        break;

    case 'logout':
        (new AuthController())->logout();
        break;

    case 'dashboard':
        (new DashboardController())->index();
        break;

    case 'sesi':
        $c = new SesiController();
        match($action) {
            'mulai'            => $c->mulai(),
            'konfirmasi_selesai' => $c->konfirmasiSelesai(),
            'selesai'          => $c->selesai(),
            'batal'            => $c->batal(),
            default            => $c->index(),
        };
        break;

    case 'nota':
        (new SesiController())->nota();
        break;

    case 'member':
        $c = new MemberController();
        match($action) {
            'create' => $c->create(),
            'update' => $c->update(),
            'delete' => $c->delete(),
            default  => $c->index(),
        };
        break;

    case 'poin':
        $c = new MemberController();
        match($action) {
            'tukar' => $c->tukarPoin(),
            default => $c->index(),   // MemberController::index() handles role routing
        };
        break;

    case 'sewa_harian':
        $c = new SewaHarianController();
        match($action) {
            'create'     => $c->create(),
            'kembalikan' => $c->kembalikan(),
            'delete'     => $c->delete(),
            default      => $c->index(),
        };
        break;

    case 'karyawan':
        $c = new KaryawanController();
        match($action) {
            'create'    => $c->create(),
            'update'    => $c->update(),
            'delete'    => $c->delete(),
            'set_shift' => $c->setShift(),
            default     => $c->index(),
        };
        break;

    case 'absensi':
        $c = new AbsensiController();
        match($action) {
            'checkin'  => $c->checkIn(),
            'checkout' => $c->checkOut(),
            'izin'     => $c->izin(),
            default    => $c->index(),
        };
        break;

    case 'reward_klaim':
        requireAdmin();
        $c = new RewardKlaimController();
        match($action) {
            'konfirmasi' => $c->konfirmasi(),
            'kadaluarsa' => $c->kadaluarsa(),
            default      => $c->index(),
        };
        break;

    case 'pendapatan':
        requireAdmin();
        $db   = Database::getInstance();
        $data = [];

        $data['chart_harian'] = $db->query(
            "SELECT DATE(created_at) AS tgl, COALESCE(SUM(total_bayar),0) AS total
             FROM sesi_bermain WHERE status='selesai'
               AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at) ORDER BY tgl ASC"
        )->fetch_all(MYSQLI_ASSOC);

        foreach (['hari_ini','minggu_ini','bulan_ini'] as $period) {
            $where = match($period) {
                'hari_ini'   => "DATE(created_at)=CURDATE()",
                'minggu_ini' => "YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)",
                'bulan_ini'  => "DATE_FORMAT(created_at,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')",
            };
            $data[$period] = $db->query(
                "SELECT COALESCE(SUM(total_bayar),0) AS t FROM sesi_bermain WHERE status='selesai' AND $where"
            )->fetch_assoc()['t'];
        }

        $data['transaksi'] = $db->query(
            "SELECT sb.*, k.kode AS kode_konsol, k.tipe AS tipe_ps,
                COALESCE(u.nama, sb.nama_tamu,'Tamu') AS nama_player,
                ph.nama_paket
             FROM sesi_bermain sb
             JOIN konsol k ON sb.konsol_id=k.id
             JOIN paket_harga ph ON sb.paket_id=ph.id
             LEFT JOIN users u ON sb.user_id=u.id
             WHERE DATE(sb.created_at)=CURDATE() AND sb.status='selesai'
             ORDER BY sb.created_at DESC"
        )->fetch_all(MYSQLI_ASSOC);

        require_once __DIR__ . '/../app/views/admin/pendapatan.php';
        break;

    case 'booking':
        $c = new BookingController();
        match($action) {
            'create'      => $c->create(),
            'konfirmasi'  => $c->konfirmasi(),
            'aktivasi'    => $c->aktivasi(),
            'batal'       => $c->batal(),
            'no_show'     => $c->noShow(),
            'jadwal'      => $c->jadwal(),
            default       => $c->index(),
        };
        break;

    case 'konsol':
        requireAdmin();
        if ($action === 'maintenance' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $km        = new KonsolModel();
            $allowed   = ['tersedia','maintenance'];
            $newStatus = in_array($_POST['status'] ?? '', $allowed) ? $_POST['status'] : 'tersedia';
            $km->updateStatus((int)($_POST['id'] ?? 0), $newStatus);
            $_SESSION['success'] = 'Status konsol diperbarui.';
        }
        redirect('dashboard');
        break;

    case 'booking_sewa':
        requireLogin();
        require_once __DIR__ . '/../app/controllers/BookingSewaController.php';
        $c = new BookingSewaController();
        match($action) {
            'create' => $c->create(),
            'konfirmasi' => $c->konfirmasi(),
            'batal'  => $c->batal(),
            default  => $c->index(),
        };
        break;

    case 'paket_harga':
        requireAdmin();
        require_once __DIR__ . '/../app/models/PaketHargaModel.php';
        require_once __DIR__ . '/../app/controllers/PaketHargaController.php';
        $c = new PaketHargaController();
        match($action) {
            'create' => $c->create(),
            'update' => $c->update(),
            'toggle' => $c->toggleAktif(),
            'delete' => $c->delete(),
            default  => $c->index(),
        };
        break;

    case 'pengaturan':
        requireAdmin();
        $db = Database::getInstance();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $keys = ['rekening_bank','rekening_nomor','rekening_atas_nama','rekening_nama'];
            foreach ($keys as $k) {
                $v = trim($_POST[$k] ?? '');
                $st = $db->prepare("INSERT INTO pengaturan (kunci,nilai) VALUES (?,?) ON DUPLICATE KEY UPDATE nilai=?");
                $st->bind_param('sss', $k, $v, $v);
                $st->execute();
            }
            // Upload QRIS
            if (!empty($_FILES['qris_gambar']['tmp_name'])) {
                $ext     = strtolower(pathinfo($_FILES['qris_gambar']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','gif','webp'];
                $maxSize = 2 * 1024 * 1024; // 2MB

                if (!in_array($ext, $allowed)) {
                    $_SESSION['error'] = 'Format gambar QRIS tidak didukung. Gunakan JPG atau PNG.';
                } elseif ($_FILES['qris_gambar']['size'] > $maxSize) {
                    $_SESSION['error'] = 'Ukuran gambar QRIS maksimal 2MB.';
                } else {
                    // Pastikan folder uploads ada
                    $uploadsDir = __DIR__ . '/uploads';
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    $fn      = 'qris_' . time() . '.' . $ext;
                    $destPath = $uploadsDir . '/' . $fn;
                    if (move_uploaded_file($_FILES['qris_gambar']['tmp_name'], $destPath)) {
                        $st2 = $db->prepare("INSERT INTO pengaturan (kunci,nilai) VALUES ('qris_gambar',?) ON DUPLICATE KEY UPDATE nilai=?");
                        $st2->bind_param('ss', $fn, $fn);
                        $st2->execute();
                    } else {
                        $_SESSION['error'] = 'Gagal upload gambar. Pastikan folder public/uploads/ dapat ditulis (writable).';
                    }
                }
            }
            $_SESSION['success'] = 'Pengaturan disimpan.';
            redirect('pengaturan');
            break;
        }
        $rows = $db->query("SELECT kunci, nilai FROM pengaturan")->fetch_all(MYSQLI_ASSOC);
        $data['pengaturan'] = [];
        foreach ($rows as $r) $data['pengaturan'][$r['kunci']] = $r['nilai'];
        require_once __DIR__ . '/../app/views/admin/pengaturan.php';
        break;

    default:
        redirect('login');
}
