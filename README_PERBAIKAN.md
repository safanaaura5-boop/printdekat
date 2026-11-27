# PrintDekat — versi perbaikan

## Arsitektur database aktif

Aplikasi aktif menggunakan kelompok tabel berikut:

- `users`
- `tokos`
- `produks`
- `orders`
- `order_details`
- `order_files`
- `pembayaran`
- `ulasans`

Kelompok tabel lama (`toko`, `produk`, `pesanan`, `detail_pesanan`) sengaja tidak dipakai oleh halaman aktif. Jangan menghapusnya sebelum melakukan backup database.

## Sebelum menjalankan

1. Backup database `printdekat_marketplace`.
2. Import/refresh SQL asli kamu.
3. Jalankan `migration_printdekat.sql` satu kali. Migration ini menambahkan kolom `catatan` ke `orders`.
4. Pastikan konfigurasi `config/database.php` sesuai MySQL/XAMPP kamu.
5. Pastikan folder `uploads/` dapat ditulis PHP.
6. Login sebagai penjual. Jika penjual belum punya toko, aplikasi akan mengarahkan ke `penjual/tambah_toko.php`.
7. Jalankan `migration_geospatial_toko.sql` sebelum mengisi data toko demo Balun Ijuk.
8. Jalankan `migration_foto_produk.sql` sebelum penjual mengunggah foto produk.

## Alur yang diperbaiki

Pelanggan:

`login → dashboard → detail toko → keranjang → checkout → orders → tracking/pesanan`

Penjual:

`login → dashboard → toko → tambah/edit produk → menerima pesanan → update status`

## Perbaikan utama

- Satu koneksi database (`config/database.php`).
- Prepared statement pada login, register, toko, produk, checkout, tracking, dan update status.
- Keranjang sekarang benar-benar terhubung ke checkout.
- Harga dihitung ulang dari database, bukan dipercaya dari hidden input.
- Keranjang hanya dapat berisi produk dari satu toko.
- Checkout memakai `orders` + `order_details`.
- File memakai `order_files`.
- Pembayaran memakai `pembayaran`.
- Tracking hanya dapat melihat order milik pelanggan yang login.
- Penjual hanya dapat mengubah status order milik tokonya.
- Ditambahkan `pesanan.php`, `profil.php`, `tambah_produk.php`, dan `tambah_toko.php`.
- `detail_toko.php` root menjadi redirect ke halaman pelanggan.
- `isi_data_dummy.php` diperbaiki agar sesuai kolom SQL nyata (`harga_dasar`, tanpa `deskripsi`).
- Utility password manual dinonaktifkan.

## Catatan

`orders` pada dump awal tidak memiliki kolom `catatan`, sedangkan UI checkout membutuhkan catatan. Karena itu migration diperlukan.

## Alur pembayaran & ulasan
1. Pelanggan membuat order dengan metode pembayaran transfer atau tunai.
2. Untuk transfer, pelanggan membuka `pelanggan/pembayaran.php` dan upload bukti.
3. Status pembayaran menjadi `menunggu_verifikasi`.
4. Penjual melihat tombol Verifikasi di dashboard, membuka `penjual/verifikasi_pembayaran.php`.
5. Penjual menerima -> `lunas`; menolak -> `belum_bayar` dengan catatan.
6. Setelah order `selesai`, pelanggan dapat membuka `pelanggan/ulasan.php` dan memberi rating 1-5 serta komentar.
7. `ulasans.order_id` unik, sehingga satu order hanya dapat diberi satu ulasan.

Jalankan `migration_pembayaran_ulasan.sql` setelah backup database.

## Notifikasi pelanggan & penjual

Tambahkan tabel notifikasi dengan menjalankan `migration_notifikasi.sql` setelah migration utama, migration pembayaran/ulasan, dan setelah melakukan backup database.

Notifikasi otomatis:
- Penjual menerima notifikasi saat pelanggan membuat pesanan baru.
- Penjual menerima notifikasi saat bukti transfer diunggah.
- Pelanggan menerima notifikasi saat pembayaran diverifikasi/lunas.
- Pelanggan menerima notifikasi saat bukti transfer ditolak, termasuk catatan penjual bila ada.
- Pelanggan menerima notifikasi saat status pesanan berubah (diterima, diproses, selesai, atau dibatalkan).
- Pelanggan dan penjual memiliki halaman riwayat notifikasi dan indikator jumlah notifikasi belum dibaca.

Halaman:
- `pelanggan/notifikasi.php`
- `penjual/notifikasi.php`
- helper: `lib/notifications.php`

Notifikasi bersifat internal di aplikasi; belum menggunakan email, WhatsApp, push notification, atau SMS.


