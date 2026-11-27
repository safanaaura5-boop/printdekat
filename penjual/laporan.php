<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/notifications.php';
require_once __DIR__ . '/../lib/helpers.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penjual') { header('Location: ../login.php'); exit; }
$user_id = (int)$_SESSION['user_id'];
$countNotif = unreadNotificationCount($conn, $user_id);

$toko = db_one($conn, 'SELECT toko_id,nama_toko,alamat FROM tokos WHERE user_id=? LIMIT 1', 'i', [$user_id]);
if (!$toko) { header('Location: tambah_toko.php'); exit; }
$toko_id = (int)$toko['toko_id'];

// ---------- Filter ----------
$validDate = function ($d) { $o = DateTime::createFromFormat('Y-m-d', (string)$d); return $o && $o->format('Y-m-d') === $d; };
$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!$validDate($dari))   $dari   = date('Y-m-01');
if (!$validDate($sampai)) $sampai = date('Y-m-d');
if ($dari > $sampai) { $tmp = $dari; $dari = $sampai; $sampai = $tmp; }
$statusFilter = $_GET['status'] ?? '';
if (!in_array($statusFilter, ['diterima', 'diproses', 'selesai', 'dibatalkan'], true)) $statusFilter = '';

$tglAwal  = $dari . ' 00:00:00';
$tglAkhir = date('Y-m-d', strtotime($sampai . ' +1 day')) . ' 00:00:00'; // eksklusif
$hariRentang = (int)round((strtotime($sampai) - strtotime($dari)) / 86400) + 1;

// Pintasan rentang waktu
$preset = [
    'Hari ini'   => [date('Y-m-d'), date('Y-m-d')],
    '7 hari'     => [date('Y-m-d', strtotime('-6 days')), date('Y-m-d')],
    'Bulan ini'  => [date('Y-m-01'), date('Y-m-d')],
    'Bulan lalu' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
    'Tahun ini'  => [date('Y-01-01'), date('Y-m-d')],
];

// ---------- Ringkasan per status ----------
$byStatus = ['diterima' => ['jml' => 0, 'total' => 0.0], 'diproses' => ['jml' => 0, 'total' => 0.0], 'selesai' => ['jml' => 0, 'total' => 0.0], 'dibatalkan' => ['jml' => 0, 'total' => 0.0]];
foreach (db_all($conn, 'SELECT status_order, COUNT(*) AS jml, COALESCE(SUM(total_harga),0) AS total FROM orders WHERE toko_id=? AND tanggal_order>=? AND tanggal_order<? GROUP BY status_order', 'iss', [$toko_id, $tglAwal, $tglAkhir]) as $r) {
    if (isset($byStatus[$r['status_order']])) $byStatus[$r['status_order']] = ['jml' => (int)$r['jml'], 'total' => (float)$r['total']];
}
$omzet = $byStatus['selesai']['total'];
$jmlSelesai = $byStatus['selesai']['jml'];
$rataRata = $jmlSelesai ? $omzet / $jmlSelesai : 0;
$jmlSemua = array_sum(array_column($byStatus, 'jml'));
$potensi = $byStatus['diterima']['total'] + $byStatus['diproses']['total'];

$itemTerjual = (int)(db_one($conn, "SELECT COALESCE(SUM(od.jumlah),0) AS q FROM order_details od JOIN orders o ON o.order_id=od.order_id WHERE o.toko_id=? AND o.status_order='selesai' AND o.tanggal_order>=? AND o.tanggal_order<?", 'iss', [$toko_id, $tglAwal, $tglAkhir])['q'] ?? 0);

