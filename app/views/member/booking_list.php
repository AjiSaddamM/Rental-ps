<?php
$pageTitle = 'Booking Saya';
$pageSub   = 'Riwayat & booking aktif';
require_once __DIR__ . '/../layouts/header.php';
?>

<?php flash() ?>

<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">📅 Booking Saya</div>
    <a href="/rental_ps/booking/create" class="btn btn-primary btn-sm">
      <i class="ti ti-plus"></i> Booking Baru
    </a>
  </div>

  <?php if (empty($data['booking_list'])): ?>
    <div class="empty-state">
      <i class="ti ti-calendar-off"></i><br>
      Belum ada booking aktif.<br>
      <a href="/rental_ps/booking/create" class="btn btn-primary" style="margin-top:12px">
        <i class="ti ti-calendar-plus"></i> Buat Booking Sekarang
      </a>
    </div>
  <?php else: ?>
  <div class="info-box" style="margin-bottom:12px">
    <i class="ti ti-info-circle"></i>
    Booking menggunakan DP 50%. Admin akan konfirmasi setelah DP diterima.
    Sisa biaya dibayar saat sesi selesai.
  </div>
  <table>
    <thead>
      <tr>
        <th>Kode</th><th>Tanggal</th><th>Konsol</th><th>Ruangan</th>
        <th>Jam</th><th>Paket</th><th>Total Est.</th>
        <th>DP (50%)</th><th>Sisa</th><th>Status</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($data['booking_list'] as $b):
      $sc = [
        'menunggu'     => 'badge-amber',
        'dikonfirmasi' => 'badge-blue',
        'aktif'        => 'badge-green',
        'selesai'      => 'badge-purple',
        'batal'        => 'badge-red',
        'no_show'      => 'badge-red',
      ][$b['status']] ?? 'badge-amber';
    ?>
    <tr>
      <td class="mono" style="font-size:11px"><?= htmlspecialchars($b['kode_booking']) ?></td>
      <td class="mono"><?= date('d/m/Y', strtotime($b['tgl_booking'])) ?></td>
      <td>
        <span class="badge badge-ps<?= substr($b['tipe_ps'],2) ?>"><?= $b['tipe_ps'] ?></span>
        <?= $b['kode_konsol'] ?>
      </td>
      <td><?= $b['ruangan'] ?></td>
      <td class="mono"><?= substr($b['jam_mulai'],0,5) ?><?= $b['jam_selesai'] ? '–'.substr($b['jam_selesai'],0,5) : '' ?></td>
      <td><?= htmlspecialchars($b['nama_paket']) ?></td>
      <td class="mono"><?= rupiah($b['total_estimasi']) ?></td>
      <td class="mono" style="color:var(--amber);font-weight:600"><?= rupiah($b['jumlah_dp']) ?></td>
      <td class="mono"><?= rupiah($b['sisa_bayar']) ?></td>
      <td><span class="badge <?= $sc ?>"><?= ucfirst(str_replace('_',' ',$b['status'])) ?></span></td>
      <td>
        <?php if ($b['status'] === 'menunggu'): ?>
        <form method="POST" action="/rental_ps/booking/batal">
          <input type="hidden" name="id" value="<?= $b['id'] ?>">
          <button class="btn btn-danger btn-sm" onclick="return confirm('Batalkan booking ini?')">
            <i class="ti ti-x"></i> Batal
          </button>
        </form>
        <?php elseif ($b['status'] === 'dikonfirmasi'): ?>
          <span style="font-size:11px;color:var(--green)">✓ Siap bermain</span>
        <?php else: ?>
          <span style="font-size:11px;color:var(--text3)">—</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