## Perbaikan UI & Riwayat Pesanan
- UI pelanggan diperhalus dengan komponen modern, gradient, depth, dan responsive layout.
- Halaman notifikasi sekarang tidak fatal error bila tabel `notifications` belum dibuat; halaman menampilkan instruksi migrasi.
- Jalankan `migration_notifikasi.sql` untuk mengaktifkan penyimpanan notifikasi.
- Jalankan `migration_riwayat_pesanan.sql` untuk mengaktifkan fitur **Hapus dari Riwayat**. Fitur ini adalah soft delete: transaksi tetap ada untuk toko/database, hanya disembunyikan dari riwayat pelanggan.
- Pesanan hanya dapat dihapus dari riwayat jika statusnya `selesai` atau `dibatalkan`.

## Fitur baru: Foto Toko + Geospatial

Versi ini menambahkan fitur yang saling terhubung antara penjual dan pelanggan:

- Penjual dapat menambahkan/mengubah **foto toko**.
- Penjual dapat menentukan **latitude dan longitude** toko melalui peta atau tombol lokasi perangkat.
- Data koordinat juga disimpan sebagai `POINT` pada kolom `tokos.lokasi`.
- Pelanggan melihat foto toko pada dashboard dan halaman detail toko.
- Pelanggan dapat menekan **Cari toko terdekat** untuk mengaktifkan lokasi browser.
- Toko otomatis diurutkan dari yang paling dekat.
- Jarak ditampilkan dalam kilometer.
- Peta menampilkan marker toko dan posisi pelanggan.
- Endpoint `pelanggan/api/toko_terdekat.php` menggunakan MySQL `ST_Distance_Sphere()` untuk menghitung jarak secara geospatial.
- Jika foto toko belum tersedia, sistem memakai `assets/store-placeholder.svg` sehingga tampilan tetap rapi.

### Migration baru

Jalankan:

`migration_geospatial_toko.sql`

setelah backup database. Migration ini menambahkan:

- `tokos.foto_toko`
- `tokos.latitude`
- `tokos.longitude`
- `tokos.lokasi` (`POINT`)

### Setelah migration

1. Login sebagai **penjual**.
2. Jika belum punya toko, isi `penjual/tambah_toko.php`.
3. Jika toko sudah ada, buka **Kelola Toko** dari dashboard penjual.
4. Upload foto toko.
5. Klik **Lokasi saya** atau klik titik toko pada peta.
6. Simpan perubahan.
7. Login sebagai **pelanggan**.
8. Buka dashboard pelanggan.
9. Klik **Cari toko terdekat** dan izinkan lokasi browser.
10. Toko akan diurutkan berdasarkan jarak dan marker muncul pada peta.

### Catatan lokasi pada localhost

Akses lokasi browser umumnya dapat digunakan pada `localhost`. Jika browser menolak lokasi, izinkan permission Location untuk halaman XAMPP tersebut lalu tekan tombol **Cari toko terdekat** kembali.

## Foto produk dan toko demo Balun Ijuk

- Jalankan `migration_foto_produk.sql` satu kali setelah backup untuk menambahkan kolom foto produk.
- Penjual dapat mengunggah foto JPG, PNG, atau WEBP maksimal 5 MB lewat **Tambah Produk** atau **Edit Produk**. Jika foto tidak diunggah, katalog menampilkan ilustrasi lokal sesuai jenis layanan.
- Jalankan `isi_toko_balun_ijuk.php` di localhost untuk membuat lima toko mitra demo beserta layanan dan lokasinya. Seeder melewati toko yang sudah ada, jadi aman dijalankan ulang untuk toko-toko tersebut.
- Akun yang dibuat seeder memakai kata sandi demo `mitra123`. Ganti kata sandi demo sebelum aplikasi dibuka untuk umum.
- Setelah data demo selesai dibuat, hapus `isi_toko_balun_ijuk.php` dari server.

### Contoh query geospatial

Untuk mencari toko dari koordinat tertentu secara langsung di MySQL:

```sql
SELECT
    toko_id,
    nama_toko,
    alamat,
    ROUND(ST_Distance_Sphere(lokasi, POINT(106.11, -2.13)) / 1000, 2) AS jarak_km
FROM tokos
WHERE lokasi IS NOT NULL
ORDER BY jarak_km ASC;
```

Urutan `POINT` adalah **longitude, latitude**.


### Perbaikan tombol Keluar
Pada versi ini tombol **Keluar** tersedia langsung di navbar dashboard pelanggan dan mengarah ke `../logout.php`. Jadi ketika pengguna membuka `http://localhost/printdekat/` dalam keadaan masih login, mereka tetap bisa keluar tanpa harus membuka halaman lain terlebih dahulu. Setelah logout, pengguna diarahkan kembali ke halaman login.


## Fitur baru: Halaman Admin

Admin mengelola seluruh platform. Role `admin` hanya bisa dibuat lewat `setup_admin.php` atau oleh admin lain (form pendaftaran publik tetap hanya pelanggan/penjual).

### Cara mengaktifkan
1. Backup database `printdekat_marketplace`.
2. Jalankan **`migration_admin.sql`** di phpMyAdmin. Migration ini:
   - menambahkan nilai `admin` pada kolom `users.role` (ENUM: pelanggan, penjual, admin),
   - menambahkan kolom `users.status_akun` (1 = aktif, 0 = dinonaktifkan),
   - membuat tabel `admin_logs` (jejak aktivitas admin),
   - menambahkan index `orders (toko_id, status_order, tanggal_order)` untuk laporan.
