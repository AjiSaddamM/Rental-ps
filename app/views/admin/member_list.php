<?php
// views/admin/member_list.php
$pageTitle = 'Data Member';
$pageSub   = 'Manajemen member & akumulasi poin';
require_once __DIR__ . '/../layouts/header.php';

$levelBadge = function(int $poin): string {
  if ($poin >= 1500) return '<span class="badge badge-purple">💎 Diamond</span>';
  if ($poin >= 1000) return '<span class="badge badge-cyan">🔷 Platinum</span>';
  if ($poin >= 500)  return '<span class="badge badge-amber">🥇 Gold</span>';
  if ($poin >= 200)  return '<span class="badge badge-gray">🥈 Silver</span>';
  return '<span class="badge" style="background:var(--amberbg);color:#d97706">🥉 Bronze</span>';
};
?>

<div class="section-header">
  <div class="section-title"><i class="ti ti-users"></i> Data Member (<?= count($data['members']) ?>)</div>
  <a href="/rental_ps/member/create" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Tambah Member</a>
</div>

<!-- GRID KARTU MEMBER -->
<div class="member-grid">
  <?php foreach ($data['members'] as $m):
    $poin      = (int)$m['poin_total'] - (int)$m['poin_terpakai'];
    $totalJam  = round($m['total_menit'] / 60, 1);
    $maxPoin   = 2000;
    $pct       = min(round($poin / $maxPoin * 100), 100);
    $initials  = strtoupper(implode('', array_map(fn($w)=>$w[0], explode(' ', $m['nama']))));
    $initials  = substr($initials, 0, 2);
    $colors    = ['#7c6af7','#22d3a8','#f59e0b','#60a5fa','#f472b6','#22d3ee'];
    $color     = $colors[$m['id'] % count($colors)];
  ?>
  <div class="member-card">
    <div class="mc-header">
      <div class="mc-avatar" style="background:<?= $color ?>"><?= $initials ?></div>
      <div class="mc-meta">
        <div class="mc-name"><?= htmlspecialchars($m['nama']) ?></div>
        <div class="mc-email"><?= htmlspecialchars($m['email']) ?></div>
      </div>
      <?= $levelBadge($poin) ?>
    </div>

    <div class="mc-stats">
      <div class="mc-stat">
        <div class="mc-stat-val"><?= $totalJam ?>j</div>
        <div class="mc-stat-label">Total Jam</div>
      </div>
      <div class="mc-stat">
        <div class="mc-stat-val"><?= $poin ?></div>
        <div class="mc-stat-label">Poin Aktif</div>
      </div>
      <div class="mc-stat">
        <div class="mc-stat-val"><?= $m['total_sesi'] ?></div>
        <div class="mc-stat-label">Total Sesi</div>
      </div>
      <div class="mc-stat">
        <div class="mc-stat-val"><?= $m['poin_terpakai'] ?></div>
        <div class="mc-stat-label">Poin Terpakai</div>
      </div>
    </div>

    <div class="mc-progress-label">Progress poin (<?= $poin ?>/<?= $maxPoin ?>)</div>
    <div class="point-bar"><div class="point-fill" style="width:<?= $pct ?>%"></div></div>

    <div class="mc-actions">
      <a href="/rental_ps/member/update?id=<?= $m['id'] ?>" class="btn btn-sm"><i class="ti ti-edit"></i> Edit</a>
      <form method="POST" action="/rental_ps/member/delete" style="display:inline"
            onsubmit="return confirm('Hapus member <?= htmlspecialchars($m['nama']) ?>?')">
        <input type="hidden" name="id" value="<?= $m['id'] ?>">
        <button class="btn btn-danger btn-sm"><i class="ti ti-trash"></i> Hapus</button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- REWARD TABLE -->
<div class="table-wrap">
  <div class="table-header">
    <div class="table-title">🎁 Katalog Reward Poin</div>
  </div>
  <?php
  $rewards = Database::getInstance()->query(
      "SELECT * FROM reward_poin WHERE aktif=1 ORDER BY poin_dibutuhkan"
  )->fetch_all(MYSQLI_ASSOC);
  ?>
  <table>
    <thead><tr><th>Reward</th><th>Poin Dibutuhkan</th><th>Tipe</th><th>Nilai</th></tr></thead>
    <tbody>
      <?php foreach ($rewards as $r):
        $tc = ['minuman'=>'badge-cyan','makanan'=>'badge-pink','diskon_persen'=>'badge-amber','gratis_jam'=>'badge-blue'][$r['tipe']];
      ?>
      <tr>
        <td><?= htmlspecialchars($r['nama_reward']) ?></td>
        <td class="mono"><?= number_format($r['poin_dibutuhkan']) ?> pts</td>
        <td><span class="badge <?= $tc ?>"><?= ucfirst(str_replace('_',' ',$r['tipe'])) ?></span></td>
        <td class="mono"><?= $r['tipe']==='diskon_persen' ? $r['nilai'].'%' : ($r['nilai'] ? rupiah($r['nilai']) : '-') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
