<?php
// app/controllers/SesiController.php
require_once __DIR__ . '/../../config/config.php';

class SesiController {
    private SesiModel $model;

    public function __construct() { $this->model = new SesiModel(); }

    // GET: daftar sesi hari ini
    public function index(): void {
        requireAdmin();
        $data['sesi_list'] = $this->model->getHariIni();
        require_once __DIR__ . '/../views/admin/sesi_list.php';
    }

    // GET/POST: form mulai sesi baru
    public function mulai(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sesiId = $this->model->mulai([
                'konsol_id'  => (int)$_POST['konsol_id'],
                'user_id'    => !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null,
                'nama_tamu'  => trim($_POST['nama_tamu'] ?? ''),
                'paket_id'   => (int)$_POST['paket_id'],
                'created_by' => $_SESSION['user_id'],
            ]);
            $_SESSION['success'] = 'Sesi #' . $sesiId . ' berhasil dimulai!';
            redirect('dashboard');
            return;
        }
        // GET: tampilkan form
        require_once __DIR__ . '/../views/admin/sesi_mulai.php';
    }

    // GET: halaman konfirmasi selesai sesi (tampilkan ringkasan + pilih diskon poin)
    public function konfirmasiSelesai(): void {
        requireAdmin();
        $sesiId = (int)($_GET['sesi_id'] ?? 0);
        if (!$sesiId) redirect('dashboard');

        $sesi = $this->model->getById($sesiId);
        if (!$sesi || $sesi['status'] !== 'aktif') {
            $_SESSION['error'] = 'Sesi tidak ditemukan atau sudah selesai.';
            redirect('dashboard');
            return;
        }

        // Hitung estimasi biaya sekarang (gunakan DB untuk konsistensi timezone)
        $db    = Database::getInstance();
        $resM  = $db->query(
            "SELECT GREATEST(1, TIMESTAMPDIFF(MINUTE, waktu_mulai, NOW())) AS menit
             FROM sesi_bermain WHERE id = $sesiId"
        )->fetch_assoc();
        $menit    = (int)($resM['menit'] ?? 1);
        $estBiaya = $this->model->hitungBiaya($sesi, $menit);

        // Poin member jika ada
        $saldoPoin   = 0;
        $nilaiDiskon = 0;
        if ($sesi['user_id']) {
            $pm        = new PoinModel();
            $saldoPoin = $pm->getSaldo((int)$sesi['user_id']);
            // 1 poin = Rp 50, maks diskon 30% dari biaya
            $nilaiDiskon = min($saldoPoin * 50, $estBiaya * 0.3);
        }

        require_once __DIR__ . '/../views/admin/sesi_selesai.php';
    }

    // POST: proses selesai sesi resmi
    public function selesai(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('dashboard');
            return;
        }
        $sesiId = (int)$_POST['sesi_id'];

        // Hitung diskon poin jika pakai poin
        $diskonPoin  = 0;
        $poinDipakai = 0;
        if (!empty($_POST['pakai_poin']) && !empty($_POST['user_id'])) {
            $jumlahPoin  = (int)$_POST['jumlah_poin'];
            $diskonPoin  = $jumlahPoin * 50;        // 1 poin = Rp 50
            $poinDipakai = $jumlahPoin;
        }

        $result = $this->model->selesai($sesiId, [
            'diskon_poin'  => $diskonPoin,
            'metode_bayar' => $_POST['metode_bayar'] ?? 'cash',
            'poin_dipakai' => $poinDipakai,
        ]);

        if (isset($result['error'])) {
            $_SESSION['error'] = $result['error'];
            redirect('dashboard');
            return;
        }

        $_SESSION['nota'] = $result;
        redirect('nota');
    }

    // GET: tampilkan nota
    public function nota(): void {
        requireLogin();
        $nota = $_SESSION['nota'] ?? null;
        if ($nota && isset($nota['sesi_id'])) {
            $detail = $this->model->getById((int)$nota['sesi_id']);
            $nota['detail'] = $detail;
            // Simpan kembali ke session dengan detail agar view bisa akses
            $_SESSION['nota'] = $nota;
        }
        require_once __DIR__ . '/../views/admin/nota.php';
    }

    // POST: batalkan sesi
    public function batal(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sesi = $this->model->getById((int)$_POST['sesi_id']);
            if ($sesi && $sesi['status'] === 'aktif') {
                $this->model->delete((int)$_POST['sesi_id']);
                // bebaskan konsol
                $km = new KonsolModel();
                $km->updateStatus($sesi['konsol_id'], 'tersedia');
                $_SESSION['success'] = 'Sesi dibatalkan.';
            } else {
                $_SESSION['error'] = 'Sesi tidak bisa dibatalkan.';
            }
        }
        redirect('dashboard');
    }
}

