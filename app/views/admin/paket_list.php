<?php
// views/admin/paket_list.php
$pageTitle = 'Paket Harga';
$pageSub   = 'Kelola tarif per jam, paket, dan lossss';
require_once __DIR__ . '/../layouts/header.php';

$grouped = [];
foreach ($data['pakets'] as $p) {
    $grouped[$p['tipe_ps']][$p['ruangan']][] = $p;
}
$tipeOrder   = ['PS3','PS4','PS5','semua'];
$ruanganOrder = ['Normal','VIP','Private','semua'];
$tipePaketBadge = [
    'perjam'  => '<span class="badge badge-blue">Per Jam</span>',
    'paket'   => '<span class="badge badge-green">Paket</span>',
    'lossss'  => '<span class="badge badge-purple">Lossss</span>',
];
?>

<div class="section-header">
  <div class="section-title"><i class="ti ti-tag"></i> Daftar Paket Harga</div>
  <a href="/rental_ps/paket_harga/create" class="btn btn-primary btn-sm">
    <i class="ti ti-plus"></i> Tambah Paket
  </a>
</div>

<?php foreach ($tipeOrder as $tipe):
  if (!isset($grouped[$tipe])) continue; ?>
<div class="section-block">
  <div style="font-size:12px;font-weight:700;color:var(--text);margin-bottom:8px;display:flex;align-items:center;gap:6px">
    <span class="badge <?= ['PS3'=>'badge-purple','PS4'=>'badge-blue','PS5'=>'badge-cyan','semua'=>'badge-gray'][$tipe] ?>"><?= $tipe ?></span>
  </div>
  <div class="table-wrap" style="margin-bottom:12px">
    <table>
      <thead>
        <tr><th>Nama Paket</th><th>Tipe</th><th>Ruangan</th><th>Durasi</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($ruanganOrder as $ruangan):
          if (!isset($grouped[$tipe][$ruangan])) continue;
          foreach ($grouped[$tipe][$ruangan] as $p):
            $rc = ['Normal'=>'badge-normal','VIP'=>'badge-vip','Private'=>'badge-private','semua'=>'badge-gray'][$p['ruangan']];
        ?>
        <tr style="<?= !$p['aktif'] ? 'opacity:.5' : '' ?>">
          <td><?= htmlspecialchars($p['nama_paket']) ?></td>
          <td><?= $tipePaketBadge[$p['tipe_paket']] ?? $p['tipe_paket'] ?></td>
          <td><span class="badge <?= $rc ?>"><?= $p['ruangan'] ?></span></td>
          <td class="mono"><?= $p['durasi_jam'] ? $p['durasi_jam'].' Jam' : '— (open)' ?></td>
          <td class="mono" style="color:var(--amber)"><?= rupiah($p['harga']) ?></td>
          <td>
            <form method="POST" action="/rental_ps/paket_harga/toggle" style="display:inline">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button class="badge <?= $p['aktif'] ? 'badge-green' : 'badge-gray' ?>"
                      style="border:none;cursor:pointer">
                <?= $p['aktif'] ? 'Aktif' : 'Nonaktif' ?>
              </button>
            </form>
          </td>
          <td>
            <a href="/rental_ps/paket_harga/update?id=<?= $p['id'] ?>" class="btn btn-sm">
              <i class="ti ti-edit"></i>
            </a>
            <form method="POST" action="/rental_ps/paket_harga/delete" style="display:inline"
                  onsubmit="return confirm('Hapus paket ini?')">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="ti ti-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
