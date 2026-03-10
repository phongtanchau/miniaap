-- Trạng thái thanh toán hóa đơn (admin xác nhận khi khách đã chuyển khoản/thanh toán)

ALTER TABLE hoa_don
  ADD COLUMN da_thanh_toan tinyint(1) NOT NULL DEFAULT 0 COMMENT '1= đã xác nhận thanh toán' AFTER tong_tien,
  ADD COLUMN ngay_thanh_toan datetime DEFAULT NULL COMMENT 'Thời điểm admin xác nhận' AFTER da_thanh_toan,
  ADD COLUMN nguoi_xac_nhan_id int(11) DEFAULT NULL COMMENT 'Admin xác nhận' AFTER ngay_thanh_toan;
