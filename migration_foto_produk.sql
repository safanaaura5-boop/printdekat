-- Backup database sebelum menjalankan migration.
-- Jalankan satu kali pada database printdekat_marketplace.
ALTER TABLE produks
  ADD COLUMN IF NOT EXISTS foto_produk VARCHAR(255) NULL AFTER harga_dasar;
