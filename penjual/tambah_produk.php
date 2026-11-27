<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/product_images.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penjual') {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$stmt = mysqli_prepare($conn, 'SELECT toko_id, nama_toko FROM tokos WHERE user_id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$toko = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$toko) {
    die('Toko belum dibuat.');
}
$tokoId = (int)$toko['toko_id'];

$editId = (int)($_GET['edit'] ?? 0);
$item = null;
if ($editId > 0) {
    $stmt = mysqli_prepare($conn, 'SELECT produk_id, nama_produk, harga_dasar, foto_produk FROM produks WHERE produk_id = ? AND toko_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $editId, $tokoId);
    mysqli_stmt_execute($stmt);
    $item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$item) {
        http_response_code(404);
        die('Produk tidak ditemukan.');
    }
}

$error = '';
$nama = (string)($item['nama_produk'] ?? '');
$harga = (string)($item['harga_dasar'] ?? '');
$fotoProduk = $item['foto_produk'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim((string)($_POST['nama_produk'] ?? ''));
    $harga = (float)($_POST['harga_dasar'] ?? 0);
    $postedId = (int)($_POST['produk_id'] ?? 0);

    if ($postedId !== $editId) {
        $error = 'Permintaan produk tidak valid. Muat ulang halaman dan coba kembali.';
    } elseif ($nama === '' || $harga <= 0) {
        $error = 'Nama dan harga harus valid.';
    } else {
        $newPhotoPath = null;
        if (isset($_FILES['foto_produk']) && $_FILES['foto_produk']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['foto_produk'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Foto produk gagal diunggah.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = 'Ukuran foto maksimal 5 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $extensions = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];
                $imageInfo = @getimagesize($file['tmp_name']);

                if (!isset($extensions[$mime]) || !$imageInfo || $imageInfo['mime'] !== $mime) {
                    $error = 'Foto harus berupa gambar JPG, PNG, atau WEBP yang valid.';
                } else {
                    $directory = __DIR__ . '/../uploads/produk';
                    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                        $error = 'Folder penyimpanan foto produk tidak dapat dibuat.';
                    } else {
                        $filename = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
                        if (move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
                            $newPhotoPath = 'uploads/produk/' . $filename;
                        } else {
                            $error = 'Foto produk tidak dapat disimpan.';
                        }
                    }
                }
            }
        }

        if ($error === '') {
            $fotoProduk = $newPhotoPath ?? $fotoProduk;
            if ($editId > 0) {
                $stmt = mysqli_prepare($conn, 'UPDATE produks SET nama_produk = ?, harga_dasar = ?, foto_produk = ? WHERE produk_id = ? AND toko_id = ?');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sdsii', $nama, $harga, $fotoProduk, $editId, $tokoId);
                }
            } else {
                $stmt = mysqli_prepare($conn, 'INSERT INTO produks (toko_id, nama_produk, harga_dasar, foto_produk) VALUES (?, ?, ?, ?)');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'isds', $tokoId, $nama, $harga, $fotoProduk);
                }
            }

            if (!$stmt || !mysqli_stmt_execute($stmt)) {
                $error = 'Produk gagal disimpan. Pastikan migrasi foto produk sudah diterapkan, lalu coba kembali.';
                if ($stmt) {
                    mysqli_stmt_close($stmt);
                }
                if ($newPhotoPath !== null) {
                    @unlink(__DIR__ . '/../' . $newPhotoPath);
                }
            } else {
                mysqli_stmt_close($stmt);
                if ($newPhotoPath !== null && !empty($item['foto_produk'])) {
                    $oldPath = (string)$item['foto_produk'];
                    if (preg_match('~^uploads/produk/[a-f0-9]{24}\.(?:jpg|jpeg|png|webp)$~i', $oldPath)) {
                        @unlink(__DIR__ . '/../' . $oldPath);
                    }
                }
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$preview = productImageSource($nama, $fotoProduk);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $editId ? 'Edit' : 'Tambah' ?> Produk — PrintDekat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/mobile.css">
</head>
<body>
<nav class="navbar pd-nav">
    <div class="container pd-wrap py-2">
        <a class="pd-brand" href="dashboard.php"><i class="fa-solid fa-arrow-left me-2"></i>Dashboard penjual</a>
        <span class="pd-muted"><?= e($toko['nama_toko']) ?></span>
    </div>
</nav>
<main class="container pd-wrap py-4">
    <section class="pd-page-hero mb-4">
        <div class="pd-eyebrow">Katalog toko</div>
        <h1 class="h2 fw-bold mb-1"><?= $editId ? 'Edit produk' : 'Tambah produk' ?></h1>
        <p class="pd-muted mb-0">Lengkapi nama layanan, harga, dan foto agar pelanggan mudah memilih.</p>
    </section>
    <section class="pd-card mx-auto" style="max-width:760px">
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="produk_id" value="<?= $editId ?>">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="nama_produk">Nama layanan</label>
                        <input class="form-control pd-input" id="nama_produk" name="nama_produk" maxlength="150" value="<?= e($nama) ?>" required>
                        <label class="form-label mt-3" for="harga_dasar">Harga per item (Rp)</label>
                        <input class="form-control pd-input" id="harga_dasar" name="harga_dasar" type="number" min="1" step="0.01" value="<?= e($harga) ?>" required>
                        <label class="form-label mt-3" for="foto_produk">Foto produk</label>
                        <input class="form-control pd-input" id="foto_produk" name="foto_produk" type="file" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Opsional · JPG, PNG, atau WEBP hingga 5 MB. Tanpa foto, ilustrasi layanan akan digunakan.</div>
                    </div>
                    <div class="col-md-5">
                        <div class="pd-muted small mb-2">Pratinjau gambar</div>
                        <img id="productPreview" class="pd-product-preview" src="<?= e($preview) ?>" alt="Pratinjau gambar produk">
                    </div>
                </div>
                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                    <a class="pd-btn pd-btn-soft text-decoration-none" href="dashboard.php">Batal</a>
                    <button class="pd-btn pd-btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan produk</button>
                </div>
            </form>
        </div>
    </section>
</main>
<script>
document.getElementById('foto_produk').addEventListener('change', function (event) {
    const file = event.target.files && event.target.files[0];
    if (file) document.getElementById('productPreview').src = URL.createObjectURL(file);
});
</script>
<script src="../assets/mobile.js"></script>
</body>
</html>
