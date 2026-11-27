<?php
session_start();
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../lib/notifications.php';
if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='pelanggan'){header('Location: ../login.php');exit;}
$userId=(int)$_SESSION['user_id'];
$hasNotificationsTable=notificationsTableExists($conn);

if($hasNotificationsTable && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['notification_id'])){
    $id=(int)$_POST['notification_id'];
    $stmt=mysqli_prepare($conn,'UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?');
    mysqli_stmt_bind_param($stmt,'ii',$id,$userId); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
    header('Location: notifikasi.php'); exit;
}
if($hasNotificationsTable && isset($_GET['read_all'])){
    $stmt=mysqli_prepare($conn,'UPDATE notifications SET is_read=1 WHERE user_id=?');
    mysqli_stmt_bind_param($stmt,'i',$userId); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
    header('Location: notifikasi.php'); exit;
}
$notifications=[];
if($hasNotificationsTable){
    $stmt=mysqli_prepare($conn,'SELECT notification_id,type,title,message,order_id,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC, notification_id DESC LIMIT 100');
    mysqli_stmt_bind_param($stmt,'i',$userId); mysqli_stmt_execute($stmt);
    $result=mysqli_stmt_get_result($stmt); while($row=mysqli_fetch_assoc($result)) $notifications[]=$row;
    mysqli_stmt_close($stmt);
}
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function iconFor($type){return ['payment_uploaded'=>'fa-file-arrow-up','payment_verified'=>'fa-circle-check','payment_rejected'=>'fa-circle-xmark','order_status'=>'fa-truck-fast','new_order'=>'fa-bag-shopping','review_new'=>'fa-star'][$type]??'fa-bell';}
function iconTone($type){return ['payment_verified'=>'green','payment_rejected'=>'red','payment_uploaded'=>'orange','order_status'=>'purple','new_order'=>'blue','review_new'=>'yellow'][$type]??'blue';}
function timeLabel($datetime){$ts=strtotime($datetime); if(!$ts)return $datetime; $diff=time()-$ts; if($diff<60)return 'Baru saja'; if($diff<3600)return floor($diff/60).' menit lalu'; if($diff<86400)return floor($diff/3600).' jam lalu'; if($diff<604800)return floor($diff/86400).' hari lalu'; return date('d M Y, H:i',$ts);}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Notifikasi — PrintDekat</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/app.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="../assets/mobile.css"></head><body>
<nav class="navbar pd-nav"><div class="container pd-wrap py-3"><div class="d-flex align-items-center justify-content-between w-100 gap-3"><a class="pd-brand fs-4" href="dashboard.php"><i class="fa-solid fa-print me-2"></i>PrintDekat</a><div class="d-flex gap-2"><a class="pd-btn pd-btn-soft text-decoration-none" href="dashboard.php"><i class="fa-solid fa-arrow-left me-1"></i><span class="nav-label">Dashboard</span></a><?php if($hasNotificationsTable && count($notifications)): ?><a class="pd-btn pd-btn-soft text-decoration-none" href="notifikasi.php?read_all=1"><i class="fa-solid fa-check-double me-1"></i><span class="nav-label">Tandai semua dibaca</span></a><?php endif;?></div></div></div></nav>
<main class="container pd-wrap py-4 py-md-5" style="max-width:900px">
<section class="pd-page-hero mb-4"><div class="pd-eyebrow">Pusat informasi</div><div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3"><div><h1 class="pd-section-title display-6 mb-2">Notifikasi</h1><p class="pd-muted mb-0">Semua update pesanan dan pembayaranmu ada di sini.</p></div><div class="pd-hero-chip"><i class="fa-regular fa-bell"></i><span><?=count($notifications)?> pemberitahuan</span></div></div></section>
<?php if(!$hasNotificationsTable): ?><div class="pd-setup-card"><div class="pd-icon orange"><i class="fa-solid fa-database"></i></div><div><h2 class="h5 fw-bold mb-2">Notifikasi belum diaktifkan</h2><p class="pd-muted mb-3">Tabel notifikasi belum dibuat di database. Jalankan <strong>migration_notifikasi.sql</strong> melalui phpMyAdmin agar notifikasi dapat disimpan dan ditampilkan.</p><div class="pd-code">printdekat/migration_notifikasi.sql</div></div></div>
<?php elseif(!$notifications): ?><div class="pd-empty pd-card"><div class="pd-empty-icon"><i class="fa-regular fa-bell-slash"></i></div><h2 class="h5 fw-bold">Belum ada notifikasi</h2><p class="pd-muted mb-0">Kami akan memberi tahu kamu saat ada pembayaran atau perubahan pesanan.</p></div>
<?php else: foreach($notifications as $n): ?><article class="pd-notif mb-3 <?=((int)$n['is_read']===0?'unread':'')?>"><div class="d-flex gap-3"><div class="pd-notif-icon <?=e(iconTone($n['type']))?>"><i class="fa-solid <?=e(iconFor($n['type']))?>"></i></div><div class="flex-grow-1 min-w-0"><div class="d-flex justify-content-between gap-3 align-items-start"><div><h2 class="h6 fw-bold mb-1"><?=e($n['title'])?> <?php if(!(int)$n['is_read']): ?><span class="pd-unread-dot"></span><?php endif;?></h2><div class="pd-notif-time"><i class="fa-regular fa-clock me-1"></i><?=e(timeLabel($n['created_at']))?></div></div></div><p class="pd-muted mb-3 mt-2"><?=nl2br(e($n['message']))?></p><div class="d-flex flex-wrap gap-2"><?php if($n['order_id']): ?><a class="pd-btn pd-btn-primary text-decoration-none" href="tracking.php?order_id=<?=(int)$n['order_id']?>"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Lihat pesanan</a><?php endif;?><?php if(!(int)$n['is_read']): ?><form method="post"><input type="hidden" name="notification_id" value="<?=(int)$n['notification_id']?>"><button class="pd-btn pd-btn-soft" type="submit"><i class="fa-solid fa-check me-1"></i> Tandai dibaca</button></form><?php endif;?></div></div></div></article><?php endforeach; endif; ?>
<div class="text-center pd-footer mt-5">PrintDekat · Tetap terhubung dengan pesananmu.</div></main><script src="../assets/mobile.js"></script></body></html>
