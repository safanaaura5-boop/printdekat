<?php
// Helper bersama untuk halaman admin dan laporan penjual.

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function tgl_waktu($dt): string {
    if (!$dt) return '-';
    $t = strtotime((string)$dt);
    return $t ? date('d/m/Y H:i', $t) : (string)$dt;
}

/** Ambil banyak baris (prepared statement). */
function db_all(mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [];
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}

/** Ambil satu baris, atau null. */
function db_one(mysqli $conn, string $sql, string $types = '', array $params = []): ?array {
    $rows = db_all($conn, $sql, $types, $params);
    return $rows[0] ?? null;
}

/** Jalankan INSERT/UPDATE/DELETE. Mengembalikan jumlah baris terpengaruh, atau -1 bila gagal. */
function db_exec(mysqli $conn, string $sql, string $types = '', array $params = []): int {
    try {
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return -1;
        if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
        $ok = mysqli_stmt_execute($stmt);
        $affected = $ok ? mysqli_stmt_affected_rows($stmt) : -1;
        mysqli_stmt_close($stmt);
        return $affected;
    } catch (Throwable $ex) {
        return -1;
    }
}

function pill(string $text, string $bg, string $fg): string {
    return '<span class="pd-pill" style="background:' . $bg . ';color:' . $fg . '">' . e($text) . '</span>';
}

function pill_order(?string $s): string {
    $map = [
        'diterima'   => ['Diterima',   '#eaf2ff', '#3977dc'],
        'diproses'   => ['Diproses',   '#fff5e8', '#c77800'],
        'selesai'    => ['Selesai',    '#e9fbf2', '#15945f'],
        'dibatalkan' => ['Dibatalkan', '#fff0f0', '#c53d4a'],
    ];
    $m = $map[$s ?? ''] ?? [$s ?: '-', '#f0f2f6', '#5b6678'];
    return pill($m[0], $m[1], $m[2]);
}

function pill_bayar(?string $s): string {
    $map = [
        'belum_bayar'         => ['Belum bayar',        '#fff0f0', '#c53d4a'],
        'menunggu_verifikasi' => ['Menunggu verifikasi', '#fff5e8', '#c77800'],
        'lunas'               => ['Lunas',              '#e9fbf2', '#15945f'],
    ];
    $m = $map[$s ?? ''] ?? [$s ?: '-', '#f0f2f6', '#5b6678'];
    return pill($m[0], $m[1], $m[2]);
}
