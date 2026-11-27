<?php
require_once __DIR__ . '/config/database.php';

// Script development: jalankan sekali saja.
$res = mysqli_query($conn, "SELECT user_id FROM users WHERE role='penjual' ORDER BY user_id LIMIT 1");
$penjual = mysqli_fetch_assoc($res);
if (!$penjual) die('Belum ada user penjual.');
$user_id=(int)$penjual['user_id'];

$stmt=mysqli_prepare($conn,'SELECT toko_id FROM tokos WHERE user_id=? LIMIT 1');mysqli_stmt_bind_param($stmt,'i',$user_id);mysqli_stmt_execute($stmt);$existing=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if($existing){$toko_id=(int)$existing['toko_id'];}else{$stmt=mysqli_prepare($conn,"INSERT INTO tokos(user_id,nama_toko,alamat) VALUES(?,?,?)");$nama='Toko Fotocopy Budi Makmur';$alamat='Jl. Kampus No. 12';mysqli_stmt_bind_param($stmt,'iss',$user_id,$nama,$alamat);mysqli_stmt_execute($stmt);$toko_id=mysqli_insert_id($conn);}

$products=[['Print Hitam Putih',400],['Print Warna',1500],['Jilid Softcover',5000]];
$stmt=mysqli_prepare($conn,'INSERT INTO produks(toko_id,nama_produk,harga_dasar) VALUES(?,?,?)');
foreach($products as [$nama,$harga]){mysqli_stmt_bind_param($stmt,'isd',$toko_id,$nama,$harga);mysqli_stmt_execute($stmt);}

echo 'Data dummy berhasil dibuat. <a href="pelanggan/dashboard.php">Buka dashboard</a>';
