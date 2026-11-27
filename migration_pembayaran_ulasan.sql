-- BACKUP DATABASE TERLEBIH DAHULU.
-- Jalankan sekali pada database printdekat_marketplace.
ALTER TABLE pembayaran
  ADD COLUMN IF NOT EXISTS catatan_verifikasi TEXT NULL,
  ADD COLUMN IF NOT EXISTS diverifikasi_oleh INT NULL,
  ADD COLUMN IF NOT EXISTS tanggal_verifikasi DATETIME NULL;

-- Foreign key opsional untuk mencatat penjual yang memverifikasi.
-- Jika constraint sudah ada di instalasi Anda, lewati bagian ini.
ALTER TABLE pembayaran
  ADD CONSTRAINT pembayaran_ibfk_2
  FOREIGN KEY (diverifikasi_oleh) REFERENCES users(user_id)
  ON DELETE SET NULL;
