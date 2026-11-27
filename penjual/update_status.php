<?php
session_start();
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../lib/notifications.php';
if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='penjual'){header('Location: ../login.php');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: dashboard.php');exit;}
$order_id=(int)($_POST['order_id']??0);
$status=$_POST['status']??'';
$allowed=['diterima','diproses','selesai','dibatalkan'];
if($order_id<1||!in_array($status,$allowed,true)){header('Location: dashboard.php?status=invalid');exit;}

$stmt=mysqli_prepare($conn,'SELECT o.status_order,o.pelanggan_id,t.nama_toko,p.metode_pembayaran,p.status_pembayaran FROM orders o JOIN tokos t ON t.toko_id=o.toko_id LEFT JOIN pembayaran p ON p.order_id=o.order_id WHERE o.order_id=? AND t.user_id=? LIMIT 1');
mysqli_stmt_bind_param($stmt,'ii',$order_id,$_SESSION['user_id']); mysqli_stmt_execute($stmt); $order=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
if(!$order){header('Location: dashboard.php?status=notfound');exit;}

if(in_array($status,['diproses','selesai'],true) && $order['metode_pembayaran']==='transfer' && $order['status_pembayaran']!=='lunas'){
    header('Location: dashboard.php?status=payment_required'); exit;
}

mysqli_begin_transaction($conn);
try{
    $stmt=mysqli_prepare($conn,'UPDATE orders o JOIN tokos t ON t.toko_id=o.toko_id SET o.status_order=? WHERE o.order_id=? AND t.user_id=?');
    mysqli_stmt_bind_param($stmt,'sii',$status,$order_id,$_SESSION['user_id']); mysqli_stmt_execute($stmt);
    if(mysqli_stmt_affected_rows($stmt)!==1){mysqli_stmt_close($stmt);throw new RuntimeException('Pesanan tidak dapat diperbarui.');}
    mysqli_stmt_close($stmt);

    // Untuk tunai/COD, ketika penjual menyelesaikan order berarti pembayaran diterima.
    if($status==='selesai' && $order['metode_pembayaran']==='tunai'){
        $stmt=mysqli_prepare($conn,'UPDATE pembayaran SET status_pembayaran="lunas", diverifikasi_oleh=?, tanggal_verifikasi=NOW() WHERE order_id=? AND status_pembayaran<>"lunas"');
        mysqli_stmt_bind_param($stmt,'ii',$_SESSION['user_id'],$order_id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
    }
    mysqli_commit($conn);
    $labels=['diterima'=>'Diterima','diproses'=>'Sedang diproses','selesai'=>'Selesai','dibatalkan'=>'Dibatalkan'];
    $label=$labels[$status] ?? $status;
    addNotification($conn, (int)$order['pelanggan_id'], 'order_status', 'Status pesanan berubah', 'Pesanan #'.$order_id.' di '.$order['nama_toko'].' sekarang berstatus: '.$label.'.', $order_id);
    header('Location: dashboard.php?status=success'); exit;
}catch(Throwable $e){
    mysqli_rollback($conn);
    header('Location: dashboard.php?status=failed'); exit;
}
