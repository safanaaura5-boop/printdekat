<?php
session_start();
require_once __DIR__ . '/config/database.php';

$error = '';
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $role = $_POST['role'] ?? 'pelanggan';

    if (!in_array($role, ['pelanggan', 'penjual'], true)) $role = 'pelanggan';
    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nama dan email harus valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $exists = mysqli_stmt_get_result($stmt)->num_rows > 0;
        mysqli_stmt_close($stmt);

        if ($exists) {
            $error = 'Email sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (nama, email, no_hp, password, role) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssss', $nama, $email, $no_hp, $hash, $role);
            if (mysqli_stmt_execute($stmt)) {
                $sukses = 'Pendaftaran berhasil. Silakan login.';
            } else {
                $error = 'Pendaftaran gagal: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - PrintDekat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/app.css">
<link rel="stylesheet" href="assets/mobile.css"></head>
<body class="bg-light py-5">
<div class="container"><div class="row justify-content-center"><div class="col-md-6 col-lg-5">
<div class="card border-0 shadow-sm p-4">
<h3 class="text-center fw-bold text-primary">Buat Akun PrintDekat</h3>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($sukses): ?><div class="alert alert-success"><?= htmlspecialchars($sukses) ?> <a href="login.php">Login</a></div><?php endif; ?>
<form method="post">
<div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="nama" required></div>
<div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
<div class="mb-3"><label class="form-label">No. HP</label><input class="form-control" name="no_hp"></div>
<div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" minlength="6" required></div>
<div class="mb-3"><label class="form-label">Konfirmasi Password</label><input type="password" class="form-control" name="konfirmasi_password" minlength="6" required></div>
<div class="mb-3"><label class="form-label">Daftar sebagai</label><select class="form-select" name="role"><option value="pelanggan">Pelanggan</option><option value="penjual">Penjual</option></select></div>
<button class="btn btn-primary w-100">Daftar</button>
</form>
<p class="text-center mt-3 mb-0"><a href="login.php">Kembali ke login</a></p>
</div></div></div></div>
<script src="assets/mobile.js"></script></body></html>
