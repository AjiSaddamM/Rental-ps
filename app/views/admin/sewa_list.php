<?php
// views/admin/sewa_list.php
$pageTitle = 'Sewa PS Harian';
$pageSub   = 'Manajemen sewa take-home & penalti keterlambatan';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="info-box" style="border-color:var(--amber);background:var(--amberbg);color:var(--amber);margin-bottom:16px">
  <i class="ti ti-alert-triangle"></i>
  Unit sewa harian <strong>terpisah</strong> dari konsol di tempat.
  Pengembalian telat dikenakan penalti <strong>Rp <?= number_format(PENALTI_PER_JAM,0,',','.') ?>/jam</strong>.
</div>

<div class="section-header">
  <div class="section-title"><i class="ti ti-package"></i> Daftar Sewa Harian</div>
  <a href="/rental_ps/sewa_harian/create" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Tambah Sewa</a>
</div>

<!-- KARTU AKTIF -->
<?php foreach ($data['sewa_list'] as $s):
  $isLate  = $s['jam_telat'] > 0 && $s['status']!=='kembali';
  $isBack  = $s['status']==='kembali';
  $cardCls = $isBack ? 'rental-card done' : ($isLate ? 'rental-card late' : 'rental-card');
  $penalty = $s['jam_telat'] * PENALTI_PER_JAM;
  $total   = $s['subtotal'] + $penalty;
?>
<div class="<?= $cardCls ?>">
  <div class="rental-icon">🎮</div>
  <div class="rental-info">
    <div class="rental-name"><?= htmlspecialchars($s['nama_unit'] ?? $s['kode']) ?> — <?= $s['tipe_ps'] ?></div>
    <div class="rental-meta">
      Penyewa: <strong><?= htmlspecialchars($s['nama_penyewa']) ?></strong> ·
      Sewa: <?= $s['tgl_sewa'] ?> → Jatuh Tempo: <?= $s['tgl_jatuh_tempo'] ?>
    </div>
    <div class="rental-pricing">
      Rp <?= number_format($s['harga_per_hari'],0,',','.') ?>/hari × <?= $s['jumlah_hari'] ?> hari
      = <?= rupiah($s['subtotal']) ?>
      <?php if ($penalty > 0): ?>
        <span class="penalty-text"> + Penalti: <?= rupiah($penalty) ?> → Total: <?= rupiah($total) ?></span>
      <?php endif; ?>
    </div>
    <?php if ($isLate): ?>
    <div class="penalty-bar-wrap">
      <div class="penalty-bar">
        <div class="penalty-fill" style="width:<?= min(($s['jam_telat']/24)*100,100) ?>%"></div>
      </div>
      <span class="penalty-text">⚠ Telat <?= $s['jam_telat'] ?> jam</span>
    </div>
    <?php endif; ?>
  </div>
  <div class="rental-actions">
    <?php if (!$isBack): ?>
    <span class="badge <?= $isLate?'badge-red':'badge-amber' ?>"><?= $isLate?'Terlambat':'Aktif' ?></span>
    <form method="POST" action="/rental_ps/sewa_harian/kembalikan" style="margin-top:6px"
          onsubmit="return confirm('Konfirmasi pengembalian unit ini?')">
      <input type="hidden" name="id" value="<?= $s['id'] ?>">
      <button class="btn btn-success btn-sm"><i class="ti ti-package-import"></i> Terima Kembali</button>
    </form>
    <?php else: ?>
    <span class="badge badge-gray">Dikembalikan</span>
    <?php endif; ?>
    <form method="POST" action="/rental_ps/sewa_harian/delete" style="margin-top:4px"
          onsubmit="return confirm('Hapus data sewa ini?')">
      <input type="hidden" name="id" value="<?= $s['id'] ?>">
      <button class="btn btn-sm btn-danger"><i class="ti ti-trash"></i></button>
    </form>
  </div>
</div>
<?php endforeach; ?>

<?php if (empty($data['sewa_list'])): ?>
  <div class="empty-state"><i class="ti ti-package-off"></i><br>Belum ada data sewa harian.</div>
<?php endif; ?>

<!-- STOK UNIT HARIAN -->
<div class="table-wrap" style="margin-top:20px">
  <div class="table-header"><div class="table-title">📦 Stok Unit PS Harian</div></div>
  <?php
  $units = Database::getInstance()->query(
      "SELECT * FROM konsol_harian ORDER BY tipe, kode"
  )->fetch_all(MYSQLI_ASSOC);
  ?>
  <table>
    <thead><tr><th>Kode</th><th>Nama Unit</th><th>Tipe</th><th>Kondisi</th><th>Status</th><th>Tarif/Hari</th></tr></thead>
    <tbody>
      <?php foreach ($units as $u):
        $sc = $u['status']==='tersedia' ? 'badge-green' : 'badge-amber';
        $kc = ['Baik'=>'badge-green','Perlu Servis'=>'badge-amber','Rusak'=>'badge-red'][$u['kondisi']];
        $tc = ['PS3'=>'badge-purple','PS4'=>'badge-blue','PS5'=>'badge-cyan'][$u['tipe']];
      ?>
      <tr>
        <td><span class="badge <?= $tc ?>"><?= htmlspecialchars($u['kode']) ?></span></td>
        <td><?= htmlspecialchars($u['nama_unit']) ?></td>
        <td><?= $u['tipe'] ?></td>
        <td><span class="badge <?= $kc ?>"><?= $u['kondisi'] ?></span></td>
        <td><span class="badge <?= $sc ?>"><?= ucfirst($u['status']) ?></span></td>
        <td class="mono"><?= rupiah($u['harga_hari']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if (!empty($data['sewa_riwayat'])): ?>
<div class="table-wrap" style="margin-top:24px">
  <div class="table-header">
    <div class="table-title" style="color:var(--text3)">📋 Riwayat Pengembalian (10 Terakhir)</div>
  </div>
  <table>
    <thead>
      <tr>
        <th>Unit</th>
        <th>Penyewa</th>
        <th>Tgl Sewa</th>
        <th>Tgl Kembali</th>
        <th>Penalti</th>
        <th>Total Bayar</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($data['sewa_riwayat'] as $r): ?>
      <tr style="opacity:0.75">
        <td><span class="badge badge-gray"><?= htmlspecialchars($r['kode']) ?></span> <?= htmlspecialchars($r['nama_unit']) ?></td>
        <td><?= htmlspecialchars($r['nama_penyewa']) ?></td>
        <td class="mono"><?= date('d/m/Y', strtotime($r['tgl_sewa'])) ?></td>
        <td class="mono"><?= $r['tgl_kembali'] ? date('d/m/Y H:i', strtotime($r['tgl_kembali'])) : '-' ?></td>
        <td class="mono" style="color:<?= $r['biaya_penalti'] > 0 ? '#ef4444' : 'var(--text3)' ?>">
          <?= $r['biaya_penalti'] > 0 ? rupiah($r['biaya_penalti']) : '-' ?>
        </td>
        <td class="mono"><strong><?= rupiah($r['total_bayar']) ?></strong></td>
        <td><span class="badge <?= $r['jam_telat'] > 0 ? 'badge-red' : 'badge-green' ?>">
          <?= $r['jam_telat'] > 0 ? 'Terlambat' : 'Tepat Waktu' ?>
        </span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