// ============================================================
// app/controllers/MemberController.php
class MemberController {
    private UserModel $model;

    public function __construct() { $this->model = new UserModel(); }

    public function index(): void {
        requireLogin();
        // Member biasa → halaman poin mereka sendiri
        if ($_SESSION['role'] === 'member') {
            $this->poinPage();
            return;
        }
        requireAdmin();
        $data['members'] = $this->model->getAllMembers();
        require_once __DIR__ . '/../views/admin/member_list.php';
    }

    // Halaman poin untuk member
    private function poinPage(): void {
        $db      = Database::getInstance();
        $userId  = $_SESSION['user_id'];
        $pm      = new PoinModel();

        $data['saldo']        = $pm->getSaldo($userId);
        $data['riwayat']      = $pm->getRiwayat($userId);
        $data['rewards']      = $db->query(
            "SELECT * FROM reward_poin WHERE aktif=1 ORDER BY poin_dibutuhkan"
        )->fetch_all(MYSQLI_ASSOC);
        $data['riwayat_tukar'] = $db->query(
            "SELECT pr.*, rp.nama_reward FROM penukaran_reward pr
             JOIN reward_poin rp ON pr.reward_id = rp.id
             WHERE pr.user_id = $userId ORDER BY pr.created_at DESC LIMIT 20"
        )->fetch_all(MYSQLI_ASSOC);

        require_once __DIR__ . '/../views/member/poin.php';
    }

    public function create(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Cek email sudah ada
            $db   = Database::getInstance();
            $stmt = $db->prepare("SELECT id FROM users WHERE email=?");
            $stmt->bind_param('s', $_POST['email']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $_SESSION['error'] = 'Email sudah terdaftar.';
                require_once __DIR__ . '/../views/admin/member_form.php';
                return;
            }
            $this->model->create([
                'nama'     => trim($_POST['nama']),
                'email'    => trim($_POST['email']),
                'no_hp'    => trim($_POST['no_hp'] ?? ''),
                'role'     => 'member',
                'password' => null,
            ]);
            $_SESSION['success'] = 'Member berhasil ditambahkan.';
            redirect('member');
            return;
        }
        require_once __DIR__ . '/../views/admin/member_form.php';
    }

    public function update(): void {
        requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->update($id, [
                'nama'  => trim($_POST['nama']),
                'email' => trim($_POST['email']),
                'no_hp' => trim($_POST['no_hp'] ?? ''),
            ]);
            $_SESSION['success'] = 'Data member diperbarui.';
            redirect('member');
            return;
        }
        $data['member'] = $this->model->getById($id);
        if (!$data['member']) {
            $_SESSION['error'] = 'Member tidak ditemukan.';
            redirect('member');
            return;
        }
        require_once __DIR__ . '/../views/admin/member_form.php';
    }

    public function delete(): void {
        requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $ok = $this->model->delete($id);
        $_SESSION[$ok ? 'success' : 'error'] = $ok
            ? 'Member berhasil dihapus.'
            : 'Gagal menghapus. Member mungkin masih punya sesi aktif.';
        redirect('member');
    }

    public function tukarPoin(): void {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $pm     = new PoinModel();
            $result = $pm->tukar($_SESSION['user_id'], (int)$_POST['reward_id']);
            $_SESSION[isset($result['error']) ? 'error' : 'success'] =
                $result['error'] ?? 'Reward berhasil ditukar: ' . $result['reward'];
        }
        redirect('poin');
    }
}

// ============================================================
// app/controllers/SewaHarianController.php
class SewaHarianController {
    private SewaHarianModel $model;

    public function __construct() { $this->model = new SewaHarianModel(); }

    public function index(): void {
        requireAdmin();
        // Hanya yang masih aktif/terlambat (belum dikembalikan)
        $data['sewa_list']    = $this->model->getAktif();
        // Riwayat 10 terakhir yang sudah kembali
        $data['sewa_riwayat'] = $this->model->getRiwayat();
        require_once __DIR__ . '/../views/admin/sewa_list.php';
    }

