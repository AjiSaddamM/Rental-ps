<?php
$pageTitle = 'Jadwal Booking';
$pageSub   = 'Cek ketersediaan slot per ruangan';
require_once __DIR__ . '/../layouts/header.php';

$db       = Database::getInstance();
$tglPilih = $_GET['tgl'] ?? date('Y-m-d');
$tglLabel = date('l, d F Y', strtotime($tglPilih));
$ruangan  = ['Normal', 'VIP', 'Private'];

// Ambil semua konsol (termasuk maintenance agar tampil di jadwal)
$konsols = $db->query(
    "SELECT * FROM konsol ORDER BY ruangan, tipe, nomor"
)->fetch_all(MYSQLI_ASSOC);

// Ambil booking di tanggal ini
$stmt = $db->prepare(
    "SELECT b.konsol_id, b.jam_mulai, b.jam_selesai,
            b.status, b.kode_booking,
            u.nama AS nama_member,
            ph.nama_paket
     FROM booking b
     JOIN users u ON b.user_id = u.id
     JOIN paket_harga ph ON b.paket_id = ph.id
     WHERE b.tgl_booking = ? AND b.status NOT IN ('batal','no_show')
     ORDER BY b.jam_mulai ASC"
);
$stmt->bind_param('s', $tglPilih);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Index booking by konsol_id
$bookingByKonsol = [];
foreach ($bookings as $bk) {
    $bookingByKonsol[$bk['konsol_id']][] = $bk;
}

// Ambil sesi aktif hari ini (konsol yang sedang dipakai)
$sesiAktif = [];
if (date('Y-m-d') === $tglPilih) {
    $sesiRows = $db->query(
        "SELECT sb.konsol_id, sb.waktu_mulai, sb.waktu_selesai,
                COALESCE(u.nama, sb.nama_tamu, 'Tamu') AS nama_member,
                ph.nama_paket, sb.status
         FROM sesi_bermain sb
         JOIN paket_harga ph ON sb.paket_id = ph.id
         LEFT JOIN users u ON sb.user_id = u.id
         WHERE DATE(sb.waktu_mulai) = CURDATE() AND sb.status = 'aktif'
         ORDER BY sb.waktu_mulai ASC"
    )->fetch_all(MYSQLI_ASSOC);
    foreach ($sesiRows as $sr) {
        $sesiAktif[$sr['konsol_id']][] = $sr;
    }
}

// Jam operasional 08:00 – 24:00 step 30 menit
$slotMulai  = 8 * 60;   // 480 menit dari tengah malam
$slotSelesai = 24 * 60; // 1440
$step        = 60;       // 1 jam per slot kolom

$slots = [];
for ($m = $slotMulai; $m < $slotSelesai; $m += $step) {
    $slots[] = $m;
}
?>

<div style="margin-bottom:14px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
  <form method="GET" action="/rental_ps/booking/jadwal" style="display:flex;gap:8px;align-items:center">
    <label style="font-size:12px;color:var(--text2)">Tanggal:</label>
    <input type="date" name="tgl" value="<?= $tglPilih ?>"
           min="<?= date('Y-m-d') ?>"
           class="form-input" style="width:160px;padding:6px 10px"
           onchange="this.form.submit()">
  </form>
  <div style="font-size:13px;font-weight:600;color:var(--text)"><?= $tglLabel ?></div>
  <a href="/rental_ps/booking/create?tgl=<?= $tglPilih ?>" class="btn btn-primary btn-sm" style="margin-left:auto">
    <i class="ti ti-calendar-plus"></i> Buat Booking
  </a>
</div>

<!-- Legenda -->
<div style="display:flex;gap:10px;margin-bottom:12px;flex-wrap:wrap">
  <span style="font-size:11px;display:flex;align-items:center;gap:5px">
    <span style="width:16px;height:16px;background:var(--bg3);border:1px solid var(--border);border-radius:3px;display:inline-block"></span> Kosong
  </span>
  <span style="font-size:11px;display:flex;align-items:center;gap:5px">
    <span style="width:16px;height:16px;background:#1e3a5f;border-radius:3px;display:inline-block"></span> Dikonfirmasi
  </span>
  <span style="font-size:11px;display:flex;align-items:center;gap:5px">
    <span style="width:16px;height:16px;background:#3a1e00;border-radius:3px;display:inline-block"></span> Menunggu DP
  </span>
  <span style="font-size:11px;display:flex;align-items:center;gap:5px">
    <span style="width:16px;height:16px;background:#1a3a1e;border-radius:3px;display:inline-block"></span> Aktif/Main
  </span>
  <span style="font-size:11px;display:flex;align-items:center;gap:5px">
    <span style="width:16px;height:16px;background:#3a0f0f;border-radius:3px;display:inline-block"></span> Maintenance
  </span>
</div>

<?php foreach ($ruangan as $room):
  $konsolRoom = array_filter($konsols, fn($k) => $k['ruangan'] === $room);
  if (empty($konsolRoom)) continue;
