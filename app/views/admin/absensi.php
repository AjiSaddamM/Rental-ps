<?php
// views/admin/absensi.php
$pageTitle = 'Absensi Karyawan';
$pageSub   = 'Kehadiran karyawan ' . date('d F Y');
require_once __DIR__ . '/../layouts/header.php';

$hadir   = count(array_filter($data['absensi'], fn($a) => $a['status']==='hadir'));
$belum   = count(array_filter($data['absensi'], fn($a) => empty($a['jam_masuk']) && empty($a['status'])));
$izin    = count(array_filter($data['absensi'], fn($a) => in_array($a['status'],['izin','sakit'])));
$alpha   = count(array_filter($data['absensi'], fn($a) => $a['status']==='alpha'));
$total   = count($data['absensi']);
$colors  = ['#22d3a8','#60a5fa','#f472b6','#f59e0b','#7c6af7','#22d3ee'];
?>

<div class="stat-grid">
  <div class="stat-card accent-green">
    <div class="stat-icon si-green"><i class="ti ti-circle-check"></i></div>
    <div class="stat-val"><?= $hadir ?></div>
    <div class="stat-label">Hadir</div>
  </div>
  <div class="stat-card accent-amber">
    <div class="stat-icon si-amber"><i class="ti ti-clock"></i></div>
    <div class="stat-val"><?= $belum ?></div>
    <div class="stat-label">Belum Absen</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--bluebg);color:var(--blue)"><i class="ti ti-notes"></i></div>
    <div class="stat-val"><?= $izin ?></div>
    <div class="stat-label">Izin / Sakit</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--redbg);color:var(--red)"><i class="ti ti-x"></i></div>
    <div class="stat-val"><?= $alpha ?></div>
    <div class="stat-label">Alpha</div>
  </div>
</div>

<div class="absensi-list">
  <?php foreach ($data['absensi'] as $idx => $a):
    $col    = $colors[$idx % count($colors)];
    $ini    = strtoupper(implode('', array_map(fn($w)=>$w[0], explode(' ', $a['nama']))));
    $ini    = substr($ini, 0, 2);
    $sudah  = !empty($a['jam_masuk']);
    $status = $a['status'] ?? null;
    $bc     = ['hadir'=>'badge-green','izin'=>'badge-blue','sakit'=>'badge-cyan','alpha'=>'badge-red'][$status] ?? 'badge-gray';
    $sl     = ['hadir'=>'Hadir','izin'=>'Izin','sakit'=>'Sakit','alpha'=>'Alpha'][$status] ?? 'Belum Absen';
  ?>
  <div class="absen-card">
    <div class="absen-row">
      <!-- Avatar -->
      <div class="absen-avatar" style="background:<?= $col ?>"><?= $ini ?></div>

      <!-- Info karyawan -->
      <div class="absen-info">
        <div class="absen-name"><?= htmlspecialchars($a['nama']) ?>
          <span class="absen-jabatan">· <?= $a['jabatan'] ?></span>
        </div>
        <div class="absen-shift">
          <?php if ($a['shift']): ?>
            <i class="ti ti-clock" style="font-size:11px"></i>
            Shift <?= $a['shift'] ?> (<?= substr($a['jam_mulai']??'',0,5) ?>–<?= substr($a['jam_selesai']??'',0,5) ?>)
          <?php else: ?>
            <span style="color:var(--text3)">Belum ada jadwal shift</span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Waktu -->
      <div class="absen-time-col">
        <div class="absen-time-label">Check-in</div>
        <div class="absen-time-val mono"><?= $a['jam_masuk'] ? substr($a['jam_masuk'],0,5) : '--:--' ?></div>
        <div class="absen-time-val mono" style="color:var(--text3);font-size:10px">
          Out: <?= $a['jam_keluar'] ? substr($a['jam_keluar'],0,5) : '--:--' ?>
        </div>
      </div>

      <!-- Status badge -->
      <span class="badge <?= $bc ?>"><?= $sl ?></span>

      <!-- Aksi -->
      <div class="absen-btns">
        <?php if (!$sudah): ?>
          <form method="POST" action="/rental_ps/absensi/checkin" style="display:inline">
            <input type="hidden" name="karyawan_id" value="<?= $a['karyawan_id'] ?? $a['id'] ?>">
            <button class="btn btn-success btn-sm"><i class="ti ti-login"></i> Check-in</button>
          </form>
        <?php elseif (empty($a['jam_keluar'])): ?>
          <form method="POST" action="/rental_ps/absensi/checkout" style="display:inline">
            <input type="hidden" name="karyawan_id" value="<?= $a['karyawan_id'] ?? $a['id'] ?>">
            <button class="btn btn-sm"><i class="ti ti-logout"></i> Check-out</button>
          </form>
        <?php endif; ?>

        <!-- Dropdown izin/sakit/alpha -->
        <div class="dropdown">
          <button class="btn btn-sm" onclick="toggleDropdown(<?= $a['karyawan_id'] ?? $a['id'] ?>)">
            <i class="ti ti-dots-vertical"></i>
          </button>
          <div class="dropdown-menu" id="dd-<?= $a['karyawan_id'] ?? $a['id'] ?>">
            <?php foreach (['izin'=>'Izin','sakit'=>'Sakit','alpha'=>'Alpha'] as $val => $label): ?>
            <form method="POST" action="/rental_ps/absensi/izin">
              <input type="hidden" name="karyawan_id" value="<?= $a['karyawan_id'] ?? $a['id'] ?>">
              <input type="hidden" name="status"      value="<?= $val ?>">
              <input type="hidden" name="catatan"     value="">
              <button class="dropdown-item"><?= $label ?></button>
            </form>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<script>
function toggleDropdown(id) {
  const dd = document.getElementById('dd-'+id);
  document.querySelectorAll('.dropdown-menu').forEach(d => { if(d!==dd) d.classList.remove('open'); });
  dd.classList.toggle('open');
}
document.addEventListener('click', e => {
  if (!e.target.closest('.dropdown')) {
    document.querySelectorAll('.dropdown-menu').forEach(d => d.classList.remove('open'));
  }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
