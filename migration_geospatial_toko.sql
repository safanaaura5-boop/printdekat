-- PrintDekat: foto toko + lokasi geospatial
-- BACKUP DATABASE TERLEBIH DAHULU.
-- Jalankan sekali pada database printdekat_marketplace.

ALTER TABLE tokos
  ADD COLUMN IF NOT EXISTS foto_toko VARCHAR(255) NULL AFTER alamat,
  ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,7) NULL AFTER foto_toko,
  ADD COLUMN IF NOT EXISTS longitude DECIMAL(10,7) NULL AFTER latitude,
  ADD COLUMN IF NOT EXISTS lokasi POINT NULL AFTER longitude;

-- Mengisi kolom POINT untuk toko yang sudah mempunyai koordinat.
UPDATE tokos
SET lokasi = POINT(longitude, latitude)
WHERE latitude IS NOT NULL AND longitude IS NOT NULL;

-- Index koordinat numerik untuk pencarian dasar.
CREATE INDEX idx_tokos_latitude ON tokos(latitude);
CREATE INDEX idx_tokos_longitude ON tokos(longitude);
