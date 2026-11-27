-- Jalankan setelah migration_printdekat.sql
-- Menyembunyikan pesanan yang sudah selesai/dibatalkan dari riwayat pelanggan tanpa menghapus data transaksi.
ALTER TABLE orders ADD COLUMN IF NOT EXISTS dihapus_pelanggan TINYINT(1) NOT NULL DEFAULT 0 AFTER total_harga;
CREATE INDEX IF NOT EXISTS idx_orders_pelanggan_riwayat ON orders (pelanggan_id, dihapus_pelanggan, tanggal_order);
