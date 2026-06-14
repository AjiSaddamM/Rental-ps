<?php
$pageTitle = 'Pengaturan Pembayaran';
$pageSub   = 'QRIS, rekening bank, dan info rental';
require_once __DIR__ . '/../layouts/header.php';
?>
<?php flash() ?>

<div class="form-card" style="max-width:600px">
  <div class="form-card-header">
    <div class="form-card-title"><i class="ti ti-settings"></i> Pengaturan Pembayaran</div>
  </div>

  <form method="POST" action="/rental_ps/pengaturan/save" enctype="multipart/form-data">

    <div style="font-size:12px;font-weight:700;color:var(--text2);margin-bottom:10px;text-transform:uppercase;letter-spacing:.5px">
      📱 QRIS
    </div>

    <div class="form-group">
      <label class="form-label">Gambar QRIS</label>
      <?php if (!empty($data['pengaturan']['qris_gambar'])): ?>
        <?php $qrisUrl = BASE_URL . 'public/uploads/' . htmlspecialchars($data['pengaturan']['qris_gambar']); ?>
        <div style="margin-bottom:8px">
          <img src="<?= $qrisUrl ?>"
               alt="QRIS"
               style="max-width:180px;border-radius:10px;border:1px solid var(--border)"
               onerror="this.insertAdjacentHTML('afterend','<div style=\'font-size:11px;color:var(--red);margin-top:4px\'>⚠️ Gagal load gambar. Path: <?= $qrisUrl ?></div>');this.remove()">
        </div>
        <div style="font-size:10px;color:var(--text3);margin-bottom:6px">
          File tersimpan: <code style="background:var(--bg3);padding:2px 5px;border-radius:4px"><?= htmlspecialchars($data['pengaturan']['qris_gambar']) ?></code><br>
          URL: <code style="background:var(--bg3);padding:2px 5px;border-radius:4px"><?= $qrisUrl ?></code>
        </div>
      <?php endif; ?>
      <input type="file" name="qris_gambar" class="form-input" style="padding:6px"
             accept="image/*" onchange="previewQris(this)">
      <img id="qris-preview" src="" alt="" style="display:none;max-width:180px;margin-top:8px;border-radius:10px;border:1px solid var(--border)">
      <div class="field-hint">Upload gambar QR code QRIS Anda (JPG/PNG, maks 2MB)</div>
    </div>

    <div style="font-size:12px;font-weight:700;color:var(--text2);margin:16px 0 10px;text-transform:uppercase;letter-spacing:.5px">
      🏦 Rekening Transfer
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Nama Bank</label>
        <input type="text" name="rekening_bank" class="form-input"
               value="<?= htmlspecialchars($data['pengaturan']['rekening_bank'] ?? '') ?>"
               placeholder="BCA, BRI, Mandiri, ...">
      </div>
      <div class="form-group">
        <label class="form-label">Nomor Rekening</label>
        <input type="text" name="rekening_nomor" class="form-input"
               value="<?= htmlspecialchars($data['pengaturan']['rekening_nomor'] ?? '') ?>"
               placeholder="1234567890">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Nama Pemilik Rekening</label>
        <input type="text" name="rekening_atas_nama" class="form-input"
               value="<?= htmlspecialchars($data['pengaturan']['rekening_atas_nama'] ?? '') ?>"
               placeholder="PT GameZone Indonesia">
      </div>
      <div class="form-group">
        <label class="form-label">Nama Rental (untuk nota)</label>
        <input type="text" name="rekening_nama" class="form-input"
               value="<?= htmlspecialchars($data['pengaturan']['rekening_nama'] ?? '') ?>"
               placeholder="GameZone PS Rental">
      </div>
    </div>

    <!-- Preview info pembayaran seperti yang dilihat member -->
    <div style="background:var(--bg3);border-radius:10px;padding:14px;margin-top:8px">
      <div style="font-size:11px;color:var(--text3);margin-bottom:8px">Preview info pembayaran (tampilan member saat booking)</div>
      <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start">
        <?php if (!empty($data['pengaturan']['qris_gambar'])): ?>
        <div style="text-align:center">
          <img src="<?= BASE_URL ?>public/uploads/<?= htmlspecialchars($data['pengaturan']['qris_gambar']) ?>"
               style="width:100px;border-radius:8px">
          <div style="font-size:10px;color:var(--text3);margin-top:4px">QRIS</div>
        </div>
        <?php endif; ?>
        <div style="font-size:12px">
          <div style="font-weight:700;margin-bottom:4px">Transfer ke:</div>
          <div><?= htmlspecialchars($data['pengaturan']['rekening_bank'] ?? '—') ?></div>
          <div class="mono" style="font-size:15px;color:var(--accent)">
            <?= htmlspecialchars($data['pengaturan']['rekening_nomor'] ?? '—') ?>
          </div>
          <div style="color:var(--text2)">a.n. <?= htmlspecialchars($data['pengaturan']['rekening_atas_nama'] ?? '—') ?></div>
        </div>
      </div>
    </div>

    <div class="form-footer">
      <button type="submit" class="btn btn-primary">
        <i class="ti ti-device-floppy"></i> Simpan Pengaturan
      </button>
    </div>
  </form>
</div>

<script>
function previewQris(inp) {
  const img = document.getElementById('qris-preview');
  if (inp.files && inp.files[0]) {
    img.src = URL.createObjectURL(inp.files[0]);
    img.style.display = 'block';
  }
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
