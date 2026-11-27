<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/notifications.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penjual') { header('Location: ../login.php'); exit; }
$order_id=(int)($_GET['order_id']??$_POST['order_id']??0); $error='';
$stmt=mysqli_prepare($conn,'SELECT o.order_id,o.total_harga,o.status_order,o.pelanggan_id,t.nama_toko,p.metode_pembayaran,p.status_pembayaran,p.bukti_pembayaran,p.catatan_verifikasi FROM orders o JOIN tokos t ON t.toko_id=o.toko_id JOIN pembayaran p ON p.order_id=o.order_id WHERE o.order_id=? AND t.user_id=? LIMIT 1'); mysqli_stmt_bind_param($stmt,'ii',$order_id,$_SESSION['user_id']); mysqli_stmt_execute($stmt); $order=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
if(!$order){http_response_code(404);die('Pesanan tidak ditemukan atau bukan milik toko Anda.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $aksi=$_POST['aksi']??''; $catatan=trim($_POST['catatan_verifikasi']??'');
    if($order['metode_pembayaran']!=='transfer') $error='Verifikasi bukti transfer hanya untuk pembayaran transfer.';
    elseif($order['status_pembayaran']!=='menunggu_verifikasi') $error='Status pembayaran saat ini bukan menunggu verifikasi.';
    elseif(!in_array($aksi,['terima','tolak'],true)) $error='Aksi tidak valid.';
    else {
        if($aksi==='terima') $new='lunas'; else $new='belum_bayar';
        $stmt=mysqli_prepare($conn,'UPDATE pembayaran SET status_pembayaran=?, catatan_verifikasi=?, diverifikasi_oleh=?, tanggal_verifikasi=NOW() WHERE order_id=? AND status_pembayaran="menunggu_verifikasi"'); mysqli_stmt_bind_param($stmt,'ssii',$new,$catatan,$_SESSION['user_id'],$order_id); mysqli_stmt_execute($stmt); $changed=mysqli_stmt_affected_rows($stmt); mysqli_stmt_close($stmt);
        if($changed===1){
            if($aksi==='terima'){
                addNotification($conn, (int)$order['pelanggan_id'], 'payment_verified', 'Pembayaran diverifikasi', 'Bukti transfer untuk pesanan #'.$order_id.' telah diterima. Pembayaran ditandai lunas.', $order_id);
            } else {
                $msg='Bukti transfer untuk pesanan #'.$order_id.' ditolak. Silakan periksa catatan penjual dan unggah bukti yang benar.';
                if($catatan!=='') $msg.=' Catatan: '.$catatan;
                addNotification($conn, (int)$order['pelanggan_id'], 'payment_rejected', 'Bukti transfer ditolak', $msg, $order_id);
            }
            header('Location: dashboard.php?payment=verified'); exit;
        } $error='Status pembayaran tidak berubah.';
    }
}
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verifikasi Pembayaran #<?=$order_id?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/app.css"><link rel="stylesheet" href="../assets/mobile.css"></head><body><nav class="navbar pd-nav"><div class="container"><a class="navbar-brand fw-bold" href="dashboard.php">PrintDekat · Penjual</a><a class="btn btn-light btn-sm" href="dashboard.php">Kembali</a></div></nav><div class="container py-4" style="max-width:800px"><div class="card border-0 shadow-sm"><div class="card-body p-4"><h3>Verifikasi Pembayaran #<?=$order_id?></h3><p>Toko: <strong><?=e($order['nama_toko'])?></strong></p><p>Total: <strong>Rp <?=number_format($order['total_harga'],0,',','.')?></strong></p><p>Status: <strong><?=e($order['status_pembayaran'])?></strong></p><?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?><?php if($order['bukti_pembayaran']): ?><div class="mb-3"><a class="btn btn-outline-primary" href="../<?=e($order['bukti_pembayaran'])?>" target="_blank">Lihat Bukti Transfer</a></div><?php else: ?><div class="alert alert-warning">Belum ada bukti transfer.</div><?php endif;?><form method="post"><input type="hidden" name="order_id" value="<?=$order_id?>"><label class="form-label">Catatan verifikasi (opsional)</label><textarea name="catatan_verifikasi" class="form-control" rows="3" maxlength="1000" placeholder="Contoh: Nominal sesuai, transfer terverifikasi."></textarea><div class="d-flex gap-2 mt-3"><button name="aksi" value="tolak" class="btn btn-outline-danger">Tolak / Minta Upload Ulang</button><button name="aksi" value="terima" class="btn btn-success">Terima & Tandai Lunas</button></div></form></div></div></div><script src="../assets/mobile.js"></script></body></html>
