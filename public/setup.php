<?php
/**
 * SETUP SCRIPT - Jalankan SEKALI untuk inisialisasi admin
 * Akses: http://localhost/rental_ps/public/setup.php
 * HAPUS file ini setelah selesai!
 */

// Keamanan sederhana
define('SETUP_KEY', 'gamezone2025');
if (($_GET['key'] ?? '') !== SETUP_KEY) {
    die('<h2>❌ Akses ditolak.</h2><p>Tambahkan ?key=gamezone2025 di URL</p>');
}

require_once __DIR__ . '/../config/config.php';

$db     = Database::getInstance();
$action = $_POST['action'] ?? '';

$msg = '';

// ── Auto: buat folder uploads jika belum ada ──────────────
$uploadsDir = __DIR__ . '/uploads';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
    file_put_contents($uploadsDir . '/.htaccess',
        "<FilesMatch \"\\.php$\">\n    Order allow,deny\n    Deny from all\n</FilesMatch>\nOptions -Indexes\n"
    );
}

// ── Auto: jalankan update.sql (tabel baru) ────────────────
if ($action === 'run_update') {
    $sql = file_get_contents(__DIR__ . '/../database/update.sql');
    // Pecah per statement, skip komentar
    $statements = array_filter(array_map('trim',
        preg_split('/;\s*$/m', $sql)
    ), fn($s) => $s !== '' && !preg_match('/^--/', $s));

    $ok = 0; $fail = 0; $errs = [];
    foreach ($statements as $st) {
        if ($db->query($st) !== false) {
            $ok++;
        } else {
            $fail++;
            $errs[] = htmlspecialchars($st);
        }
    }
    $msg = "✅ Update selesai! $ok query berhasil" .
           ($fail ? ", <span style='color:#f87171'>$fail gagal</span>: <small>" . implode('<br>', $errs) . "</small>" : "");
}

