<?php
$pageTitle = 'Dashboard Beranda';
$pageSub   = 'Ringkasan operasional hari ini';
require_once __DIR__ . '/../layouts/header.php';
$s  = $data['summary_konsol'];
$sa = $data['sesi_aktif'];

// Ambil booking menunggu konfirmasi untuk notif di dashboard
$bm = new BookingModel();
$bookingMenunggu = $bm->getMenungguKonfirmasi();
?>

<?php if (!empty($bookingMenunggu)): ?>
<div class="flash flash-warning" style="margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:12px">
  <span><i class="ti ti-bell-ringing"></i>
    <strong><?= count($bookingMenunggu) ?> booking</strong> dari member menunggu konfirmasi DP kamu!
  </span>
  <a href="/rental_ps/booking" class="btn btn-sm btn-warning" style="white-space:nowrap">
    <i class="ti ti-check"></i> Konfirmasi Sekarang
  </a>
</div>
<?php endif; ?>

<?php flash() ?>
<!-- STAT CARDS -->
<div class="stat-grid">
  <div class="stat-card accent-green">
    <div class="stat-icon si-green"><i class="ti ti-device-gamepad-2"></i></div>
    <div class="stat-val"><?= $s['dipakai'] ?><span class="stat-of">/<?= $s['total'] ?></span></div>
    <div class="stat-label">PS Sedang Dipakai</div>
    <div class="stat-trend trend-up"><?= $s['total']>0 ? round($s['dipakai']/$s['total']*100).'% utilisasi' : '0%' ?></div>
  </div>
  <div class="stat-card accent-purple">
    <div class="stat-icon si-purple"><i class="ti ti-users"></i></div>
    <div class="stat-val"><?= $data['total_member'] ?></div>
    <div class="stat-label">Total Member Aktif</div>
  </div>
  <div class="stat-card accent-amber">
    <div class="stat-icon si-amber"><i class="ti ti-currency-dollar"></i></div>
    <div class="stat-val"><?= number_format($data['pendapatan_hari_ini']/1000,0)?>K</div>
    <div class="stat-label">Pendapatan Hari Ini</div>
  </div>
  <div class="stat-card accent-blue">
    <div class="stat-icon si-blue"><i class="ti ti-package"></i></div>
    <div class="stat-val"><?= count($data['sewa_aktif']) ?></div>
    <div class="stat-label">Sewa Harian Aktif</div>
  </div>
</div>

<!-- STATUS BADGE BAR -->
<div class="status-bar">
  <span class="sbadge sbadge-green"><i class="ti ti-circle-dot"></i> Tersedia: <?= $s['tersedia'] ?></span>
  <span class="sbadge sbadge-blue"><i class="ti ti-play"></i> Dipakai: <?= $s['dipakai'] ?></span>
  <span class="sbadge sbadge-amber"><i class="ti ti-clock"></i> Dipesan: <?= $s['dipesan'] ?></span>
  <span class="sbadge sbadge-red"><i class="ti ti-tool"></i> Maintenance: <?= $s['maintenance'] ?></span>
</div>