3. Buka `setup_admin.php`, ubah dulu konstanta `KODE_SETUP` di dalam file, lalu buka `http://localhost/printdekat/setup_admin.php` dan isi form.
4. **Hapus `setup_admin.php`** setelah admin pertama dibuat (halaman ini juga otomatis terkunci begitu sudah ada admin).
5. Login di `login.php` memakai akun admin; Anda akan diarahkan ke `admin/dashboard.php`.

### Halaman di folder `admin/`
| File | Fungsi |
|---|---|
| `dashboard.php` | Statistik pengguna/toko/pesanan, omzet bulan ini, grafik omzet 6 bulan, status pesanan, pesanan terbaru, toko teratas |
| `users.php` | Cari/filter pengguna, aktifkan/nonaktifkan akun, reset password (password sementara ditampilkan sekali), tambah admin baru |
| `toko.php` | Daftar semua toko: pemilik, jumlah produk/pesanan, omzet, rating, tautan peta |
| `orders.php` | Semua pesanan dengan filter (kata kunci, status, pembayaran, toko, tanggal) dan paginasi |
| `order_detail.php` | Detail pesanan: item, file dokumen, bukti transfer, ulasan |
| `ulasan.php` | Moderasi ulasan (hapus ulasan yang melanggar) |
| `logs.php` | Log aktivitas admin |

Keamanan: setiap request admin diverifikasi ulang ke database (role + status aktif), semua aksi POST memakai token CSRF dan prepared statement, dan setiap tindakan penting dicatat di `admin_logs`. Akun yang dinonaktifkan tidak dapat login (`login.php` memeriksa `status_akun`). Admin tidak dapat menonaktifkan/mereset akun admin lain dari halaman pengguna.

Catatan: akun yang dinonaktifkan saat sedang login baru tertolak pada login berikutnya (sesi yang sudah berjalan tidak langsung diputus).

## Fitur baru: Laporan Penjualan (Penjual)

Buka dari tombol **Laporan Penjualan** di dashboard penjual, atau langsung `penjual/laporan.php`.

- Filter rentang tanggal + pintasan (Hari ini, 7 hari, Bulan ini, Bulan lalu, Tahun ini) dan filter status untuk rincian transaksi.
- **Omzet = total pesanan berstatus `selesai`.** Pesanan dibatalkan tidak dihitung; pesanan yang masih diterima/diproses ditampilkan terpisah sebagai "Dalam proses".
- Kartu ringkasan: omzet, jumlah pesanan selesai, rata-rata per pesanan, nilai pesanan dalam proses, item terjual.
- Grafik omzet + jumlah pesanan (harian; otomatis bulanan jika rentang lebih dari 92 hari).
- Produk terlaris, rekap metode pembayaran, rekap delivery/ambil di toko.
- Rincian transaksi (maks. 2.000 baris terbaru) dengan daftar item per pesanan.
- **Unduh CSV** (UTF-8, pemisah titik koma agar langsung rapi di Excel versi Indonesia) dan **Cetak / PDF** (tampilan cetak sudah disesuaikan, gunakan "Simpan sebagai PDF" di dialog cetak browser).
- Penjual hanya dapat melihat data tokonya sendiri.

## File lain yang diubah
- `login.php`: mengenali role admin, menolak akun nonaktif.
- `index.php`: redirect sesuai role (termasuk admin).
- `penjual/dashboard.php`: tombol "Laporan Penjualan".
- Baru: `lib/helpers.php` (fungsi bantu bersama), `migration_admin.sql`, `setup_admin.php`, folder `admin/`, `penjual/laporan.php`.


## Tampilan HP (tanpa geser samping)

Di layar HP (lebar < 768px) semua halaman tersusun ke bawah, tidak ada lagi geser ke samping:

- **Tabel otomatis menjadi kartu.** Setiap baris tabel tampil sebagai satu kartu, kolomnya disusun ke bawah lengkap dengan labelnya (Pesanan, Pelanggan, Total, dst.). Label diisi otomatis dari judul kolom oleh `assets/mobile.js`, jadi tabel baru yang Anda tambahkan nanti ikut otomatis.
- **Menu admin** menjadi tombol "Menu" yang membuka daftar menu ke bawah.
- Tombol, filter, dan form tersusun satu kolom penuh; peta dan grafik tidak melebihi lebar layar.
- Tampilan desktop dan tablet tidak berubah.

File: `assets/mobile.css` dan `assets/mobile.js`, sudah dipasang di semua halaman (login, register, pelanggan, penjual, admin). Halaman baru yang Anda buat cukup menambahkan:

```html
<link rel="stylesheet" href="../assets/mobile.css">   <!-- sebelum </head> -->
<script src="../assets/mobile.js"></script>           <!-- sebelum </body> -->
```
(gunakan `assets/...` tanpa `../` bila halamannya di folder utama).
