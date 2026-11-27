<?php
require_once __DIR__ . '/_bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$o = db_one($conn, "SELECT o.*, t.nama_toko, t.alamat AS alamat_toko, tu.nama AS pemilik_toko, u.nama AS pelanggan, u.email AS email_pelanggan, u.no_hp AS hp_pelanggan,
    p.metode_pembayaran, p.status_pembayaran, p.bukti_pembayaran, p.catatan_verifikasi, p.tanggal_verifikasi, vu.nama AS verifikator
    FROM orders o JOIN tokos t ON t.toko_id=o.toko_id JOIN users tu ON tu.user_id=t.user_id JOIN users u ON u.user_id=o.pelanggan_id
    LEFT JOIN pembayaran p ON p.order_id=o.order_id LEFT JOIN users vu ON vu.user_id=p.diverifikasi_oleh
    WHERE o.order_id=? LIMIT 1", 'i', [$id]);
if (!$o) { flash('danger', 'Pesanan tidak ditemukan.'); header('Location: orders.php'); exit; }

$items = db_all($conn, 'SELECT pr.nama_produk, pr.harga_dasar, od.jumlah, od.subtotal FROM order_details od JOIN produks pr ON pr.produk_id=od.produk_id WHERE od.order_id=?', 'i', [$id]);
$files = db_all($conn, 'SELECT nama_file_asli, path_file FROM order_files WHERE order_id=? ORDER BY file_id DESC', 'i', [$id]);
$ulasan = db_one($conn, 'SELECT rating, komentar FROM ulasans WHERE order_id=? LIMIT 1', 'i', [$id]);

$pageTitle = 'Pesanan #' . $id; $active = 'orders';
require __DIR__ . '/_layout_top.php';
?>
<a href="orders.php" class="text-decoration-none small fw-semibold"><i class="fa-solid fa-arrow-left me-1"></i>Kembali ke daftar pesanan</a>
<div class="pd-page-hero my-3 d-flex flex-column flex-md-row justify-content-between gap-2 align-items-md-center">
  <div><div class="pd-eyebrow">Detail pesanan</div><h1 class="h3 pd-section-title mb-1">#<?= $id ?> · <?= e($o['nama_toko']) ?></h1><p class="pd-muted mb-0"><?= e(tgl_waktu($o['tanggal_order'])) ?></p></div>
  <div class="d-flex gap-2"><?= pill_order($o['status_order']) ?><?= pill_bayar($o['status_pembayaran']) ?></div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="pd-card mb-4"><div class="card-body">
      <h2 class="h6 fw-bold mb-3">Item pesanan</h2>
      <div class="table-responsive"><table class="table adm-table mb-0"><thead><tr><th>Produk</th><th class="text-end">Harga</th><th class="text-end">Jumlah</th><th class="text-end">Subtotal</th></tr></thead><tbody>
        <?php foreach ($items as $it): ?><tr><td><?= e($it['nama_produk']) ?></td><td class="text-end"><?= rupiah($it['harga_dasar']) ?></td><td class="text-end"><?= (int)$it['jumlah'] ?></td><td class="text-end"><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach; ?>
        <?php if (!$items): ?><tr><td colspan="4" class="text-center pd-muted">Tidak ada rincian item.</td></tr><?php endif; ?>
      </tbody><tfoot>
        <?php if ((float)($o['biaya_pengiriman'] ?? 0) > 0): ?><tr><td colspan="3" class="text-end">Biaya pengiriman</td><td class="text-end"><?= rupiah($o['biaya_pengiriman']) ?></td></tr><?php endif; ?>
        <tr><th colspan="3" class="text-end">Total</th><th class="text-end fs-6"><?= rupiah($o['total_harga']) ?></th></tr></tfoot></table></div>
    </div></div>

    <?php if ($files): ?><div class="pd-card mb-4"><div class="card-body"><h2 class="h6 fw-bold mb-3">File dokumen pelanggan</h2>
      <?php foreach ($files as $f): ?><a class="d-block text-decoration-none mb-1" href="../<?= e($f['path_file']) ?>" target="_blank" rel="noopener"><i class="fa-regular fa-file me-2"></i><?= e($f['nama_file_asli']) ?></a><?php endforeach; ?></div></div><?php endif; ?>

    <?php if ($ulasan): ?><div class="pd-card"><div class="card-body"><h2 class="h6 fw-bold mb-2">Ulasan pelanggan</h2>
      <div style="color:#f6b73c;font-size:1.1rem"><?= str_repeat('★', (int)$ulasan['rating']) . str_repeat('☆', 5 - (int)$ulasan['rating']) ?></div>
      <p class="mb-0"><?= e($ulasan['komentar'] ?: 'Tidak ada komentar.') ?></p></div></div><?php endif; ?>
  </div>

  <div class="col-lg-4">
    <div class="pd-card mb-4"><div class="card-body">
      <h2 class="h6 fw-bold mb-3">Pelanggan</h2>
      <div class="fw-semibold"><?= e($o['pelanggan']) ?></div><div class="small pd-muted"><?= e($o['email_pelanggan']) ?><br><?= e($o['hp_pelanggan'] ?: '-') ?></div>
      <hr><h2 class="h6 fw-bold mb-2">Pengambilan</h2>
      <div class="small"><?= $o['metode_pengambilan'] === 'delivery' ? 'Delivery' : 'Ambil di toko' ?></div>
      <?php if (!empty($o['alamat_pengiriman'])): ?><div class="small pd-muted"><?= e($o['alamat_pengiriman']) ?></div><?php endif; ?>
      <?php if (!empty($o['catatan'])): ?><hr><h2 class="h6 fw-bold mb-2">Catatan</h2><div class="small"><?= nl2br(e($o['catatan'])) ?></div><?php endif; ?>
    </div></div>
    <div class="pd-card mb-4"><div class="card-body">
      <h2 class="h6 fw-bold mb-3">Toko</h2>
      <div class="fw-semibold"><?= e($o['nama_toko']) ?></div><div class="small pd-muted"><?= e($o['alamat_toko']) ?><br>Pemilik: <?= e($o['pemilik_toko']) ?></div>
    </div></div>
    <div class="pd-card"><div class="card-body">
      <h2 class="h6 fw-bold mb-3">Pembayaran</h2>
      <div class="small mb-1">Metode: <strong><?= e(ucfirst($o['metode_pembayaran'] ?? '-')) ?></strong></div>
      <div class="mb-2"><?= pill_bayar($o['status_pembayaran']) ?></div>
      <?php if (!empty($o['bukti_pembayaran'])): ?><a class="btn btn-sm btn-outline-primary mb-2" href="../<?= e($o['bukti_pembayaran']) ?>" target="_blank" rel="noopener"><i class="fa-regular fa-image me-1"></i>Lihat bukti transfer</a><?php endif; ?>
      <?php if (!empty($o['tanggal_verifikasi'])): ?><div class="small pd-muted">Diverifikasi <?= e($o['verifikator'] ?: 'penjual') ?> · <?= e(tgl_waktu($o['tanggal_verifikasi'])) ?></div><?php endif; ?>
      <?php if (!empty($o['catatan_verifikasi'])): ?><div class="small mt-1">Catatan: <?= e($o['catatan_verifikasi']) ?></div><?php endif; ?>
    </div></div>
  </div>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
