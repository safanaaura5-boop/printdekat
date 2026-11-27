<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/notifications.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelanggan') { header('Location: ../login.php'); exit; }

$cart = $_SESSION['keranjang'] ?? [];
$toko_id = (int)($_SESSION['keranjang_toko_id'] ?? 0);
$error=''; $items=[]; $total=0;

if (!$cart || !$toko_id) { header('Location: keranjang.php'); exit; }

foreach ($cart as $id=>$item) {
    $id=(int)$id; $qty=max(1,(int)($item['jumlah']??1));
    $stmt=mysqli_prepare($conn,'SELECT produk_id,nama_produk,harga_dasar,toko_id FROM produks WHERE produk_id=? AND toko_id=?'); mysqli_stmt_bind_param($stmt,'ii',$id,$toko_id); mysqli_stmt_execute($stmt); $p=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
    if (!$p) { $error='Ada produk di keranjang yang sudah tidak tersedia.'; break; }
    $subtotal=(float)$p['harga_dasar']*$qty; $items[]=['produk_id'=>$id,'nama_produk'=>$p['nama_produk'],'harga_dasar'=>$p['harga_dasar'],'jumlah'=>$qty,'subtotal'=>$subtotal]; $total += $subtotal;
}

if ($_SERVER['REQUEST_METHOD']==='POST' && !$error) {
    $metode_pengambilan=$_POST['metode_pengambilan']??'pickup';
    $metode_bayar=$_POST['metode_pembayaran']??'transfer';
    $alamat=trim($_POST['alamat_pengiriman']??'');
    $catatan=trim($_POST['catatan']??'');
    if (!in_array($metode_pengambilan,['pickup','delivery'],true)) $metode_pengambilan='pickup';
    if (!in_array($metode_bayar,['transfer','tunai'],true)) $metode_bayar='transfer';
    if ($metode_pengambilan==='delivery' && $alamat==='') $error='Alamat pengiriman wajib diisi untuk delivery.';

    $uploaded=[];
    if (!$error && isset($_FILES['file_dokumen']) && $_FILES['file_dokumen']['error']!==UPLOAD_ERR_NO_FILE) {
        $f=$_FILES['file_dokumen'];
        if ($f['error']!==UPLOAD_ERR_OK) $error='Upload file gagal.';
        elseif ($f['size']>10*1024*1024) $error='Ukuran file maksimal 10 MB.';
        else {
            $allowed=['pdf','jpg','jpeg','png','doc','docx']; $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
            if (!in_array($ext,$allowed,true)) $error='Format file harus PDF, JPG, JPEG, PNG, DOC, atau DOCX.';
            else { $dir=__DIR__.'/../uploads'; if(!is_dir($dir)) mkdir($dir,0755,true); $safe=bin2hex(random_bytes(12)).'.'.$ext; if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$safe)) $error='File tidak dapat disimpan.'; else $uploaded=['safe'=>$safe,'original'=>$f['name']]; }
        }
    }

    if (!$error) {
        $sellerStmt=mysqli_prepare($conn,'SELECT user_id,nama_toko FROM tokos WHERE toko_id=? LIMIT 1');
        mysqli_stmt_bind_param($sellerStmt,'i',$toko_id); mysqli_stmt_execute($sellerStmt); $seller=mysqli_fetch_assoc(mysqli_stmt_get_result($sellerStmt)); mysqli_stmt_close($sellerStmt);
        if(!$seller){ $error='Toko tidak ditemukan.'; }
    }

    if (!$error) {
        mysqli_begin_transaction($conn);
        try {
            $ongkir=0.00;
            $stmt=mysqli_prepare($conn,'INSERT INTO orders (pelanggan_id,toko_id,status_order,metode_pengambilan,alamat_pengiriman,biaya_pengiriman,total_harga,catatan) VALUES (?, ?, \'diterima\', ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt,'iissdds',$_SESSION['user_id'],$toko_id,$metode_pengambilan,$alamat,$ongkir,$total,$catatan); mysqli_stmt_execute($stmt); $order_id=mysqli_insert_id($conn); mysqli_stmt_close($stmt);

            $stmt=mysqli_prepare($conn,'INSERT INTO order_details (order_id,produk_id,jumlah,subtotal) VALUES (?,?,?,?)');
            foreach($items as $item){ mysqli_stmt_bind_param($stmt,'iiid',$order_id,$item['produk_id'],$item['jumlah'],$item['subtotal']); mysqli_stmt_execute($stmt); }
            mysqli_stmt_close($stmt);

            if ($uploaded) { $stmt=mysqli_prepare($conn,'INSERT INTO order_files (order_id,nama_file,nama_file_asli,path_file) VALUES (?,?,?,?)'); $path='uploads/'.$uploaded['safe']; mysqli_stmt_bind_param($stmt,'isss',$order_id,$uploaded['safe'],$uploaded['original'],$path); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); }

            $stmt=mysqli_prepare($conn,'INSERT INTO pembayaran (order_id,metode_pembayaran,status_pembayaran) VALUES (?,?,\'belum_bayar\')'); mysqli_stmt_bind_param($stmt,'is',$order_id,$metode_bayar); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            addNotification($conn, (int)$seller['user_id'], 'new_order', 'Pesanan baru masuk', 'Pesanan #'.$order_id.' dari pelanggan baru saja dibuat. Silakan periksa dan proses pesanan.', $order_id);
            unset($_SESSION['keranjang'],$_SESSION['keranjang_toko_id'],$_SESSION['nama_toko']);
            header('Location: tracking.php?order_id='.$order_id.'&success=1'); exit;
        } catch(Throwable $e) {
            mysqli_rollback($conn);
            if ($uploaded && isset($uploaded['safe'])) @unlink(__DIR__.'/../uploads/'.$uploaded['safe']);
            $error='Pesanan gagal dibuat: '.$e->getMessage();
        }
    }
}
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Checkout - PrintDekat</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/mobile.css"></head>
<body class="bg-light"><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="dashboard.php">PrintDekat</a></div></nav>
<div class="container py-4"><div class="row g-4"><div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-body"><h3>Checkout</h3><?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
<label class="form-label mt-2">File yang akan dicetak (opsional)</label><input type="file" name="file_dokumen" class="form-control"><small class="text-muted">Maks. 10 MB: PDF, JPG, PNG, DOC, DOCX.</small>
<label class="form-label mt-3">Metode Pengambilan</label><select name="metode_pengambilan" id="metode_pengambilan" class="form-select"><option value="pickup">Ambil di toko</option><option value="delivery">Diantar</option></select>
<label class="form-label mt-3">Alamat Pengiriman</label><textarea name="alamat_pengiriman" id="alamat" class="form-control" rows="2" placeholder="Isi jika memilih diantar"></textarea>
<label class="form-label mt-3">Metode Pembayaran</label><select name="metode_pembayaran" class="form-select"><option value="transfer">Transfer / QRIS</option><option value="tunai">Tunai / COD</option></select>
<label class="form-label mt-3">Catatan</label><textarea name="catatan" class="form-control" rows="2" placeholder="Catatan pesanan"></textarea>
<div class="d-flex gap-2 mt-4"><a href="keranjang.php" class="btn btn-secondary">Kembali</a><button class="btn btn-primary flex-grow-1">Kirim Pesanan</button></div>
</form></div></div></div>
<div class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body"><h5>Ringkasan</h5><?php foreach($items as $i): ?><div class="d-flex justify-content-between border-bottom py-2"><span><?=e($i['nama_produk'])?> × <?=$i['jumlah']?></span><strong>Rp <?=number_format($i['subtotal'],0,',','.')?></strong></div><?php endforeach; ?><div class="d-flex justify-content-between mt-3 fs-5"><strong>Total</strong><strong class="text-primary">Rp <?=number_format($total,0,',','.')?></strong></div></div></div></div>
</div></div><script src="../assets/mobile.js"></script></body></html>
