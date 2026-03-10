<?php

class PostController {

    public function home() {

        global $mysqli;

        // Lấy dịch vụ (alias ten -> ten_danh_muc cho view)
        $dv = $mysqli->query("SELECT id, ten AS ten_danh_muc, mo_ta FROM danh_muc_dich_vu ORDER BY id DESC");
        $danh_muc = $dv ? $dv->fetch_all(MYSQLI_ASSOC) : [];

        // Lấy công trình (bảng có thể chưa tồn tại)
        $cong_trinh = [];
        $ct = @$mysqli->query("SELECT id, tieu_de, hinh_anh, ngay_hoan_thanh FROM cong_trinh ORDER BY id DESC LIMIT 6");
        if ($ct) {
            $cong_trinh = $ct->fetch_all(MYSQLI_ASSOC);
        }

        include __DIR__ . '/../views/public/home.php';
    }
}