if ($action === 'reset_admin') {
    $email    = trim($_POST['email']    ?? 'admin@gamezone.com');
    $password = trim($_POST['password'] ?? 'admin123');
    $nama     = trim($_POST['nama']     ?? 'Super Admin');
    $hash     = password_hash($password, PASSWORD_BCRYPT);

    $db->query("DELETE FROM users WHERE role='admin'");
    $stmt = $db->prepare(
        "INSERT INTO users (nama, email, password, role) VALUES (?,?,?,'admin')"
    );
    $stmt->bind_param('sss', $nama, $email, $hash);
    $stmt->execute();
    $msg = "✅ Admin berhasil dibuat! Email: <b>$email</b> | Password: <b>$password</b>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Setup — <?= APP_NAME ?></title>
<style>
  body{font-family:sans-serif;background:#0e0f14;color:#e8eaf0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
  .card{background:#161820;border:1px solid #2e3040;border-radius:14px;padding:28px;width:440px}
  h2{color:#9b8cf9;margin-bottom:4px}
  .sub{color:#6b7280;font-size:13px;margin-bottom:20px}
  label{display:block;font-size:12px;color:#9ca3b8;margin-bottom:5px;margin-top:12px}
  input{width:100%;padding:9px 12px;background:#1e2028;border:1px solid #2e3040;border-radius:8px;color:#e8eaf0;font-size:13px;box-sizing:border-box}
  button{width:100%;padding:11px;background:#7c6af7;border:none;border-radius:9px;color:#fff;font-size:13px;font-weight:700;cursor:pointer;margin-top:16px}
  .btn-green{background:#065f46;margin-top:8px}
  .msg{background:#0d2e25;border:1px solid #22d3a8;color:#22d3a8;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:13px}
  .warn{background:#2a0f0f;border:1px solid #f87171;color:#f87171;border-radius:8px;padding:10px 14px;margin-top:14px;font-size:12px}
  .info{background:#0d1e35;border:1px solid #3b82f6;color:#93c5fd;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:12px}
  hr{border:none;border-top:1px solid #2e3040;margin:20px 0}
</style>
</head>
<body>
<div class="card">
  <h2>🔧 Setup & Update</h2>
  <div class="sub">Inisialisasi database dan admin</div>

  <?php if ($msg): ?><div class="msg"><?= $msg ?></div><?php endif; ?>

  <!-- STEP 1: Update database -->
  <div class="info">
    <strong>Langkah 1</strong> — Jalankan update database<br>
    Membuat tabel baru: <code>pengaturan</code>, <code>booking</code>, <code>booking_sewa</code> + kolom baru.<br>
    Aman dijalankan berkali-kali.
  </div>
  <form method="POST">
    <input type="hidden" name="action" value="run_update">
    <button type="submit" class="btn-green">🗄️ Jalankan Update Database →</button>
  </form>

  <hr>

  <!-- STEP 2: Buat admin -->
  <div class="info"><strong>Langkah 2</strong> — Buat/reset akun admin</div>
  <form method="POST">
    <input type="hidden" name="action" value="reset_admin">
    <label>Nama Admin</label>
    <input type="text" name="nama" value="Super Admin">
    <label>Email</label>
    <input type="email" name="email" value="admin@gamezone.com">
    <label>Password</label>
    <input type="password" name="password" value="admin123">
    <button type="submit">👤 Buat Admin →</button>
  </form>

  <div class="warn">
    ⚠️ <strong>Hapus file ini setelah selesai!</strong><br>
    <code>rental_ps/public/setup.php</code>
  </div>
</div>
</body>
</html>


// Keamanan sederhana
define('SETUP_KEY', 'gamezone2025');
if (($_GET['key'] ?? '') !== SETUP_KEY) {
    die('<h2>❌ Akses ditolak.</h2><p>Tambahkan ?key=gamezone2025 di URL</p>');
}

require_once __DIR__ . '/../config/config.php';

$db     = Database::getInstance();
$action = $_POST['action'] ?? '';

$msg = '';
if ($action === 'reset_admin') {
    $email    = trim($_POST['email']    ?? 'admin@gamezone.com');
    $password = trim($_POST['password'] ?? 'admin123');
    $nama     = trim($_POST['nama']     ?? 'Super Admin');
    $hash     = password_hash($password, PASSWORD_BCRYPT);

    // Hapus admin lama, insert baru
    $db->query("DELETE FROM users WHERE role='admin'");
    $stmt = $db->prepare(
        "INSERT INTO users (nama, email, password, role) VALUES (?,?,?,'admin')"
    );
    $stmt->bind_param('sss', $nama, $email, $hash);
    $stmt->execute();
    $msg = "✅ Admin berhasil dibuat! Email: <b>$email</b> | Password: <b>$password</b>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Setup — <?= APP_NAME ?></title>
<style>
  body{font-family:sans-serif;background:#0e0f14;color:#e8eaf0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
  .card{background:#161820;border:1px solid #2e3040;border-radius:14px;padding:28px;width:400px}
  h2{color:#9b8cf9;margin-bottom:4px}
  .sub{color:#6b7280;font-size:13px;margin-bottom:20px}
  label{display:block;font-size:12px;color:#9ca3b8;margin-bottom:5px;margin-top:12px}
  input{width:100%;padding:9px 12px;background:#1e2028;border:1px solid #2e3040;border-radius:8px;color:#e8eaf0;font-size:13px;box-sizing:border-box}
  button{width:100%;padding:11px;background:#7c6af7;border:none;border-radius:9px;color:#fff;font-size:13px;font-weight:700;cursor:pointer;margin-top:16px}
  .msg{background:#0d2e25;border:1px solid #22d3a8;color:#22d3a8;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:13px}
  .warn{background:#2a0f0f;border:1px solid #f87171;color:#f87171;border-radius:8px;padding:10px 14px;margin-top:14px;font-size:12px}
</style>
</head>
<body>
<div class="card">
  <h2>🔧 Setup Admin</h2>
  <div class="sub">Buat akun admin baru dengan password yang benar</div>

  <?php if ($msg): ?><div class="msg"><?= $msg ?></div><?php endif; ?>

  <form method="POST">
    <input type="hidden" name="action" value="reset_admin">
    <label>Nama Admin</label>
    <input type="text" name="nama" value="Super Admin">
    <label>Email</label>
    <input type="email" name="email" value="admin@gamezone.com">
    <label>Password</label>
    <input type="password" name="password" value="admin123">
    <button type="submit">Buat Admin →</button>
  </form>

  <div class="warn">
    ⚠️ <strong>Hapus file ini setelah selesai!</strong><br>
    <code>rental_ps/public/setup.php</code>
  </div>
</div>
</body>
</html>