?>
<div class="table-wrap" style="margin-bottom:16px;overflow-x:auto">
  <div class="table-header">
    <div class="table-title">🏠 Ruangan <?= $room ?></div>
  </div>
  <table style="min-width:900px;table-layout:fixed;border-collapse:collapse">
    <colgroup>
      <col style="width:110px">
      <?php foreach ($slots as $_): ?><col style="width:<?= floor(100/count($slots)) ?>%"><?php endforeach; ?>
    </colgroup>
    <thead>
      <tr>
        <th style="padding:6px 8px;font-size:11px;text-align:left;background:var(--bg3)">Konsol</th>
        <?php foreach ($slots as $m): ?>
        <th style="padding:4px;font-size:10px;text-align:center;background:var(--bg3);border-left:1px solid var(--border)">
          <?= sprintf('%02d:00', intdiv($m,60)) ?>
        </th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($konsolRoom as $k):
      $isMaintenance = ($k['status'] === 'maintenance');
      $bks  = $bookingByKonsol[$k['id']] ?? [];
      $sess = $sesiAktif[$k['id']] ?? [];
    ?>
    <tr style="<?= $isMaintenance ? 'opacity:0.7' : '' ?>">
      <td style="padding:6px 8px;font-size:11px;border-top:1px solid var(--border);background:var(--bg2)">
        <span class="badge badge-ps<?= substr($k['tipe'],2) ?>" style="font-size:9px"><?= $k['tipe'] ?></span>
        <strong style="font-size:11px"><?= $k['kode'] ?></strong>
        <?php if ($isMaintenance): ?>
          <span class="badge badge-red" style="font-size:9px">🔧 Servis</span>
        <?php endif; ?>
      </td>
      <?php foreach ($slots as $m):
        $slotStart = $m;
        $slotEnd   = $m + $step;
        $slotKey   = sprintf('%02d:00', intdiv($slotStart,60));
        $occupied  = null;

        // Cek booking terlebih dahulu
        foreach ($bks as $bk) {
            $bkStart = strpos($bk['jam_mulai'],':') !== false
                ? (int)explode(':',$bk['jam_mulai'])[0]*60 + (int)explode(':',$bk['jam_mulai'])[1]
                : 0;
            $bkEnd   = $bk['jam_selesai']
                ? (int)explode(':',$bk['jam_selesai'])[0]*60 + (int)explode(':',$bk['jam_selesai'])[1]
                : $slotSelesai;
            if ($bkStart < $slotEnd && $bkEnd > $slotStart) {
                $occupied = $bk;
                break;
            }
        }

        // Cek sesi aktif/selesai hari ini (override jika sedang/sudah main)
        if (!$occupied && !empty($sess)) {
            foreach ($sess as $ss) {
                $ssStart = (int)date('G', strtotime($ss['waktu_mulai']))*60
                         + (int)date('i', strtotime($ss['waktu_mulai']));
                $ssEnd   = $ss['waktu_selesai']
                    ? (int)date('G', strtotime($ss['waktu_selesai']))*60
                      + (int)date('i', strtotime($ss['waktu_selesai']))
                    : $slotSelesai;
                if ($ssStart < $slotEnd && $ssEnd > $slotStart) {
                    $occupied = [
                        'src'         => 'sesi',
                        'status'      => $ss['status'],
                        'nama_member' => $ss['nama_member'],
                        'nama_paket'  => $ss['nama_paket'],
                        'jam_mulai'   => date('H:i', strtotime($ss['waktu_mulai'])),
                    ];
                    break;
                }
            }
        }

        // Tentukan warna background
        if ($isMaintenance) {
            $bg        = '#3a0f0f';
            $title     = 'Konsol sedang maintenance/servis';
            $clickable = false;
        } elseif ($occupied) {
            $bg = match($occupied['status']) {
                'dikonfirmasi' => '#1e3a5f',
                'menunggu'     => '#3a2000',
                'aktif'        => '#1a3a1e',
                'selesai'      => '#252535',
                default        => '#2a2a2a',
            };
            $title     = htmlspecialchars("{$occupied['nama_member']} | {$occupied['nama_paket']}");
            $clickable = false;
        } else {
            $bg        = 'var(--bg3)';
            $title     = "Kosong {$slotKey} — klik untuk booking";
            $clickable = true;
        }
      ?>
      <td style="padding:2px;border-left:1px solid var(--border);border-top:1px solid var(--border);background:<?= $bg ?>;cursor:<?= $clickable ? 'pointer' : 'default' ?>"
          title="<?= $title ?>"
          <?php if ($clickable): ?>
          onclick="window.location='/rental_ps/booking/create?tgl=<?= $tglPilih ?>&konsol_id=<?= $k['id'] ?>&jam_mulai=<?= $slotKey ?>'"
          <?php endif; ?>>
        <?php if ($isMaintenance): ?>
          <div style="font-size:9px;color:#ff6b6b;text-align:center;padding:3px">🔧</div>
        <?php elseif ($occupied): ?>
          <div style="font-size:9px;color:#fff;padding:2px 4px;line-height:1.3;overflow:hidden;white-space:nowrap;text-overflow:ellipsis">
            <?= htmlspecialchars(explode(' ',$occupied['nama_member'])[0]) ?>
          </div>
        <?php else: ?>
          <div style="font-size:9px;color:var(--text3);text-align:center;padding:3px">✚</div>
        <?php endif; ?>
      </td>
      <?php endforeach; ?>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
