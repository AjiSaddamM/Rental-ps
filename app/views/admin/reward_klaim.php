<?php
$pageTitle = 'Manajemen Reward Poin';
$pageSub   = 'Konfirmasi & kelola penukaran reward member';
require_once __DIR__ . '/../layouts/header.php';
?>

<?php if (!empty($_SESSION['success'])): ?>
  <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?><?php unset($_SESSION['success']); ?></div>
<?php endif; ?>
<?php if (!empty($_SESSION['error'])): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?><?php unset($_SESSION['error']); ?></div>
<?php endif; ?>

<!-- Statistik ringkas -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px">
  <div class="stat-card">
    <div class="stat-label">Menunggu Klaim</div>
    <div class="stat-value" style="color:#f59e0b"><?= $data['count_menunggu'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Diklaim Hari Ini</div>
    <div class="stat-value" style="color:#10b981"><?= $data['count_diklaim_hari_ini'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Diklaim</div>
    <div class="stat-value"><?= $data['count_diklaim_total'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Kadaluarsa</div>
    <div class="stat-value" style="color:#ef4444"><?= $data['count_kadaluarsa'] ?></div>
  </div>
</div>

<!-- Filter -->
<div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;align-items:center">
  <a href="/rental_ps/reward_klaim"
     class="btn btn-sm <?= ($data['filter'] === 'semua')     ? 'btn-primary' : 'btn-secondary' ?>">Semua</a>
  <a href="/rental_ps/reward_klaim?status=menunggu"
     class="btn btn-sm <?= ($data['filter'] === 'menunggu')  ? 'btn-primary' : 'btn-secondary' ?>">
    Menunggu <span class="badge badge-yellow" style="margin-left:4px"><?= $data['count_menunggu'] ?></span>
  </a>
  <a href="/rental_ps/reward_klaim?status=diklaim"
     class="btn btn-sm <?= ($data['filter'] === 'diklaim')   ? 'btn-primary' : 'btn-secondary' ?>">Diklaim</a>
  <a href="/rental_ps/reward_klaim?status=kadaluarsa"
     class="btn btn-sm <?= ($data['filter'] === 'kadaluarsa')? 'btn-primary' : 'btn-secondary' ?>">Kadaluarsa</a>
</div>

<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">🎁 Daftar Penukaran Reward</div>
  </div>
  <table>
    <thead>
      <tr>
        <th>#ID</th>
        <th>Tanggal</th>
        <th>Member</th>
        <th>Reward</th>
        <th>Poin Ditukar</th>
        <th>Status</th>
        <th>Tgl Klaim</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($data['list'])): ?>
      <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text3)">Tidak ada data penukaran.</td></tr>
    <?php endif; ?>
    <?php foreach ($data['list'] as $row): ?>
      <?php
        $sc = match($row['status']) {
            'menunggu'    => 'badge-yellow',
            'diklaim'     => 'badge-green',
            'kadaluarsa'  => 'badge-red',
            default       => 'badge-gray',
        };
      ?>
      <tr>
        <td class="mono">#<?= $row['id'] ?></td>
        <td class="mono"><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
        <td>
          <strong><?= htmlspecialchars($row['nama_member']) ?></strong><br>
          <small style="color:var(--text3)"><?= htmlspecialchars($row['email_member']) ?></small>
        </td>
        <td>
          <strong><?= htmlspecialchars($row['nama_reward']) ?></strong><br>
          <small style="color:var(--text3)"><?= ucfirst($row['tipe_reward']) ?></small>
        </td>
        <td class="mono" style="color:#f59e0b;font-weight:600"><?= number_format($row['poin_ditukar']) ?> pts</td>
        <td><span class="badge <?= $sc ?>"><?= ucfirst($row['status']) ?></span></td>
        <td class="mono"><?= $row['tgl_klaim'] ? date('d/m/Y H:i', strtotime($row['tgl_klaim'])) : '-' ?></td>
        <td>
          <?php if ($row['status'] === 'menunggu'): ?>
            <form method="POST" action="/rental_ps/reward_klaim/konfirmasi" style="display:inline"
                  onsubmit="return confirm('Konfirmasi klaim reward ini untuk <?= htmlspecialchars($row['nama_member']) ?>?')">
              <input type="hidden" name="id" value="<?= $row['id'] ?>">
              <button type="submit" class="btn btn-success btn-sm">
                <i class="ti ti-check"></i> Klaim
              </button>
            </form>
            <form method="POST" action="/rental_ps/reward_klaim/kadaluarsa" style="display:inline"
                  onsubmit="return confirm('Tandai sebagai kadaluarsa?')">
              <input type="hidden" name="id" value="<?= $row['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">
                <i class="ti ti-x"></i>
              </button>
            </form>
          <?php else: ?>
            <span style="color:var(--text3);font-size:12px">—</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
