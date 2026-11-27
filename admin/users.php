<?php
require_once __DIR__ . '/_bootstrap.php';

// ---------- Aksi (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash('danger', 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.'); redirect_self('users.php'); }
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'toggle' || $aksi === 'reset') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $target = db_one($conn, 'SELECT user_id,nama,role,status_akun FROM users WHERE user_id=? LIMIT 1', 'i', [$uid]);
        if (!$target) {
            flash('danger', 'Pengguna tidak ditemukan.');
        } elseif ($target['role'] === 'admin') {
            flash('danger', 'Akun admin tidak dapat diubah dari halaman ini.');
        } elseif ($aksi === 'toggle') {
            $baru = ((int)$target['status_akun'] === 1) ? 0 : 1;
            if (db_exec($conn, 'UPDATE users SET status_akun=? WHERE user_id=?', 'ii', [$baru, $uid]) >= 0) {
                log_admin($conn, $ADMIN_ID, $baru ? 'aktifkan_akun' : 'nonaktifkan_akun', 'user', $uid, $target['nama']);
                flash('success', 'Akun ' . $target['nama'] . ($baru ? ' diaktifkan kembali.' : ' dinonaktifkan. Pengguna tidak dapat login.'));
            } else flash('danger', 'Gagal mengubah status akun.');
        } else { // reset password
            $temp = substr(bin2hex(random_bytes(6)), 0, 10);
            $hash = password_hash($temp, PASSWORD_DEFAULT);
            if (db_exec($conn, 'UPDATE users SET password=? WHERE user_id=?', 'si', [$hash, $uid]) >= 0) {
                log_admin($conn, $ADMIN_ID, 'reset_password', 'user', $uid, $target['nama']);
                flash('warning', 'Password sementara untuk <strong>' . e($target['nama']) . '</strong>: <code class="fs-6">' . e($temp) . '</code><span>Salin sekarang, password ini tidak akan ditampilkan lagi. Minta pengguna segera menggantinya.</span>', true);
            } else flash('danger', 'Gagal mereset password.');
        }
        redirect_self('users.php');
    }

    if ($aksi === 'add_admin') {
        $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? '');
        $pw = $_POST['password'] ?? ''; $pw2 = $_POST['konfirmasi'] ?? '';
        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('danger', 'Nama dan email harus valid.');
        elseif (strlen($pw) < 8) flash('danger', 'Password admin minimal 8 karakter.');
        elseif ($pw !== $pw2) flash('danger', 'Konfirmasi password tidak cocok.');
        elseif (db_one($conn, 'SELECT user_id FROM users WHERE email=? LIMIT 1', 's', [$email])) flash('danger', 'Email sudah terdaftar.');
        else {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            if (db_exec($conn, "INSERT INTO users (nama,email,no_hp,password,role) VALUES (?,?,'',?,'admin')", 'sss', [$nama, $email, $hash]) >= 0) {
                $newId = (int)mysqli_insert_id($conn);
                log_admin($conn, $ADMIN_ID, 'tambah_admin', 'user', $newId, $email);
                flash('success', 'Admin baru berhasil dibuat: ' . $email);
            } else flash('danger', 'Gagal membuat admin.');
        }
        redirect_self('users.php');
    }
    redirect_self('users.php');
}

