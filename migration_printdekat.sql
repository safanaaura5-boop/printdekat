-- BACKUP DATABASE TERLEBIH DAHULU.
-- Jalankan sekali pada database printdekat_marketplace.
ALTER TABLE orders ADD COLUMN IF NOT EXISTS catatan TEXT NULL AFTER total_harga;