<!-- ROOM TABS + PS GRID -->
<?php foreach (['Normal','VIP','Private'] as $room): ?>
<div class="section-block">
  <div class="section-header">
    <div class="section-title">
      <?= $room==='VIP'?'👑':($room==='Private'?'🔒':'🏢') ?>
      Ruangan <?= $room ?>
    </div>
    <a href="/rental_ps/sesi/mulai?room=<?= $room ?>" class="btn btn-primary btn-sm">
      <i class="ti ti-plus"></i> Mulai Sesi
    </a>
  </div>

  <div class="ps-grid">
    <?php
    $konsols = $data['konsol_' . strtolower($room)];
    foreach ($konsols as $k):
      $elapsed = '';
      if ($k['waktu_mulai']) {
        $menit = (int)round((time() - strtotime($k['waktu_mulai'])) / 60);
        $elapsed = floor($menit/60).'j '.($menit%60).'m';
      }
      $sc = ['tersedia'=>'available','dipakai'=>'playing','dipesan'=>'reserved','maintenance'=>'maintenance'][$k['status']];
      $sl = ['tersedia'=>'○ Tersedia','dipakai'=>'● Sedang Main','dipesan'=>'◎ Dipesan','maintenance'=>'× Maintenance'][$k['status']];
      $tc = ['PS3'=>'badge-ps3','PS4'=>'badge-ps4','PS5'=>'badge-ps5'][$k['tipe']];
    ?>
    <div class="ps-card <?= $sc ?>">
      <?php if ($k['status']==='dipakai'): ?><div class="ps-pulse pulse-green"></div><?php endif; ?>
      <?php if ($k['status']==='dipesan'): ?><div class="ps-pulse pulse-amber"></div><?php endif; ?>
      <div class="ps-num">#<?= str_pad($k['nomor'],2,'0',STR_PAD_LEFT) ?></div>
      <div>
        <span class="ps-type-badge <?= $tc ?>"><?= $k['tipe'] ?></span>
        <span class="ps-room-badge badge-<?= strtolower($room) ?>"><?= $room ?></span>
      </div>
      <div class="ps-status status-<?= $sc ?>"><?= $sl ?></div>
      <?php if ($k['nama_player']): ?>
        <div class="ps-detail"><i class="ti ti-user" style="font-size:11px"></i> <?= htmlspecialchars($k['nama_player']) ?></div>
      <?php endif; ?>
      <?php if ($elapsed): ?>
        <div class="ps-timer">⏱ <?= $elapsed ?></div>
      <?php endif; ?>
      <?php if ($k['nama_paket']): ?>
        <div class="ps-pkg"><?= htmlspecialchars($k['nama_paket']) ?></div>
      <?php endif; ?>
      <div class="ps-actions">
        <?php if ($k['status']==='dipakai' && $k['sesi_id']): ?>
          <a href="/rental_ps/sesi/konfirmasi_selesai?sesi_id=<?= $k['sesi_id'] ?>"
             class="btn btn-danger btn-sm">
            <i class="ti ti-receipt"></i> Selesai
          </a>
        <?php elseif ($k['status']==='maintenance'): ?>
          <form method="POST" action="/rental_ps/konsol/maintenance" style="display:inline">
            <input type="hidden" name="id" value="<?= $k['id'] ?>">
            <input type="hidden" name="status" value="tersedia">
            <button class="btn btn-sm btn-warning" type="submit"
                    onclick="return confirm('Tandai selesai maintenance?')">
              <i class="ti ti-check"></i> Selesai Servis
            </button>
          </form>
        <?php elseif ($k['status']==='tersedia'): ?>
          <div style="display:flex;gap:4px">
            <a href="/rental_ps/sesi/mulai?konsol_id=<?= $k['id'] ?>" class="btn btn-success btn-sm">
              <i class="ti ti-play"></i> Mulai
            </a>
            <form method="POST" action="/rental_ps/konsol/maintenance" style="display:inline">
              <input type="hidden" name="id" value="<?= $k['id'] ?>">
              <input type="hidden" name="status" value="maintenance">
              <button class="btn btn-sm" type="submit" title="Tandai Maintenance"
                      style="background:var(--bg3);border:1px solid var(--border)">
                <i class="ti ti-tool"></i>
              </button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($konsols)): ?>
      <div class="empty-room">Tidak ada konsol di ruangan ini.</div>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>

<!-- SESI AKTIF TABLE -->
<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">🟢 Sesi Aktif Sekarang (<?= count($sa) ?>)</div>
  </div>
  <?php if (empty($sa)): ?>
    <div class="empty-state"><i class="ti ti-coffee"></i><br>Tidak ada sesi aktif saat ini.</div>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Konsol</th><th>Tipe</th><th>Ruangan</th><th>Member/Tamu</th>
        <th>Mulai</th><th>Durasi</th><th>Paket</th><th>Est. Biaya</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($sa as $s):
        $tc = ['PS3'=>'badge-purple','PS4'=>'badge-blue','PS5'=>'badge-cyan'][$s['tipe_ps']];
        $jam = floor($s['elapsed_menit']/60);
        $men = $s['elapsed_menit'] % 60;
        // hitung estimasi biaya
        $estBiaya = 0;
        if ($s['tipe_paket']==='perjam') {
            $estBiaya = max(1, (int)ceil($s['elapsed_menit']/60)) * (float)$s['harga'];
        } else {
            $estBiaya = (float)$s['harga']; // paket & lossss: flat
        }
      ?>
      <tr>
        <td><span class="badge <?= $tc ?>"><?= htmlspecialchars($s['kode_konsol']) ?></span></td>
        <td><?= $s['tipe_ps'] ?></td>
        <td><?= $s['ruangan'] ?></td>
        <td><?= htmlspecialchars($s['nama_player']) ?></td>
        <td class="mono"><?= date('H:i', strtotime($s['waktu_mulai'])) ?></td>
        <td class="mono"><?= $jam ?>j <?= $men ?>m</td>
        <td><span class="badge badge-amber"><?= htmlspecialchars($s['nama_paket']) ?></span></td>
        <td class="mono" style="color:var(--amber)"><?= rupiah($estBiaya) ?></td>
        <td>
          <a href="/rental_ps/sesi/konfirmasi_selesai?sesi_id=<?= $s['id'] ?>"
             class="btn btn-danger btn-sm"><i class="ti ti-receipt"></i> Selesai</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
