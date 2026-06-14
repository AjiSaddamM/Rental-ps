<?php
$pageTitle = 'Beranda Member';
$pageSub   = 'Selamat datang, ' . htmlspecialchars($_SESSION['nama']);
require_once __DIR__ . '/../layouts/header.php';
$s = $data['summary_konsol'];
?>

<?php flash() ?>

<!-- STATS MEMBER -->
<div class="stat-grid">
  <div class="stat-card accent-purple">
    <div class="stat-icon si-purple"><i class="ti ti-star"></i></div>
    <div class="stat-val"><?= number_format($data['saldo_poin']) ?></div>
    <div class="stat-label">Poin Saya</div>
    <div class="stat-trend"><a href="/rental_ps/poin" style="color:var(--accent)">Tukar Poin →</a></div>
  </div>
  <div class="stat-card accent-green">
    <div class="stat-icon si-green"><i class="ti ti-device-gamepad-2"></i></div>
    <div class="stat-val"><?= $s['tersedia'] ?><span class="stat-of">/<?= $s['total'] ?></span></div>
    <div class="stat-label">PS Tersedia</div>
    <div class="stat-trend trend-up"><?= $s['total']>0?round($s['tersedia']/$s['total']*100).'% bebas':'—' ?></div>
  </div>
  <div class="stat-card accent-blue">
    <div class="stat-icon si-blue"><i class="ti ti-calendar-check"></i></div>
    <div class="stat-val"><?= count($data['booking_aktif']) ?></div>
    <div class="stat-label">Booking Aktif</div>
    <div class="stat-trend"><a href="/rental_ps/booking" style="color:var(--accent)">Lihat →</a></div>
  </div>
  <div class="stat-card accent-amber">
    <div class="stat-icon si-amber"><i class="ti ti-clock-play"></i></div>
    <div class="stat-val"><?= count($data['riwayat_sesi']) ?></div>
    <div class="stat-label">Sesi Terakhir (10)</div>
  </div>
</div>

<!-- STATUS PS -->
<div class="section-block">
  <div class="section-header">
    <div class="section-title">🎮 Status PS Sekarang</div>
    <a href="/rental_ps/booking/create" class="btn btn-primary btn-sm">
      <i class="ti ti-calendar-plus"></i> Booking Sekarang
    </a>
  </div>
  <div class="status-bar" style="flex-wrap:wrap;gap:8px">
    <span class="sbadge sbadge-green"><i class="ti ti-circle-dot"></i> Tersedia: <?= $s['tersedia'] ?></span>
    <span class="sbadge sbadge-blue"><i class="ti ti-play"></i> Dipakai: <?= $s['dipakai'] ?></span>
    <span class="sbadge sbadge-amber"><i class="ti ti-clock"></i> Dipesan: <?= $s['dipesan'] ?></span>
  </div>
</div>

<!-- BOOKING AKTIF -->
<?php if (!empty($data['booking_aktif'])): ?>
<div class="table-wrap" style="margin-bottom:16px">
  <div class="table-header">
    <div class="table-title">📅 Booking Saya</div>
  </div>
  <table>
    <thead>
      <tr><th>Kode</th><th>Tanggal</th><th>Konsol</th><th>Jam</th><th>DP</th><th>Sisa</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php foreach ($data['booking_aktif'] as $b):
      $sc = ['menunggu'=>'badge-amber','dikonfirmasi'=>'badge-blue','aktif'=>'badge-green'][$b['status']] ?? 'badge-amber';
    ?>
    <tr>
      <td class="mono"><?= htmlspecialchars($b['kode_booking']) ?></td>
      <td class="mono"><?= date('d/m/Y', strtotime($b['tgl_booking'])) ?></td>
      <td><?= htmlspecialchars($b['kode_konsol']) ?> (<?= $b['tipe_ps'] ?>)</td>
      <td class="mono"><?= substr($b['jam_mulai'],0,5) ?></td>
      <td class="mono" style="color:var(--amber)"><?= rupiah($b['jumlah_dp']) ?></td>
      <td class="mono"><?= rupiah($b['sisa_bayar']) ?></td>
      <td><span class="badge <?= $sc ?>"><?= ucfirst($b['status']) ?></span></td>
      <td>
        <?php if ($b['status'] === 'menunggu'): ?>
        <form method="POST" action="/rental_ps/booking/batal" style="display:inline">
          <input type="hidden" name="id" value="<?= $b['id'] ?>">
          <button class="btn btn-danger btn-sm" onclick="return confirm('Batalkan booking ini?')">
            <i class="ti ti-x"></i> Batal
          </button>
        </form>
        <?php else: ?>
          <span style="font-size:11px;color:var(--text3)">Menunggu admin</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<!-- RIWAYAT SESI -->
<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">🕹️ Riwayat Bermain Saya</div>
  </div>
  <?php if (empty($data['riwayat_sesi'])): ?>
    <div class="empty-state"><i class="ti ti-ghost"></i><br>Belum ada riwayat bermain.</div>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>Tanggal</th><th>Konsol</th><th>Ruangan</th><th>Paket</th><th>Durasi</th><th>Poin</th></tr>
    </thead>
    <tbody>
    <?php foreach ($data['riwayat_sesi'] as $s):
      $jam = floor($s['durasi_menit']/60);
      $men = $s['durasi_menit'] % 60;
      $poin = $jam * (defined('POIN_PER_JAM') ? POIN_PER_JAM : 20);
    ?>
    <tr>
      <td class="mono"><?= date('d/m/Y', strtotime($s['created_at'])) ?></td>
      <td><span class="badge badge-ps<?= substr($s['tipe_ps'],2) ?>"><?= $s['tipe_ps'] ?></span> <?= $s['kode_konsol'] ?></td>
      <td><?= $s['ruangan'] ?></td>
      <td><?= htmlspecialchars($s['nama_paket']) ?></td>
      <td class="mono"><?= $jam ?>j <?= $men ?>m</td>
      <td class="mono" style="color:var(--accent)">+<?= $poin ?> pts</td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
