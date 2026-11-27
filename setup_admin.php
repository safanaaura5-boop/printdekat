<?php
/**
 * Pembuatan akun ADMIN PERTAMA.
 *
 * Cara pakai:
 *  1. Jalankan migration_admin.sql di phpMyAdmin.
 *  2. Ubah KODE_SETUP di bawah menjadi kode rahasia Anda sendiri.
 *  3. Buka http://localhost/printdekat/setup_admin.php, isi form.
 *  4. HAPUS file ini setelah selesai.
 *
 * Halaman ini otomatis terkunci begitu sudah ada satu akun admin.
 */
const KODE_SETUP = 'ganti-kode-ini-2026';

session_start();
require_once __DIR__ . '/config/database.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$pesan = ''; $tipe = 'danger'; $selesai = false; $terkunci = false; $perluMigrasi = false;

try {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role='admin'");
    $row = $r ? mysqli_fetch_assoc($r) : ['c' => 0];
    if ((int)$row['c'] > 0) $terkunci = true;
} catch (Throwable $ex) { $perluMigrasi = true; }

if (empty($_SESSION['setup_csrf'])) $_SESSION['setup_csrf'] = bin2hex(random_bytes(32));

if (!$terkunci && !$perluMigrasi && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['konfirmasi'] ?? ''; $kode = (string)($_POST['kode'] ?? '');
    if (!hash_equals($_SESSION['setup_csrf'], (string)($_POST['csrf_token'] ?? ''))) $pesan = 'Permintaan tidak valid. Muat ulang halaman.';
    elseif (!hash_equals(KODE_SETUP, $kode)) $pesan = 'Kode setup salah.';
    elseif ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $pesan = 'Nama dan email harus valid.';
    elseif (strlen($pw) < 8) $pesan = 'Password minimal 8 karakter.';
    elseif ($pw !== $pw2) $pesan = 'Konfirmasi password tidak cocok.';
    else {
        try {
            $cek = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email=? LIMIT 1');
            mysqli_stmt_bind_param($cek, 's', $email); mysqli_stmt_execute($cek);
            $ada = mysqli_stmt_get_result($cek)->num_rows > 0; mysqli_stmt_close($cek);
            if ($ada) $pesan = 'Email sudah terdaftar sebagai pengguna lain. Gunakan email berbeda.';
            else {
                $hash = password_hash($pw, PASSWORD_DEFAULT); $hp = '';
                $ins = mysqli_prepare($conn, "INSERT INTO users (nama,email,no_hp,password,role) VALUES (?,?,?,?,'admin')");
                mysqli_stmt_bind_param($ins, 'ssss', $nama, $email, $hp, $hash);
                mysqli_stmt_execute($ins); mysqli_stmt_close($ins);
                $selesai = true; $tipe = 'success'; $pesan = 'Admin berhasil dibuat.';
                unset($_SESSION['setup_csrf']);
            }
        } catch (Throwable $ex) { $pesan = 'Gagal menyimpan. Pastikan migration_admin.sql sudah dijalankan.'; }
    }
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Setup Admin - PrintDekat</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{min-height:100vh;background:#f5f7fb}.card{border-radius:22px;border:1px solid #edf0f6}.brand{color:#635bff}.btn-go{background:linear-gradient(135deg,#635bff,#8b5cf6);border:0;border-radius:11px;min-height:47px}.form-control{min-height:46px;border-radius:11px}</style><link rel="stylesheet" href="assets/mobile.css"></head>
<body class="d-flex align-items-center py-5"><div class="container"><div class="row justify-content-center"><div class="col-sm-10 col-md-6 col-lg-4">
<div class="card shadow-sm p-4">
  <div class="text-center mb-3"><h2 class="fw-bold brand mb-1">PrintDekat</h2><p class="text-secondary mb-0">Setup akun admin</p></div>
  <?php if ($terkunci): ?>
    <div class="alert alert-secondary mb-0">Admin sudah ada, halaman ini terkunci. Untuk keamanan, <strong>hapus file <code>setup_admin.php</code></strong> dari server. <a href="login.php">Ke halaman login</a></div>
  <?php elseif ($perluMigrasi): ?>
    <div class="alert alert-warning mb-0">Tabel/kolom admin belum siap. Jalankan <code>migration_admin.sql</code> di phpMyAdmin lebih dulu, lalu muat ulang halaman ini.</div>
  <?php elseif ($selesai): ?>
    <div class="alert alert-success"><?= h($pesan) ?></div>
    <p class="small text-danger fw-semibold">Penting: hapus file <code>setup_admin.php</code> sekarang.</p>
    <a class="btn btn-primary btn-go w-100" href="login.php">Login sebagai admin</a>
  <?php else: ?>
    <?php if ($pesan): ?><div class="alert alert-<?= h($tipe) ?>"><?= h($pesan) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['setup_csrf']) ?>">
      <div class="mb-3"><label class="form-label fw-semibold">Nama</label><input class="form-control" name="nama" value="<?= h($_POST['nama'] ?? '') ?>" required></div>
      <div class="mb-3"><label class="form-label fw-semibold">Email</label><input type="email" class="form-control" name="email" value="<?= h($_POST['email'] ?? '') ?>" required></div>
      <div class="mb-3"><label class="form-label fw-semibold">Password (min. 8 karakter)</label><input type="password" class="form-control" name="password" minlength="8" required autocomplete="new-password"></div>
      <div class="mb-3"><label class="form-label fw-semibold">Ulangi password</label><input type="password" class="form-control" name="konfirmasi" minlength="8" required autocomplete="new-password"></div>
      <div class="mb-3"><label class="form-label fw-semibold">Kode setup</label><input type="password" class="form-control" name="kode" required><div class="form-text">Nilai <code>KODE_SETUP</code> di dalam file setup_admin.php.</div></div>
      <button class="btn btn-primary btn-go w-100 fw-semibold">Buat admin</button>
    </form>
  <?php endif; ?>
</div></div></div></div><script src="assets/mobile.js"></script></body></html>
