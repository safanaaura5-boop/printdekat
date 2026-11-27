<?php
require_once __DIR__ . '/_bootstrap.php';

// Moderasi: hapus ulasan yang melanggar (spam / kata kasar).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash('danger', 'Sesi formulir tidak valid. Muat ulang halaman.'); redirect_self('ulasan.php'); }
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $uid = (int)($_POST['ulasan_id'] ?? 0);
        $u = db_one($conn, 'SELECT ulasan_id, order_id, toko_id, rating FROM ulasans WHERE ulasan_id=? LIMIT 1', 'i', [$uid]);
        if (!$u) flash('danger', 'Ulasan tidak ditemukan.');
        elseif (db_exec($conn, 'DELETE FROM ulasans WHERE ulasan_id=?', 'i', [$uid]) > 0) {
            log_admin($conn, $ADMIN_ID, 'hapus_ulasan', 'ulasan', $uid, 'Pesanan #' . $u['order_id'] . ', rating ' . $u['rating']);
            flash('success', 'Ulasan untuk pesanan #' . $u['order_id'] . ' dihapus.');
        } else flash('danger', 'Gagal menghapus ulasan.');
    }
    redirect_self('ulasan.php');
}

$tokoId = (int)($_GET['toko_id'] ?? 0);
$rating = (int)($_GET['rating'] ?? 0);
$where = []; $types = ''; $params = [];
if ($tokoId > 0) { $where[] = 'ul.toko_id=?'; $types .= 'i'; $params[] = $tokoId; }
if ($rating >= 1 && $rating <= 5) { $where[] = 'ul.rating=?'; $types .= 'i'; $params[] = $rating; } else $rating = 0;
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 15; $page = page_param();
$total = (int)(db_one($conn, "SELECT COUNT(*) AS c FROM ulasans ul $whereSql", $types, $params)['c'] ?? 0);
$pages = max(1, (int)ceil($total / $perPage)); $page = min($page, $pages); $offset = ($page - 1) * $perPage;
$rows = db_all($conn, "SELECT ul.ulasan_id,ul.order_id,ul.rating,ul.komentar,t.nama_toko,u.nama AS pelanggan
    FROM ulasans ul JOIN tokos t ON t.toko_id=ul.toko_id JOIN orders o ON o.order_id=ul.order_id JOIN users u ON u.user_id=o.pelanggan_id
    $whereSql ORDER BY ul.ulasan_id DESC LIMIT $perPage OFFSET $offset", $types, $params);
$tokoList = db_all($conn, 'SELECT toko_id,nama_toko FROM tokos ORDER BY nama_toko');

$pageTitle = 'Ulasan'; $active = 'ulasan';
require __DIR__ . '/_layout_top.php';
?>
<div class="pd-page-hero mb-4"><div class="pd-eyebrow">Moderasi</div><h1 class="h3 pd-section-title mb-1">Ulasan pelanggan</h1><p class="pd-muted mb-0"><?= number_format($total,0,',','.') ?> ulasan</p></div>

<div class="pd-card mb-4"><div class="card-body">
  <form method="get" class="row g-2">
    <div class="col-md-6"><select name="toko_id" class="form-select pd-input"><option value="">Semua toko</option>
      <?php foreach ($tokoList as $t): ?><option value="<?= $t['toko_id'] ?>" <?= $tokoId === (int)$t['toko_id'] ? 'selected' : '' ?>><?= e($t['nama_toko']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><select name="rating" class="form-select pd-input"><option value="">Semua rating</option>
      <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?> bintang</option><?php endfor; ?></select></div>
    <div class="col-md-3 d-flex gap-2"><button class="pd-btn pd-btn-primary flex-grow-1">Terapkan</button><a href="ulasan.php" class="pd-btn pd-btn-soft text-decoration-none">Reset</a></div>
  </form>
</div></div>

<?php foreach ($rows as $r): ?>
  <div class="pd-card mb-3"><div class="card-body d-flex flex-column flex-md-row gap-3 justify-content-between">
    <div class="min-w-0">
      <div style="color:#f6b73c"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></div>
      <p class="mb-1"><?= e($r['komentar'] ?: 'Tidak ada komentar.') ?></p>
      <small class="pd-muted"><?= e($r['pelanggan']) ?> · <?= e($r['nama_toko']) ?> · <a href="order_detail.php?id=<?= $r['order_id'] ?>" class="text-reset">Pesanan #<?= $r['order_id'] ?></a></small>
    </div>
    <form method="post" onsubmit="return confirm('Hapus ulasan ini secara permanen?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="ulasan_id" value="<?= $r['ulasan_id'] ?>">
      <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash me-1"></i>Hapus</button></form>
  </div></div>
<?php endforeach; if (!$rows): ?>
  <div class="pd-card"><div class="pd-empty"><div class="pd-empty-icon"><i class="fa-regular fa-star"></i></div><p class="pd-muted mb-0">Belum ada ulasan.</p></div></div>
<?php endif; ?>
<div class="mt-4"><?= pagination_html($page, $pages, ['toko_id' => $tokoId ?: '', 'rating' => $rating ?: '']) ?></div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
