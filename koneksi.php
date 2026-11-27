<?php
// Backward-compatible wrapper. File utama koneksi ada di config/database.php.
require_once __DIR__ . '/config/database.php';
$koneksi = $conn;
