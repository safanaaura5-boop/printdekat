-- PrintDekat: database untuk Admin
-- BACKUP DATABASE TERLEBIH DAHULU.
-- Jalankan sekali pada database printdekat_marketplace (setelah migration lainnya).

-- 1. Tambah role "admin" pada tabel users.
--    (Pendaftaran publik tetap hanya pelanggan/penjual; admin dibuat lewat setup_admin.php.)
ALTER TABLE users
  MODIFY role ENUM('pelanggan','penjual','admin') NOT NULL DEFAULT 'pelanggan';

-- 2. Status akun: 1 = aktif, 0 = dinonaktifkan oleh admin (tidak bisa login).
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS status_akun TINYINT(1) NOT NULL DEFAULT 1;

-- 3. Log aktivitas admin (audit trail).
CREATE TABLE IF NOT EXISTS admin_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NULL,
    aksi VARCHAR(60) NOT NULL,
    target_tipe VARCHAR(40) NULL,
    target_id INT NULL,
    keterangan VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_logs_created (created_at),
    INDEX idx_admin_logs_admin (admin_id),
    CONSTRAINT fk_admin_logs_user FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Index agar laporan penjualan (per toko + rentang tanggal) tetap cepat.
CREATE INDEX IF NOT EXISTS idx_orders_toko_status_tanggal ON orders (toko_id, status_order, tanggal_order);
