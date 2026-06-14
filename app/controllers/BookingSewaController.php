<?php
// app/controllers/BookingSewaController.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../models/OtherModels.php';

class BookingSewaController {

    public function index(): void {
        requireLogin();
        $db = Database::getInstance();

        if ($_SESSION['role'] === 'admin') {
            // Admin: semua booking sewa
            $data['booking_list'] = $db->query(
                "SELECT bs.*, kh.kode, kh.tipe AS tipe_ps, kh.nama_unit,
                    u.nama AS nama_member, u.email, u.no_hp
                 FROM booking_sewa bs
                 JOIN konsol_harian kh ON bs.konsol_harian_id = kh.id
                 JOIN users u ON bs.user_id = u.id
                 ORDER BY bs.created_at DESC"
            )->fetch_all(MYSQLI_ASSOC);
            require_once __DIR__ . '/../views/admin/booking_sewa_list.php';
        } else {
            // Member: hanya miliknya
            $userId = (int)$_SESSION['user_id'];
            $stmt   = $db->prepare(
                "SELECT bs.*, kh.kode, kh.tipe AS tipe_ps, kh.nama_unit
                 FROM booking_sewa bs
                 JOIN konsol_harian kh ON bs.konsol_harian_id = kh.id
                 WHERE bs.user_id = ?
                 ORDER BY bs.created_at DESC"
            );
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $data['booking_list'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            require_once __DIR__ . '/../views/member/booking_sewa_list.php';
        }
    }

    public function create(): void {
        requireLogin();
        $db = Database::getInstance();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId      = $_SESSION['role'] === 'admin'
                ? (int)$_POST['user_id']
                : (int)$_SESSION['user_id'];
            $unitId      = (int)$_POST['konsol_harian_id'];
            $tglMulai    = $_POST['tgl_mulai'];
            $jumlahHari  = max(1,(int)$_POST['jumlah_hari']);
            $metodeDp    = $_POST['metode_dp'] ?? 'cash';
            $catatan     = trim($_POST['catatan'] ?? '');

            // Ambil harga unit
            $stmt = $db->prepare("SELECT * FROM konsol_harian WHERE id=?");
            $stmt->bind_param('i', $unitId);
            $stmt->execute();
            $unit = $stmt->get_result()->fetch_assoc();
            if (!$unit) { $_SESSION['error']='Unit tidak ditemukan.'; redirect('booking_sewa','create'); return; }

            $hargaPerHari  = (float)$unit['harga_hari'];
            $total         = $hargaPerHari * $jumlahHari;
            $dp            = ceil($total * 0.5);
            $sisa          = $total - $dp;

            // Upload bukti
            $buktiFn = null;
            if (!empty($_FILES['bukti_dp']['tmp_name'])) {
                $ext     = strtolower(pathinfo($_FILES['bukti_dp']['name'], PATHINFO_EXTENSION));
                if (in_array($ext,['jpg','jpeg','png','gif','webp']) && $_FILES['bukti_dp']['size']<=2*1024*1024) {
                    $buktiFn = 'sewa_bukti_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                    move_uploaded_file($_FILES['bukti_dp']['tmp_name'],
                        __DIR__ . '/../../public/uploads/' . $buktiFn);
                }
            }

            // Kode booking sewa
            $prefix = 'BS-' . date('Ymd') . '-';
            $row    = $db->query("SELECT COUNT(*) AS c FROM booking_sewa WHERE kode_booking LIKE '{$prefix}%'")->fetch_assoc();
            $kode   = $prefix . str_pad((int)$row['c']+1, 3, '0', STR_PAD_LEFT);

            $autoConfirm = ($_SESSION['role'] === 'admin');
            $status      = $autoConfirm ? 'dikonfirmasi' : 'menunggu';
            $dpPersen    = 50;
            $createdBy   = (int)$_SESSION['user_id'];

            $stmt2 = $db->prepare(
                "INSERT INTO booking_sewa
                    (kode_booking, user_id, konsol_harian_id, tgl_booking,
                     jumlah_hari, harga_per_hari, total_estimasi, dp_persen,
                     jumlah_dp, sisa_bayar, metode_dp, bukti_dp, status, catatan, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            // s i i s i d d i d d s s s s i = 15 params
            $stmt2->bind_param('siisiddiddssssi',
                $kode, $userId, $unitId, $tglMulai,
                $jumlahHari, $hargaPerHari, $total, $dpPersen,
                $dp, $sisa, $metodeDp, $buktiFn, $status, $catatan, $createdBy
            );
            $ok = $stmt2->execute();

            if ($ok) {
                $_SESSION['success'] = "Booking sewa {$kode} berhasil! DP: Rp " . number_format($dp,0,',','.');
            } else {
                $_SESSION['error'] = 'Gagal membuat booking sewa.';
            }
            redirect('booking_sewa');
            return;
        }

        // GET: form
        $data['unit_list'] = $db->query(
            "SELECT * FROM konsol_harian WHERE status='tersedia' ORDER BY tipe, kode"
        )->fetch_all(MYSQLI_ASSOC);

        $data['members'] = [];
        if ($_SESSION['role'] === 'admin') {
            $data['members'] = $db->query(
                "SELECT id, nama, email FROM users WHERE role='member' ORDER BY nama"
            )->fetch_all(MYSQLI_ASSOC);
        }

        // Ambil info pembayaran untuk tampil di form
        $data['info_bayar'] = $this->getInfoBayar($db);

        require_once __DIR__ . '/../views/booking/booking_sewa_form.php';
    }

    public function konfirmasi(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)$_POST['id'];
            $db = Database::getInstance();

            // Ambil data booking sewa lengkap
            $stmtBs = $db->prepare(
                "SELECT bs.*, kh.harga_hari
                 FROM booking_sewa bs
                 JOIN konsol_harian kh ON bs.konsol_harian_id = kh.id
                 WHERE bs.id = ? AND bs.status = 'menunggu'"
            );
            $stmtBs->bind_param('i', $id);
            $stmtBs->execute();
            $bs = $stmtBs->get_result()->fetch_assoc();

            if (!$bs) {
                $_SESSION['error'] = 'Booking tidak ditemukan atau sudah diproses.';
                redirect('booking_sewa');
                return;
            }

            // 1. Update status booking_sewa → dikonfirmasi
            $stmtUpd = $db->prepare("UPDATE booking_sewa SET status='dikonfirmasi', updated_at=NOW() WHERE id=?");
            $stmtUpd->bind_param('i', $id);
            $stmtUpd->execute();

            // 2. Buat record di sewa_harian jika belum ada
            $stmtCek = $db->prepare("SELECT id FROM sewa_harian WHERE booking_sewa_id = ? LIMIT 1");
            $stmtCek->bind_param('i', $id);
            $stmtCek->execute();
            $existing = $stmtCek->get_result()->fetch_assoc();

            if (!$existing) {
                $tglMulai    = $bs['tgl_booking'];
                $jumlahHari  = (int)$bs['jumlah_hari'];
                $tglTempo    = date('Y-m-d', strtotime($tglMulai . " +{$jumlahHari} days - 1 day"));
                $hargaPerHari = (float)($bs['harga_hari'] ?? $bs['harga_per_hari']);
                $subtotal    = $hargaPerHari * $jumlahHari;
                $createdBy   = (int)$_SESSION['user_id'];

                $stmtSh = $db->prepare(
                    "INSERT INTO sewa_harian
                        (konsol_harian_id, user_id, booking_sewa_id, tgl_sewa, tgl_jatuh_tempo,
                         jumlah_hari, harga_per_hari, subtotal, metode_bayar, status, created_by)
                     VALUES (?,?,?,?,?,?,?,?,?,'aktif',?)"
                );
                $stmtSh->bind_param('iiissiddsi',
                    $bs['konsol_harian_id'], $bs['user_id'], $id,
                    $tglMulai, $tglTempo,
                    $jumlahHari, $hargaPerHari, $subtotal,
                    $bs['metode_dp'], $createdBy
                );
                $stmtSh->execute();

                // Update status konsol_harian → disewa
                $stmtK = $db->prepare("UPDATE konsol_harian SET status='disewa' WHERE id=?");
                $stmtK->bind_param('i', $bs['konsol_harian_id']);
                $stmtK->execute();
            }

            $_SESSION['success'] = 'Booking sewa dikonfirmasi dan data sewa harian dibuat.';
        }
        redirect('booking_sewa');
    }

    public function batal(): void {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)$_POST['id'];
            $db = Database::getInstance();
            // Member hanya bisa batalkan miliknya
            if ($_SESSION['role'] !== 'admin') {
                $stmt = $db->prepare("SELECT user_id FROM booking_sewa WHERE id=?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                if (!$row || (int)$row['user_id'] !== (int)$_SESSION['user_id']) {
                    $_SESSION['error'] = 'Akses ditolak.';
                    redirect('booking_sewa'); return;
                }
            }
            $stmt2 = $db->prepare("UPDATE booking_sewa SET status='batal', updated_at=NOW() WHERE id=? AND status IN ('menunggu','dikonfirmasi')");
            $stmt2->bind_param('i', $id);
            $ok = $stmt2->execute();
            $_SESSION[$ok ? 'success' : 'error'] = $ok ? 'Booking sewa dibatalkan.' : 'Gagal membatalkan.';
        }
        redirect('booking_sewa');
    }

    private function getInfoBayar($db): array {
        $rows = $db->query("SELECT kunci, nilai FROM pengaturan WHERE kunci IN ('qris_gambar','rekening_nama','rekening_bank','rekening_nomor','rekening_atas_nama')")->fetch_all(MYSQLI_ASSOC);
        $info = [];
        foreach ($rows as $r) $info[$r['kunci']] = $r['nilai'];
        return $info;
    }
}
