<?php
// Dimuat di awal setiap halaman admin: sesi, koneksi, guard akses, CSRF, flash, log.
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/helpers.php';

// --- Guard: hanya admin aktif. Diverifikasi ulang ke database setiap request. ---
if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
$ADMIN = db_one($conn, 'SELECT * FROM users WHERE user_id=? LIMIT 1', 'i', [(int)$_SESSION['user_id']]);
if (!$ADMIN || $ADMIN['role'] !== 'admin' || (int)($ADMIN['status_akun'] ?? 1) !== 1) {
    header('Location: ../logout.php');
    exit;
}
$ADMIN_ID = (int)$ADMIN['user_id'];

// --- CSRF ---
if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['admin_csrf']) . '">';
}
function csrf_valid(): bool {
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && hash_equals($_SESSION['admin_csrf'], $t);
}

// --- Flash message ---
function flash(string $type, string $msg, bool $html = false): void {
    $_SESSION['admin_flash'] = ['type' => $type, 'msg' => $msg, 'html' => $html];
}
function flash_take(): ?array {
    $f = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $f;
}

/** Redirect kembali ke halaman ini (menjaga filter di query string). */
function redirect_self(string $file): void {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . $file . ($qs !== '' ? '?' . $qs : ''));
    exit;
}

// --- Log aktivitas admin ---
function log_admin(mysqli $conn, int $adminId, string $aksi, ?string $tipe = null, ?int $targetId = null, ?string $ket = null): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        db_exec($conn, 'INSERT INTO admin_logs (admin_id,aksi,target_tipe,target_id,keterangan,ip_address) VALUES (?,?,?,?,?,?)',
            'isssss', [$adminId, $aksi, $tipe, $targetId === null ? null : (string)$targetId, $ket, $ip]);
    } catch (Throwable $ex) { /* log tidak boleh menggagalkan aksi utama */ }
}

// --- Paginasi ---
function page_param(): int { return max(1, (int)($_GET['page'] ?? 1)); }

function pagination_html(int $page, int $pages, array $query): string {
    if ($pages <= 1) return '';
    unset($query['page']);
    $link = function (int $p, string $label, bool $disabled = false, bool $active = false) use ($query) {
        $cls = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
        $href = $disabled ? '#' : '?' . http_build_query(array_merge($query, ['page' => $p]));
        return '<li class="' . $cls . '"><a class="page-link" href="' . e($href) . '">' . $label . '</a></li>';
    };
    $h = '<nav aria-label="Halaman"><ul class="pagination pagination-sm justify-content-center mb-0">';
    $h .= $link($page - 1, '&laquo;', $page <= 1);
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) $h .= $link($i, (string)$i, false, $i === $page);
    $h .= $link($page + 1, '&raquo;', $page >= $pages);
    return $h . '</ul></nav>';
}
