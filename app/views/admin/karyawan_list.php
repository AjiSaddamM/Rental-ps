<?php
// views/admin/karyawan_list.php
$pageTitle = 'Data Karyawan';
$pageSub   = 'Manajemen SDM & jadwal shift';
require_once __DIR__ . '/../layouts/header.php';

$colors = ['#22d3a8','#60a5fa','#f472b6','#f59e0b','#7c6af7','#22d3ee'];
$days   = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];

// Buat mapping jadwal: karyawan_id → hari → shift
$jadwalMap = [];
foreach ($data['jadwal_minggu'] as $j) {
    $hari = date('N', strtotime($j['tgl_shift'])); // 1=Senin
    $jadwalMap[$j['karyawan_id']][$hari] = $j['shift'];
}
?>

<div class="section-header">
  <div class="section-title"><i class="ti ti-id-badge-2"></i> Karyawan Aktif (<?= count($data['karyawan_list']) ?>)</div>
  <a href="/rental_ps/karyawan/create" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Tambah Karyawan</a>
</div>

<!-- GRID KARTU KARYAWAN -->
<div class="karyawan-grid">
  <?php foreach ($data['karyawan_list'] as $idx => $k):
    $col = $colors[$idx % count($colors)];
    $ini = strtoupper(implode('', array_map(fn($w)=>$w[0], explode(' ', $k['nama']))));
    $ini = substr($ini, 0, 2);
  ?>
  <div class="karyawan-card">
    <div class="karyawan-header">
      <div class="karyawan-avatar" style="background:<?= $col ?>"><?= $ini ?></div>
      <div>
        <div class="karyawan-name"><?= htmlspecialchars($k['nama']) ?></div>
        <div class="karyawan-role"><?= $k['jabatan'] ?></div>
      </div>
    </div>
    <div class="karyawan-meta">
      <span><i class="ti ti-phone"></i> <?= htmlspecialchars($k['no_hp'] ?? '-') ?></span>
      <span><i class="ti ti-calendar"></i> Sejak <?= $k['tgl_masuk'] ?? '-' ?></span>
    </div>
    <div class="karyawan-actions">
      <a href="/rental_ps/karyawan/update?id=<?= $k['id'] ?>" class="btn btn-sm"><i class="ti ti-edit"></i> Edit</a>
      <form method="POST" action="/rental_ps/karyawan/delete" style="display:inline"
            onsubmit="return confirm('Nonaktifkan <?= htmlspecialchars($k['nama']) ?>?')">
        <input type="hidden" name="id" value="<?= $k['id'] ?>">
        <button class="btn btn-danger btn-sm"><i class="ti ti-user-off"></i></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- JADWAL SHIFT MINGGU INI -->
<div class="section-header" style="margin-top:20px">
  <div class="section-title"><i class="ti ti-calendar-week"></i> Jadwal Shift Minggu Ini</div>
</div>
<div class="shift-card">
  <table>
    <thead>
      <tr>
        <th>Karyawan</th>
        <?php for ($d=1; $d<=7; $d++):
          $tgl = date('Y-m-d', strtotime('monday this week') + ($d-1)*86400);
          $isToday = $tgl === date('Y-m-d');
        ?>
        <th style="<?= $isToday?'color:var(--accent2)':'' ?>">
          <?= $days[$d-1] ?><br>
          <span style="font-size:9px;font-weight:400"><?= date('d/m', strtotime($tgl)) ?></span>
        </th>
        <?php endfor; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($data['karyawan_list'] as $k): ?>
      <tr>
        <td><?= htmlspecialchars($k['nama']) ?></td>
        <?php for ($d=1; $d<=7; $d++):
          $shift = $jadwalMap[$k['id']][$d] ?? null;
          $bc    = ['Pagi'=>'badge-green','Siang'=>'badge-blue','Malam'=>'badge-amber'][$shift] ?? 'badge-gray';
        ?>
        <td>
          <?php if ($shift): ?>
            <span class="badge <?= $bc ?>"><?= $shift ?></span>
          <?php else: ?>
            <span class="badge badge-gray">Libur</span>
          <?php endif; ?>
        </td>
        <?php endfor; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- FORM SET SHIFT -->
<div class="form-card" style="margin-top:16px">
  <div class="form-card-title">⚙️ Atur Shift</div>
  <form method="POST" action="/rental_ps/karyawan/set_shift">
    <div class="three-col-form">
      <div class="form-group">
        <label class="form-label">Karyawan</label>
        <select name="karyawan_id" class="form-input" required>
          <?php foreach ($data['karyawan_list'] as $k): ?>
          <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Tanggal</label>
        <input type="date" name="tanggal" class="form-input" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Shift</label>
        <select name="shift" class="form-input" required>
          <option value="Pagi">Pagi (07:00–15:00)</option>
          <option value="Siang">Siang (15:00–23:00)</option>
          <option value="Malam">Malam (23:00–07:00)</option>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-check"></i> Simpan Shift</button>
  </form>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
