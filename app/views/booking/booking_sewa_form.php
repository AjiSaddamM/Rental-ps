<?php
$pageTitle = 'Booking Sewa Harian';
$pageSub   = 'Reservasi PS sewa harian dengan DP 50%';
require_once __DIR__ . '/../layouts/header.php';
?>
<?php flash() ?>

<div class="form-card">
  <div class="form-card-header">
    <div class="form-card-title"><i class="ti ti-calendar-plus"></i> Booking Sewa Harian</div>
  </div>

  <div class="info-box" style="margin-bottom:16px">
    <i class="ti ti-info-circle"></i>
    Sewa harian adalah PS yang dibawa pulang. DP <strong>50%</strong> dibayar saat booking.
    Sisa dilunasi saat ambil unit. Keterlambatan kena <strong>penalti per jam</strong>.
  </div>

  <form method="POST" action="/rental_ps/booking_sewa/create"
        enctype="multipart/form-data" id="form-sewa">

    <?php if ($_SESSION['role'] === 'admin' && !empty($data['members'])): ?>
    <div class="form-group">
      <label class="form-label">Member <span style="color:var(--red)">*</span></label>
      <select class="form-input" name="user_id" required>
        <option value="">— Pilih Member —</option>
        <?php foreach ($data['members'] as $m): ?>
        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama']) ?> (<?= $m['email'] ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Unit PS Harian <span style="color:var(--red)">*</span></label>
        <select class="form-input" name="konsol_harian_id" required id="sel-unit" onchange="hitungTotal()">
          <option value="">— Pilih Unit —</option>
          <?php foreach ($data['unit_list'] as $u): ?>
          <option value="<?= $u['id'] ?>"
                  data-harga="<?= $u['harga_hari'] ?>"
                  data-penalti="<?= PENALTI_PER_JAM ?>">
            <?= htmlspecialchars($u['kode']) ?> — <?= $u['tipe'] ?>
            <?= htmlspecialchars($u['nama_unit'] ?? '') ?>
            (Rp <?= number_format($u['harga_hari'],0,',','.') ?>/hari,
             penalti Rp <?= number_format(PENALTI_PER_JAM,0,',','.') ?>/jam terlambat)
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal Mulai Sewa <span style="color:var(--red)">*</span></label>
        <input class="form-input" type="date" name="tgl_mulai" id="inp-tgl"
               value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>"
               required onchange="hitungTotal()">
      </div>

      <div class="form-group">
        <label class="form-label">Jumlah Hari <span style="color:var(--red)">*</span></label>
        <input class="form-input" type="number" name="jumlah_hari" id="inp-hari"
               value="1" min="1" max="30" required onchange="hitungTotal()">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Metode Bayar DP</label>
      <div class="radio-group">
        <label><input type="radio" name="metode_dp" value="cash" checked> Cash</label>
        <label><input type="radio" name="metode_dp" value="qris"> QRIS</label>
        <label><input type="radio" name="metode_dp" value="transfer"> Transfer</label>
      </div>
    </div>

    <!-- Upload Bukti Pembayaran -->
    <div class="form-group" id="bukti-group" style="display:none">
      <?php
        $db2 = Database::getInstance();
        $payRows = $db2->query("SELECT kunci,nilai FROM pengaturan WHERE kunci IN ('qris_gambar','rekening_bank','rekening_nomor','rekening_atas_nama')")->fetch_all(MYSQLI_ASSOC);
        $payInfo = []; foreach ($payRows as $r) $payInfo[$r['kunci']]=$r['nilai'];
      ?>
      <?php if (!empty($payInfo['rekening_nomor']) || !empty($payInfo['qris_gambar'])): ?>
      <div style="background:var(--bg3);border-radius:10px;padding:14px;margin-bottom:10px">
        <div style="font-size:11px;font-weight:700;color:var(--text2);margin-bottom:8px">Info Pembayaran DP</div>
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start">
          <?php if (!empty($payInfo['qris_gambar'])): ?>
          <div style="text-align:center">
            <img src="<?= BASE_URL ?>public/uploads/<?= htmlspecialchars($payInfo['qris_gambar']) ?>"
                 style="width:110px;border-radius:8px;border:1px solid var(--border)"
                 onerror="this.parentElement.style.display='none'">
            <div style="font-size:10px;color:var(--text3);margin-top:3px">Scan QRIS</div>
          </div>
          <?php else: ?>
          <div style="width:100px;height:100px;background:var(--bg2);border:2px dashed var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:3px">
            <span style="font-size:22px">📱</span>
            <span style="font-size:9px;color:var(--text3);text-align:center">QRIS belum<br>diupload</span>
          </div>
          <?php endif; ?>
          <?php if (!empty($payInfo['rekening_nomor'])): ?>
          <div style="font-size:12px">
            <div style="font-weight:700;margin-bottom:3px">Transfer:</div>
            <div><?= htmlspecialchars($payInfo['rekening_bank'] ?? '') ?></div>
            <div class="mono" style="font-size:15px;color:var(--accent);font-weight:700"><?= htmlspecialchars($payInfo['rekening_nomor']) ?></div>
            <div style="color:var(--text2)">a.n. <?= htmlspecialchars($payInfo['rekening_atas_nama'] ?? '') ?></div>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
      <label class="form-label">Upload Bukti Pembayaran DP</label>
      <input type="file" name="bukti_dp" id="bukti-input"
             class="form-input" accept="image/*"
             style="padding:6px" onchange="previewBukti(this)">
      <div class="field-hint">Format: JPG/PNG, maks 2MB. Upload jika bayar via QRIS/Transfer.</div>
      <img id="bukti-preview" src="" alt="Preview"
           style="display:none;margin-top:8px;max-width:200px;border-radius:8px;border:1px solid var(--border)">
    </div>

    <div class="form-group">
      <label class="form-label">Catatan</label>
      <textarea class="form-input" name="catatan" rows="2" placeholder="Permintaan khusus..."></textarea>
    </div>

    <!-- Ringkasan -->
    <div id="ringkasan" class="total-box" style="display:none;margin-bottom:16px">
      <div style="font-size:12px;font-weight:400;color:var(--text2);margin-bottom:6px">📊 Estimasi Biaya Sewa</div>
      <div class="form-row" style="gap:16px">
        <div>
          <div style="font-size:11px;color:var(--text3)">Total Sewa</div>
          <div id="txt-total" class="mono" style="font-size:16px">Rp 0</div>
        </div>
        <div>
          <div style="font-size:11px;color:var(--text3)">DP 50%</div>
          <div id="txt-dp" class="mono" style="font-size:16px;color:var(--amber)">Rp 0</div>
        </div>
        <div>
          <div style="font-size:11px;color:var(--text3)">Sisa Lunas</div>
          <div id="txt-sisa" class="mono" style="font-size:16px">Rp 0</div>
        </div>
        <div>
          <div style="font-size:11px;color:var(--text3)">Jatuh Tempo</div>
          <div id="txt-jatuh" class="mono" style="font-size:14px;color:var(--red)">—</div>
        </div>
      </div>
    </div>

    <div class="form-footer">
      <a href="/rental_ps/sewa" class="btn"><i class="ti ti-arrow-left"></i> Batal</a>
      <button type="submit" class="btn btn-primary">
        <i class="ti ti-calendar-check"></i> Buat Booking Sewa
      </button>
    </div>
  </form>
