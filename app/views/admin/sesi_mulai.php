<?php
// views/admin/sesi_mulai.php  — dipanggil dari SesiController::mulai() GET
$pageTitle = 'Mulai Sesi Baru';
$pageSub   = 'Pilih konsol, member, dan paket';
require_once __DIR__ . '/../layouts/header.php';

$db = Database::getInstance();

// Ambil data untuk dropdown
$konsols  = $db->query(
    "SELECT * FROM konsol WHERE status IN ('tersedia','dipesan') ORDER BY tipe, ruangan, nomor"
)->fetch_all(MYSQLI_ASSOC);

// Filter konsol berdasarkan query string jika ada
$preKonsol = (int)($_GET['konsol_id'] ?? 0);

$members  = $db->query(
    "SELECT id, nama, email FROM users WHERE role='member' ORDER BY nama"
)->fetch_all(MYSQLI_ASSOC);

$pakets   = $db->query(
    "SELECT * FROM paket_harga WHERE aktif=1 ORDER BY tipe_ps, ruangan, tipe_paket"
)->fetch_all(MYSQLI_ASSOC);
?>

<div class="form-card">
  <form method="POST" action="/rental_ps/sesi/mulai">

    <div class="two-col-form">
      <!-- Pilih Konsol -->
      <div class="form-group">
        <label class="form-label">Pilih Konsol <span class="req">*</span></label>
        <select name="konsol_id" id="konsol-select" class="form-input" required onchange="filterPaket(this)">
          <option value="">-- Pilih Konsol --</option>
          <?php foreach ($konsols as $k): ?>
          <option value="<?= $k['id'] ?>"
                  data-tipe="<?= $k['tipe'] ?>"
                  data-ruangan="<?= $k['ruangan'] ?>"
                  <?= $preKonsol===$k['id']?'selected':'' ?>>
            <?= $k['kode'] ?> — <?= $k['tipe'] ?> (<?= $k['ruangan'] ?>)
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Pilih Paket -->
      <div class="form-group">
        <label class="form-label">Paket Harga <span class="req">*</span></label>
        <select name="paket_id" class="form-input" id="paket-select" required>
          <option value="">-- Pilih Paket --</option>
          <?php foreach ($pakets as $p): ?>
          <option value="<?= $p['id'] ?>"
                  data-tipe="<?= $p['tipe_ps'] ?>"
                  data-ruangan="<?= $p['ruangan'] ?>"
                  data-harga="<?= $p['harga'] ?>">
            <?= htmlspecialchars($p['nama_paket']) ?> — <?= rupiah($p['harga']) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <div class="field-hint" id="paket-hint"></div>
      </div>

      <!-- Member atau Tamu -->
      <div class="form-group">
        <label class="form-label">Member</label>
        <select name="user_id" class="form-input" onchange="toggleTamu(this)">
          <option value="">Tamu (tanpa akun)</option>
          <?php foreach ($members as $m): ?>
          <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama']) ?> — <?= $m['email'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Nama Tamu (muncul jika bukan member) -->
      <div class="form-group" id="tamu-group">
        <label class="form-label">Nama Tamu</label>
        <div class="input-wrap">
          <i class="ti ti-user"></i>
          <input type="text" name="nama_tamu" class="form-input" placeholder="Nama tamu (opsional)">
        </div>
      </div>
    </div>

    <div class="form-footer">
      <a href="/rental_ps/dashboard" class="btn">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="ti ti-play"></i> Mulai Sesi</button>
    </div>
  </form>
</div>

<script>
const paketOpts = document.querySelectorAll('#paket-select option');
const konsolSel = document.getElementById('konsol-select');

function filterPaket(sel) {
  const opt  = sel.options[sel.selectedIndex];
  const tipe = opt.dataset.tipe    || '';
  const room = opt.dataset.ruangan || '';
  paketOpts.forEach(o => {
    if (!o.value) return;
    const match = (o.dataset.tipe===tipe || o.dataset.tipe==='semua')
               && (o.dataset.ruangan===room || o.dataset.ruangan==='semua');
    o.style.display = match ? '' : 'none';
    o.disabled = !match;
  });
  document.getElementById('paket-select').value = '';
  document.getElementById('paket-hint').textContent = '';
}

document.getElementById('paket-select').addEventListener('change', function(){
  const opt = this.options[this.selectedIndex];
  const harga = opt.dataset.harga;
  document.getElementById('paket-hint').textContent = harga
    ? '💰 Harga: Rp ' + parseInt(harga).toLocaleString('id') : '';
});

function toggleTamu(sel) {
  document.getElementById('tamu-group').style.display = sel.value ? 'none' : 'block';
}

// Bug 3 fix: auto-trigger filterPaket saat load jika konsol sudah dipilih
window.addEventListener('DOMContentLoaded', function() {
  const sel = document.getElementById('konsol-select');
  if (sel && sel.value) {
    filterPaket(sel);
  }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
