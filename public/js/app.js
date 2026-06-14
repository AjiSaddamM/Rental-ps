// public/js/app.js

// ── JAM REAL-TIME ──────────────────────────────────
function updateClock() {
  const el = document.getElementById('clock');
  if (!el) return;
  el.textContent = new Date().toLocaleTimeString('id-ID');
}
setInterval(updateClock, 1000);
updateClock();

// ── FLASH AUTO-DISMISS ─────────────────────────────
document.querySelectorAll('.flash').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .5s';
    el.style.opacity    = '0';
    setTimeout(() => el.remove(), 500);
  }, 4000);
});

// ── LIVE TIMER untuk sesi aktif ────────────────────
// Elemen dengan data-start="waktu_mulai" akan update otomatis
document.querySelectorAll('[data-start]').forEach(el => {
  const mulai = new Date(el.dataset.start.replace(' ', 'T'));
  setInterval(() => {
    const menit = Math.floor((Date.now() - mulai) / 60000);
    el.textContent = Math.floor(menit / 60) + 'j ' + (menit % 60) + 'm';
  }, 30000);
});

// ── CONFIRM DELETE ─────────────────────────────────
document.querySelectorAll('form[data-confirm]').forEach(f => {
  f.addEventListener('submit', e => {
    if (!confirm(f.dataset.confirm)) e.preventDefault();
  });
});

// ── AUTO-REFRESH dashboard setiap 60 detik ─────────
if (document.body.dataset.autorefresh) {
  setTimeout(() => location.reload(), 60000);
}
