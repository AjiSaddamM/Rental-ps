<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>public/css/style.css">
</head>
<body>
<div class="shell">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="logo">
      <div class="logo-mark">
        <div class="logo-icon">🎮</div>
        <div>
          <div class="logo-text"><?= APP_NAME ?></div>
          <div class="logo-sub"><?= strtoupper($_SESSION['role']) ?> PANEL</div>
        </div>
      </div>
    </div>

    <nav class="nav">
      <div class="nav-group">
        <div class="nav-label">Utama</div>
        <a href="/rental_ps/dashboard"      class="nav-item <?= $page==='dashboard'    ? 'active':'' ?>"><i class="ti ti-layout-dashboard"></i>Beranda</a>
        <a href="/rental_ps/sesi"           class="nav-item <?= $page==='sesi'         ? 'active':'' ?>"><i class="ti ti-device-gamepad-2"></i>Monitor PS</a>
        <a href="/rental_ps/booking"        class="nav-item <?= ($page==='booking'&&$action!=='jadwal') ? 'active':'' ?>"><i class="ti ti-calendar-check"></i>Booking PS</a>
        <a href="/rental_ps/booking/jadwal" class="nav-item <?= ($page==='booking'&&$action==='jadwal') ? 'active':'' ?>"><i class="ti ti-layout-columns"></i>Jadwal Slot</a>
        <a href="/rental_ps/booking_sewa"   class="nav-item <?= $page==='booking_sewa' ? 'active':'' ?>"><i class="ti ti-package"></i>Booking Sewa</a>
      </div>

      <?php if ($_SESSION['role'] === 'admin'): ?>
      <div class="nav-group">
        <div class="nav-label">Manajemen</div>
        <a href="/rental_ps/member"      class="nav-item <?= $page==='member'      ? 'active':'' ?>"><i class="ti ti-users"></i>Data Member</a>
        <a href="/rental_ps/paket_harga" class="nav-item <?= $page==='paket_harga' ? 'active':'' ?>"><i class="ti ti-tag"></i>Paket Harga</a>
        <a href="/rental_ps/sewa_harian" class="nav-item <?= $page==='sewa_harian' ? 'active':'' ?>"><i class="ti ti-home-move"></i>Sewa Harian</a>
        <a href="/rental_ps/pendapatan"  class="nav-item <?= $page==='pendapatan'  ? 'active':'' ?>"><i class="ti ti-chart-bar"></i>Pendapatan</a>
        <?php
          $_db_hdr = Database::getInstance();
          $_rw_tunggu = (int)$_db_hdr->query(
              "SELECT COUNT(*) AS n FROM penukaran_reward WHERE status='menunggu'"
          )->fetch_assoc()['n'];
        ?>
        <a href="/rental_ps/reward_klaim" class="nav-item <?= $page==='reward_klaim' ? 'active':'' ?>" style="display:flex;align-items:center;justify-content:space-between">
          <span><i class="ti ti-gift"></i>Reward Poin</span>
          <?php if ($_rw_tunggu > 0): ?>
            <span class="badge badge-yellow" style="font-size:10px;padding:1px 6px"><?= $_rw_tunggu ?></span>
          <?php endif; ?>
        </a>
        <a href="/rental_ps/pengaturan"  class="nav-item <?= $page==='pengaturan'  ? 'active':'' ?>"><i class="ti ti-settings"></i>Pengaturan</a>
      </div>
      <div class="nav-group">
        <div class="nav-label">SDM</div>
        <a href="/rental_ps/karyawan" class="nav-item <?= $page==='karyawan' ? 'active':'' ?>"><i class="ti ti-id-badge-2"></i>Karyawan</a>
        <a href="/rental_ps/absensi"  class="nav-item <?= $page==='absensi'  ? 'active':'' ?>"><i class="ti ti-calendar-check"></i>Absensi</a>
      </div>
      <?php else: ?>
      <div class="nav-group">
        <div class="nav-label">Member</div>
        <a href="/rental_ps/poin" class="nav-item <?= $page==='poin' ? 'active':'' ?>"><i class="ti ti-star"></i>Poin Saya</a>
      </div>
      <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
      <div class="user-card">
        <div class="avatar"><?= strtoupper(substr($_SESSION['nama'],0,2)) ?></div>
        <div>
          <div class="user-name"><?= htmlspecialchars($_SESSION['nama']) ?></div>
          <div class="user-role"><?= ucfirst($_SESSION['role']) ?></div>
        </div>
        <a href="/rental_ps/logout" class="btn-icon" title="Logout"><i class="ti ti-logout"></i></a>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <div>
          <div class="page-title"><?= $pageTitle ?? 'Dashboard' ?></div>
          <div class="page-sub"><?= $pageSub ?? '' ?></div>
        </div>
      </div>
      <div class="topbar-right">
        <div class="time-badge" id="clock"></div>
        <div class="tb-btn"><i class="ti ti-bell"></i></div>
      </div>
    </div>

    <!-- Flash messages -->
    <?php if (!empty($_SESSION['success'])): ?>
    <div class="flash flash-success"><i class="ti ti-circle-check"></i> <?= $_SESSION['success'] ?></div>
    <?php unset($_SESSION['success']); endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
    <div class="flash flash-error"><i class="ti ti-alert-circle"></i> <?= $_SESSION['error'] ?></div>
    <?php unset($_SESSION['error']); endif; ?>

    <div class="content">
