<?php
session_start();
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelanggan') { header('Location: ../login.php'); exit; }

$cart = $_SESSION['keranjang'] ?? [];
if (isset($_GET['hapus'])) { $id=(int)$_GET['hapus']; unset($cart[$id]); $_SESSION['keranjang']=$cart; if (!$cart){unset($_SESSION['keranjang_toko_id'],$_SESSION['nama_toko']);} header('Location: keranjang.php'); exit; }
if (isset($_GET['kosongkan'])) { unset($_SESSION['keranjang'],$_SESSION['keranjang_toko_id'],$_SESSION['nama_toko']); header('Location: keranjang.php'); exit; }

$items=[]; $subtotal=0;
foreach ($cart as $id=>$item) {
    $id=(int)$id; $qty=max(1,(int)($item['jumlah']??1));
    $stmt=mysqli_prepare($conn,'SELECT produk_id,nama_produk,harga_dasar,toko_id FROM produks WHERE produk_id=? LIMIT 1'); mysqli_stmt_bind_param($stmt,'i',$id); mysqli_stmt_execute($stmt); $p=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
    if (!$p) { unset($cart[$id]); continue; }
    $sub=(float)$p['harga_dasar']*$qty; $items[]=['produk_id'=>$id,'nama_produk'=>$p['nama_produk'],'harga_dasar'=>$p['harga_dasar'],'jumlah'=>$qty,'subtotal'=>$sub]; $subtotal += $sub;
    $cart[$id]=['produk_id'=>$id,'jumlah'=>$qty];
}
$_SESSION['keranjang']=$cart;
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Keranjang - PrintDekat</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/app.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><link rel="stylesheet" href="../assets/mobile.css"></head>
<body><nav class="navbar pd-nav"><div class="container pd-wrap py-2"><div class="d-flex justify-content-between align-items-center w-100"><a class="pd-brand fs-5" href="dashboard.php"><i class="fa-solid fa-print me-2"></i>PrintDekat</a><a class="pd-btn pd-btn-soft text-decoration-none" href="dashboard.php"><i class="fa-solid fa-arrow-left me-1"></i>Belanja lagi</a></div></div></nav>
<main class="container pd-wrap py-4 py-md-5"><div class="d-flex align-items-end justify-content-between mb-3"><div><div class="small text-uppercase fw-bold" style="color:#635bff;letter-spacing:.08em">Checkout</div><h1 class="pd-section-title h2 mb-1">Keranjangmu</h1><p class="pd-muted mb-0">Periksa layanan sebelum lanjut ke pembayaran.</p></div></div><div class="pd-card"><div class="card-body">
<?php if (!$items): ?><div class="alert alert-info">Keranjang masih kosong.</div><a href="dashboard.php" class="btn btn-primary">Cari Toko</a><?php else: ?>
<p>Toko: <strong><?=e($_SESSION['nama_toko'] ?? '-')?></strong></p><div class="table-responsive"><table class="table pd-table align-middle"><thead><tr><th>Layanan</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead><tbody>
<?php foreach($items as $item): ?><tr><td><?=e($item['nama_produk'])?></td><td>Rp <?=number_format($item['harga_dasar'],0,',','.')?></td><td><?=$item['jumlah']?></td><td>Rp <?=number_format($item['subtotal'],0,',','.')?></td><td><a class="btn btn-sm btn-outline-danger" href="?hapus=<?=$item['produk_id']?>">Hapus</a></td></tr><?php endforeach; ?>
<tr class="fw-bold"><td colspan="3" class="text-end">Subtotal</td><td>Rp <?=number_format($subtotal,0,',','.')?></td><td></td></tr></tbody></table></div>
<div class="d-flex justify-content-between"><a href="?kosongkan=1" class="btn btn-outline-danger">Kosongkan</a><a href="checkout.php" class="pd-btn pd-btn-primary">Lanjut Checkout <i class="fa-solid fa-arrow-right ms-1"></i></a></div>
<?php endif; ?></div></div><div class="text-center pd-footer mt-5">PrintDekat · Pesananmu, lebih praktis.</div></main><script src="../assets/mobile.js"></script></body></html>
