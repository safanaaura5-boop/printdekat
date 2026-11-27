<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Tujuan dashboard berdasarkan role (admin / penjual / pelanggan).
function dashboardUntukRole(string $role): string
{
    if ($role === 'admin') return 'admin/dashboard.php';
    if ($role === 'penjual') return 'penjual/dashboard.php';
    return 'pelanggan/dashboard.php';
}

if (isset($_SESSION['user_id'])) {
    header('Location: ' . dashboardUntukRole((string)($_SESSION['role'] ?? '')));
    exit;
}

/**
 * CAPTCHA matematika berbasis session.
 * Jawaban tidak dikirim ke browser dan setiap percobaan hanya dapat digunakan sekali.
 */
function buatCaptcha(): void
{
    $angka1 = random_int(2, 9);
    $angka2 = random_int(2, 9);
    $operator = random_int(0, 1) === 1 ? '+' : '-';

    // Hindari hasil pengurangan negatif.
    if ($operator === '-' && $angka2 > $angka1) {
        [$angka1, $angka2] = [$angka2, $angka1];
    }

    $_SESSION['captcha_jawaban'] = (string)($operator === '+' ? $angka1 + $angka2 : $angka1 - $angka2);
    $_SESSION['captcha_waktu'] = time();
    $_SESSION['captcha_pertanyaan'] = $angka1 . ' ' . $operator . ' ' . $angka2;
}

if (empty($_SESSION['captcha_jawaban']) || empty($_SESSION['captcha_waktu'])) {
    buatCaptcha();
}

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $captchaInput = trim($_POST['captcha'] ?? '');
    $csrfInput = $_POST['csrf_token'] ?? '';
    $emailValue = $email;

    $csrfValid = is_string($csrfInput) && hash_equals($_SESSION['login_csrf'], $csrfInput);
    $captchaBelumKedaluwarsa = isset($_SESSION['captcha_waktu'])
        && (time() - (int)$_SESSION['captcha_waktu']) <= 300;
    $captchaValid = $csrfValid
        && $captchaBelumKedaluwarsa
        && isset($_SESSION['captcha_jawaban'])
        && ctype_digit($captchaInput)
        && hash_equals((string)$_SESSION['captcha_jawaban'], $captchaInput);

    // CAPTCHA selalu dihapus setelah percobaan agar tidak dapat dipakai ulang.
    unset($_SESSION['captcha_jawaban'], $_SESSION['captcha_waktu'], $_SESSION['captcha_pertanyaan']);

    if (!$csrfValid) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } elseif (!$captchaValid) {
        $error = 'CAPTCHA salah atau sudah kedaluwarsa. Silakan coba kembali.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM users WHERE email = ? LIMIT 1');

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
        } else {
            $user = null;
        }

        if ($user && password_verify($password, $user['password'])) {
            // Akun yang dinonaktifkan admin tidak boleh login (status_akun = 0).
            if ((int)($user['status_akun'] ?? 1) !== 1) {
                $error = 'Akun Anda dinonaktifkan. Silakan hubungi admin PrintDekat.';
                $user = null;
            }
        }

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['keranjang'] = $_SESSION['keranjang'] ?? [];

            unset($_SESSION['captcha_jawaban'], $_SESSION['captcha_waktu'], $_SESSION['captcha_pertanyaan']);
            header('Location: ' . dashboardUntukRole((string)$user['role']));
            exit;
        }

        if ($error === '') $error = 'Email atau password salah.';
    }

    // Tantangan baru untuk setiap percobaan login.
    buatCaptcha();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - PrintDekat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/app.css">
    <style>
        body {
            min-height: 100vh;
            background: radial-gradient(circle at 10% 0%, rgba(99,91,255,.10), transparent 32%),
                        radial-gradient(circle at 90% 10%, rgba(139,92,246,.10), transparent 30%), #f5f7fb;
        }
        .login-card { border: 1px solid #edf0f6; border-radius: 22px; }
        .brand { color: #635bff; letter-spacing: -.04em; }
        .form-control { min-height: 46px; border-radius: 11px; }
        .btn-login { min-height: 47px; border: 0; border-radius: 11px; background: linear-gradient(135deg,#635bff,#8b5cf6); }
        .captcha-box { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:13px 15px; background:#f4f2ff; border:1px dashed #aaa3ff; border-radius:12px; }
        .captcha-question { color:#5148ce; font-size:1.15rem; font-weight:800; letter-spacing:.08em; }
        .captcha-note { color:#777f90; font-size:.82rem; }
    </style>
<link rel="stylesheet" href="assets/mobile.css"></head>
<body class="d-flex align-items-center py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-6 col-lg-4">
            <div class="card login-card shadow-sm p-4 p-md-4">
                <div class="text-center mb-4">
                    <h2 class="fw-bold brand mb-1">PrintDekat</h2>
                    <p class="text-secondary mb-0">Masuk ke akun Anda</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>"
                               required autocomplete="username" placeholder="nama@email.com">
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <input type="password" id="password" name="password" class="form-control"
                               required autocomplete="current-password" placeholder="Masukkan password">
                    </div>

                    <div class="mb-3">
                        <label for="captcha" class="form-label fw-semibold">Verifikasi CAPTCHA</label>
                        <div class="captcha-box mb-2">
                            <span class="captcha-note">Berapa hasil dari</span>
                            <span class="captcha-question"><?= htmlspecialchars($_SESSION['captcha_pertanyaan'], ENT_QUOTES, 'UTF-8') ?> = ?</span>
                        </div>
                        <input type="number" id="captcha" name="captcha" class="form-control"
                               required min="0" step="1" inputmode="numeric"
                               autocomplete="off" placeholder="Masukkan hasil perhitungan">
                        <div class="captcha-note mt-2">CAPTCHA berlaku selama 5 menit dan berubah setiap kali Anda mencoba masuk.</div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-login w-100 fw-semibold">Masuk</button>
                </form>

                <p class="text-center mt-3 mb-0 text-secondary">Belum punya akun? <a href="register.php" class="fw-semibold text-decoration-none">Daftar</a></p>
            </div>
            <p class="text-center text-secondary small mt-3 mb-0">© <?= date('Y') ?> PrintDekat</p>
        </div>
    </div>
</div>
<script src="assets/mobile.js"></script></body>
</html>
