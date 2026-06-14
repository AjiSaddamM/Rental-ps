<?php
// views/admin/member_form.php
$isEdit    = isset($data['member']);
$m         = $data['member'] ?? [];
$pageTitle = $isEdit ? 'Edit Member' : 'Tambah Member';
$pageSub   = $isEdit ? 'Perbarui data member' : 'Daftarkan member baru';
$action    = $isEdit ? '/rental_ps/member/update?id='.$m['id'] : '/rental_ps/member/create';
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
                 value="<?= htmlspecialchars($m['nama'] ?? '') ?>" required placeholder="Nama lengkap">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email <span class="req">*</span></label>
        <div class="input-wrap">
          <i class="ti ti-mail"></i>
          <input type="email" name="email" class="form-input"
                 value="<?= htmlspecialchars($m['email'] ?? '') ?>" required placeholder="email@contoh.com">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">No. HP</label>
        <div class="input-wrap">
          <i class="ti ti-phone"></i>
          <input type="text" name="no_hp" class="form-input"
                 value="<?= htmlspecialchars($m['no_hp'] ?? '') ?>" placeholder="08xx-xxxx-xxxx">
        </div>
      </div>
    </div>

    <?php if ($isEdit): ?>
    <div class="info-box">
      <i class="ti ti-info-circle"></i>
      Member login cukup menggunakan email, tanpa password.
    </div>
    <?php endif; ?>

    <div class="form-footer">
      <a href="/rental_ps/member" class="btn">Batal</a>
      <button type="submit" class="btn btn-primary">
        <i class="ti ti-<?= $isEdit?'check':'plus' ?>"></i>
        <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Member' ?>
      </button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
