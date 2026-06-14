<?php
$pageTitle = 'Manajemen Booking';
$pageSub   = 'Daftar booking & konfirmasi DP';
require_once __DIR__ . '/../layouts/header.php';
?>

<?php flash() ?>

<?php if (!empty($data['menunggu_konfirmasi'])): ?>
<div class="table-wrap" style="margin-bottom:16px;border:2px solid var(--amber)">
  <div class="table-header" style="background:var(--amberbg,#2a2000)">
    <div class="table-title" style="color:var(--amber)">
      🔔 Menunggu Konfirmasi DP (<?= count($data['menunggu_konfirmasi']) ?>)
    </div>
  </div>
  <table>
    <thead>
      <tr><th>Kode</th><th>Member</th><th>Kontak</th><th>Konsol</th><th>Tgl & Jam</th><th>Paket</th><th>DP 50%</th><th>Bukti</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php foreach ($data['menunggu_konfirmasi'] as $b): ?>
    <tr style="background:var(--amberbg,#1a1500)">
      <td class="mono" style="font-size:11px"><?= htmlspecialchars($b['kode_booking']) ?></td>
      <td>
        <strong><?= htmlspecialchars($b['nama_member']) ?></strong><br>
        <span style="font-size:10px;color:var(--text3)"><?= htmlspecialchars($b['email']) ?></span>
      </td>
      <td style="font-size:11px"><?= htmlspecialchars($b['no_hp'] ?? '—') ?></td>
      <td>
        <span class="badge badge-ps<?= substr($b['tipe_ps'],2) ?>"><?= $b['tipe_ps'] ?></span>
        <?= $b['kode_konsol'] ?> (<?= $b['ruangan'] ?>)
      </td>
      <td class="mono" style="font-size:11px">
        <?= date('d/m/Y', strtotime($b['tgl_booking'])) ?><br>
        <?= substr($b['jam_mulai'],0,5) ?><?= $b['jam_selesai'] ? '–'.substr($b['jam_selesai'],0,5) : '' ?>
      </td>
      <td><?= htmlspecialchars($b['nama_paket']) ?></td>
      <td class="mono" style="color:var(--amber);font-weight:700"><?= rupiah($b['jumlah_dp']) ?></td>
      <td>
        <?php if (!empty($b['bukti_dp'])): ?>
          <a href="<?= BASE_URL . 'public/uploads/' . $b['bukti_dp'] ?>"
             target="_blank" class="btn btn-sm">
            <i class="ti ti-photo"></i> Lihat
          </a>
        <?php else: ?>
          <span style="font-size:10px;color:var(--text3)">Belum ada</span>
        <?php endif; ?>
      </td>
      <td>
        <div style="display:flex;gap:4px">
          <form method="POST" action="/rental_ps/booking/konfirmasi" style="display:inline">
            <input type="hidden" name="id" value="<?= $b['id'] ?>">
            <button class="btn btn-success btn-sm" type="submit">
              <i class="ti ti-check"></i> Konfirmasi DP
            </button>
          </form>
          <form method="POST" action="/rental_ps/booking/batal" style="display:inline">
            <input type="hidden" name="id" value="<?= $b['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit"
                    onclick="return confirm('Tolak booking ini?')">
              <i class="ti ti-x"></i>
            </button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php if (!empty($_SESSION['booking_baru'])): $nb = $_SESSION['booking_baru']; ?>
<div class="flash flash-success" style="margin-bottom:14px">
  <i class="ti ti-check"></i>
  Booking <strong><?= htmlspecialchars($nb['kode_booking']) ?></strong> dibuat.
  DP 50% = <strong>Rp <?= number_format($nb['jumlah_dp'],0,',','.') ?></strong> |
  Sisa = <strong>Rp <?= number_format($nb['sisa_bayar'],0,',','.') ?></strong>
</div>
<?php unset($_SESSION['booking_baru']); endif; ?>

<?php flash() ?>