// ---------- Filter & data ----------
$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$where = []; $types = ''; $params = [];
if ($q !== '') { $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR u.no_hp LIKE ?)'; $like = '%' . $q . '%'; $types .= 'sss'; array_push($params, $like, $like, $like); }
if (in_array($role, ['pelanggan', 'penjual', 'admin'], true)) { $where[] = 'u.role=?'; $types .= 's'; $params[] = $role; } else $role = '';
if ($status === 'aktif') $where[] = 'u.status_akun=1'; elseif ($status === 'nonaktif') $where[] = 'u.status_akun=0'; else $status = '';
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 15; $page = page_param();
$total = (int)(db_one($conn, "SELECT COUNT(*) AS c FROM users u $whereSql", $types, $params)['c'] ?? 0);
$pages = max(1, (int)ceil($total / $perPage)); $page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$rows = db_all($conn, "SELECT u.user_id,u.nama,u.email,u.no_hp,u.role,u.status_akun,
    (SELECT COUNT(*) FROM orders o WHERE o.pelanggan_id=u.user_id) AS jml_order,
    (SELECT t.nama_toko FROM tokos t WHERE t.user_id=u.user_id LIMIT 1) AS nama_toko
    FROM users u $whereSql ORDER BY u.user_id DESC LIMIT $perPage OFFSET $offset", $types, $params);

$pageTitle = 'Pengguna'; $active = 'users';
require __DIR__ . '/_layout_top.php';
?>
<div class="pd-page-hero mb-4 d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
  <div><div class="pd-eyebrow">Manajemen</div><h1 class="h3 pd-section-title mb-1">Pengguna</h1><p class="pd-muted mb-0"><?= number_format($total,0,',','.') ?> akun ditemukan</p></div>
  <button class="pd-btn pd-btn-primary" data-bs-toggle="collapse" data-bs-target="#formAdmin"><i class="fa-solid fa-user-shield me-1"></i>Tambah Admin</button>
</div>

<div class="collapse mb-4" id="formAdmin"><div class="pd-card"><div class="card-body">
  <h2 class="h6 fw-bold mb-3">Buat akun admin baru</h2>
  <form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="aksi" value="add_admin">
    <div class="col-md-3"><input class="form-control pd-input" name="nama" placeholder="Nama" required></div>
    <div class="col-md-3"><input type="email" class="form-control pd-input" name="email" placeholder="Email" required></div>
    <div class="col-md-2"><input type="password" class="form-control pd-input" name="password" placeholder="Password (min. 8)" minlength="8" required autocomplete="new-password"></div>
    <div class="col-md-2"><input type="password" class="form-control pd-input" name="konfirmasi" placeholder="Ulangi password" minlength="8" required autocomplete="new-password"></div>
    <div class="col-md-2"><button class="pd-btn pd-btn-primary w-100">Simpan</button></div>
  </form>
</div></div></div>

<div class="pd-card mb-4"><div class="card-body">
  <form method="get" class="row g-2">
    <div class="col-md-5"><input class="form-control pd-input" name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, atau no. HP"></div>
    <div class="col-6 col-md-2"><select name="role" class="form-select pd-input"><option value="">Semua role</option>
      <?php foreach (['pelanggan','penjual','admin'] as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-2"><select name="status" class="form-select pd-input"><option value="">Semua status</option>
      <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></div>
    <div class="col-md-3 d-flex gap-2"><button class="pd-btn pd-btn-primary flex-grow-1">Terapkan</button><a href="users.php" class="pd-btn pd-btn-soft text-decoration-none">Reset</a></div>
  </form>
</div></div>

<div class="pd-card"><div class="card-body">
  <div class="table-responsive"><table class="table pd-table adm-table"><thead><tr><th>Pengguna</th><th>Kontak</th><th>Role</th><th>Aktivitas</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $u): $aktif = (int)$u['status_akun'] === 1; $isAdmin = $u['role'] === 'admin'; ?>
    <tr>
      <td><div class="fw-semibold"><?= e($u['nama']) ?></div><small class="pd-muted">ID <?= $u['user_id'] ?></small></td>
      <td><?= e($u['email']) ?><br><small class="pd-muted"><?= e($u['no_hp'] ?: '-') ?></small></td>
      <td><?php $rc = ['admin'=>['#1f2937','#fff'],'penjual'=>['#fff5e8','#c77800'],'pelanggan'=>['#f0efff','#5a51dc']][$u['role']] ?? ['#f0f2f6','#5b6678']; echo pill(ucfirst($u['role']), $rc[0], $rc[1]); ?></td>
      <td><small><?= $u['role'] === 'penjual' ? e($u['nama_toko'] ?: 'Belum punya toko') : (int)$u['jml_order'] . ' pesanan' ?></small></td>
      <td><?= $aktif ? pill('Aktif', '#e9fbf2', '#15945f') : pill('Nonaktif', '#fff0f0', '#c53d4a') ?></td>
      <td class="text-end text-nowrap">
        <?php if ($isAdmin): ?><small class="pd-muted"><?= $u['user_id'] == $ADMIN_ID ? 'Akun Anda' : '—' ?></small>
        <?php else: ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Reset password <?= e(addslashes($u['nama'])) ?>? Password lama tidak berlaku lagi.')"><?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="user_id" value="<?= $u['user_id'] ?>"><button class="btn btn-sm btn-outline-secondary" title="Reset password"><i class="fa-solid fa-key"></i></button></form>
          <form method="post" class="d-inline" onsubmit="return confirm('<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?> akun <?= e(addslashes($u['nama'])) ?>?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
            <button class="btn btn-sm <?= $aktif ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $aktif ? '<i class="fa-solid fa-ban me-1"></i>Nonaktifkan' : '<i class="fa-solid fa-check me-1"></i>Aktifkan' ?></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center pd-muted py-5">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?= pagination_html($page, $pages, ['q' => $q, 'role' => $role, 'status' => $status]) ?>
</div></div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
