<?php
require_once __DIR__ . '/_bootstrap.php';

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$bayar = $_GET['bayar'] ?? '';
$tokoId = (int)($_GET['toko_id'] ?? 0);
$dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$validDate = function ($d) { $o = DateTime::createFromFormat('Y-m-d', (string)$d); return $o && $o->format('Y-m-d') === $d; };
if (!$validDate($dari)) $dari = ''; if (!$validDate($sampai)) $sampai = '';
if (!in_array($status, ['diterima', 'diproses', 'selesai', 'dibatalkan'], true)) $status = '';
if (!in_array($bayar, ['belum_bayar', 'menunggu_verifikasi', 'lunas'], true)) $bayar = '';

$where = []; $types = ''; $params = [];
if ($q !== '') {
    $where[] = '(o.order_id=? OR u.nama LIKE ? OR t.nama_toko LIKE ?)'; $l = '%' . $q . '%';
    $types .= 'iss'; array_push($params, ctype_digit($q) ? (int)$q : 0, $l, $l);
}
if ($status !== '') { $where[] = 'o.status_order=?'; $types .= 's'; $params[] = $status; }
if ($bayar !== '')  { $where[] = 'p.status_pembayaran=?'; $types .= 's'; $params[] = $bayar; }
if ($tokoId > 0)    { $where[] = 'o.toko_id=?'; $types .= 'i'; $params[] = $tokoId; }
if ($dari !== '')   { $where[] = 'o.tanggal_order >= ?'; $types .= 's'; $params[] = $dari . ' 00:00:00'; }
if ($sampai !== '') { $where[] = 'o.tanggal_order < ?';  $types .= 's'; $params[] = date('Y-m-d', strtotime($sampai . ' +1 day')) . ' 00:00:00'; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$from = "FROM orders o JOIN tokos t ON t.toko_id=o.toko_id JOIN users u ON u.user_id=o.pelanggan_id LEFT JOIN pembayaran p ON p.order_id=o.order_id $whereSql";

$sum = db_one($conn, "SELECT COUNT(*) AS c, COALESCE(SUM(o.total_harga),0) AS s, COALESCE(SUM(CASE WHEN o.status_order='selesai' THEN o.total_harga ELSE 0 END),0) AS selesai $from", $types, $params) ?: ['c' => 0, 's' => 0, 'selesai' => 0];
$perPage = 20; $page = page_param();
$total = (int)$sum['c']; $pages = max(1, (int)ceil($total / $perPage)); $page = min($page, $pages); $offset = ($page - 1) * $perPage;
$rows = db_all($conn, "SELECT o.order_id,o.tanggal_order,o.status_order,o.total_harga,o.metode_pengambilan,t.nama_toko,u.nama AS pelanggan,p.metode_pembayaran,p.status_pembayaran $from ORDER BY o.order_id DESC LIMIT $perPage OFFSET $offset", $types, $params);
$tokoList = db_all($conn, 'SELECT toko_id,nama_toko FROM tokos ORDER BY nama_toko');

$filterQuery = ['q' => $q, 'status' => $status, 'bayar' => $bayar, 'toko_id' => $tokoId ?: '', 'dari' => $dari, 'sampai' => $sampai];
$pageTitle = 'Pesanan'; $active = 'orders';
require __DIR__ . '/_layout_top.php';
?>
<div class="pd-page-hero mb-4"><div class="pd-eyebrow">Monitoring</div><h1 class="h3 pd-section-title mb-1">Semua pesanan</h1><p class="pd-muted mb-0">Pantau transaksi di seluruh toko.</p></div>

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="pd-stat"><div class="pd-muted small">Pesanan (sesuai filter)</div><strong><?= number_format($total,0,',','.') ?></strong></div></div>
  <div class="col-md-4"><div class="pd-stat"><div class="pd-muted small">Nilai seluruh pesanan</div><strong><?= rupiah($sum['s']) ?></strong></div></div>
  <div class="col-md-4"><div class="pd-stat"><div class="pd-muted small">Omzet (hanya yang selesai)</div><strong style="color:#15945f"><?= rupiah($sum['selesai']) ?></strong></div></div>
</div>

<div class="pd-card mb-4"><div class="card-body">
  <form method="get" class="row g-2">
    <div class="col-md-4"><input class="form-control pd-input" name="q" value="<?= e($q) ?>" placeholder="No. pesanan, pelanggan, atau toko"></div>
    <div class="col-6 col-md-2"><select name="status" class="form-select pd-input"><option value="">Semua status</option>
      <?php foreach (['diterima','diproses','selesai','dibatalkan'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-3"><select name="bayar" class="form-select pd-input"><option value="">Semua pembayaran</option>
      <?php foreach (['belum_bayar' => 'Belum bayar', 'menunggu_verifikasi' => 'Menunggu verifikasi', 'lunas' => 'Lunas'] as $k => $v): ?><option value="<?= $k ?>" <?= $bayar === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><select name="toko_id" class="form-select pd-input"><option value="">Semua toko</option>
      <?php foreach ($tokoList as $t): ?><option value="<?= $t['toko_id'] ?>" <?= $tokoId === (int)$t['toko_id'] ? 'selected' : '' ?>><?= e($t['nama_toko']) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-3"><div class="input-group"><span class="input-group-text">Dari</span><input type="date" name="dari" class="form-control pd-input" value="<?= e($dari) ?>"></div></div>
    <div class="col-6 col-md-3"><div class="input-group"><span class="input-group-text">Sampai</span><input type="date" name="sampai" class="form-control pd-input" value="<?= e($sampai) ?>"></div></div>
    <div class="col-md-6 d-flex gap-2"><button class="pd-btn pd-btn-primary flex-grow-1">Terapkan filter</button><a href="orders.php" class="pd-btn pd-btn-soft text-decoration-none">Reset</a></div>
  </form>
</div></div>

<div class="pd-card"><div class="card-body">
  <div class="table-responsive"><table class="table pd-table adm-table"><thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Toko</th><th>Total</th><th>Status</th><th>Pembayaran</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $o): ?>
    <tr><td><span class="fw-bold">#<?= $o['order_id'] ?></span><br><small class="pd-muted"><?= e(tgl_waktu($o['tanggal_order'])) ?></small></td>
    <td><?= e($o['pelanggan']) ?><br><small class="pd-muted"><?= e($o['metode_pengambilan']) ?></small></td>
    <td><?= e($o['nama_toko']) ?></td><td class="fw-semibold"><?= rupiah($o['total_harga']) ?></td>
    <td><?= pill_order($o['status_order']) ?></td>
    <td><?= pill_bayar($o['status_pembayaran']) ?><br><small class="pd-muted"><?= e($o['metode_pembayaran'] ?? '') ?></small></td>
    <td class="text-end"><a class="pd-btn pd-btn-soft text-decoration-none btn-sm" href="order_detail.php?id=<?= $o['order_id'] ?>">Detail</a></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center pd-muted py-5">Tidak ada pesanan yang cocok.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?= pagination_html($page, $pages, $filterQuery) ?>
</div></div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