</div>

<script>
function hitungTotal() {
  const sel   = document.getElementById('sel-unit');
  const opt   = sel.selectedOptions[0];
  const hari  = parseInt(document.getElementById('inp-hari').value) || 0;
  const tgl   = document.getElementById('inp-tgl').value;
  const ring  = document.getElementById('ringkasan');
  if (!opt || !opt.dataset.harga || !hari) { ring.style.display='none'; return; }

  const harga = parseFloat(opt.dataset.harga);
  const total = harga * hari;
  const dp    = Math.ceil(total * 0.5);
  const sisa  = total - dp;
  const fmt   = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

  document.getElementById('txt-total').textContent = fmt(total);
  document.getElementById('txt-dp').textContent    = fmt(dp);
  document.getElementById('txt-sisa').textContent  = fmt(sisa);

  if (tgl && hari) {
    const d = new Date(tgl);
    d.setDate(d.getDate() + hari);
    document.getElementById('txt-jatuh').textContent =
      d.toLocaleDateString('id-ID',{day:'2-digit',month:'long',year:'numeric'});
  }
  ring.style.display = 'block';
}

// Tampilkan upload bukti jika qris/transfer
document.querySelectorAll('input[name=metode_dp]').forEach(r => {
  r.addEventListener('change', () => {
    const show = r.value !== 'cash';
    document.getElementById('bukti-group').style.display = show ? 'block' : 'none';
  });
});

function previewBukti(inp) {
  const img = document.getElementById('bukti-preview');
  if (inp.files && inp.files[0]) {
    img.src = URL.createObjectURL(inp.files[0]);
    img.style.display = 'block';
  }
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
