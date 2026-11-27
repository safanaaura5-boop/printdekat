<?php
require_once __DIR__ . '/_bootstrap.php';

// --- Statistik utama ---
$roleRows = db_all($conn, "SELECT role, COUNT(*) AS jml, SUM(CASE WHEN status_akun=1 THEN 1 ELSE 0 END) AS aktif FROM users GROUP BY role");
$roles = ['pelanggan' => ['jml' => 0, 'aktif' => 0], 'penjual' => ['jml' => 0, 'aktif' => 0], 'admin' => ['jml' => 0, 'aktif' => 0]];
foreach ($roleRows as $r) if (isset($roles[$r['role']])) $roles[$r['role']] = ['jml' => (int)$r['jml'], 'aktif' => (int)$r['aktif']];

$jmlToko   = (int)(db_one($conn, 'SELECT COUNT(*) AS c FROM tokos')['c'] ?? 0);
$jmlProduk = (int)(db_one($conn, 'SELECT COUNT(*) AS c FROM produks')['c'] ?? 0);
$jmlOrder  = (int)(db_one($conn, 'SELECT COUNT(*) AS c FROM orders')['c'] ?? 0);
$omzetAll  = (float)(db_one($conn, "SELECT COALESCE(SUM(total_harga),0) AS s FROM orders WHERE status_order='selesai'")['s'] ?? 0);
$omzetBulan = (float)(db_one($conn, "SELECT COALESCE(SUM(total_harga),0) AS s FROM orders WHERE status_order='selesai' AND tanggal_order >= ?", 's', [date('Y-m-01')])['s'] ?? 0);
$menungguVerif = (int)(db_one($conn, "SELECT COUNT(*) AS c FROM pembayaran WHERE status_pembayaran='menunggu_verifikasi'")['c'] ?? 0);
$orderHariIni = (int)(db_one($conn, 'SELECT COUNT(*) AS c FROM orders WHERE tanggal_order >= ?', 's', [date('Y-m-d')])['c'] ?? 0);

// --- Status pesanan ---
$statusCount = ['diterima' => 0, 'diproses' => 0, 'selesai' => 0, 'dibatalkan' => 0];
foreach (db_all($conn, 'SELECT status_order, COUNT(*) AS c FROM orders GROUP BY status_order') as $r) {
    if (isset($statusCount[$r['status_order']])) $statusCount[$r['status_order']] = (int)$r['c'];
}

