<?php
// views/admin/nota.php
$pageTitle = 'Nota Pembayaran';
$pageSub   = 'Cetak struk transaksi';
require_once __DIR__ . '/../layouts/header.php';

$nota   = $_SESSION['nota']   ?? null;
$detail = $nota['detail']     ?? null;
?>

<div class="nota-wrap">
  <?php if (!$detail): ?>
    <div class="empty-state"><i class="ti ti-receipt-off"></i><br>Tidak ada nota untuk ditampilkan.</div>
  <?php else:
    $dur = $nota['durasi_menit'];
    $jam = floor($dur/60); $men = $dur%60;
  ?>

  <div class="nota-card" id="nota-print">
    <div class="nota-head">
      <div class="nota-brand">🎮 <?= APP_NAME ?></div>
      <div class="nota-address">Jl. Gamer No. 69 · Telp 0812-3456-7890</div>
      <div class="nota-date"><?= date('d/m/Y H:i') ?></div>
      <div class="nota-no">No. Sesi: #<?= str_pad($detail['id'],6,'0',STR_PAD_LEFT) ?></div>
    </div>

    <div class="nota-divider">- - - - - - - - - - - - - - - - - - - -</div>

    <div class="nota-row"><span>Konsol</span><span><?= htmlspecialchars($detail['kode_konsol']) ?> (<?= $detail['ruangan'] ?>)</span></div>
    <div class="nota-row"><span>Tipe PS</span><span><?= $detail['tipe_ps'] ?></span></div>
    <div class="nota-row"><span>Member</span><span><?= htmlspecialchars($detail['nama_player']) ?></span></div>
    <div class="nota-row"><span>Paket</span><span><?= htmlspecialchars($detail['nama_paket']) ?></span></div>
    <div class="nota-row"><span>Mulai</span><span><?= date('H:i', strtotime($detail['waktu_mulai'])) ?></span></div>
    <div class="nota-row"><span>Selesai</span><span><?= date('H:i', strtotime($detail['waktu_selesai'])) ?></span></div>
    <div class="nota-row"><span>Durasi</span><span><?= $jam ?>j <?= $men ?>m</span></div>

    <div class="nota-divider">- - - - - - - - - - - - - - - - - - - -</div>

    <div class="nota-row"><span>Subtotal</span><span><?= rupiah($nota['total_biaya']) ?></span></div>
    <?php if ($nota['diskon_poin'] > 0): ?>
    <div class="nota-row nota-diskon"><span>Diskon Poin</span><span>- <?= rupiah($nota['diskon_poin']) ?></span></div>
    <?php endif; ?>
    <div class="nota-row nota-total"><span>TOTAL BAYAR</span><span><?= rupiah($nota['total_bayar']) ?></span></div>
    <div class="nota-row"><span>Metode</span><span><?= strtoupper($detail['metode_bayar']) ?></span></div>

    <div class="nota-divider">- - - - - - - - - - - - - - - - - - - -</div>

    <div class="nota-footer">
      <?php if ($detail['user_id']): ?>
        <div>Poin didapat: <strong>+<?= floor($dur/60) * POIN_PER_JAM ?> pts</strong></div>
      <?php endif; ?>
      <div>Terima kasih sudah bermain! 🎮</div>
      <div>Simpan nota ini sebagai bukti pembayaran.</div>
    </div>
  </div>

  <div class="nota-actions no-print">
    <button class="btn btn-primary" onclick="window.print()"><i class="ti ti-printer"></i> Cetak / Print</button>
    <a href="/rental_ps/dashboard" class="btn"><i class="ti ti-home"></i> Kembali ke Dashboard</a>
    <a href="/rental_ps/sesi" class="btn"><i class="ti ti-list"></i> Lihat Semua Sesi</a>
  </div>

  <?php unset($_SESSION['nota']); endif; ?>
</div>

<style>
@media print {
  .sidebar, .topbar, .nota-actions, .flash { display:none!important; }
  .shell { display:block!important; }
  .main { width:100%!important; }
  .content { padding:0!important; }
  .nota-wrap { display:flex; justify-content:center; }
  .nota-card { border:none!important; box-shadow:none!important; }
}
</style>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
