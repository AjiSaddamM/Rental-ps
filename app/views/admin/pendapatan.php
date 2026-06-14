<?php
// views/admin/pendapatan.php
$pageTitle = 'Laporan Pendapatan';
$pageSub   = 'Analisis keuangan rental PS';
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- STAT CARDS -->
<div class="stat-grid">
  <div class="stat-card accent-amber">
    <div class="stat-icon si-amber"><i class="ti ti-sun"></i></div>
    <div class="stat-val"><?= number_format($data['hari_ini']/1000,0) ?>K</div>
    <div class="stat-label">Pendapatan Hari Ini</div>
  </div>
  <div class="stat-card accent-green">
    <div class="stat-icon si-green"><i class="ti ti-calendar-week"></i></div>
    <div class="stat-val"><?= number_format($data['minggu_ini']/1000,0) ?>K</div>
    <div class="stat-label">Minggu Ini</div>
  </div>
  <div class="stat-card accent-blue">
    <div class="stat-icon si-blue"><i class="ti ti-calendar"></i></div>
    <div class="stat-val"><?= number_format($data['bulan_ini']/1000,0) ?>K</div>
    <div class="stat-label">Bulan Ini</div>
  </div>
  <div class="stat-card accent-purple">
    <div class="stat-icon si-purple"><i class="ti ti-chart-bar"></i></div>
    <div class="stat-val"><?= count($data['transaksi']) ?></div>
    <div class="stat-label">Transaksi Hari Ini</div>
  </div>
</div>

<!-- BAR CHART 7 HARI -->
<div class="two-col">
  <div class="income-card">
    <div class="income-title">📊 Pendapatan 7 Hari Terakhir</div>
    <div class="bar-chart" id="chart7hari">
      <?php
      // Isi hari yang kosong
      $chartMap = [];
      foreach ($data['chart_harian'] as $row) $chartMap[$row['tgl']] = (float)$row['total'];
      $maxVal = max(array_values($chartMap) ?: [1]);
      $days   = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
      for ($i=6; $i>=0; $i--):
        $tgl   = date('Y-m-d', strtotime("-{$i} days"));
        $val   = $chartMap[$tgl] ?? 0;
        $pct   = $maxVal > 0 ? round($val/$maxVal*100) : 0;
        $label = $days[date('N', strtotime($tgl))-1];
        $isToday = $tgl === date('Y-m-d');
      ?>
      <div class="bar-row">
        <div class="bar-label"><?= $label ?><?= $isToday?' 🔵':'' ?></div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= $pct ?>%;background:<?= $isToday?'var(--amber)':'var(--accent)' ?>">
            <span class="bar-val"><?= number_format($val/1000,0) ?>K</span>
          </div>
        </div>
      </div>
      <?php endfor; ?>
    </div>
  </div>

  <div class="income-card">
    <div class="income-title">🎯 Breakdown per Tipe PS (Hari Ini)</div>
    <?php
    $db = Database::getInstance();
    $breakdown = $db->query(
        "SELECT k.tipe, COALESCE(SUM(sb.total_bayar),0) AS total
         FROM sesi_bermain sb
         JOIN konsol k ON sb.konsol_id=k.id
         WHERE DATE(sb.created_at)=CURDATE() AND sb.status='selesai'
         GROUP BY k.tipe"
    )->fetch_all(MYSQLI_ASSOC);
    $totalBD = array_sum(array_column($breakdown,'total')) ?: 1;
    $colors  = ['PS3'=>'#a78bfa','PS4'=>'#60a5fa','PS5'=>'#22d3ee'];
    foreach ($breakdown as $b):
      $pct = round($b['total']/$totalBD*100);
    ?>
    <div class="bar-row">
      <div class="bar-label"><?= $b['tipe'] ?></div>
      <div class="bar-track">
        <div class="bar-fill" style="width:<?= $pct ?>%;background:<?= $colors[$b['tipe']] ?? 'var(--accent)' ?>">
          <span class="bar-val"><?= $pct ?>%</span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- Sewa harian -->
    <?php
    $sewaTotal = $db->query(
        "SELECT COALESCE(SUM(total_bayar),0) AS t FROM sewa_harian
         WHERE DATE(created_at)=CURDATE() AND status='kembali'"
    )->fetch_assoc()['t'];
    $sewaPct = round($sewaTotal/$totalBD*100);
    ?>
    <div class="bar-row">
      <div class="bar-label">Sewa Harian</div>
      <div class="bar-track">
        <div class="bar-fill" style="width:<?= $sewaPct ?>%;background:var(--amber)">
          <span class="bar-val"><?= $sewaPct ?>%</span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- TABEL TRANSAKSI HARI INI -->
<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">💳 Transaksi Hari Ini</div>
  </div>
  <?php if (empty($data['transaksi'])): ?>
    <div class="empty-state"><i class="ti ti-receipt-off"></i><br>Belum ada transaksi hari ini.</div>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>Waktu</th><th>Konsol</th><th>Member/Tamu</th><th>Paket</th><th>Durasi</th><th>Total Bayar</th><th>Metode</th></tr>
    </thead>
    <tbody>
      <?php foreach ($data['transaksi'] as $t):
        $tc  = ['PS3'=>'badge-purple','PS4'=>'badge-blue','PS5'=>'badge-cyan'][$t['tipe_ps']];
        $mc  = ['cash'=>'badge-green','qris'=>'badge-blue','transfer'=>'badge-cyan'][$t['metode_bayar']];
        $dur = $t['durasi_menit'] ? floor($t['durasi_menit']/60).'j '.($t['durasi_menit']%60).'m' : '-';
      ?>
      <tr>
        <td class="mono"><?= date('H:i', strtotime($t['waktu_selesai'])) ?></td>
        <td><span class="badge <?= $tc ?>"><?= htmlspecialchars($t['kode_konsol']) ?></span></td>
        <td><?= htmlspecialchars($t['nama_player']) ?></td>
        <td><?= htmlspecialchars($t['nama_paket']) ?></td>
        <td class="mono"><?= $dur ?></td>
        <td class="mono" style="color:var(--amber)"><?= rupiah($t['total_bayar']) ?></td>
        <td><span class="badge <?= $mc ?>"><?= strtoupper($t['metode_bayar']) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr style="background:var(--bg3)">
        <td colspan="5" style="font-weight:700;padding:10px 14px">Total</td>
        <td class="mono" style="color:var(--amber);font-weight:700;padding:10px 14px">
          <?= rupiah(array_sum(array_column($data['transaksi'],'total_bayar'))) ?>
        </td>
        <td></td>
      </tr>
    </tfoot>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
