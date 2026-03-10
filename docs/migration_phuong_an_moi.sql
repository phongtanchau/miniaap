-- Phuong an moi: cong_viec_chi_tiet, gia_tron_goi, ty le giam cong tu viec 2

-- 1. Bang chi tiet cong viec khach chon (nhieu viec cho 1 don)
CREATE TABLE IF NOT EXISTS cong_viec_chi_tiet (
  id int(11) NOT NULL AUTO_INCREMENT,
  cong_viec_id int(11) NOT NULL,
  bang_gia_cong_viec_id int(11) NOT NULL,
  trong_goi tinyint(1) NOT NULL DEFAULT 0 COMMENT '1= tron goi bao vat tu',
  so_luong int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY cong_viec_id (cong_viec_id),
  KEY bang_gia_cong_viec_id (bang_gia_cong_viec_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Bang gia: them gia tron goi (gia ban da bao vat tu + cong + phi)
ALTER TABLE bang_gia_cong_viec
  ADD COLUMN gia_tron_goi int(11) DEFAULT NULL COMMENT 'Gia tron goi (bao vat tu + cong), ap dung khi khach tick Trong goi' AFTER don_gia;

-- 3. Cau hinh: % giam tien cong tu viec thu 2 tro di (tho da co mat)
INSERT INTO cau_hinh (ma, gia_tri, mo_ta) VALUES
  ('ty_le_giam_cong_tu_viec_2', '20', '% giam tien cong viec thu 2 tro di')
ON DUPLICATE KEY UPDATE gia_tri = VALUES(gia_tri);
