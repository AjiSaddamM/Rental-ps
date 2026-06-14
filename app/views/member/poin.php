<?php
// views/member/poin.php  (dipanggil dari MemberController::index() jika role=member)
$pageTitle = 'Poin Saya';
$pageSub   = 'Riwayat & penukaran poin';
require_once __DIR__ . '/../layouts/header.php';

$db      = Database::getInstance();
$userId  = $_SESSION['user_id'];

$pm      = new PoinModel();
$saldo   = $pm->getSaldo($userId);
$riwayat = $pm->getRiwayat($userId);

$rewards = $db->query(
    "SELECT * FROM reward_poin WHERE aktif=1 ORDER BY poin_dibutuhkan"
)->fetch_all(MYSQLI_ASSOC);

$riwayatTukar = $db->query(
    "SELECT pr.*, rp.nama_reward FROM penukaran_reward pr
     JOIN reward_poin rp ON pr.reward_id = rp.id
     WHERE pr.user_id = $userId
     ORDER BY pr.created_at DESC LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);

// Level
$level = match(true) {
    $saldo >= 1500 => ['💎 Diamond', 'badge-purple'],
    $saldo >= 1000 => ['🔷 Platinum', 'badge-cyan'],
    $saldo >= 500  => ['🥇 Gold',     'badge-amber'],
    $saldo >= 200  => ['🥈 Silver',   'badge-gray'],
    default        => ['🥉 Bronze',   'badge-amber'],
};
$maxLevel = 2000;
$pct = min(round($saldo / $maxLevel * 100), 100);
?>

<!-- SALDO POIN CARD -->
<div class="poin-hero">
  <div class="poin-hero-left">
    <div class="poin-label">Poin Anda</div>
    <div class="poin-saldo"><?= number_format($saldo) ?> <span>pts</span></div>
    <div style="margin-top:8px">
      <span class="badge <?= $level[1] ?>"><?= $level[0] ?></span>
    </div>
    <div class="poin-progress-label">Progress ke level berikutnya (<?= $saldo ?>/<?= $maxLevel ?>)</div>
    <div class="point-bar"><div class="point-fill" style="width:<?= $pct ?>%"></div></div>
  </div>
  <div class="poin-hero-right">
    <div class="poin-info-item"><i class="ti ti-star"></i> 20 poin per jam bermain</div>
    <div class="poin-info-item"><i class="ti ti-gift"></i> Tukar poin dengan reward spesial</div>
    <div class="poin-info-item"><i class="ti ti-trophy"></i> Naiki level untuk bonus eksklusif</div>
  </div>
</div>

<!-- REWARD CATALOG -->
<div class="section-header">
  <div class="section-title"><i class="ti ti-gift"></i> Katalog Reward</div>
</div>
<div class="reward-grid">
  <?php foreach ($rewards as $r):
    $bisa = $saldo >= $r['poin_dibutuhkan'];
    $tc   = ['minuman'=>'badge-cyan','makanan'=>'badge-pink','diskon_persen'=>'badge-amber','gratis_jam'=>'badge-blue'][$r['tipe']];
    $icon = ['minuman'=>'🥤','makanan'=>'🍟','diskon_persen'=>'🏷️','gratis_jam'=>'⏱️'][$r['tipe']];
  ?>
  <div class="reward-card <?= $bisa?'can-redeem':'' ?>">
    <div class="reward-icon"><?= $icon ?></div>
    <div class="reward-name"><?= htmlspecialchars($r['nama_reward']) ?></div>
    <div class="reward-pts"><span class="badge <?= $tc ?>"><?= $r['poin_dibutuhkan'] ?> pts</span></div>
    <?php if ($r['tipe']==='diskon_persen'): ?>
      <div class="reward-value">Diskon <?= $r['nilai'] ?>%</div>
    <?php elseif ($r['nilai']): ?>
      <div class="reward-value"><?= rupiah($r['nilai']) ?></div>
    <?php endif; ?>
    <?php if ($bisa): ?>
    <form method="POST" action="/rental_ps/poin/tukar">
      <input type="hidden" name="reward_id" value="<?= $r['id'] ?>">
      <button class="btn btn-primary btn-sm" style="width:100%;margin-top:8px">
        <i class="ti ti-exchange"></i> Tukar Sekarang
      </button>
    </form>
    <?php else: ?>
    <div class="reward-locked">Butuh <?= $r['poin_dibutuhkan'] - $saldo ?> pts lagi</div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<!-- RIWAYAT POIN -->
<div class="two-col" style="margin-top:4px">
  <div class="table-wrap">
    <div class="table-header"><div class="table-title">📈 Riwayat Poin</div></div>
    <table>
      <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Poin</th></tr></thead>
      <tbody>
        <?php foreach ($riwayat as $r): ?>
        <tr>
          <td class="mono"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
          <td><?= htmlspecialchars($r['keterangan']) ?></td>
          <td class="mono <?= $r['poin']>0?'':'text-red' ?>">
            <?= $r['poin']>0?'+':'' ?><?= $r['poin'] ?> pts
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="table-wrap">
    <div class="table-header"><div class="table-title">🎁 Riwayat Penukaran</div></div>
    <table>
      <thead><tr><th>Tanggal</th><th>Reward</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($riwayatTukar as $r):
          $sc = ['menunggu'=>'badge-amber','diklaim'=>'badge-green','kadaluarsa'=>'badge-gray'][$r['status']];
        ?>
        <tr>
          <td class="mono"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
          <td><?= htmlspecialchars($r['nama_reward']) ?></td>
          <td><span class="badge <?= $sc ?>"><?= ucfirst($r['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
