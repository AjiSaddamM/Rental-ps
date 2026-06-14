<?php
// config/config.php
session_start();

// Auto-create uploads folder jika belum ada
$_uploadsDir = __DIR__ . '/../public/uploads';
if (!is_dir($_uploadsDir)) {
    mkdir($_uploadsDir, 0755, true);
    // Security: blokir eksekusi PHP di folder uploads
    file_put_contents($_uploadsDir . '/.htaccess',
        "<FilesMatch \"\\.php$\">\n    Order allow,deny\n    Deny from all\n</FilesMatch>\nOptions -Indexes\n"
    );
}
unset($_uploadsDir);

define('BASE_URL', 'http://localhost/rental_ps/');
define('APP_NAME', 'GameZone PS Rental');
// POIN_PER_JAM dan PENALTI_PER_JAM didefinisikan di config/database.php

require_once __DIR__ . '/database.php';

// Autoload models & controllers
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/../app/models/' . $class . '.php',
        __DIR__ . '/../app/controllers/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) { require_once $path; return; }
    }
});

// Helper: buat URL pendek → /rental_ps/page/action
// Contoh: url('dashboard') → http://localhost/rental_ps/dashboard
//         url('booking', 'create') → http://localhost/rental_ps/booking/create
function url(string $page = 'login', string $action = ''): string {
    $base = BASE_URL . $page;
    if ($action !== '' && $action !== 'index') $base .= '/' . $action;
    return $base;
}

// Helper: redirect
function redirect(string $page = 'login', string $action = ''): void {
    session_write_close(); // Pastikan session tersimpan sebelum redirect
    if (str_contains($page, '://') || str_starts_with($page, '/')) {
        header('Location: ' . $page);
    } else {
        header('Location: ' . url($page, $action));
    }
    exit;
}

// Helper: cek login
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) redirect('login');
}

// Helper: cek role admin
function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') redirect('dashboard');
}

// Helper: format rupiah
function rupiah(float $angka): string {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Helper: hitung menit antar dua waktu
function selisihMenit(string $mulai, string $selesai): int {
    return (int) round((strtotime($selesai) - strtotime($mulai)) / 60);
}

// Helper: tampilkan flash message (success/error) dan langsung hapus dari session
function flash(): void {
    if (!empty($_SESSION['success'])) {
        echo '<div class="flash flash-success" style="margin-bottom:14px"><i class="ti ti-check"></i> '
            . htmlspecialchars($_SESSION['success']) . '</div>';
        unset($_SESSION['success']);
    }
    if (!empty($_SESSION['error'])) {
        echo '<div class="flash flash-error" style="margin-bottom:14px"><i class="ti ti-alert-circle"></i> '
            . htmlspecialchars($_SESSION['error']) . '</div>';
        unset($_SESSION['error']);
    }
}
