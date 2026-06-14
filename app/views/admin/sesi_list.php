<?php
// views/admin/sesi_list.php
$pageTitle = 'Monitor Sesi PS';
$pageSub   = 'Log sesi bermain hari ini';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title"><i class="ti ti-device-gamepad-2"></i> Sesi Hari Ini</div>
  <a href="/rental_ps/sesi/mulai" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Mulai Sesi Baru</a>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>ID</th><th>Konsol</th><th>Member/Tamu</th><th>Paket</th><th>Mulai</th><th>Selesai</th><th>Durasi</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
      <?php foreach ($data['sesi_list'] as $s):
        $sc = ['aktif'=>'badge-green','selesai'=>'badge-gray','dibatalkan'=>'badge-red'][$s['status']];
        $tc = ['PS3'=>'badge-purple','PS4'=>'badge-blue','PS5'=>'badge-cyan'][$s['tipe_ps']];
      ?>
      <tr>
        <td class="mono">#<?= $s['id'] ?></td>
        <td><span class="badge <?= $tc ?>"><?= htmlspecialchars($s['kode_konsol']) ?></span></td>
        <td><?= htmlspecialchars($s['nama_player']) ?></td>
        <td><?= htmlspecialchars($s['nama_paket']) ?></td>
        <td class="mono"><?= date('H:i', strtotime($s['waktu_mulai'])) ?></td>
        <td class="mono"><?= $s['waktu_selesai'] ? date('H:i', strtotime($s['waktu_selesai'])) : '-' ?></td>
        <td class="mono"><?= $s['durasi_menit'] ? floor($s['durasi_menit']/60).'j '.($s['durasi_menit']%60).'m' : '-' ?></td>
        <td class="mono" style="color:var(--amber)"><?= $s['total_bayar'] ? rupiah($s['total_bayar']) : '-' ?></td>
        <td><span class="badge <?= $sc ?>"><?= ucfirst($s['status']) ?></span></td>
        <td>
          <?php if ($s['status']==='aktif'): ?>
            <a href="/rental_ps/sesi/konfirmasi_selesai?sesi_id=<?= $s['id'] ?>"
               class="btn btn-danger btn-sm"><i class="ti ti-receipt"></i></a>
            <form method="POST" action="/rental_ps/sesi/batal" style="display:inline"
                  onsubmit="return confirm('Batalkan sesi ini?')">
              <input type="hidden" name="sesi_id" value="<?= $s['id'] ?>">
              <button class="btn btn-sm"><i class="ti ti-x"></i></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
