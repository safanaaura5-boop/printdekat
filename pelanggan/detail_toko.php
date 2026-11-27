<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan koneksi database terhubung ($conn atau $koneksi)
if (file_exists('../config/database.php')) {
    require_once '../config/database.php';
} elseif (file_exists('../koneksi.php')) {
    require_once '../koneksi.php';
}
$db = $conn ?? $koneksi ?? null;

// Proteksi akses pelanggan
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'pelanggan') {
    header("Location: ../login.php");
    exit();
}

// Ambil ID toko dari parameter URL (?id=... atau ?toko_id=...)
$toko_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_GET['toko_id']) ? intval($_GET['toko_id']) : 0);

if ($toko_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

// Ambil data toko beserta info pemilik (jika berelasi dengan tabel users)
$sql_toko = "SELECT t.*, u.nama AS nama_pemilik, u.no_hp AS hp_pemilik 
             FROM toko t 
             LEFT JOIN users u ON t.user_id = u.user_id 
             WHERE t.id_toko = '$toko_id' LIMIT 1";
$res_toko = @mysqli_query($db, $sql_toko);

// Fallback jika nama primary key di tabel toko adalah 'id'
if (!$res_toko) {
    $sql_toko = "SELECT t.*, u.nama AS nama_pemilik, u.no_hp AS hp_pemilik 
                 FROM toko t 
                 LEFT JOIN users u ON t.user_id = u.id 
                 WHERE t.id = '$toko_id' LIMIT 1";
    $res_toko = mysqli_query($db, $sql_toko);
}

$toko = mysqli_fetch_assoc($res_toko);
if (!$toko) {
    echo "<script>alert('Toko tidak ditemukan!'); window.location='dashboard.php';</script>";
    exit();
}

$id_toko_valid = $toko['id_toko'] ?? $toko['id'];

// Siapkan daftar foto toko (mendukung 1 atau lebih foto)
$daftar_foto = [];
$kolom_foto = ['foto_toko', 'foto', 'gambar', 'foto_banner', 'foto_2'];
foreach ($kolom_foto as $kol) {
    if (!empty($toko[$kol])) {
        $nama_file = basename($toko[$kol]);
        if (file_exists("../uploads/toko/" . $nama_file)) {
            $daftar_foto[] = "../uploads/toko/" . $nama_file;
        } elseif (file_exists("../uploads/" . $nama_file)) {
            $daftar_foto[] = "../uploads/" . $nama_file;
        }
    }
}
if (empty($daftar_foto)) {
    $daftar_foto[] = file_exists("../assets/store-placeholder.svg") 
        ? "../assets/store-placeholder.svg" 
        : "https://via.placeholder.com/600x400/2563EB/FFFFFF?text=" . urlencode($toko['nama_toko']);
}

// Ambil daftar produk/layanan milik toko ini
$sql_produk = "SELECT * FROM produk WHERE id_toko = '$id_toko_valid'";
$res_produk = @mysqli_query($db, $sql_produk);
if (!$res_produk) {
    $sql_produk = "SELECT * FROM produk WHERE toko_id = '$id_toko_valid'";
    $res_produk = mysqli_query($db, $sql_produk);
}

// Hitung jumlah item di keranjang
$jumlah_keranjang = isset($_SESSION['keranjang']) ? array_sum(array_column($_SESSION['keranjang'], 'jumlah')) : 0;

$title = htmlspecialchars($toko['nama_toko']) . " - PrintDekat";
if (file_exists('header.php')) {
    include 'header.php';
} else {
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
<?php } ?>

<style>
    body {
        background-color: #F8FAFC;
        font-family: 'Inter', sans-serif;
        color: #1E293B;
    }
    .font-heading {
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .store-hero-card {
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        background: #FFFFFF;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .store-main-img {
        width: 100%;
        height: 260px;
        object-fit: cover;
        border-radius: 0.75rem;
    }
    .store-thumb {
        width: 64px;
        height: 48px;
        object-fit: cover;
        border-radius: 0.5rem;
        cursor: pointer;
        border: 2px solid transparent;
        opacity: 0.75;
        transition: all 0.2s ease;
    }
    .store-thumb.active, .store-thumb:hover {
        border-color: #2563EB;
        opacity: 1;
    }
    .info-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 500;
    }
    .product-card {
        border: 1px solid #E2E8F0;
        border-radius: 0.9rem;
        background: #FFFFFF;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .product-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
    }
    .product-img {
        height: 165px;
        width: 100%;
        object-fit: cover;
        background-color: #F1F5F9;
    }
</style>

<div class="container py-4">

    <!-- 1. TOP ACTION BAR (SEJAJAR DENGAN KONTEN) -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="dashboard.php" class="btn btn-white border bg-white text-dark fw-semibold rounded-pill px-3 py-2 shadow-sm">
            <i class="fa-solid fa-arrow-left me-1 text-primary"></i> Kembali ke Toko
        </a>
        <a href="keranjang.php" class="btn btn-primary rounded-pill px-3 py-2 fw-semibold shadow-sm position-relative">
            <i class="fa-solid fa-bag-shopping me-1"></i> Keranjang
            <?php if ($jumlah_keranjang > 0): ?>
                <span class="badge bg-warning text-dark ms-1 rounded-pill"><?= $jumlah_keranjang; ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- 2. KARTU PROFIL TOKO (TATA LETAK 2 KOLOM PROPORSIONAL) -->
    <div class="store-hero-card p-3 p-md-4 mb-4">
        <div class="row g-4 align-items-center">
            
            <!-- Kolom Kiri: Galeri Foto Toko -->
            <div class="col-lg-5">
                <img id="mainStoreImage" src="<?= htmlspecialchars($daftar_foto[0]); ?>" alt="<?= htmlspecialchars($toko['nama_toko']); ?>" class="store-main-img border">
                
                <?php if (count($daftar_foto) > 1): ?>
                    <div class="d-flex gap-2 mt-2">
                        <?php foreach ($daftar_foto as $idx => $foto_url): ?>
                            <img src="<?= htmlspecialchars($foto_url); ?>" 
                                 class="store-thumb <?= $idx === 0 ? 'active' : ''; ?>" 
                                 onclick="gantiFotoToko(this, '<?= htmlspecialchars($foto_url); ?>')" 
                                 alt="Foto <?= $idx + 1; ?>">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Kolom Kanan: Identitas & Informasi Toko -->
            <div class="col-lg-7">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-1 rounded-pill" style="letter-spacing: 0.5px;">
                        PROFIL TOKO
                    </span>
                    <span class="badge bg-light text-secondary border px-3 py-1 rounded-pill">
                        <i class="fa-solid fa-route text-primary me-1"></i>
                        <?= htmlspecialchars($toko['jarak'] ?? '2.5 km'); ?> dari lokasi kamu
                    </span>
                </div>

                <h2 class="font-heading fw-bold text-dark mb-2">
                    <?= htmlspecialchars($toko['nama_toko']); ?>
                </h2>

                <p class="text-muted mb-3 d-flex align-items-start gap-2">
                    <i class="fa-solid fa-location-dot text-danger mt-1"></i>
                    <span><?= htmlspecialchars($toko['alamat'] ?? 'Alamat toko belum dilengkapi'); ?></span>
                </p>

                <?php if (!empty($toko['deskripsi'])): ?>
                    <p class="text-secondary small mb-3"><?= htmlspecialchars($toko['deskripsi']); ?></p>
                <?php endif; ?>

                <hr class="my-3 text-muted opacity-25">

                <!-- Baris Badge Info (Rating, Pemilik, Kontak) -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="info-pill bg-warning-subtle text-dark border border-warning-subtle">
                        <i class="fa-solid fa-star text-warning"></i>
                        <strong><?= htmlspecialchars($toko['rating'] ?? '4.0'); ?></strong>
                    </span>

                    <span class="info-pill bg-primary-subtle text-primary">
                        <i class="fa-solid fa-user"></i>
                        <?= htmlspecialchars($toko['nama_pemilik'] ?? $toko['pemilik'] ?? 'Mitra Penjual'); ?>
                    </span>

                    <?php $no_hp = $toko['hp_pemilik'] ?? $toko['no_hp'] ?? $toko['telepon'] ?? '-'; ?>
                    <a href="https://wa.me/<?= preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $no_hp)); ?>" 
                       target="_blank" 
                       class="info-pill bg-success-subtle text-success text-decoration-none">
                        <i class="fa-brands fa-whatsapp"></i>
                        <?= htmlspecialchars($no_hp); ?>
                    </a>
                </div>
            </div>

        </div>
    </div>

    <!-- 3. KATALOG LAYANAN & PRODUK CETAK -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="font-heading fw-bold mb-0">Layanan & Daftar Harga</h4>
            <small class="text-muted">Pilih layanan cetak yang tersedia di toko ini</small>
        </div>
    </div>

    <div class="row g-3">
        <?php if ($res_produk && mysqli_num_rows($res_produk) > 0): ?>
            <?php while ($produk = mysqli_fetch_assoc($res_produk)): ?>
                <?php
                    $id_prod = $produk['id_produk'] ?? $produk['id'];
                    $foto_p_raw = $produk['foto_produk'] ?? $produk['foto'] ?? $produk['gambar'] ?? '';
                    if (!empty($foto_p_raw) && file_exists("../uploads/produk/" . basename($foto_p_raw))) {
                        $img_produk = "../uploads/produk/" . basename($foto_p_raw);
                    } elseif (!empty($foto_p_raw) && file_exists("../uploads/" . basename($foto_p_raw))) {
                        $img_produk = "../uploads/" . basename($foto_p_raw);
                    } elseif (file_exists("../assets/products/layanan.svg")) {
                        $img_produk = "../assets/products/layanan.svg";
                    } else {
                        $img_produk = "https://via.placeholder.com/400x250/F1F5F9/475569?text=Layanan+Cetak";
                    }
                ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <div class="product-card h-100 d-flex flex-column overflow-hidden">
                        <img src="<?= htmlspecialchars($img_produk); ?>" class="product-img" alt="<?= htmlspecialchars($produk['nama_produk']); ?>">
                        
                        <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between">
                            <div>
                                <h6 class="font-heading fw-bold text-dark mb-1">
                                    <?= htmlspecialchars($produk['nama_produk']); ?>
                                </h6>
                                <?php if (!empty($produk['deskripsi'])): ?>
                                    <p class="text-muted small mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        <?= htmlspecialchars($produk['deskripsi']); ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="pt-2">
                                <div class="fw-bold text-primary fs-6 mb-2">
                                    Rp <?= number_format($produk['harga'], 0, ',', '.'); ?>
                                    <small class="text-muted fw-normal">/ <?= htmlspecialchars($produk['satuan'] ?? 'pcs'); ?></small>
                                </div>

                                <div class="d-flex gap-2">
                                    <form action="keranjang.php" method="POST" class="flex-grow-1">
                                        <input type="hidden" name="id_produk" value="<?= $id_prod; ?>">
                                        <input type="hidden" name="id_toko" value="<?= $id_toko_valid; ?>">
                                        <button type="submit" name="tambah" class="btn btn-outline-primary btn-sm w-100 fw-semibold rounded-3">
                                            <i class="fa-solid fa-cart-plus me-1"></i> Keranjang
                                        </button>
                                    </form>
                                    <a href="checkout.php?id=<?= $id_prod; ?>" class="btn btn-primary btn-sm fw-semibold rounded-3 px-3">
                                        Pesan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="bg-white border rounded-4 text-center py-5">
                    <i class="fa-solid fa-print fa-2x text-muted mb-2"></i>
                    <h6 class="fw-bold mb-1">Belum Ada Layanan Tersedia</h6>
                    <p class="text-muted small mb-0">Toko ini belum menambahkan daftar layanan cetak.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
function gantiFotoToko(el, src) {
    document.getElementById('mainStoreImage').src = src;
    document.querySelectorAll('.store-thumb').forEach(img => img.classList.remove('active'));
    el.classList.add('active');
}
</script>

<?php
if (file_exists('footer.php')) {
    include 'footer.php';
} else {
    echo "</body></html>";
}
?>