// --- Omzet 6 bulan terakhir (pesanan selesai) ---
$months = [];
for ($i = 5; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0.0;
$start = date('Y-m-01', strtotime('first day of -5 month'));
foreach (db_all($conn, "SELECT DATE_FORMAT(tanggal_order,'%Y-%m') AS ym, SUM(total_harga) AS s FROM orders WHERE status_order='selesai' AND tanggal_order >= ? GROUP BY ym", 's', [$start]) as $r) {
    if (isset($months[$r['ym']])) $months[$r['ym']] = (float)$r['s'];
}
$namaBulan = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
$chartLabels = []; $chartData = [];
foreach ($months as $ym => $val) { [$y, $m] = explode('-', $ym); $chartLabels[] = $namaBulan[$m] . ' ' . substr($y, 2); $chartData[] = $val; }

// --- Pesanan terbaru & toko teratas ---
$recent = db_all($conn, "SELECT o.order_id,o.tanggal_order,o.status_order,o.total_harga,t.nama_toko,u.nama AS pelanggan,p.status_pembayaran
    FROM orders o JOIN tokos t ON t.toko_id=o.toko_id JOIN users u ON u.user_id=o.pelanggan_id
    LEFT JOIN pembayaran p ON p.order_id=o.order_id ORDER BY o.order_id DESC LIMIT 8");
$topToko = db_all($conn, "SELECT t.toko_id,t.nama_toko,COUNT(o.order_id) AS jml,COALESCE(SUM(o.total_harga),0) AS omzet
    FROM tokos t LEFT JOIN orders o ON o.toko_id=t.toko_id AND o.status_order='selesai'
    GROUP BY t.toko_id,t.nama_toko ORDER BY omzet DESC, jml DESC LIMIT 5");

$pageTitle = 'Dashboard'; $active = 'dashboard';
require __DIR__ . '/_layout_top.php';
?>
<section class="pd-hero p-4 p-md-5 mb-4">
  <div class="position-relative" style="z-index:1">
    <div class="small opacity-75 mb-2">Panel administrator</div>
    <h1 class="h2 fw-bold mb-2">Halo, <?= e($ADMIN['nama']) ?> 👋</h1>
    <p class="opacity-75 mb-0">Ringkasan seluruh aktivitas PrintDekat per <?= date('d/m/Y H:i') ?>.</p>
  </div>
</section>

<?php if ($menungguVerif > 0): ?>
  <div class="pd-alert warning mb-4"><i class="fa-solid fa-hourglass-half mt-1"></i>
    <div><?= $menungguVerif ?> bukti transfer menunggu verifikasi penjual.<span><a href="orders.php?bayar=menunggu_verifikasi" class="text-reset fw-semibold">Lihat pesanan terkait</a></span></div></div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['fa-users','',        'Pelanggan', $roles['pelanggan']['jml'], $roles['pelanggan']['aktif'] . ' akun aktif'],
    ['fa-store','orange',  'Penjual / Toko', $roles['penjual']['jml'], $jmlToko . ' toko · ' . $jmlProduk . ' produk'],
    ['fa-receipt','',      'Total Pesanan', $jmlOrder, $orderHariIni . ' pesanan hari ini'],
    ['fa-sack-dollar','green','Omzet Bulan Ini', rupiah($omzetBulan), 'Total semua: ' . rupiah($omzetAll)],
  ];
  foreach ($cards as [$icon,$cls,$label,$val,$sub]): ?>
  <div class="col-6 col-lg-3"><div class="pd-card h-100"><div class="card-body d-flex gap-3 align-items-center">
    <div class="pd-icon <?= $cls ?>"><i class="fa-solid <?= $icon ?>"></i></div>
    <div class="min-w-0"><div class="pd-muted small"><?= $label ?></div><div class="fw-bold fs-5 text-truncate"><?= is_int($val) ? number_format($val,0,',','.') : e($val) ?></div><div class="pd-muted" style="font-size:.74rem"><?= e($sub) ?></div></div>
  </div></div></div>
  <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-8"><div class="pd-card h-100"><div class="card-body">
    <div class="pd-eyebrow">Tren</div><h2 class="pd-section-title h5 mb-3">Omzet 6 bulan terakhir <small class="pd-muted fw-normal">(pesanan selesai)</small></h2>
    <div style="height:280px"><canvas id="chartOmzet"></canvas></div>
  </div></div></div>
  <div class="col-lg-4"><div class="pd-card h-100"><div class="card-body">
    <div class="pd-eyebrow">Status</div><h2 class="pd-section-title h5 mb-3">Status pesanan</h2>
    <?php foreach ($statusCount as $s => $c): $pct = $jmlOrder ? round($c / $jmlOrder * 100) : 0; ?>
      <div class="d-flex justify-content-between align-items-center mb-1"><?= pill_order($s) ?><strong><?= $c ?></strong></div>
      <div class="progress mb-3" style="height:6px"><div class="progress-bar" style="width:<?= $pct ?>%;background:#635bff"></div></div>
    <?php endforeach; ?>
  </div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-8"><div class="pd-card"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="pd-section-title h5 mb-0">Pesanan terbaru</h2><a href="orders.php" class="pd-btn pd-btn-soft text-decoration-none btn-sm">Semua pesanan</a></div>
    <div class="table-responsive"><table class="table pd-table adm-table"><thead><tr><th>ID</th><th>Pelanggan</th><th>Toko</th><th>Total</th><th>Status</th><th>Bayar</th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?>
      <tr><td><a href="order_detail.php?id=<?= $o['order_id'] ?>" class="fw-bold text-decoration-none">#<?= $o['order_id'] ?></a><br><small class="pd-muted"><?= e(tgl_waktu($o['tanggal_order'])) ?></small></td>
      <td><?= e($o['pelanggan']) ?></td><td><?= e($o['nama_toko']) ?></td><td><?= rupiah($o['total_harga']) ?></td>
      <td><?= pill_order($o['status_order']) ?></td><td><?= pill_bayar($o['status_pembayaran']) ?></td></tr>
    <?php endforeach; if (!$recent): ?><tr><td colspan="6" class="text-center pd-muted py-4">Belum ada pesanan.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div></div></div>
  <div class="col-lg-4"><div class="pd-card h-100"><div class="card-body">
    <h2 class="pd-section-title h5 mb-3">Toko teratas</h2>
    <?php foreach ($topToko as $i => $t): ?>
      <div class="d-flex align-items-center gap-3 py-2 <?= $i ? 'border-top' : '' ?>">
        <div class="pd-icon" style="width:38px;height:38px;flex-basis:38px;border-radius:12px"><strong><?= $i + 1 ?></strong></div>
        <div class="min-w-0 flex-grow-1"><div class="fw-semibold text-truncate"><?= e($t['nama_toko']) ?></div><small class="pd-muted"><?= (int)$t['jml'] ?> pesanan selesai</small></div>
        <div class="fw-bold" style="color:#574fe0;font-size:.85rem"><?= rupiah($t['omzet']) ?></div>
      </div>
    <?php endforeach; if (!$topToko): ?><p class="pd-muted mb-0">Belum ada toko.</p><?php endif; ?>
  </div></div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartOmzet'), {
  type: 'bar',
  data: { labels: <?= json_encode($chartLabels, JSON_HEX_TAG) ?>,
    datasets: [{ label: 'Omzet', data: <?= json_encode($chartData) ?>, backgroundColor: '#635bff', borderRadius: 8, maxBarThickness: 46 }] },
  options: { maintainAspectRatio: false, plugins: { legend: { display: false },
      tooltip: { callbacks: { label: c => 'Rp ' + Number(c.parsed.y).toLocaleString('id-ID') } } },
    scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } }, x: { grid: { display: false } } } }
});
</script>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
