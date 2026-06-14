<?php
$pageTitle = 'Buat Booking';
$pageSub   = 'Reservasi PS dengan DP 50%';
require_once __DIR__ . '/../layouts/header.php';
?>

<?php flash() ?>

<div class="form-card">
  <div class="form-card-header">
    <div class="form-card-title"><i class="ti ti-calendar-plus"></i> Form Booking Baru</div>
  </div>

  <div class="info-box" style="margin-bottom:16px">
    <i class="ti ti-info-circle"></i>
    Booking menggunakan sistem <strong>DP 50%</strong> dari estimasi biaya.
    Sisa dibayar saat sesi selesai.
  </div>

  <form method="POST" action="/rental_ps/booking/create"
        enctype="multipart/form-data" id="form-booking">

    <?php if ($_SESSION['role'] === 'admin' && !empty($data['members'])): ?>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Member <span style="color:var(--red)">*</span></label>
        <select class="form-input" name="user_id" required>
          <option value="">— Pilih Member —</option>
          <?php foreach ($data['members'] as $m): ?>
          <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama']) ?> (<?= $m['email'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <?php endif; ?>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Konsol <span style="color:var(--red)">*</span></label>
        <select class="form-input" name="konsol_id" required id="sel-konsol" onchange="filterPaket()">
          <option value="">— Pilih Konsol —</option>
          <?php foreach ($data['konsol_tersedia'] as $k): ?>
          <option value="<?= $k['id'] ?>"
            data-tipe="<?= $k['tipe'] ?>"
            data-ruangan="<?= $k['ruangan'] ?>">
            <?= htmlspecialchars($k['kode']) ?> — <?= $k['tipe'] ?> (<?= $k['ruangan'] ?>)
            <?= $k['status']==='dipesan' ? ' ⚠ Ada booking' : '' ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Paket <span style="color:var(--red)">*</span></label>
        <select class="form-input" name="paket_id" required id="sel-paket" onchange="hitungEstimasi()">
          <option value="">— Pilih Konsol dulu —</option>
          <?php foreach ($data['paket_list'] as $p): ?>
          <option value="<?= $p['id'] ?>"
            data-tipe-ps="<?= $p['tipe_ps'] ?>"
            data-ruangan="<?= $p['ruangan'] ?>"
            data-tipe-paket="<?= $p['tipe_paket'] ?>"
            data-harga="<?= $p['harga'] ?>"
            data-durasi="<?= $p['durasi_jam'] ?>">
            <?= htmlspecialchars($p['nama_paket']) ?> —
            Rp <?= number_format($p['harga'],0,',','.') ?>
            <?= $p['tipe_paket']==='perjam'?'/jam':($p['tipe_paket']==='lossss'?' (Lossss)':(' ('.$p['durasi_jam'].'j)')) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Tanggal Booking <span style="color:var(--red)">*</span></label>
        <input class="form-input" type="date" name="tgl_booking"
               value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Jam Mulai <span style="color:var(--red)">*</span></label>
        <input class="form-input" type="time" name="jam_mulai" id="inp-jam-mulai"
               value="<?= date('H:00') ?>" required onchange="hitungEstimasi()">
      </div>

      <div class="form-group">
        <label class="form-label">Jam Selesai (opsional)</label>
        <input class="form-input" type="time" name="jam_selesai" id="inp-jam-selesai"
               onchange="hitungEstimasi()">
        <div class="field-hint">Wajib diisi untuk paket per jam agar bisa hitung estimasi</div>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Metode Bayar DP</label>
      <div class="radio-group">
        <label><input type="radio" name="metode_dp" value="cash" checked onchange="toggleBukti(this)"> Cash</label>
        <label><input type="radio" name="metode_dp" value="qris" onchange="toggleBukti(this)"> QRIS</label>
        <label><input type="radio" name="metode_dp" value="transfer" onchange="toggleBukti(this)"> Transfer</label>
      </div>
    </div>

    <!-- Bukti Pembayaran DP (muncul jika QRIS/Transfer) -->
    <div class="form-group" id="bukti-wrap" style="display:none">
      <?php
        // Ambil info pembayaran dari DB
        $db2 = Database::getInstance();
        $payRows = $db2->query("SELECT kunci,nilai FROM pengaturan WHERE kunci IN ('qris_gambar','rekening_bank','rekening_nomor','rekening_atas_nama')")->fetch_all(MYSQLI_ASSOC);
        $payInfo = []; foreach ($payRows as $r) $payInfo[$r['kunci']]=$r['nilai'];
      ?>
      <div style="background:var(--bg3);border-radius:10px;padding:14px;margin-bottom:10px">
        <div style="font-size:11px;font-weight:700;color:var(--text2);margin-bottom:10px">Info Pembayaran DP</div>
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start">
          <?php if (!empty($payInfo['qris_gambar'])): ?>
          <div style="text-align:center" id="qris-section">
            <img src="<?= BASE_URL ?>public/uploads/<?= htmlspecialchars($payInfo['qris_gambar']) ?>"
                 style="width:120px;border-radius:8px;border:1px solid var(--border)"
                 onerror="this.parentElement.style.display='none'">
            <div style="font-size:10px;color:var(--text3);margin-top:4px">Scan QRIS</div>
          </div>
          <?php else: ?>
          <div style="width:110px;height:110px;background:var(--bg2);border:2px dashed var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;text-align:center;flex-direction:column;gap:4px" id="qris-section">
            <span style="font-size:24px">📱</span>
            <span style="font-size:9px;color:var(--text3)">QRIS belum<br>diupload admin</span>
          </div>
          <?php endif; ?>
          <?php if (!empty($payInfo['rekening_nomor'])): ?>
          <div id="transfer-section" style="font-size:12px">
            <div style="font-weight:700;margin-bottom:4px">Transfer ke:</div>
            <div><?= htmlspecialchars($payInfo['rekening_bank'] ?? '—') ?></div>
            <div class="mono" style="font-size:16px;color:var(--accent);font-weight:700">
              <?= htmlspecialchars($payInfo['rekening_nomor']) ?>
            </div>
            <div style="color:var(--text2)">a.n. <?= htmlspecialchars($payInfo['rekening_atas_nama'] ?? '—') ?></div>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <label class="form-label">Upload Bukti Pembayaran DP</label>
      <input type="file" name="bukti_dp" accept="image/*" class="form-input"
             style="padding:6px" onchange="previewBukti(this)">
      <div class="field-hint">Upload foto/screenshot bukti transfer. Format JPG/PNG, maks 2MB.</div>
      <img id="bukti-preview" src="" alt="" style="display:none;max-width:180px;margin-top:8px;border-radius:8px;border:1px solid var(--border)">
    </div>

    <div class="form-group">
      <label class="form-label">Catatan</label>
      <textarea class="form-input" name="catatan" rows="2" placeholder="Permintaan khusus..."></textarea>
    </div>

    <!-- Ringkasan Biaya -->
    <div id="ringkasan" class="total-box" style="display:none;margin-bottom:16px">
      <div style="font-size:12px;font-weight:400;color:var(--text2);margin-bottom:6px">📊 Estimasi Biaya</div>
      <div class="form-row" style="gap:16px">
        <div>
          <div style="font-size:11px;color:var(--text3)">Total Estimasi</div>
          <div id="txt-total" class="mono" style="font-size:16px">Rp 0</div>
        </div>
        <div>
          <div style="font-size:11px;color:var(--text3)">DP 50% (dibayar sekarang)</div>
          <div id="txt-dp" class="mono" style="font-size:16px;color:var(--amber)">Rp 0</div>
        </div>
        <div>
          <div style="font-size:11px;color:var(--text3)">Sisa (dibayar saat selesai)</div>
          <div id="txt-sisa" class="mono" style="font-size:16px">Rp 0</div>
        </div>
      </div>
    </div>

    <div class="form-footer">
      <a href="/rental_ps/booking" class="btn"><i class="ti ti-arrow-left"></i> Batal</a>
      <button type="submit" class="btn btn-primary">
        <i class="ti ti-calendar-check"></i> Buat Booking & Bayar DP
      </button>
    </div>
  </form>
