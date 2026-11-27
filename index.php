<?php
session_start();
if (isset($_SESSION['user_id'])) {
    $tujuan = ['admin' => 'admin/dashboard.php', 'penjual' => 'penjual/dashboard.php'];
    header('Location: ' . ($tujuan[$_SESSION['role'] ?? ''] ?? 'pelanggan/dashboard.php'));
} else {
    header('Location: login.php');
}
exit;
