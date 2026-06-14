<?php
$pageTitle = 'Booking Sewa Harian Saya';
$pageSub   = 'Riwayat sewa PS harian';
require_once __DIR__ . '/../layouts/header.php';
?>
<?php flash() ?>
<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">📦 Sewa Harian Saya</div>
    <a href="/rental_ps/booking_sewa/create" class="btn btn-primary btn-sm">
      <i class="ti ti-plus"></i> Booking Sewa Baru
    </a>
  </div>
  <?php if (empty($data['booking_list'])): ?>
    <div class="empty-state"><i class="ti ti-package-off"></i><br>Belum ada booking sewa harian.</div>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>Kode</th><th>Unit PS</th><th>Tgl Mulai</th><th>Hari</th><th>Total</th><th>DP (50%)</th><th>Sisa</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php foreach ($data['booking_list'] as $b):
      $sc = ['menunggu'=>'badge-amber','dikonfirmasi'=>'badge-blue','aktif'=>'badge-green','selesai'=>'badge-purple','batal'=>'badge-red'][$b['status']] ?? 'badge-amber';
    ?>
    <tr>
      <td class="mono" style="font-size:11px"><?= $b['kode_booking'] ?></td>
      <td><span class="badge badge-ps<?= substr($b['tipe_ps'],2) ?>"><?= $b['tipe_ps'] ?></span> <?= $b['kode'] ?></td>
      <td class="mono"><?= date('d/m/Y', strtotime($b['tgl_booking'])) ?></td>
      <td><?= $b['jumlah_hari'] ?> hari</td>
      <td class="mono"><?= rupiah($b['total_estimasi']) ?></td>
      <td class="mono" style="color:var(--amber);font-weight:600"><?= rupiah($b['jumlah_dp']) ?></td>
      <td class="mono"><?= rupiah($b['sisa_bayar']) ?></td>
      <td><span class="badge <?= $sc ?>"><?= ucfirst($b['status']) ?></span></td>
      <td>
        <?php if ($b['status']==='menunggu'): ?>
        <form method="POST" action="/rental_ps/booking_sewa/batal">
          <input type="hidden" name="id" value="<?= $b['id'] ?>">
          <button class="btn btn-danger btn-sm" onclick="return confirm('Batalkan?')"><i class="ti ti-x"></i> Batal</button>
        </form>
        <?php else: ?><span style="font-size:11px;color:var(--text3)">—</span><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
