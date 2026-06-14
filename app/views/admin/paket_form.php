<?php
// views/admin/paket_form.php
$isEdit    = !empty($data['paket']);
$p         = $data['paket'] ?? [];
$pageTitle = $isEdit ? 'Edit Paket Harga' : 'Tambah Paket Harga';
$pageSub   = $isEdit ? 'Perbarui tarif paket' : 'Tambah tarif baru';
$action    = $isEdit
    ? '/rental_ps/paket_harga/update?id='.$p['id']
    : '/rental_ps/paket_harga/create';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="form-card" style="max-width:520px">
  <form method="POST" action="<?= $action ?>">

    <div class="form-group" style="margin-bottom:14px">
      <label class="form-label">Nama Paket <span class="req">*</span></label>
      <div class="input-wrap">
        <i class="ti ti-tag"></i>
        <input type="text" name="nama_paket" class="form-input"
               value="<?= htmlspecialchars($p['nama_paket'] ?? '') ?>" required
               placeholder="contoh: Paket 3 Jam PS5 VIP">
      </div>
    </div>

    <div class="two-col-form" style="margin-bottom:14px">
      <div class="form-group">
        <label class="form-label">Tipe Paket <span class="req">*</span></label>
        <select name="tipe_paket" class="form-input" required onchange="toggleDurasi(this)">
          <?php foreach (['perjam'=>'Per Jam','paket'=>'Paket (durasi fix)','lossss'=>'Lossss (open hour)'] as $val => $label): ?>
          <option value="<?= $val ?>" <?= ($p['tipe_paket']??'')===$val?'selected':'' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" id="durasi-group" style="<?= ($p['tipe_paket']??'perjam')==='paket'?'':'display:none' ?>">
        <label class="form-label">Durasi (Jam)</label>
        <div class="input-wrap">
          <i class="ti ti-clock"></i>
          <input type="number" name="durasi_jam" class="form-input" min="1" max="24"
                 value="<?= $p['durasi_jam'] ?? '' ?>" placeholder="mis: 3">
        </div>
      </div>
    </div>

    <div class="two-col-form" style="margin-bottom:14px">
      <div class="form-group">
        <label class="form-label">Berlaku untuk Tipe PS</label>
        <select name="tipe_ps" class="form-input">
          <?php foreach (['semua'=>'Semua PS','PS3'=>'PS3','PS4'=>'PS4','PS5'=>'PS5'] as $val => $label): ?>
          <option value="<?= $val ?>" <?= ($p['tipe_ps']??'semua')===$val?'selected':'' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Berlaku untuk Ruangan</label>
        <select name="ruangan" class="form-input">
          <?php foreach (['semua'=>'Semua Ruangan','Normal'=>'Normal','VIP'=>'VIP','Private'=>'Private'] as $val => $label): ?>
          <option value="<?= $val ?>" <?= ($p['ruangan']??'semua')===$val?'selected':'' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group" style="margin-bottom:14px">
      <label class="form-label">Harga (Rp) <span class="req">*</span></label>
      <div class="input-wrap">
        <i class="ti ti-currency-dollar"></i>
        <input type="number" name="harga" class="form-input" min="0" step="500"
               value="<?= $p['harga'] ?? '' ?>" required placeholder="contoh: 40000">
      </div>
      <div class="field-hint">
        Per jam: harga per jam. Paket: harga flat. Lossss: harga flat open hour.
      </div>
    </div>

    <div class="form-group" style="margin-bottom:14px">
      <label class="form-label">Deskripsi (opsional)</label>
      <textarea name="deskripsi" class="form-input" rows="2"
                placeholder="Keterangan tambahan"><?= htmlspecialchars($p['deskripsi'] ?? '') ?></textarea>
    </div>

    <div class="form-footer">
      <a href="/rental_ps/paket_harga" class="btn">Batal</a>
      <button type="submit" class="btn btn-primary">
        <i class="ti ti-<?= $isEdit?'check':'plus' ?>"></i>
        <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Paket' ?>
      </button>
    </div>
  </form>
</div>

<script>
function toggleDurasi(sel) {
  document.getElementById('durasi-group').style.display =
    sel.value === 'paket' ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