</div>

<script>
function toggleBukti(r) {
  document.getElementById('bukti-wrap').style.display =
    (r.value !== 'cash') ? 'block' : 'none';
}
function previewBukti(inp) {
  const img = document.getElementById('bukti-preview');
  if (inp.files && inp.files[0]) {
    img.src = URL.createObjectURL(inp.files[0]);
    img.style.display = 'block';
  }
}
// Data paket semua untuk filter
const allPaket = <?php
    $paketArr = array_map(fn($p) => [
        'id'         => $p['id'],
        'tipe_ps'    => $p['tipe_ps'],
        'ruangan'    => $p['ruangan'],
        'tipe_paket' => $p['tipe_paket'],
        'harga'      => (float)$p['harga'],
        'durasi_jam' => $p['durasi_jam'],
        'label'      => $p['nama_paket'],
    ], $data['paket_list']);
    echo json_encode($paketArr);
?>;

function filterPaket() {
    const selKonsol = document.getElementById('sel-konsol');
    const opt       = selKonsol.selectedOptions[0];
    if (!opt || !opt.dataset.tipe) return;

    const tipePs  = opt.dataset.tipe;
    const ruangan = opt.dataset.ruangan;
    const selPaket = document.getElementById('sel-paket');
    selPaket.innerHTML = '<option value="">— Pilih Paket —</option>';

    allPaket.forEach(p => {
        const tipeOk    = p.tipe_ps === tipePs    || p.tipe_ps === 'semua';
        const ruanganOk = p.ruangan === ruangan   || p.ruangan === 'semua';
        if (!tipeOk || !ruanganOk) return;

        const tipeLabel = p.tipe_paket === 'perjam' ? '/jam'
                        : p.tipe_paket === 'lossss' ? ' (Lossss)'
                        : ` (${p.durasi_jam}j)`;
        const o = document.createElement('option');
        o.value = p.id;
        o.textContent = `${p.label} — Rp ${p.harga.toLocaleString('id-ID')}${tipeLabel}`;
        o.dataset.tipe_paket = p.tipe_paket;
        o.dataset.harga      = p.harga;
        o.dataset.durasi     = p.durasi_jam;
        selPaket.appendChild(o);
    });
    hitungEstimasi();
}