    public function create(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tglSewa = $_POST['tgl_sewa'];
            $hari    = max(1, (int)$_POST['jumlah_hari']);
            $tglTempo = date('Y-m-d', strtotime($tglSewa . " +{$hari} days"));
            $this->model->create([
                'konsol_harian_id' => (int)$_POST['konsol_harian_id'],
                'user_id'          => (int)$_POST['user_id'],
                'tgl_sewa'         => $tglSewa,
                'tgl_jatuh_tempo'  => $tglTempo,
                'jumlah_hari'      => $hari,
                'harga_per_hari'   => (float)$_POST['harga_per_hari'],
                'metode_bayar'     => $_POST['metode_bayar'] ?? 'cash',
                'created_by'       => $_SESSION['user_id'],
            ]);
            $_SESSION['success'] = 'Sewa harian berhasil dicatat. Jatuh tempo: ' . $tglTempo;
            redirect('sewa_harian');
            return;
        }
        require_once __DIR__ . '/../views/admin/sewa_form.php';
    }

    public function kembalikan(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->model->kembalikan((int)$_POST['id']);
            if (isset($result['error'])) {
                $_SESSION['error'] = $result['error'];
            } else {
                $_SESSION['success'] = sprintf(
                    'PS dikembalikan. Penalti: %s | Total Bayar: %s',
                    rupiah($result['penalti']),
                    rupiah($result['total_bayar'])
                );
            }
        }
        redirect('sewa_harian');
    }

    public function delete(): void {
        requireAdmin();
        $ok = $this->model->delete((int)($_POST['id'] ?? 0));
        $_SESSION[$ok ? 'success' : 'error'] = $ok
            ? 'Data sewa dihapus.'
            : 'Gagal hapus. Hanya sewa dengan status aktif yang bisa dihapus.';
        redirect('sewa_harian');
    }
}

// ============================================================
// app/controllers/KaryawanController.php
class KaryawanController {
    private KaryawanModel $model;

    public function __construct() { $this->model = new KaryawanModel(); }

    public function index(): void {
        requireAdmin();
        $data['karyawan_list'] = $this->model->getAll();
        $data['jadwal_minggu'] = $this->model->getJadwalMingguIni();
        require_once __DIR__ . '/../views/admin/karyawan_list.php';
    }

    public function create(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->create([
                'nama'      => trim($_POST['nama']),
                'jabatan'   => $_POST['jabatan'],
                'no_hp'     => trim($_POST['no_hp'] ?? ''),
                'alamat'    => trim($_POST['alamat'] ?? ''),
                'tgl_masuk' => $_POST['tgl_masuk'] ?? date('Y-m-d'),
            ]);
            $_SESSION['success'] = 'Karyawan berhasil ditambahkan.';
            redirect('karyawan');
            return;
        }
        require_once __DIR__ . '/../views/admin/karyawan_form.php';
    }

    public function update(): void {
        requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->update($id, [
                'nama'    => trim($_POST['nama']),
                'jabatan' => $_POST['jabatan'],
                'no_hp'   => trim($_POST['no_hp'] ?? ''),
                'alamat'  => trim($_POST['alamat'] ?? ''),
            ]);
            $_SESSION['success'] = 'Data karyawan berhasil diperbarui.';
            redirect('karyawan');
            return;
        }
        $data['karyawan'] = $this->model->getById($id);
        if (!$data['karyawan']) {
            $_SESSION['error'] = 'Karyawan tidak ditemukan.';
            redirect('karyawan');
            return;
        }
        require_once __DIR__ . '/../views/admin/karyawan_form.php';
    }

    public function delete(): void {
        requireAdmin();
        $this->model->delete((int)($_POST['id'] ?? 0));
        $_SESSION['success'] = 'Karyawan dinonaktifkan dari sistem.';
        redirect('karyawan');
    }

    public function setShift(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->setShift(
                (int)$_POST['karyawan_id'],
                $_POST['tanggal'],
                $_POST['shift']
            );
            $_SESSION['success'] = 'Jadwal shift berhasil disimpan.';
        }
        redirect('karyawan');
    }
}

// ============================================================
// app/controllers/AbsensiController.php
class AbsensiController {
    private AbsensiModel $model;

    public function __construct() { $this->model = new AbsensiModel(); }

    public function index(): void {
        requireAdmin();
        $data['absensi'] = $this->model->getHariIni();
        require_once __DIR__ . '/../views/admin/absensi.php';
    }

