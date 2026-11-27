<?php
session_start();
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../lib/notifications.php';
if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='pelanggan'){header('Location: ../login.php');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: pesanan.php');exit;}
$orderId=(int)($_POST['order_id']??0); $userId=(int)$_SESSION['user_id']; $colCheck=@mysqli_query($conn,"SHOW COLUMNS FROM orders LIKE 'dihapus_pelanggan'"); $hasHistoryColumn=$colCheck && mysqli_num_rows($colCheck)>0; if($colCheck) mysqli_free_result($colCheck); if(!$hasHistoryColumn){header('Location: tracking.php?order_id='.$orderId.'&delete=notallowed');exit;}
$stmt=mysqli_prepare($conn,'SELECT order_id,status_order FROM orders WHERE order_id=? AND pelanggan_id=? LIMIT 1'); mysqli_stmt_bind_param($stmt,'ii',$orderId,$userId); mysqli_stmt_execute($stmt); $order=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
if(!$order){header('Location: pesanan.php?delete=notfound');exit;}
if(!in_array($order['status_order'],['selesai','dibatalkan'],true)){header('Location: tracking.php?order_id='.$orderId.'&delete=notallowed');exit;}
$stmt=mysqli_prepare($conn,'UPDATE orders SET dihapus_pelanggan=1 WHERE order_id=? AND pelanggan_id=?'); mysqli_stmt_bind_param($stmt,'ii',$orderId,$userId); mysqli_stmt_execute($stmt); $ok=mysqli_stmt_affected_rows($stmt)>0; mysqli_stmt_close($stmt);
header('Location: pesanan.php?delete='.($ok?'success':'failed')); exit;
