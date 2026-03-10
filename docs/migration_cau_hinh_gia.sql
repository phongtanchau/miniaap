-- Chay cac lenh sau de them cau hinh gia va don vi tinh tien cong.
-- 1. Bang cau hinh (thue, % giam phat sinh, phi quan ly, du phong bao hanh...)
CREATE TABLE IF NOT EXISTS cau_hinh (
  ma varchar(50) NOT NULL PRIMARY KEY,
  gia_tri varchar(100) NOT NULL DEFAULT '0',
  mo_ta text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cau_hinh (ma, gia_tri, mo_ta) VALUES
  ('thue_phan_tram', '10', 'Thue % ap dung vat tu ngoai / tong hoa don'),
  ('ty_le_giam_phat_sinh_phan_tram', '20', '% giam cho viec phat sinh (tho da co mat)'),
  ('phi_quan_ly_phan_tram', '5', 'Phi quan ly % ap vao tien cong'),
  ('du_phong_bao_hanh_phan_tram', '0', '% du phong bao hanh (sau nay dung)')
ON DUPLICATE KEY UPDATE gia_tri = VALUES(gia_tri);

-- 2. Bang gia cong viec: them don vi (lan = 1 lan, cai = theo so luong)
ALTER TABLE bang_gia_cong_viec
  ADD COLUMN don_vi enum('lan','cai') NOT NULL DEFAULT 'lan' AFTER don_gia,
  ADD COLUMN is_tien_cong_chinh tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = dung lam tien cong chinh cho danh muc' AFTER don_vi;

-- Danh dau 1 dong moi danh_muc lam "tien cong chinh" (neu chua co thi cap nhat thu cong 1 dong/danh_muc)
-- Vi du: danh_muc_id 1 (Sua dien) chon 1 dong la CHINH, danh_muc_id 5 (Lap dat) co the la "Lap bong den" don_vi=cai.

-- 3. Cong viec: so luong cho cong viec chinh (vd so bong den)
ALTER TABLE cong_viec
  ADD COLUMN so_luong int(11) NOT NULL DEFAULT 1 AFTER danh_muc_id;

-- 4. (Tuy chon) Danh dau 1 dong moi danh_muc lam "tien cong chinh" de tu dong tinh tien cong
-- Vi du: dong id=1 (Thay CB dien) lam tien cong chinh cho danh_muc 1 (Sua dien)
-- UPDATE bang_gia_cong_viec SET is_tien_cong_chinh = 1 WHERE id = 1;
-- Neu muon "lap bong den" tinh theo so luong: them 1 dong moi voi don_vi='cai', is_tien_cong_chinh=1 cho danh_muc tuong ung.
