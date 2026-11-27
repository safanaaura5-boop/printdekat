<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/notifications.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelanggan') { header('Location: ../login.php'); exit; }

$order_id = (int)($_GET['order_id'] ?? 0);
$countNotif = unreadNotificationCount($conn, (int)$_SESSION['user_id']);
$error = '';
$success = '';

$stmt = mysqli_prepare($conn, 'SELECT o.order_id,o.total_harga,o.status_order,o.toko_id,t.user_id AS penjual_id,t.nama_toko,p.metode_pembayaran,p.status_pembayaran,p.bukti_pembayaran,p.catatan_verifikasi FROM orders o JOIN tokos t ON t.toko_id=o.toko_id JOIN pembayaran p ON p.order_id=o.order_id WHERE o.order_id=? AND o.pelanggan_id=? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'ii', $order_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$order) { http_response_code(404); die('Pesanan tidak ditemukan.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($order['metode_pembayaran'] !== 'transfer') $error = 'Pesanan ini menggunakan pembayaran tunai.';
    elseif ($order['status_pembayaran'] === 'lunas') $error = 'Pembayaran sudah diverifikasi lunas.';
    elseif ($order['status_order'] === 'dibatalkan') $error = 'Pesanan yang dibatalkan tidak dapat dibayar.';
    elseif (!isset($_FILES['bukti_pembayaran']) || $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_NO_FILE) $error = 'Silakan pilih bukti transfer.';
    else {
        $f = $_FILES['bukti_pembayaran'];
        $allowed = ['jpg','jpeg','png','webp','pdf'];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if ($f['error'] !== UPLOAD_ERR_OK) $error = 'Upload bukti transfer gagal.';
        elseif ($f['size'] > 5 * 1024 * 1024) $error = 'Bukti transfer maksimal 5 MB.';
        elseif (!in_array($ext, $allowed, true)) $error = 'Format bukti harus JPG, JPEG, PNG, WEBP, atau PDF.';
        else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($f['tmp_name']);
            if (!in_array($mime, ['image/jpeg','image/png','image/webp','application/pdf'], true)) $error = 'Jenis file tidak valid.';
        }
        if (!$error) {
            $dir = __DIR__ . '/../uploads/payment';
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) $error = 'Folder upload tidak dapat dibuat.';
            if (!$error) {
                $safe = bin2hex(random_bytes(16)) . '.' . $ext;
                $target = $dir . '/' . $safe;
                if (!move_uploaded_file($f['tmp_name'], $target)) $error = 'Bukti transfer gagal disimpan.';
                else {
                    $relative = 'uploads/payment/' . $safe;
                    mysqli_begin_transaction($conn);
                    try {
                        $stmt = mysqli_prepare($conn, 'UPDATE pembayaran SET status_pembayaran="menunggu_verifikasi", bukti_pembayaran=?, catatan_verifikasi=NULL, diverifikasi_oleh=NULL, tanggal_verifikasi=NULL WHERE order_id=?');
                        mysqli_stmt_bind_param($stmt, 'si', $relative, $order_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        mysqli_commit($conn);
                        $order['status_pembayaran'] = 'menunggu_verifikasi';
                        $order['bukti_pembayaran'] = $relative;
                        $order['catatan_verifikasi'] = null;
                        $success = 'Bukti transfer berhasil dikirim dan sedang menunggu verifikasi penjual.';
                    } catch (Throwable $e) {
                        mysqli_rollback($conn);
                        @unlink($target);
                        $error = 'Bukti transfer gagal diproses.';
                    }
                }
            }
        }
    }
}

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($v){ return 'Rp ' . number_format((float)$v, 0, ',', '.'); }
function paymentLabel($status){ return ['belum_bayar'=>'Belum dibayar','menunggu_verifikasi'=>'Menunggu verifikasi','lunas'=>'Lunas'][$status] ?? ucwords(str_replace('_',' ',$status)); }
function orderLabel($status){ return ['menunggu'=>'Menunggu konfirmasi','diproses'=>'Sedang diproses','selesai'=>'Selesai','dibatalkan'=>'Dibatalkan'][$status] ?? ucwords(str_replace('_',' ',$status)); }
function paymentBadge($status){ return ['belum_bayar'=>'danger','menunggu_verifikasi'=>'warning','lunas'=>'success'][$status] ?? 'secondary'; }
function orderBadge($status){ return ['menunggu'=>'warning','diproses'=>'primary','selesai'=>'success','dibatalkan'=>'danger'][$status] ?? 'secondary'; }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pembayaran #<?= $order_id ?> - PrintDekat</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/app.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:Poppins,sans-serif;background:#f6f8fb;color:#263238}.navbar{background:#fff}.brand{color:#635bff;text-decoration:none;font-weight:800}.page-wrap{max-width:900px}.card-ui{border:1px solid rgba(255,255,255,.8);border-radius:22px;box-shadow:0 14px 40px rgba(31,45,61,.08)}.hero{background:linear-gradient(135deg,#5b52ee,#9b5de5);color:#fff;border-radius:26px;box-shadow:0 22px 55px rgba(99,91,255,.22)}.amount{font-size:clamp(1.7rem,4vw,2.3rem);font-weight:700}.status-badge{font-size:.8rem;padding:.55rem .75rem;border-radius:999px}.upload-zone{border:2px dashed #cbd5e1;border-radius:16px;background:#f8fafc;padding:28px;text-align:center;transition:.2s}.upload-zone:hover{border-color:#0d6efd;background:#f0f6ff}.upload-zone i{font-size:2rem;color:#0d6efd}.file-name{font-size:.9rem;color:#475569}.mini-label{text-transform:uppercase;letter-spacing:.07em;font-size:.72rem;font-weight:700;color:#64748b}.info-row{display:flex;justify-content:space-between;gap:16px;padding:12px 0;border-bottom:1px solid #eef2f7}.info-row:last-child{border-bottom:0}.btn{border-radius:10px;font-weight:600}.alert{border:0;border-radius:14px}.proof-link{background:#f8fafc;border-radius:12px;padding:12px 14px}.footer{color:#94a3b8;font-size:.82rem}
</style>
<link rel="stylesheet" href="../assets/mobile.css"></head>
<body>
<nav class="navbar pd-nav border-bottom sticky-top"><div class="container py-2"><div class="d-flex align-items-center justify-content-between w-100 gap-3"><a class="brand fs-5" href="dashboard.php"><i class="fa-solid fa-print me-2"></i>PrintDekat</a><div class="d-flex gap-2"><a class="btn btn-light border position-relative" href="notifikasi.php"><i class="fa-regular fa-bell"></i><?php if($countNotif>0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?=$countNotif?></span><?php endif; ?></a><a class="btn btn-light border" href="tracking.php?order_id=<?= $order_id ?>"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a></div></div></div></nav>
<main class="container page-wrap py-4 py-md-5">
<section class="hero p-4 p-md-5 mb-4"><div class="d-flex flex-column flex-md-row justify-content-between gap-4 align-items-md-center"><div><div class="small opacity-75 mb-1">Pembayaran pesanan</div><h1 class="h3 fw-bold mb-2">Pesanan #<?= $order_id ?></h1><div class="opacity-75"><i class="fa-solid fa-store me-1"></i><?= e($order['nama_toko']) ?></div></div><div class="text-md-end"><div class="small opacity-75">Total yang harus dibayar</div><div class="amount"><?= rupiah($order['total_harga']) ?></div></div></div></section>
<?php if($success): ?><div class="alert alert-success d-flex gap-3 align-items-start"><i class="fa-solid fa-circle-check mt-1"></i><div><?= e($success) ?></div></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger d-flex gap-3 align-items-start"><i class="fa-solid fa-circle-exclamation mt-1"></i><div><?= e($error) ?></div></div><?php endif; ?>
<div class="row g-4">
<div class="col-lg-7">
<div class="card card-ui mb-4"><div class="card-body p-4"><div class="d-flex justify-content-between align-items-center gap-3 mb-3"><h2 class="h5 fw-bold mb-0">Status pembayaran</h2><span class="badge text-bg-<?= paymentBadge($order['status_pembayaran']) ?> status-badge"><?= e(paymentLabel($order['status_pembayaran'])) ?></span></div>
<div class="info-row"><span class="text-muted">Metode pembayaran</span><strong><?= $order['metode_pembayaran']==='transfer' ? 'Transfer' : 'Tunai' ?></strong></div>
<div class="info-row"><span class="text-muted">Status pesanan</span><span class="badge text-bg-<?= orderBadge($order['status_order']) ?>"><?= e(orderLabel($order['status_order'])) ?></span></div>
<?php if($order['catatan_verifikasi']): ?><div class="alert alert-warning mt-3 mb-0"><div class="fw-semibold mb-1"><i class="fa-solid fa-comment-dots me-1"></i> Catatan penjual</div><?= nl2br(e($order['catatan_verifikasi'])) ?></div><?php endif; ?>
</div></div>
<?php if($order['bukti_pembayaran']): ?><div class="card card-ui mb-4"><div class="card-body p-4"><div class="mini-label mb-2">Bukti yang dikirim</div><div class="proof-link d-flex align-items-center justify-content-between gap-3"><div class="d-flex align-items-center gap-3"><div class="rounded-circle bg-white border p-2"><i class="fa-regular fa-file-lines text-primary"></i></div><div><div class="fw-semibold">Bukti transfer</div><small class="text-muted">File tersimpan di pesanan ini</small></div></div><a class="btn btn-outline-primary btn-sm" target="_blank" href="../<?= e($order['bukti_pembayaran']) ?>">Lihat</a></div></div></div><?php endif; ?>
</div>
<div class="col-lg-5">
<?php if($order['metode_pembayaran']==='transfer' && $order['status_pembayaran']!=='lunas' && $order['status_order']!=='dibatalkan'): ?>
<div class="card card-ui"><div class="card-body p-4"><h2 class="h5 fw-bold mb-2">Kirim bukti transfer</h2><p class="text-muted small mb-4">Pastikan bukti terlihat jelas agar penjual dapat memverifikasinya.</p><form method="post" enctype="multipart/form-data"><label for="bukti" class="upload-zone d-block mb-3"><i class="fa-solid fa-cloud-arrow-up mb-2"></i><div class="fw-semibold">Pilih file bukti transfer</div><div class="file-name mt-1" id="fileName">JPG, PNG, WEBP, atau PDF · maksimal 5 MB</div></label><input id="bukti" type="file" name="bukti_pembayaran" class="d-none" accept="image/jpeg,image/png,image/webp,application/pdf" required><button class="btn btn-primary w-100 py-2"><i class="fa-solid fa-paper-plane me-1"></i> Kirim untuk Verifikasi</button></form><div class="small text-muted mt-3"><i class="fa-solid fa-shield-halved me-1"></i> Pembayaran dianggap lunas setelah diverifikasi penjual.</div></div></div>
<?php elseif($order['status_pembayaran']==='lunas'): ?><div class="card card-ui"><div class="card-body p-4 text-center"><div class="rounded-circle bg-success-subtle d-inline-flex p-3 mb-3"><i class="fa-solid fa-check text-success fs-4"></i></div><h2 class="h5 fw-bold">Pembayaran sudah lunas</h2><p class="text-muted small mb-0">Pembayaran pesanan ini telah diverifikasi.</p></div></div>
<?php elseif($order['status_order']==='dibatalkan'): ?><div class="card card-ui"><div class="card-body p-4 text-center"><div class="rounded-circle bg-danger-subtle d-inline-flex p-3 mb-3"><i class="fa-solid fa-ban text-danger fs-4"></i></div><h2 class="h5 fw-bold">Pesanan dibatalkan</h2><p class="text-muted small mb-0">Pembayaran tidak dapat dilakukan untuk pesanan yang dibatalkan.</p></div></div>
<?php else: ?><div class="card card-ui"><div class="card-body p-4 text-center"><div class="rounded-circle bg-warning-subtle d-inline-flex p-3 mb-3"><i class="fa-solid fa-hourglass-half text-warning fs-4"></i></div><h2 class="h5 fw-bold">Menunggu verifikasi</h2><p class="text-muted small mb-0">Bukti transfer sudah diterima dan sedang diperiksa penjual.</p></div></div><?php endif; ?>
</div></div>
<div class="text-center footer mt-5">PrintDekat · Pembayaran aman melalui proses verifikasi penjual</div>
</main>
<script>document.getElementById('bukti')?.addEventListener('change',function(){document.getElementById('fileName').textContent=this.files[0]?this.files[0].name:'JPG, PNG, WEBP, atau PDF · maksimal 5 MB';});</script>
<script src="../assets/mobile.js"></script></body></html>
