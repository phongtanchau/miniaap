<?php

class CustomerController {

    public function jobs() {

        global $mysqli;

        $khach_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($khach_id <= 0) {
            header('Location: ?route=dev.panel');
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT 
                cv.id,
                cv.tieu_de,
                cv.mo_ta,
                cv.dia_chi,
                cv.trang_thai,
                cv.ngay_tao,
                cv.thoi_gian_hen,
                dm.ten AS ten_danh_muc,
                nd.ho_ten AS ten_tho,
                nd.so_dien_thoai AS sdt_tho,
                COALESCE(dg.so_sao_tb, 0) AS so_sao_tb,
                CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM cong_viec cv2 
                        WHERE cv2.tho_id = cv.tho_id 
                        AND cv2.id != cv.id 
                        AND cv2.trang_thai IN ('DANG_DI_CHUYEN','DANG_LAM','BAO_CAO','CHO_THANH_TOAN')
                    ) THEN 'Dang ban'
                    ELSE 'Ranh'
                    END AS trang_thai_tho,
                hd.id AS hoa_don_id,
                COALESCE(hd.da_thanh_toan, 0) AS hoa_don_da_thanh_toan
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON cv.danh_muc_id = dm.id
            LEFT JOIN nguoi_dung nd ON cv.tho_id = nd.id
            LEFT JOIN (
                SELECT tho_id, ROUND(AVG(so_sao), 1) AS so_sao_tb 
                FROM danh_gia 
                GROUP BY tho_id
            ) dg ON dg.tho_id = cv.tho_id
            LEFT JOIN hoa_don hd ON hd.cong_viec_id = cv.id
            WHERE cv.khach_id = ?
            ORDER BY cv.id DESC
        ");
        $stmt->bind_param("i", $khach_id);
        $stmt->execute();
        $jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/customer/customer_jobs.php';
    }
}