// ---------- Tren penjualan (harian; bulanan bila rentang > 92 hari) ----------
$perBulan = $hariRentang > 92;
$series = [];
if ($perBulan) {
    $cur = new DateTime(date('Y-m-01', strtotime($dari))); $end = new DateTime(date('Y-m-01', strtotime($sampai)));
    while ($cur <= $end) { $series[$cur->format('Y-m')] = ['omzet' => 0.0, 'jml' => 0]; $cur->modify('+1 month'); }
    $sql = "SELECT DATE_FORMAT(tanggal_order,'%Y-%m') AS k, COUNT(*) AS jml, SUM(total_harga) AS s FROM orders WHERE toko_id=? AND status_order='selesai' AND tanggal_order>=? AND tanggal_order<? GROUP BY k";
} else {
    $cur = new DateTime($dari); $end = new DateTime($sampai);
    while ($cur <= $end) { $series[$cur->format('Y-m-d')] = ['omzet' => 0.0, 'jml' => 0]; $cur->modify('+1 day'); }
    $sql = "SELECT DATE(tanggal_order) AS k, COUNT(*) AS jml, SUM(total_harga) AS s FROM orders WHERE toko_id=? AND status_order='selesai' AND tanggal_order>=? AND tanggal_order<? GROUP BY k";
}
foreach (db_all($conn, $sql, 'iss', [$toko_id, $tglAwal, $tglAkhir]) as $r) {
    if (isset($series[$r['k']])) $series[$r['k']] = ['omzet' => (float)$r['s'], 'jml' => (int)$r['jml']];
}
$bulanNama = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
$chartLabels = []; $chartOmzet = []; $chartJml = [];
foreach ($series as $k => $v) {
    if ($perBulan) { [$y, $m] = explode('-', $k); $chartLabels[] = $bulanNama[$m] . ' ' . $y; }
    else $chartLabels[] = date('d/m', strtotime($k));
    $chartOmzet[] = $v['omzet']; $chartJml[] = $v['jml'];
}