<div class="table-wrap" style="margin-bottom:16px">
  <div class="table-header">
    <div class="table-title">📅 Booking Hari Ini</div>
    <a href="/rental_ps/booking/create" class="btn btn-primary btn-sm">
      <i class="ti ti-plus"></i> Buat Booking
    </a>
  </div>

  <?php if (empty($data['booking_hari_ini'])): ?>
    <div class="empty-state"><i class="ti ti-calendar-off"></i><br>Tidak ada booking hari ini.</div>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Kode</th><th>Member</th><th>Konsol</th><th>Jam</th>
        <th>Estimasi</th><th>DP (50%)</th><th>Sisa</th><th>Status</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($data['booking_hari_ini'] as $b):
      $statusClass = [
        'menunggu'     => 'badge-amber',
        'dikonfirmasi' => 'badge-blue',
        'aktif'        => 'badge-green',
        'selesai'      => 'badge-purple',
        'batal'        => 'badge-red',
        'no_show'      => 'badge-red',
      ][$b['status']] ?? 'badge-amber';
      $statusLabel = [
        'menunggu'     => 'Menunggu',
        'dikonfirmasi' => 'Dikonfirmasi',
        'aktif'        => 'Aktif',
        'selesai'      => 'Selesai',
        'batal'        => 'Batal',
        'no_show'      => 'No Show',
      ][$b['status']] ?? $b['status'];
    ?>
    <tr>
      <td class="mono"><?= htmlspecialchars($b['kode_booking']) ?></td>
      <td><?= htmlspecialchars($b['nama_member']) ?></td>
      <td>
        <span class="badge badge-ps<?= substr($b['tipe_ps'],2) ?>"><?= $b['tipe_ps'] ?></span>
        <?= htmlspecialchars($b['kode_konsol']) ?> (<?= $b['ruangan'] ?>)
      </td>
      <td class="mono"><?= substr($b['jam_mulai'],0,5) ?><?= $b['jam_selesai'] ? ' – '.substr($b['jam_selesai'],0,5) : '' ?></td>
      <td class="mono"><?= rupiah($b['total_estimasi']) ?></td>
      <td class="mono" style="color:var(--amber)"><?= rupiah($b['jumlah_dp']) ?></td>
      <td class="mono"><?= rupiah($b['sisa_bayar']) ?></td>
      <td><span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
      <td>
        <div style="display:flex;gap:4px;flex-wrap:wrap">
          <?php if ($b['status'] === 'menunggu'): ?>
            <form method="POST" action="/rental_ps/booking/konfirmasi" style="display:inline">
              <input type="hidden" name="id" value="<?= $b['id'] ?>">
              <button class="btn btn-success btn-sm" type="submit">
                <i class="ti ti-check"></i> Konfirmasi DP
              </button>
            </form>
            <form method="POST" action="/rental_ps/booking/no_show" style="display:inline">
              <input type="hidden" name="id" value="<?= $b['id'] ?>">
              <button class="btn btn-sm" type="submit" onclick="return confirm('Tandai No Show?')">No Show</button>
            </form>
          <?php elseif ($b['status'] === 'dikonfirmasi'): ?>
            <form method="POST" action="/rental_ps/booking/aktivasi" style="display:inline">
              <input type="hidden" name="id" value="<?= $b['id'] ?>">
              <button class="btn btn-primary btn-sm" type="submit">
                <i class="ti ti-play"></i> Mulai Sesi
              </button>
            </form>
          <?php endif; ?>
          <?php if (in_array($b['status'], ['menunggu','dikonfirmasi'])): ?>
            <form method="POST" action="/rental_ps/booking/batal" style="display:inline">
              <input type="hidden" name="id" value="<?= $b['id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit" onclick="return confirm('Batalkan booking ini?')">
                <i class="ti ti-x"></i>
              </button>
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

<!-- Semua Booking -->
<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">📋 Semua Booking</div>
  </div>
  <?php if (empty($data['semua_booking'])): ?>
    <div class="empty-state"><i class="ti ti-inbox"></i><br>Belum ada data booking.</div>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Tanggal</th><th>Kode</th><th>Member</th><th>Konsol</th>
        <th>Paket</th><th>Total</th><th>DP</th><th>Status</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($data['semua_booking'] as $b):
      $sc = ['menunggu'=>'badge-amber','dikonfirmasi'=>'badge-blue','aktif'=>'badge-green','selesai'=>'badge-purple','batal'=>'badge-red','no_show'=>'badge-red'][$b['status']] ?? 'badge-amber';
    ?>
    <tr>
      <td class="mono"><?= date('d/m/Y', strtotime($b['tgl_booking'])) ?></td>
      <td class="mono"><?= htmlspecialchars($b['kode_booking']) ?></td>
      <td><?= htmlspecialchars($b['nama_member']) ?></td>
      <td><?= htmlspecialchars($b['kode_konsol']) ?></td>
      <td><?= htmlspecialchars($b['nama_paket']) ?></td>
      <td class="mono"><?= rupiah($b['total_estimasi']) ?></td>
      <td class="mono" style="color:var(--amber)"><?= rupiah($b['jumlah_dp']) ?></td>
      <td><span class="badge <?= $sc ?>"><?= ucfirst(str_replace('_',' ',$b['status'])) ?></span></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