function hitungEstimasi() {
    const selPaket   = document.getElementById('sel-paket');
    const opt        = selPaket.selectedOptions[0];
    const jamMulai   = document.getElementById('inp-jam-mulai').value;
    const jamSelesai = document.getElementById('inp-jam-selesai').value;
    const ring       = document.getElementById('ringkasan');

    if (!opt || !opt.dataset.harga) { ring.style.display='none'; return; }

    const harga     = parseFloat(opt.dataset.harga);
    const tipePaket = opt.dataset.tipe_paket;
    let total = harga;

    if (tipePaket === 'perjam' && jamMulai && jamSelesai) {
        const [h1,m1] = jamMulai.split(':').map(Number);
        const [h2,m2] = jamSelesai.split(':').map(Number);
        const durMenit = (h2*60+m2) - (h1*60+m1);
        const durJam   = Math.max(1, Math.ceil(durMenit / 60));
        total = durJam * harga;
    } else if (tipePaket === 'paket' && opt.dataset.durasi) {
        total = harga; // flat
    }

    const dp   = Math.ceil(total * 0.5);
    const sisa = total - dp;

    const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    document.getElementById('txt-total').textContent = fmt(total);
    document.getElementById('txt-dp').textContent    = fmt(dp);
    document.getElementById('txt-sisa').textContent  = fmt(sisa);
    ring.style.display = 'block';
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
