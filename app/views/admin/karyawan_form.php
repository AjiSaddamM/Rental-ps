<?php
// views/admin/karyawan_form.php
$isEdit    = isset($data['karyawan']);
$k         = $data['karyawan'] ?? [];
$pageTitle = $isEdit ? 'Edit Karyawan' : 'Tambah Karyawan';
$pageSub   = $isEdit ? 'Perbarui data karyawan' : 'Daftarkan karyawan baru';
$action    = $isEdit
    ? '/rental_ps/karyawan/update?id='.$k['id']
    : '/rental_ps/karyawan/create';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="form-card">
  <form method="POST" action="<?= $action ?>">
    <div class="two-col-form">

      <div class="form-group">
        <label class="form-label">Nama Lengkap <span class="req">*</span></label>
        <div class="input-wrap">
          <i class="ti ti-user"></i>
          <input type="text" name="nama" class="form-input"
                 value="<?= htmlspecialchars($k['nama'] ?? '') ?>" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Jabatan <span class="req">*</span></label>
        <select name="jabatan" class="form-input" required>
          <?php foreach (['Kasir','Operator','Teknisi','Manajer'] as $j): ?>
          <option value="<?= $j ?>" <?= ($k['jabatan']??'')===$j?'selected':'' ?>><?= $j ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">No. HP</label>
        <div class="input-wrap">
          <i class="ti ti-phone"></i>
          <input type="text" name="no_hp" class="form-input"
                 value="<?= htmlspecialchars($k['no_hp'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal Masuk</label>
        <input type="date" name="tgl_masuk" class="form-input"
               value="<?= $k['tgl_masuk'] ?? date('Y-m-d') ?>">
      </div>

      <div class="form-group" style="grid-column:1/-1">
        <label class="form-label">Alamat</label>
        <textarea name="alamat" class="form-input" rows="2"
                  placeholder="Alamat lengkap"><?= htmlspecialchars($k['alamat'] ?? '') ?></textarea>
      </div>
    </div>

    <div class="form-footer">
      <a href="/rental_ps/karyawan" class="btn">Batal</a>
      <button type="submit" class="btn btn-primary">
        <i class="ti ti-<?= $isEdit?'check':'plus' ?>"></i>
        <?= $isEdit ? 'Simpan' : 'Tambah Karyawan' ?>
      </button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
