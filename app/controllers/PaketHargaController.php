<?php
// app/controllers/PaketHargaController.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../app/models/PaketHargaModel.php';

class PaketHargaController {
    private PaketHargaModel $model;

    public function __construct() { $this->model = new PaketHargaModel(); }

    public function index(): void {
        requireAdmin();
        $data['pakets'] = $this->model->getAll();
        require_once __DIR__ . '/../views/admin/paket_list.php';
    }

    public function create(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->create([
                'nama_paket'  => trim($_POST['nama_paket']),
                'tipe_paket'  => $_POST['tipe_paket'],
                'tipe_ps'     => $_POST['tipe_ps'],
                'ruangan'     => $_POST['ruangan'],
                'durasi_jam'  => $_POST['durasi_jam'] ?? null,
                'harga'       => (float)$_POST['harga'],
                'deskripsi'   => trim($_POST['deskripsi'] ?? ''),
            ]);
            $_SESSION['success'] = 'Paket harga berhasil ditambahkan.';
            redirect('paket_harga');
            return;
        }
        $data['paket'] = null;
        require_once __DIR__ . '/../views/admin/paket_form.php';
    }

    public function update(): void {
        requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->update($id, [
                'nama_paket' => trim($_POST['nama_paket']),
                'tipe_paket' => $_POST['tipe_paket'],
                'tipe_ps'    => $_POST['tipe_ps'],
                'ruangan'    => $_POST['ruangan'],
                'durasi_jam' => $_POST['durasi_jam'] ?? null,
                'harga'      => (float)$_POST['harga'],
                'deskripsi'  => trim($_POST['deskripsi'] ?? ''),
            ]);
            $_SESSION['success'] = 'Paket harga berhasil diperbarui.';
            redirect('paket_harga');
            return;
        }
        $data['paket'] = $this->model->getById($id);
        if (!$data['paket']) {
            $_SESSION['error'] = 'Paket tidak ditemukan.';
            redirect('paket_harga');
            return;
        }
        require_once __DIR__ . '/../views/admin/paket_form.php';
    }

    public function toggleAktif(): void {
        requireAdmin();
        $this->model->toggleAktif((int)($_POST['id'] ?? 0));
        $_SESSION['success'] = 'Status paket diubah.';
        redirect('paket_harga');
    }

    public function delete(): void {
        requireAdmin();
        $ok = $this->model->delete((int)($_POST['id'] ?? 0));
        $_SESSION[$ok ? 'success' : 'error'] = $ok
            ? 'Paket berhasil dihapus.'
            : 'Gagal hapus. Paket sedang digunakan di sesi aktif.';
        redirect('paket_harga');
    }
}
