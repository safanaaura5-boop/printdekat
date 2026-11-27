<?php
// Variabel yang diharapkan: $pageTitle (string), $active (string)
$flash = flash_take();
$navItems = [
    'dashboard' => ['dashboard.php', 'fa-gauge-high',    'Dashboard'],
    'users'     => ['users.php',     'fa-users',         'Pengguna'],
    'toko'      => ['toko.php',      'fa-store',         'Toko'],
    'orders'    => ['orders.php',    'fa-receipt',       'Pesanan'],
    'ulasan'    => ['ulasan.php',    'fa-star',          'Ulasan'],
    'logs'      => ['logs.php',      'fa-clock-rotate-left', 'Log'],
];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'Admin') ?> - PrintDekat Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/app.css">
<style>
.adm-link{border-radius:12px;padding:.55rem .85rem;font-weight:600;font-size:.9rem;color:#5b6678;text-decoration:none;white-space:nowrap}
.adm-link:hover{background:#f0efff;color:#493fd0}
.adm-link.active{background:linear-gradient(135deg,#635bff,#8b5cf6);color:#fff;box-shadow:0 8px 18px rgba(99,91,255,.22)}
.adm-badge{background:#1f2937;color:#fff;border-radius:999px;font-size:.68rem;padding:.2rem .55rem;font-weight:700;letter-spacing:.04em;vertical-align:middle}
.adm-table td,.adm-table th{vertical-align:middle}
.adm-scroll{overflow-x:auto}
@media(min-width:992px){.border-lg-0{border:0!important}}
</style>
<link rel="stylesheet" href="../assets/mobile.css"></head>
<body>
<nav class="navbar pd-nav">
  <div class="container pd-wrap py-2">
    <a class="pd-brand fs-5" href="dashboard.php"><i class="fa-solid fa-print me-2"></i>PrintDekat <span class="adm-badge">ADMIN</span></a>
    <button class="btn btn-sm d-lg-none ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#admNav" aria-controls="admNav" aria-expanded="false" aria-label="Buka menu" style="border:1px solid #e1e5ee;border-radius:12px"><i class="fa-solid fa-bars"></i> Menu</button>
    <div class="collapse d-lg-flex flex-column flex-lg-row align-items-lg-center justify-content-lg-between flex-grow-1 gap-2 w-100" id="admNav">
      <div class="d-flex flex-column flex-lg-row gap-1 mx-lg-auto mt-2 mt-lg-0">
        <?php foreach ($navItems as $key => [$href, $icon, $label]): ?>
          <a class="adm-link <?= ($active ?? '') === $key ? 'active' : '' ?>" href="<?= $href ?>"><i class="fa-solid <?= $icon ?> me-1"></i><?= $label ?></a>
        <?php endforeach; ?>
      </div>
      <div class="d-flex align-items-center justify-content-between gap-2 pt-2 pt-lg-0 border-top border-lg-0">
        <span class="pd-muted small"><i class="fa-regular fa-user me-1"></i><?= e($ADMIN['nama']) ?></span>
        <a class="pd-logout-btn btn btn-sm" href="../logout.php"><i class="fa-solid fa-right-from-bracket me-1"></i>Keluar</a>
      </div>
    </div>
  </div>
</nav>
<main class="container pd-wrap py-4 py-md-5">
<?php if ($flash): ?>
  <div class="pd-alert <?= e($flash['type']) ?> mb-4" role="alert">
    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : ($flash['type'] === 'danger' ? 'fa-circle-xmark' : 'fa-triangle-exclamation') ?> mt-1"></i>
    <div><?= $flash['html'] ? $flash['msg'] : e($flash['msg']) ?></div>
  </div>
<?php endif; ?>
