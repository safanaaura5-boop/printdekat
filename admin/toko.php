<?php
require_once __DIR__ . '/_bootstrap.php';

$q = trim($_GET['q'] ?? '');
$where = ''; $types = ''; $params = [];
if ($q !== '') { $where = 'WHERE (t.nama_toko LIKE ? OR t.alamat LIKE ? OR u.nama LIKE ? OR u.email LIKE ?)'; $l = '%' . $q . '%'; $types = 'ssss'; $params = [$l, $l, $l, $l]; }

$perPage = 12; $page = page_param();
$total = (int)(db_one($conn, "SELECT COUNT(*) AS c FROM tokos t JOIN users u ON u.user_id=t.user_id $where", $types, $params)['c'] ?? 0);
$pages = max(1, (int)ceil($total / $perPage)); $page = min($page, $pages); $offset = ($page - 1) * $perPage;

$rows = db_all($conn, "SELECT t.toko_id,t.nama_toko,t.alamat,t.foto_toko,t.latitude,t.longitude,u.user_id,u.nama AS pemilik,u.email,u.status_akun,
    (SELECT COUNT(*) FROM produks p WHERE p.toko_id=t.toko_id) AS jml_produk,
    (SELECT COUNT(*) FROM orders o WHERE o.toko_id=t.toko_id) AS jml_order,
    (SELECT COALESCE(SUM(o.total_harga),0) FROM orders o WHERE o.toko_id=t.toko_id AND o.status_order='selesai') AS omzet,
    (SELECT AVG(ul.rating) FROM ulasans ul WHERE ul.toko_id=t.toko_id) AS rating,
    (SELECT COUNT(*) FROM ulasans ul WHERE ul.toko_id=t.toko_id) AS jml_ulasan
    FROM tokos t JOIN users u ON u.user_id=t.user_id $where ORDER BY t.toko_id DESC LIMIT $perPage OFFSET $offset", $types, $params);

$pageTitle = 'Toko'; $active = 'toko';
require __DIR__ . '/_layout_top.php';
?>
<div class="pd-page-hero mb-4"><div class="pd-eyebrow">Monitoring</div><h1 class="h3 pd-section-title mb-1">Toko terdaftar</h1><p class="pd-muted mb-0"><?= number_format($total,0,',','.') ?> toko</p></div>

<div class="pd-card mb-4"><div class="card-body">
  <form method="get" class="d-flex gap-2"><input class="form-control pd-input" name="q" value="<?= e($q) ?>" placeholder="Cari nama toko, alamat, atau pemilik">
    <button class="pd-btn pd-btn-primary">Cari</button><a href="toko.php" class="pd-btn pd-btn-soft text-decoration-none">Reset</a></form>
</div></div>

<div class="row g-4">
<?php foreach ($rows as $t):
    $foto = !empty($t['foto_toko']) ? '../' . $t['foto_toko'] : '../assets/store-placeholder.svg';
    $hasLoc = $t['latitude'] !== null && $t['longitude'] !== null; ?>
  <div class="col-md-6 col-xl-4"><div class="pd-card pd-store-card h-100">
    <div style="height:150px;overflow:hidden;background:#f0efff"><img src="<?= e($foto) ?>" alt="" style="width:100%;height:100%;object-fit:cover" onerror="this.onerror=null;this.src='../assets/store-placeholder.svg'"></div>
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <h2 class="h6 fw-bold mb-1"><?= e($t['nama_toko']) ?></h2>
        <?php if ($t['rating'] !== null): ?><span class="pd-rating"><i class="fa-solid fa-star"></i> <?= number_format((float)$t['rating'], 1) ?> <small>(<?= (int)$t['jml_ulasan'] ?>)</small></span><?php endif; ?>
      </div>
      <p class="pd-muted small mb-2"><i class="fa-solid fa-location-dot me-1"></i><?= e($t['alamat']) ?></p>
      <p class="small mb-3"><i class="fa-regular fa-user me-1"></i><?= e($t['pemilik']) ?> · <span class="pd-muted"><?= e($t['email']) ?></span>
        <?php if ((int)$t['status_akun'] !== 1): ?> <?= pill('Akun nonaktif', '#fff0f0', '#c53d4a') ?><?php endif; ?></p>
      <div class="row g-2 text-center mb-3">
        <div class="col-4"><div class="pd-stat p-2"><strong class="fs-6"><?= (int)$t['jml_produk'] ?></strong><div class="pd-muted" style="font-size:.7rem">Produk</div></div></div>
        <div class="col-4"><div class="pd-stat p-2"><strong class="fs-6"><?= (int)$t['jml_order'] ?></strong><div class="pd-muted" style="font-size:.7rem">Pesanan</div></div></div>
        <div class="col-4"><div class="pd-stat p-2"><strong class="fs-6" style="font-size:.85rem!important"><?= rupiah($t['omzet']) ?></strong><div class="pd-muted" style="font-size:.7rem">Omzet</div></div></div>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a class="pd-btn pd-btn-soft text-decoration-none btn-sm" href="orders.php?toko_id=<?= $t['toko_id'] ?>"><i class="fa-solid fa-receipt me-1"></i>Pesanan</a>
        <a class="pd-btn pd-btn-soft text-decoration-none btn-sm" href="ulasan.php?toko_id=<?= $t['toko_id'] ?>"><i class="fa-solid fa-star me-1"></i>Ulasan</a>
        <?php if ($hasLoc): ?><a class="pd-btn pd-btn-soft text-decoration-none btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= e($t['latitude']) ?>,<?= e($t['longitude']) ?>"><i class="fa-solid fa-map-location-dot me-1"></i>Peta</a>
        <?php else: ?><span class="pd-muted small align-self-center">Lokasi belum diatur</span><?php endif; ?>
      </div>
    </div>
  </div></div>
<?php endforeach; if (!$rows): ?>
  <div class="col-12"><div class="pd-card"><div class="pd-empty"><div class="pd-empty-icon"><i class="fa-solid fa-store"></i></div><p class="pd-muted mb-0">Tidak ada toko yang cocok.</p></div></div></div>
<?php endif; ?>
</div>
<div class="mt-4"><?= pagination_html($page, $pages, ['q' => $q]) ?></div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