// ---------- Produk terlaris, metode bayar, pengambilan ----------
$topProduk = db_all($conn, "SELECT pr.nama_produk, SUM(od.jumlah) AS qty, SUM(od.subtotal) AS omzet FROM order_details od
    JOIN orders o ON o.order_id=od.order_id JOIN produks pr ON pr.produk_id=od.produk_id
    WHERE o.toko_id=? AND o.status_order='selesai' AND o.tanggal_order>=? AND o.tanggal_order<?
    GROUP BY pr.produk_id, pr.nama_produk ORDER BY omzet DESC LIMIT 10", 'iss', [$toko_id, $tglAwal, $tglAkhir]);
$maxProdukOmzet = $topProduk ? max(array_map(function ($r) { return (float)$r['omzet']; }, $topProduk)) : 0;

$byBayar = db_all($conn, "SELECT COALESCE(p.metode_pembayaran,'-') AS metode, COUNT(*) AS jml, SUM(o.total_harga) AS total FROM orders o
    LEFT JOIN pembayaran p ON p.order_id=o.order_id WHERE o.toko_id=? AND o.status_order='selesai' AND o.tanggal_order>=? AND o.tanggal_order<?
    GROUP BY metode ORDER BY total DESC", 'iss', [$toko_id, $tglAwal, $tglAkhir]);
$byAmbil = db_all($conn, "SELECT metode_pengambilan AS metode, COUNT(*) AS jml, SUM(total_harga) AS total FROM orders
    WHERE toko_id=? AND status_order='selesai' AND tanggal_order>=? AND tanggal_order<? GROUP BY metode_pengambilan ORDER BY total DESC", 'iss', [$toko_id, $tglAwal, $tglAkhir]);

// ---------- Rincian transaksi ----------
$whereStatus = $statusFilter !== '' ? ' AND o.status_order=?' : '';
$types = 'iss' . ($statusFilter !== '' ? 's' : ''); $params = [$toko_id, $tglAwal, $tglAkhir]; if ($statusFilter !== '') $params[] = $statusFilter;
$rows = db_all($conn, "SELECT o.order_id,o.tanggal_order,o.status_order,o.metode_pengambilan,o.total_harga,u.nama AS pelanggan,p.metode_pembayaran,p.status_pembayaran,
    (SELECT GROUP_CONCAT(CONCAT(pr.nama_produk,' x',od.jumlah) SEPARATOR ', ') FROM order_details od JOIN produks pr ON pr.produk_id=od.produk_id WHERE od.order_id=o.order_id) AS item_list
    FROM orders o JOIN users u ON u.user_id=o.pelanggan_id LEFT JOIN pembayaran p ON p.order_id=o.order_id
    WHERE o.toko_id=? AND o.tanggal_order>=? AND o.tanggal_order<? $whereStatus ORDER BY o.tanggal_order DESC LIMIT 2000", $types, $params);

// ---------- Ekspor CSV ----------
if (($_GET['export'] ?? '') === 'csv') {
    $csv = function ($v) { $v = (string)$v; if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) $v = "'" . $v; return '"' . str_replace('"', '""', $v) . '"'; };
    $nama = 'laporan-penjualan_' . preg_replace('/[^a-z0-9]+/i', '-', $toko['nama_toko']) . '_' . $dari . '_sd_' . $sampai . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nama . '"');
    echo "\xEF\xBB\xBF";
    $line = function (array $cells) use ($csv) { echo implode(';', array_map($csv, $cells)) . "\r\n"; };
    $line(['Laporan Penjualan', $toko['nama_toko']]);
    $line(['Periode', $dari . ' s/d ' . $sampai]);
    $line(['Omzet (pesanan selesai)', (int)$omzet]);
    $line(['Jumlah pesanan selesai', $jmlSelesai]);
    $line([]);
    $line(['No. Pesanan', 'Tanggal', 'Pelanggan', 'Item', 'Pengambilan', 'Metode Bayar', 'Status Bayar', 'Status Pesanan', 'Total (Rp)']);
    foreach ($rows as $r) {
        $line([$r['order_id'], $r['tanggal_order'], $r['pelanggan'], $r['item_list'], $r['metode_pengambilan'], $r['metode_pembayaran'], $r['status_pembayaran'], $r['status_order'], (int)$r['total_harga']]);
    }
    exit;
}

$exportQuery = http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $statusFilter, 'export' => 'csv']);
?><!DOCTYPE html>
<html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan Penjualan - <?= e($toko['nama_toko']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/app.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
.print-only{display:none}
@media print{
  .no-print{display:none!important}.print-only{display:block}
  body{background:#fff!important}.pd-card,.pd-stat{box-shadow:none!important;border:1px solid #ddd!important}
  .pd-table{min-width:0!important;border-spacing:0}.pd-table tbody tr{box-shadow:none!important;border-bottom:1px solid #eee}
  .pd-hero{background:#fff!important;color:#000!important;box-shadow:none!important;padding:0!important}.pd-hero:before,.pd-hero:after{display:none}
  a{text-decoration:none!important;color:inherit!important}
}
</style><link rel="stylesheet" href="../assets/mobile.css"></head><body>
<nav class="navbar pd-nav no-print"><div class="container pd-wrap py-2">
  <a class="pd-brand fs-5" href="dashboard.php"><i class="fa-solid fa-print me-2"></i>PrintDekat <span class="pd-muted">· Penjual</span></a>
  <div class="d-flex gap-2">
    <a class="pd-btn pd-btn-soft text-decoration-none" href="dashboard.php"><i class="fa-solid fa-house me-1"></i>Dashboard</a>
    <a class="pd-btn pd-btn-soft position-relative text-decoration-none" href="notifikasi.php"><i class="fa-regular fa-bell"></i><?php if ($countNotif > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $countNotif ?></span><?php endif; ?></a>
    <a class="pd-btn text-decoration-none" style="background:#fff0f0;color:#c33" href="../logout.php">Keluar</a>
  </div>
</div></nav>

<main class="container pd-wrap py-4 py-md-5">
<section class="pd-hero p-4 p-md-5 mb-4"><div class="position-relative" style="z-index:1">
  <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
    <div>
      <div class="small opacity-75 mb-2">Laporan penjualan</div>
      <h1 class="h2 fw-bold mb-1"><?= e($toko['nama_toko']) ?></h1>
      <p class="opacity-75 mb-0"><i class="fa-regular fa-calendar me-1"></i>Periode <?= date('d/m/Y', strtotime($dari)) ?> – <?= date('d/m/Y', strtotime($sampai)) ?> (<?= $hariRentang ?> hari)</p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
      <a class="pd-btn text-decoration-none" style="background:#fff;color:#5a51dc" href="?<?= e($exportQuery) ?>"><i class="fa-solid fa-file-csv me-1"></i>Unduh CSV</a>
      <button type="button" class="pd-btn" style="background:#fff;color:#5a51dc" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Cetak / PDF</button>
    </div>
  </div>
</div></section>

<section class="pd-card mb-4 no-print"><div class="card-body">
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($preset as $label => [$a, $b]): $on = ($a === $dari && $b === $sampai); ?>
      <a class="pd-pill text-decoration-none <?= $on ? '' : 'border' ?>" style="<?= $on ? 'background:#635bff;color:#fff' : 'background:#fff;color:#5b6678' ?>" href="?<?= e(http_build_query(['dari' => $a, 'sampai' => $b, 'status' => $statusFilter])) ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" class="row g-2 align-items-end">
    <div class="col-6 col-md-3"><label class="form-label small fw-semibold">Dari tanggal</label><input type="date" name="dari" class="form-control pd-input" value="<?= e($dari) ?>" max="<?= date('Y-m-d') ?>" required></div>
    <div class="col-6 col-md-3"><label class="form-label small fw-semibold">Sampai tanggal</label><input type="date" name="sampai" class="form-control pd-input" value="<?= e($sampai) ?>" required></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">Status (rincian transaksi)</label><select name="status" class="form-select pd-input"><option value="">Semua status</option>
      <?php foreach (['diterima','diproses','selesai','dibatalkan'] as $s): ?><option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><button class="pd-btn pd-btn-primary w-100"><i class="fa-solid fa-filter me-1"></i>Tampilkan</button></div>
  </form>
</div></section>

<div class="row g-3 mb-2">
  <?php $cards = [
    ['fa-sack-dollar', 'green',  'Omzet', rupiah($omzet), 'Dari pesanan berstatus selesai'],
    ['fa-circle-check', '',      'Pesanan selesai', number_format($jmlSelesai,0,',','.'), $itemTerjual . ' item terjual'],
    ['fa-scale-balanced', '',    'Rata-rata / pesanan', rupiah($rataRata), 'Omzet ÷ pesanan selesai'],
    ['fa-hourglass-half', 'orange', 'Dalam proses', rupiah($potensi), ($byStatus['diterima']['jml'] + $byStatus['diproses']['jml']) . ' pesanan belum selesai'],
  ];
  foreach ($cards as [$icon, $cls, $label, $val, $sub]): ?>
  <div class="col-6 col-lg-3"><div class="pd-card h-100"><div class="card-body d-flex gap-3 align-items-center">
    <div class="pd-icon <?= $cls ?> no-print"><i class="fa-solid <?= $icon ?>"></i></div>
    <div class="min-w-0"><div class="pd-muted small"><?= $label ?></div><div class="fw-bold fs-5 text-truncate"><?= e($val) ?></div><div class="pd-muted" style="font-size:.74rem"><?= e($sub) ?></div></div>
  </div></div></div>
  <?php endforeach; ?>
</div>
<p class="pd-muted small mb-4"><i class="fa-solid fa-circle-info me-1"></i>Omzet hanya menghitung pesanan <strong>selesai</strong>. Pesanan dibatalkan (<?= $byStatus['dibatalkan']['jml'] ?> pesanan · <?= rupiah($byStatus['dibatalkan']['total']) ?>) tidak dihitung. Total pesanan masuk pada periode ini: <?= $jmlSemua ?>.</p>

<div class="row g-4 mb-4">
  <div class="col-lg-8"><div class="pd-card h-100"><div class="card-body">
    <div class="pd-eyebrow">Tren</div><h2 class="pd-section-title h5 mb-3">Omzet <?= $perBulan ? 'per bulan' : 'per hari' ?></h2>
    <?php if ($omzet > 0): ?><div style="height:280px"><canvas id="chartOmzet"></canvas></div>
    <?php else: ?><div class="pd-empty"><div class="pd-empty-icon"><i class="fa-solid fa-chart-line"></i></div><p class="pd-muted mb-0">Belum ada penjualan selesai pada periode ini.</p></div><?php endif; ?>
  </div></div></div>
  <div class="col-lg-4"><div class="pd-card h-100"><div class="card-body">
    <div class="pd-eyebrow">Komposisi</div><h2 class="pd-section-title h5 mb-3">Status pesanan</h2>
    <?php foreach ($byStatus as $s => $d): $pct = $jmlSemua ? round($d['jml'] / $jmlSemua * 100) : 0; ?>
      <div class="d-flex justify-content-between align-items-center mb-1"><?= pill_order($s) ?><span><strong><?= $d['jml'] ?></strong> <small class="pd-muted">· <?= rupiah($d['total']) ?></small></span></div>
      <div class="progress mb-3" style="height:6px"><div class="progress-bar" style="width:<?= $pct ?>%;background:#635bff"></div></div>
    <?php endforeach; ?>
  </div></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-7"><div class="pd-card h-100"><div class="card-body">
    <div class="pd-eyebrow">Best seller</div><h2 class="pd-section-title h5 mb-3">Produk terlaris</h2>
    <?php foreach ($topProduk as $i => $p): $w = $maxProdukOmzet > 0 ? max(4, round((float)$p['omzet'] / $maxProdukOmzet * 100)) : 0; ?>
      <div class="mb-3"><div class="d-flex justify-content-between gap-2"><span class="fw-semibold text-truncate"><?= $i + 1 ?>. <?= e($p['nama_produk']) ?></span><span class="fw-bold" style="color:#574fe0"><?= rupiah($p['omzet']) ?></span></div>
        <div class="progress my-1" style="height:6px"><div class="progress-bar" style="width:<?= $w ?>%;background:linear-gradient(90deg,#635bff,#8b5cf6)"></div></div>
        <small class="pd-muted"><?= number_format((int)$p['qty'],0,',','.') ?> terjual</small></div>
    <?php endforeach; if (!$topProduk): ?><p class="pd-muted mb-0">Belum ada data penjualan produk.</p><?php endif; ?>
  </div></div></div>
  <div class="col-lg-5"><div class="pd-card h-100"><div class="card-body">
    <h2 class="pd-section-title h5 mb-3">Metode pembayaran</h2>
    <?php foreach ($byBayar as $b): ?><div class="d-flex justify-content-between py-2 border-bottom"><span><?= e(ucfirst($b['metode'])) ?> <small class="pd-muted">(<?= (int)$b['jml'] ?> pesanan)</small></span><strong><?= rupiah($b['total']) ?></strong></div><?php endforeach; ?>
    <?php if (!$byBayar): ?><p class="pd-muted">Belum ada data.</p><?php endif; ?>
    <h2 class="pd-section-title h5 mt-4 mb-3">Cara pengambilan</h2>
    <?php foreach ($byAmbil as $b): ?><div class="d-flex justify-content-between py-2 border-bottom"><span><?= $b['metode'] === 'delivery' ? 'Delivery' : 'Ambil di toko' ?> <small class="pd-muted">(<?= (int)$b['jml'] ?> pesanan)</small></span><strong><?= rupiah($b['total']) ?></strong></div><?php endforeach; ?>
    <?php if (!$byAmbil): ?><p class="pd-muted mb-0">Belum ada data.</p><?php endif; ?>
  </div></div></div>
</div>

<section class="pd-card"><div class="card-body">
  <div class="d-flex justify-content-between align-items-center mb-2"><div><div class="pd-eyebrow">Rincian</div><h2 class="pd-section-title h5 mb-0">Transaksi <?= $statusFilter ? '(' . e($statusFilter) . ')' : '' ?></h2></div><span class="pd-muted small"><?= count($rows) ?> pesanan</span></div>
  <div class="table-responsive"><table class="table pd-table align-middle"><thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Item</th><th>Bayar</th><th>Status</th><th class="text-end">Total</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><strong>#<?= $r['order_id'] ?></strong><br><small class="pd-muted"><?= e(tgl_waktu($r['tanggal_order'])) ?></small></td>
    <td><?= e($r['pelanggan']) ?></td><td style="max-width:260px"><small><?= e($r['item_list'] ?: '-') ?></small></td>
    <td><?= pill_bayar($r['status_pembayaran']) ?><br><small class="pd-muted"><?= e($r['metode_pembayaran'] ?? '') ?></small></td>
    <td><?= pill_order($r['status_order']) ?></td><td class="text-end fw-semibold"><?= rupiah($r['total_harga']) ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center pd-muted py-5">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?php if (count($rows) >= 2000): ?><p class="small text-warning mb-0">Menampilkan 2.000 transaksi terbaru. Persempit rentang tanggal untuk melihat sisanya.</p><?php endif; ?>
</div></section>

<div class="text-center pd-footer mt-5">Dicetak <?= date('d/m/Y H:i') ?> · <?= e($toko['nama_toko']) ?> · PrintDekat</div>
</main>

<?php if ($omzet > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const rp = v => 'Rp ' + Number(v).toLocaleString('id-ID');
new Chart(document.getElementById('chartOmzet'), {
  data: { labels: <?= json_encode($chartLabels, JSON_HEX_TAG) ?>,
    datasets: [
      { type: 'bar', label: 'Omzet', data: <?= json_encode($chartOmzet) ?>, backgroundColor: '#635bff', borderRadius: 6, maxBarThickness: 36, yAxisID: 'y' },
      { type: 'line', label: 'Jumlah pesanan', data: <?= json_encode($chartJml) ?>, borderColor: '#f59e0b', backgroundColor: '#f59e0b', tension: .3, pointRadius: 3, yAxisID: 'y1' }
    ] },
  options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
    plugins: { tooltip: { callbacks: { label: c => c.dataset.yAxisID === 'y' ? 'Omzet: ' + rp(c.parsed.y) : 'Pesanan: ' + c.parsed.y } } },
    scales: { y: { beginAtZero: true, ticks: { callback: rp } },
              y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } },
              x: { grid: { display: false } } } }
});
</script>
<?php endif; ?>
<script src="../assets/mobile.js"></script></body></html>
