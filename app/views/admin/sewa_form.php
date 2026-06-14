<?php
// views/admin/sewa_form.php
$pageTitle = 'Tambah Sewa Harian';
$pageSub   = 'Catat peminjaman unit PS harian';
require_once __DIR__ . '/../layouts/header.php';

$db      = Database::getInstance();
$units   = $db->query("SELECT * FROM konsol_harian WHERE status='tersedia' ORDER BY tipe")->fetch_all(MYSQLI_ASSOC);
$members = $db->query("SELECT id, nama, email FROM users WHERE role='member' ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
?>

<div class="form-card">
  <form method="POST" action="/rental_ps/sewa_harian/create">
    <div class="two-col-form">

      <div class="form-group">
        <label class="form-label">Unit PS <span class="req">*</span></label>
        <select name="konsol_harian_id" class="form-input" required onchange="setHarga(this)">
          <option value="">-- Pilih Unit --</option>
          <?php foreach ($units as $u): ?>
          <option value="<?= $u['id'] ?>" data-harga="<?= $u['harga_hari'] ?>">
            <?= htmlspecialchars($u['kode']) ?> — <?= htmlspecialchars($u['nama_unit']) ?> (<?= rupiah($u['harga_hari']) ?>/hari)
          </option>
          <?php endforeach; ?>
        </select>
        <?php if (empty($units)): ?>
          <div class="field-hint" style="color:var(--red)">⚠ Semua unit sedang disewa.</div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label">Member <span class="req">*</span></label>
        <select name="user_id" class="form-input" required>
          <option value="">-- Pilih Member --</option>
          <?php foreach ($members as $m): ?>
          <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama']) ?> — <?= $m['email'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal Sewa <span class="req">*</span></label>
        <input type="date" name="tgl_sewa" class="form-input"
               value="<?= date('Y-m-d') ?>" required onchange="hitungJatuhTempo()">
      </div>

      <div class="form-group">
        <label class="form-label">Jumlah Hari <span class="req">*</span></label>
        <input type="number" name="jumlah_hari" class="form-input" id="jumlah-hari"
               min="1" max="30" value="1" required onchange="hitungJatuhTempo()">
      </div>

      <div class="form-group">
        <label class="form-label">Tarif/Hari</label>
        <div class="input-wrap">
          <i class="ti ti-currency-dollar"></i>
          <input type="number" name="harga_per_hari" class="form-input" id="harga-input"
                 value="" readonly placeholder="Dipilih otomatis dari unit">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Estimasi Total</label>
        <div class="total-box" id="total-box">—</div>
      </div>

      <div class="form-group">
        <label class="form-label">Jatuh Tempo</label>
        <div class="info-box" id="jatuh-tempo-box">—</div>
      </div>

      <div class="form-group">
        <label class="form-label">Metode Pembayaran</label>
        <div class="radio-group">
          <label class="radio-item"><input type="radio" name="metode_bayar" value="cash" checked> Cash</label>
          <label class="radio-item"><input type="radio" name="metode_bayar" value="qris"> QRIS</label>
          <label class="radio-item"><input type="radio" name="metode_bayar" value="transfer"> Transfer</label>
        </div>
      </div>
    </div>

    <div class="form-footer">
      <a href="/rental_ps/sewa_harian" class="btn">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="ti ti-package-export"></i> Simpan Sewa</button>
    </div>
  </form>
</div>

<script>
function setHarga(sel) {
  const opt   = sel.options[sel.selectedIndex];
  const harga = opt.dataset.harga || 0;
  document.getElementById('harga-input').value = harga;
  hitungJatuhTempo();
}
function hitungJatuhTempo() {
  const tgl   = document.querySelector('input[name=tgl_sewa]').value;
  const hari  = parseInt(document.getElementById('jumlah-hari').value) || 1;
  const harga = parseInt(document.getElementById('harga-input').value) || 0;
  if (tgl) {
    const d = new Date(tgl);
    d.setDate(d.getDate() + hari);
    const jt = d.toLocaleDateString('id-ID',{day:'2-digit',month:'long',year:'numeric'});
    document.getElementById('jatuh-tempo-box').textContent = jt;
  }
  const total = harga * hari;
  document.getElementById('total-box').textContent =
    total > 0 ? 'Rp ' + total.toLocaleString('id') : '—';
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
