<?php
$pageTitle = 'Booking Sewa Harian';
$pageSub   = 'Manajemen booking sewa PS harian';
require_once __DIR__ . '/../layouts/header.php';
?>
<?php flash() ?>
<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">📦 Booking Sewa Harian</div>
    <a href="/rental_ps/booking_sewa/create" class="btn btn-primary btn-sm">
      <i class="ti ti-plus"></i> Buat Booking Sewa
    </a>
  </div>
  <?php if (empty($data['booking_list'])): ?>
    <div class="empty-state"><i class="ti ti-inbox"></i><br>Belum ada booking sewa.</div>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>Kode</th><th>Member</th><th>Unit PS</th><th>Tgl Mulai</th><th>Hari</th><th>Total</th><th>DP</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php foreach ($data['booking_list'] as $b):
      $sc = ['menunggu'=>'badge-amber','dikonfirmasi'=>'badge-blue','aktif'=>'badge-green','selesai'=>'badge-purple','batal'=>'badge-red'][$b['status']] ?? 'badge-amber';
    ?>
    <tr>
      <td class="mono" style="font-size:11px"><?= $b['kode_booking'] ?></td>
      <td><?= htmlspecialchars($b['nama_member']) ?><br><span style="font-size:10px;color:var(--text3)"><?= $b['no_hp'] ?? '' ?></span></td>
      <td><span class="badge badge-ps<?= substr($b['tipe_ps'],2) ?>"><?= $b['tipe_ps'] ?></span> <?= $b['kode'] ?></td>
      <td class="mono"><?= date('d/m/Y', strtotime($b['tgl_booking'])) ?></td>
      <td class="mono"><?= $b['jumlah_hari'] ?>h</td>
      <td class="mono"><?= rupiah($b['total_estimasi']) ?></td>
      <td class="mono" style="color:var(--amber)"><?= rupiah($b['jumlah_dp']) ?></td>
      <td>
        <?php if (!empty($b['bukti_dp'])): ?>
          <a href="<?= BASE_URL ?>public/uploads/<?= $b['bukti_dp'] ?>" target="_blank" class="btn btn-sm">
            <i class="ti ti-photo"></i>
          </a>
        <?php else: ?><span style="color:var(--text3);font-size:11px">—</span><?php endif; ?>
      </td>
      <td><span class="badge <?= $sc ?>"><?= ucfirst($b['status']) ?></span></td>
      <td>
        <div style="display:flex;gap:4px">
          <?php if ($b['status']==='menunggu'): ?>
          <form method="POST" action="/rental_ps/booking_sewa/konfirmasi">
            <input type="hidden" name="id" value="<?= $b['id'] ?>">
            <button class="btn btn-success btn-sm"><i class="ti ti-check"></i> Konfirmasi</button>
          </form>
          <?php endif; ?>
          <?php if (in_array($b['status'],['menunggu','dikonfirmasi'])): ?>
          <form method="POST" action="/rental_ps/booking_sewa/batal">
            <input type="hidden" name="id" value="<?= $b['id'] ?>">
            <button class="btn btn-danger btn-sm" onclick="return confirm('Batalkan?')"><i class="ti ti-x"></i></button>
          </form>
          <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
