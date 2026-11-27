<?php
/**
 * Seeder 5 toko mitra di wilayah Balun Ijuk (Merawang, Bangka).
 * Jalankan SEKALI lewat browser: http://localhost/printdekat/isi_toko_balun_ijuk.php
 * Aman dijalankan ulang (data yang sudah ada dilewati). HAPUS file ini setelah selesai.
 * Data bersifat contoh: nama toko, pemilik, dan nomor HP adalah data demo.
 */
require_once __DIR__ . '/config/database.php';

$passwordDemo = 'mitra123';
$hash = password_hash($passwordDemo, PASSWORD_DEFAULT);

$data = [
    ['owner'=>'Budi Santoso','email'=>'mitra.balunprint@printdekat.test','hp'=>'081300000011','toko'=>'Balun Print Center','alamat'=>'Jl. Kampus Peradaban, depan gerbang Kampus Terpadu UBB, Balun Ijuk','foto'=>'uploads/toko/balun-print-center.svg','lat'=>-2.0699,'lng'=>106.0774,'produk'=>[['Print Hitam Putih A4',500],['Print Warna A4',1500],['Fotokopi A4',300],['Jilid Spiral',8000],['Jilid Softcover Skripsi',15000]]],
    ['owner'=>'Siti Rahmawati','email'=>'mitra.ijukcopy@printdekat.test','hp'=>'081300000012','toko'=>'Ijuk Copy & Jilid','alamat'=>'Jl. Kampus Peradaban, Balun Ijuk, dekat Fakultas Teknik UBB','foto'=>'uploads/toko/ijuk-copy-jilid.svg','lat'=>-2.0716,'lng'=>106.0752,'produk'=>[['Print Hitam Putih A4',400],['Print Warna A4',1300],['Fotokopi A4',250],['Jilid Lakban',5000],['Laminating A4',4000]]],
    ['owner'=>'Andi Pratama','email'=>'mitra.kampusdigital@printdekat.test','hp'=>'081300000013','toko'=>'Kampus Digital Print','alamat'=>'Jl. Raya Balun Ijuk - Pangkalpinang, sekitar Kampus Terpadu UBB','foto'=>'uploads/toko/kampus-digital-print.svg','lat'=>-2.0674,'lng'=>106.0805,'produk'=>[['Print Hitam Putih A4',500],['Print Warna A4',1800],['Print Foto 4R',3000],['Cetak Poster A3',12000],['Jilid Hardcover',35000]]],
    ['owner'=>'Rina Marlina','email'=>'mitra.cepatprint@printdekat.test','hp'=>'081300000014','toko'=>'Cepat Print 24 Jam','alamat'=>'Jl. Pagarawan, Balun Ijuk, dekat Pondok Mahasiswa','foto'=>'uploads/toko/cepat-print-24.svg','lat'=>-2.0732,'lng'=>106.0715,'produk'=>[['Print Hitam Putih A4',450],['Print Warna A4',1500],['Scan Dokumen',1000],['Jilid Spiral',7000],['Cetak Spanduk (per meter)',25000]]],
    ['owner'=>'Dedi Kurniawan','email'=>'mitra.mitraskripsi@printdekat.test','hp'=>'081300000015','toko'=>'Mitra Skripsi Balun Ijuk','alamat'=>'Jl. Kampus Peradaban No. 3, Balun Ijuk, Merawang','foto'=>'uploads/toko/mitra-skripsi-balun-ijuk.svg','lat'=>-2.0688,'lng'=>106.0832,'produk'=>[['Print Hitam Putih A4',500],['Print Warna A4',1600],['Fotokopi F4',350],['Jilid Skripsi Hardcover',40000],['Cetak Kartu Nama (1 box)',30000]]],
];

$log = [];
foreach ($data as $d) {
    // 1. Akun mitra (penjual)
    $stmt = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $d['email']);
    mysqli_stmt_execute($stmt);
    $u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($u) {
        $userId = (int)$u['user_id'];
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO users (nama,email,no_hp,password,role) VALUES (?,?,?,?,'penjual')");
        mysqli_stmt_bind_param($stmt, 'ssss', $d['owner'], $d['email'], $d['hp'], $hash);
        if (!mysqli_stmt_execute($stmt)) { $log[] = '✗ Gagal akun ' . $d['email'] . ': ' . mysqli_error($conn); continue; }
        $userId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
    }

    // 2. Toko
    $stmt = mysqli_prepare($conn, 'SELECT toko_id FROM tokos WHERE user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $t = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($t) {
        $log[] = '• ' . $d['toko'] . ' sudah ada, dilewati.';
        continue;
    }

    $stmt = mysqli_prepare($conn, 'INSERT INTO tokos (user_id,nama_toko,alamat,foto_toko,latitude,longitude,lokasi) VALUES (?,?,?,?,?,?,POINT(?,?))');
    mysqli_stmt_bind_param($stmt, 'isssdddd', $userId, $d['toko'], $d['alamat'], $d['foto'], $d['lat'], $d['lng'], $d['lng'], $d['lat']);
    if (!mysqli_stmt_execute($stmt)) { $log[] = '✗ Gagal toko ' . $d['toko'] . ': ' . mysqli_error($conn); continue; }
    $tokoId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    // 3. Layanan / produk
    $stmt = mysqli_prepare($conn, 'INSERT INTO produks (toko_id,nama_produk,harga_dasar) VALUES (?,?,?)');
    foreach ($d['produk'] as [$nama, $harga]) {
        mysqli_stmt_bind_param($stmt, 'isd', $tokoId, $nama, $harga);
        mysqli_stmt_execute($stmt);
    }
    mysqli_stmt_close($stmt);
    $log[] = '✓ ' . $d['toko'] . ' ditambahkan (' . count($d['produk']) . ' layanan).';
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Seeder Toko Balun Ijuk</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/theme.css"></head>
<body><div class="container py-4" style="max-width:720px"><div class="card"><div class="card-body">
<h1 class="h3 fw-bold">Toko mitra Balun Ijuk</h1>
<ul class="mb-3"><?php foreach ($log as $l): ?><li><?= htmlspecialchars($l) ?></li><?php endforeach; ?></ul>
<p class="mb-1"><strong>Login mitra:</strong> email <code>mitra...@printdekat.test</code> (lihat tabel users), kata sandi <code><?= htmlspecialchars($passwordDemo) ?></code></p>
<p class="text-secondary">Setelah selesai, hapus file <code>isi_toko_balun_ijuk.php</code> dari server.</p>
<a class="btn btn-primary" href="pelanggan/dashboard.php">Buka dashboard pelanggan</a>
</div></div></div></body></html>
