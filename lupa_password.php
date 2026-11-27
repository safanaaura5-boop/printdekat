<?php
session_start();
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Kata Sandi - PrintDekat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/theme.css">
    <link rel="stylesheet" href="assets/auth.css">
</head>
<body class="auth-body">
<div class="auth-shell">
    <section class="auth-form-side">
        <div class="auth-form-inner">
            <a href="login.php" class="auth-logo" aria-label="PrintDekat"><img src="assets/logo.svg/gemini-svg.svg" alt="PrintDekat"></a>
            <h1 class="auth-title">Lupa kata sandi?</h1>
            <p class="auth-sub">Pengaturan ulang kata sandi dilakukan oleh admin PrintDekat demi keamanan akun Anda.</p>
            <ol class="ps-3 mb-4" style="font-size:1.05rem;line-height:1.8">
                <li>Hubungi admin PrintDekat dan sebutkan email atau nomor HP akun Anda.</li>
                <li>Admin memverifikasi identitas dan mengatur ulang kata sandi.</li>
                <li>Masuk kembali, lalu segera ganti kata sandi dari halaman profil.</li>
            </ol>
            <a href="login.php" class="btn btn-primary btn-lg w-100 auth-submit"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke halaman masuk</a>
        </div>
    </section>
    <aside class="auth-visual-side">
        <div class="visual-bg" aria-hidden="true"></div>
        <div class="visual-content">
            <span class="visual-badge"><i class="fa-solid fa-location-dot"></i> Toko cetak terdekat dari kampusmu</span>
            <h2 class="visual-slogan">Cetak Cepat Tanpa Antre, Dari Toko Terdekat ke Tanganmu</h2>
            <p class="visual-sub">Unggah file dari mana saja &mdash; HP atau laptop &mdash; tanpa perlu flashdisk.</p>
            <div class="visual-art"><img src="assets/login-hero.svg" alt="Ilustrasi PrintDekat"></div>
        </div>
    </aside>
</div>
</body>
</html>
