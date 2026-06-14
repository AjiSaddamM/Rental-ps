<?php
// views/admin/sesi_selesai.php
$pageTitle = 'Konfirmasi Selesai Sesi';
$pageSub   = 'Hitung biaya & proses pembayaran';
require_once __DIR__ . '/../layouts/header.php';

$jam  = floor($menit / 60);
$men  = $menit % 60;
$tc   = ['PS3'=>'badge-purple','PS4'=>'badge-blue','PS5'=>'badge-cyan'][$sesi['tipe_ps']];
?>

<div style="max-width:560px;margin:0 auto">

  <!-- RINGKASAN SESI -->
  <div class="form-card" style="margin-bottom:14px">
    <div class="form-card-title">🎮 Ringkasan Sesi</div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <?php
      $rows = [
        ['Konsol',   '<span class="badge '.$tc.'">'.$sesi['kode_konsol'].'</span> ('.$sesi['ruangan'].')'],
        ['Tipe PS',  $sesi['tipe_ps']],
        ['Member',   htmlspecialchars($sesi['nama_player'])],
        ['Paket',    '<span class="badge badge-amber">'.htmlspecialchars($sesi['nama_paket']).'</span>'],
        ['Mulai',    '<span class="mono">'.date('H:i', strtotime($sesi['waktu_mulai'])).'</span>'],
        ['Durasi',   '<span class="mono">'.$jam.'j '.$men.'m</span>'],
      ];
      foreach ($rows as [$label, $val]): ?>
      <div class="mc-stat">
        <div class="mc-stat-label"><?= $label ?></div>
        <div style="font-size:12px;font-weight:600;margin-top:3px"><?= $val ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- FORM CHECKOUT -->
  <form method="POST" action="/rental_ps/sesi/selesai">
    <input type="hidden" name="sesi_id"  value="<?= $sesi['id'] ?>">
    <input type="hidden" name="user_id"  value="<?= $sesi['user_id'] ?? '' ?>">

    <div class="form-card">
      <div class="form-card-title">💰 Rincian Pembayaran</div>

      <!-- Biaya dasar -->
      <div style="background:var(--bg3);border-radius:10px;padding:14px;margin-bottom:14px">
        <div class="nota-row" style="display:flex;justify-content:space-between;margin-bottom:6px;font-size:12px;color:var(--text2)">
          <span>Subtotal (<?= $sesi['nama_paket'] ?>)</span>
          <span class="mono"><?= rupiah($estBiaya) ?></span>
        </div>
        <?php if ($sesi['user_id'] && $saldoPoin > 0): ?>
        <!-- Pilihan diskon poin -->
        <div style="border-top:1px dashed var(--border);padding-top:10px;margin-top:6px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:12px;color:var(--text)">
            <input type="checkbox" id="pakai-poin" name="pakai_poin" value="1"
                   onchange="togglePoin(this)" style="width:15px;height:15px;accent-color:var(--accent)">
            Gunakan Poin Member
            <span class="badge badge-purple" style="margin-left:auto"><?= number_format($saldoPoin) ?> pts tersedia</span>
          </label>
          <div id="poin-section" style="display:none;margin-top:10px">
            <label class="form-label">Jumlah Poin Dipakai (1 poin = Rp 50, maks <?= number_format($nilaiDiskon/50,0) ?> poin)</label>
            <div style="display:flex;align-items:center;gap:8px">
              <input type="range" name="jumlah_poin" id="poin-slider"
                     min="0" max="<?= floor($nilaiDiskon/50) ?>"
                     value="0" step="10"
                     oninput="updatePoin(this.value)"
                     style="flex:1;accent-color:var(--accent)">
              <span class="mono" id="poin-val" style="min-width:70px;color:var(--accent2)">0 pts</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text2);margin-top:5px">
              <span>Diskon: <span class="mono" id="diskon-val" style="color:var(--green)">Rp 0</span></span>
              <span>Total setelah diskon: <span class="mono" id="total-val" style="color:var(--amber)"><?= rupiah($estBiaya) ?></span></span>
            </div>
          </div>
        </div>
        <?php else: ?>
        <?php if ($sesi['user_id']): ?>
        <div style="font-size:11px;color:var(--text3);margin-top:6px;border-top:1px dashed var(--border);padding-top:8px">
          <i class="ti ti-star"></i> Poin yang akan didapat: +<?= $jam * POIN_PER_JAM ?> pts
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>

      <!-- Metode bayar -->
      <div class="form-group" style="margin-bottom:14px">
        <label class="form-label">Metode Pembayaran</label>
        <div class="radio-group" style="gap:10px">
          <?php foreach (['cash'=>'💵 Cash','qris'=>'📱 QRIS','transfer'=>'🏦 Transfer'] as $val => $label): ?>
          <label class="radio-item" style="flex:1;background:var(--bg3);border:1px solid var(--border);padding:9px 12px;border-radius:8px;cursor:pointer;justify-content:center;transition:all .15s"
                 onclick="highlightMetode(this)">
            <input type="radio" name="metode_bayar" value="<?= $val ?>"
                   <?= $val==='cash'?'checked':'' ?> style="display:none">
            <?= $label ?>
          </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Ringkasan total -->
      <div style="background:var(--amberbg);border:1px solid var(--amber);border-radius:10px;padding:12px;display:flex;justify-content:space-between;align-items:center">
        <span style="font-size:13px;font-weight:700;color:var(--amber)">TOTAL BAYAR</span>
        <span class="mono" style="font-size:18px;font-weight:700;color:var(--amber)" id="grand-total"><?= rupiah($estBiaya) ?></span>
      </div>
    </div>

    <div class="form-footer">
      <a href="/rental_ps/dashboard" class="btn"><i class="ti ti-x"></i> Batal</a>
      <button type="submit" class="btn btn-primary" style="min-width:140px">
        <i class="ti ti-receipt"></i> Selesaikan & Cetak Nota
      </button>
    </div>
  </form>
</div>

<script>
const baseBiaya = <?= $estBiaya ?>;

function togglePoin(cb) {
  document.getElementById('poin-section').style.display = cb.checked ? 'block' : 'none';
  if (!cb.checked) {
    document.getElementById('poin-slider').value = 0;
    updatePoin(0);
  }
}

function updatePoin(val) {
  val = parseInt(val) || 0;
  const diskon = val * 50;
  const total  = Math.max(0, baseBiaya - diskon);
  document.getElementById('poin-val').textContent   = val.toLocaleString('id') + ' pts';
  document.getElementById('diskon-val').textContent  = 'Rp ' + diskon.toLocaleString('id');
  document.getElementById('total-val').textContent   = 'Rp ' + total.toLocaleString('id');
  document.getElementById('grand-total').textContent = 'Rp ' + total.toLocaleString('id');
}

function highlightMetode(el) {
  document.querySelectorAll('.radio-item').forEach(r =>
    r.style.borderColor = 'var(--border)'
  );
  el.style.borderColor = 'var(--accent)';
  el.querySelector('input').checked = true;
}
// Highlight default
document.querySelector('.radio-item').style.borderColor = 'var(--accent)';
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