    public function checkIn(): void {
        requireAdmin();
        $ok = $this->model->checkIn((int)($_POST['karyawan_id'] ?? 0));
        $_SESSION[$ok ? 'success' : 'error'] = $ok
            ? 'Check-in berhasil dicatat.'
            : 'Gagal melakukan check-in.';
        redirect('absensi');
    }

    public function checkOut(): void {
        requireAdmin();
        $ok = $this->model->checkOut((int)($_POST['karyawan_id'] ?? 0));
        $_SESSION[$ok ? 'success' : 'error'] = $ok
            ? 'Check-out berhasil dicatat.'
            : 'Gagal melakukan check-out.';
        redirect('absensi');
    }

    public function izin(): void {
        requireAdmin();
        $this->model->tandaiIzin(
            (int)($_POST['karyawan_id'] ?? 0),
            $_POST['status'] ?? 'izin',
            trim($_POST['catatan'] ?? '')
        );
        $label = ['izin'=>'Izin','sakit'=>'Sakit','alpha'=>'Alpha'][$_POST['status']] ?? 'Tidak Hadir';
        $_SESSION['success'] = "Status absensi diperbarui: $label.";
        redirect('absensi');
    }
}

// ============================================================
// RewardKlaimController — manajemen penukaran reward poin (admin)
// ============================================================
class RewardKlaimController {
    private Database $db;
    public function __construct() { $this->db = Database::getInstance(); }

    // GET: daftar penukaran reward
    public function index(): void {
        requireAdmin();

        $filter = $_GET['status'] ?? 'semua';
        $allowed = ['semua','menunggu','diklaim','kadaluarsa'];
        if (!in_array($filter, $allowed)) $filter = 'semua';

        $where = $filter !== 'semua' ? "WHERE pr.status = '$filter'" : '';

        $data['list'] = $this->db->query(
            "SELECT pr.*,
                    u.nama  AS nama_member,
                    u.email AS email_member,
                    rp.nama_reward,
                    rp.tipe AS tipe_reward
             FROM penukaran_reward pr
             JOIN users        u  ON pr.user_id   = u.id
             JOIN reward_poin  rp ON pr.reward_id = rp.id
             $where
             ORDER BY
               CASE pr.status WHEN 'menunggu' THEN 0 ELSE 1 END,
               pr.created_at DESC
             LIMIT 200"
        )->fetch_all(MYSQLI_ASSOC);

        // Statistik
        $counts = $this->db->query(
            "SELECT status, COUNT(*) AS n FROM penukaran_reward GROUP BY status"
        )->fetch_all(MYSQLI_ASSOC);
        $stat = array_column($counts, 'n', 'status');

        $data['count_menunggu']        = (int)($stat['menunggu']   ?? 0);
        $data['count_diklaim_total']   = (int)($stat['diklaim']    ?? 0);
        $data['count_kadaluarsa']      = (int)($stat['kadaluarsa'] ?? 0);
        $data['count_diklaim_hari_ini'] = (int)$this->db->query(
            "SELECT COUNT(*) AS n FROM penukaran_reward
             WHERE status='diklaim' AND DATE(tgl_klaim)=CURDATE()"
        )->fetch_assoc()['n'];

        $data['filter'] = $filter;
        require_once __DIR__ . '/../views/admin/reward_klaim.php';
    }

    // POST: konfirmasi / klaim reward
    public function konfirmasi(): void {
        requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { redirect('reward_klaim'); return; }

        $stmt = $this->db->prepare(
            "UPDATE penukaran_reward
             SET status='diklaim', tgl_klaim=NOW()
             WHERE id=? AND status='menunggu'"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $_SESSION[$stmt->affected_rows > 0 ? 'success' : 'error'] =
            $stmt->affected_rows > 0
                ? 'Reward berhasil dikonfirmasi/diklaim.'
                : 'Penukaran tidak ditemukan atau sudah diproses.';
        redirect('reward_klaim');
    }

    // POST: tandai kadaluarsa
    public function kadaluarsa(): void {
        requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { redirect('reward_klaim'); return; }

        $stmt = $this->db->prepare(
            "UPDATE penukaran_reward
             SET status='kadaluarsa'
             WHERE id=? AND status='menunggu'"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $_SESSION[$stmt->affected_rows > 0 ? 'success' : 'error'] =
            $stmt->affected_rows > 0
                ? 'Penukaran reward ditandai kadaluarsa.'
                : 'Penukaran tidak ditemukan atau sudah diproses.';
        redirect('reward_klaim');
    }
}
