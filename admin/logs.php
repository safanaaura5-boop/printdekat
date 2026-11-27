<?php
require_once __DIR__ . '/_bootstrap.php';

$perPage = 25; $page = page_param();
$rows = []; $total = 0; $tabelAda = true;
try {
    $total = (int)(db_one($conn, 'SELECT COUNT(*) AS c FROM admin_logs')['c'] ?? 0);
    $pages = max(1, (int)ceil($total / $perPage)); $page = min($page, $pages); $offset = ($page - 1) * $perPage;
    $rows = db_all($conn, "SELECT l.*, u.nama AS admin_nama FROM admin_logs l LEFT JOIN users u ON u.user_id=l.admin_id ORDER BY l.log_id DESC LIMIT $perPage OFFSET $offset");
} catch (Throwable $ex) { $tabelAda = false; $pages = 1; }

$labels = [
    'nonaktifkan_akun' => ['Nonaktifkan akun', '#fff0f0', '#c53d4a'], 'aktifkan_akun' => ['Aktifkan akun', '#e9fbf2', '#15945f'],
    'reset_password' => ['Reset password', '#fff5e8', '#c77800'], 'tambah_admin' => ['Tambah admin', '#f0efff', '#5a51dc'],
    'hapus_ulasan' => ['Hapus ulasan', '#fff0f0', '#c53d4a'],
];
$pageTitle = 'Log Aktivitas'; $active = 'logs';
require __DIR__ . '/_layout_top.php';
?>
<div class="pd-page-hero mb-4"><div class="pd-eyebrow">Audit</div><h1 class="h3 pd-section-title mb-1">Log aktivitas admin</h1><p class="pd-muted mb-0">Jejak semua tindakan yang dilakukan administrator.</p></div>
<?php if (!$tabelAda): ?>
  <div class="pd-setup-card"><div class="pd-icon orange"><i class="fa-solid fa-database"></i></div><div><h2 class="h6 fw-bold">Tabel log belum dibuat</h2><p class="mb-2 pd-muted">Jalankan file berikut sekali di phpMyAdmin:</p><span class="pd-code">migration_admin.sql</span></div></div>
<?php else: ?>
<div class="pd-card"><div class="card-body">
  <div class="table-responsive"><table class="table pd-table adm-table"><thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>Target</th><th>Keterangan</th><th>IP</th></tr></thead><tbody>
  <?php foreach ($rows as $l): $lb = $labels[$l['aksi']] ?? [$l['aksi'], '#f0f2f6', '#5b6678']; ?>
    <tr><td class="text-nowrap"><?= e(tgl_waktu($l['created_at'])) ?></td><td><?= e($l['admin_nama'] ?: '(dihapus)') ?></td><td><?= pill($lb[0], $lb[1], $lb[2]) ?></td>
    <td><?= e($l['target_tipe'] ? $l['target_tipe'] . ' #' . $l['target_id'] : '-') ?></td><td><?= e($l['keterangan'] ?: '-') ?></td><td class="pd-muted small"><?= e($l['ip_address'] ?: '-') ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center pd-muted py-5">Belum ada aktivitas tercatat.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?= pagination_html($page, $pages, []) ?>
</div></div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
