<?php

class InvoiceController {

    public function show() {

        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';
        auto_release_worker_balance();

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo 'Hóa đơn không hợp lệ.';
            return;
        }

        $user_id = (int)($_SESSION['user_id'] ?? 0);
        $vai_tro = $_SESSION['vai_tro'] ?? '';
        if ($user_id <= 0) {
            header('Location: ?route=dev.panel');
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT
                hd.*,
                cv.id AS cong_viec_id,
                cv.tieu_de,
                cv.dia_chi,
                cv.khach_id,
                cv.tho_id,
                cv.hoan_thanh_luc,
                cv.ngay_tao AS cong_viec_ngay_tao
            FROM hoa_don hd
            JOIN cong_viec cv ON cv.id = hd.cong_viec_id
            WHERE hd.id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $hoa_don = $stmt->get_result()->fetch_assoc();

        if (!$hoa_don) {
            echo 'Không tìm thấy hóa đơn.';
            return;
        }

        $cho_phep = ($vai_tro === 'admin')
            || ($vai_tro === 'khach' && (int)$hoa_don['khach_id'] === $user_id)
            || ($vai_tro === 'tho' && (int)$hoa_don['tho_id'] === $user_id);

        if (!$cho_phep) {
            echo 'Bạn không có quyền xem hóa đơn này.';
            return;
        }

        $stmt2 = $mysqli->prepare("
            SELECT loai, mo_ta, so_luong, don_gia, thanh_tien
            FROM chi_tiet_hoa_don
            WHERE hoa_don_id = ?
            ORDER BY loai, id
        ");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $chi_tiet = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

        $tien_vat_tu = (int)($hoa_don['tien_vat_tu'] ?? 0);
        $tien_cong = (int)($hoa_don['tien_cong'] ?? 0);
        if ($tien_vat_tu === 0 && $tien_cong === 0) {
            foreach ($chi_tiet as $d) {
                if (($d['loai'] ?? '') === 'VAT_TU') {
                    $tien_vat_tu += (int)$d['thanh_tien'];
                } else {
                    $tien_cong += (int)$d['thanh_tien'];
                }
            }
        }

        $vietqr_url = vietqr_url($hoa_don['ma_hoa_don'], (int)$hoa_don['tong_tien']);

        $da_thanh_toan = isset($hoa_don['da_thanh_toan']) ? (int)$hoa_don['da_thanh_toan'] : 0;
        $ngay_thanh_toan = $hoa_don['ngay_thanh_toan'] ?? null;
        $is_admin = ($vai_tro === 'admin');

        // Nếu admin: lấy trạng thái khiếu nại để hiển thị luồng xử lý thủ công
        $hasComplaint = false;

        $cong_viec_id = (int)($hoa_don['cong_viec_id'] ?? 0);
        if ($is_admin && $cong_viec_id > 0) {
            // Có khiếu nại chưa xử lý không?
            $stmtKn = $mysqli->prepare("
                SELECT 1
                FROM khieu_nai
                WHERE cong_viec_id = ?
                  AND trang_thai = 'MOI'
                LIMIT 1
            ");
            $stmtKn->bind_param("i", $cong_viec_id);
            $stmtKn->execute();
            $hasComplaint = (bool)$stmtKn->get_result()->fetch_assoc();

        }

        include __DIR__ . '/../views/invoice/show.php';
    }

    /**
     * Admin xác nhận đã thanh toán (sau khi khách chuyển khoản).
     */
    public function confirmPaid() {
        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';

        if (($_SESSION['vai_tro'] ?? '') !== 'admin') {
            header('Location: ?route=admin.jobs');
            exit;
        }

        $id = (int)($_POST['hoa_don_id'] ?? 0);
        if ($id <= 0) {
            header('Location: ?route=admin.jobs');
            exit;
        }

        $admin_id = (int)$_SESSION['user_id'];
        // Transaction để tránh trạng thái nửa vời (đã thanh toán nhưng chưa cộng ví thợ)
        $mysqli->begin_transaction();

        try {
            $stmt = $mysqli->prepare("
                UPDATE hoa_don
                SET da_thanh_toan = 1, ngay_thanh_toan = NOW(), nguoi_xac_nhan_id = ?
                WHERE id = ?
            ");
            $stmt->bind_param("ii", $admin_id, $id);
            $stmt->execute();

            // Sau khi xác nhận thanh toán, cập nhật luôn trạng thái công việc sang HOAN_TAT
            $stmtCv = $mysqli->prepare("
                SELECT cong_viec_id 
                FROM hoa_don 
                WHERE id = ?
                LIMIT 1
            ");
            $stmtCv->bind_param("i", $id);
            $stmtCv->execute();
            $rowCv = $stmtCv->get_result()->fetch_assoc();

            if ($rowCv && !empty($rowCv['cong_viec_id'])) {
                $cong_viec_id = (int)$rowCv['cong_viec_id'];

                $stmtUpdCv = $mysqli->prepare("
                    UPDATE cong_viec
                    SET trang_thai = 'HOAN_TAT'
                    WHERE id = ?
                ");
                $stmtUpdCv->bind_param("i", $cong_viec_id);
                $stmtUpdCv->execute();

                // Nếu có khiếu nại đang chờ xử lý thì đánh dấu đã xử lý để chuông không còn báo.
                $stmtKnUpd = $mysqli->prepare("
                    UPDATE khieu_nai
                    SET trang_thai = 'DA_XU_LY'
                    WHERE cong_viec_id = ?
                      AND trang_thai = 'MOI'
                ");
                $stmtKnUpd->bind_param("i", $cong_viec_id);
                $stmtKnUpd->execute();

                // Ghi log trạng thái hoàn tất
                $status = 'HOAN_TAT';
                $stmtLog = $mysqli->prepare("
                    INSERT INTO cong_viec_log (cong_viec_id, trang_thai, user_id)
                    VALUES (?, ?, ?)
                ");
                $stmtLog->bind_param("isi", $cong_viec_id, $status, $admin_id);
                $stmtLog->execute();

                // ===========================
                // Lưu bút toán chờ chi trả ví thợ (giữ 15 ngày)
                // ===========================
                ensure_chi_tra_tho_release_columns();
                // Chống cộng trùng: nếu đã có chi_tra_tho cho hóa đơn này thì bỏ qua.
                $stmtCheck = $mysqli->prepare("SELECT hoa_don_id FROM chi_tra_tho WHERE hoa_don_id = ? LIMIT 1");
                $stmtCheck->bind_param("i", $id);
                $stmtCheck->execute();
                $paidExists = $stmtCheck->get_result()->fetch_assoc();

                if (!$paidExists) {
                    // Lấy thợ thực hiện
                    $stmtTho = $mysqli->prepare("SELECT tho_id FROM cong_viec WHERE id = ? LIMIT 1");
                    $stmtTho->bind_param("i", $cong_viec_id);
                    $stmtTho->execute();
                    $rowTho = $stmtTho->get_result()->fetch_assoc();
                    $tho_id = isset($rowTho['tho_id']) ? (int)$rowTho['tho_id'] : 0;

                    if ($tho_id > 0) {
                        // Tiền công net: SUM(gia_goc*so_luong) của CONG_VIEC
                        // Hoàn vật tư ngoài net: SUM(gia_goc*so_luong) của VAT_TU với nguon='NGOAI'
                        $stmtSum = $mysqli->prepare("
                            SELECT
                                SUM(CASE WHEN loai='CONG_VIEC' THEN gia_goc * so_luong ELSE 0 END) AS tien_cong_net,
                                SUM(CASE WHEN loai='VAT_TU' AND nguon='NGOAI' THEN gia_goc * so_luong ELSE 0 END) AS vat_tu_ngoai_net
                            FROM chi_tiet_hoa_don
                            WHERE hoa_don_id = ?
                        ");
                        $stmtSum->bind_param("i", $id);
                        $stmtSum->execute();
                        $sum = $stmtSum->get_result()->fetch_assoc() ?: [];
                        $tien_cong_net = (int)($sum['tien_cong_net'] ?? 0);
                        $vat_tu_ngoai_net = (int)($sum['vat_tu_ngoai_net'] ?? 0);
                        $tong_chi = $tien_cong_net + $vat_tu_ngoai_net;

                        // Ghi bảng chi trả
                        $stmtIns = $mysqli->prepare("
                            INSERT INTO chi_tra_tho
                            (hoa_don_id, cong_viec_id, tho_id, tien_cong_net, vat_tu_ngoai_net, tong_chi, nguoi_thuc_hien_id, da_cong_so_du, tu_choi_chi_tra)
                            VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0)
                        ");
                        $stmtIns->bind_param("iiiiiii", $id, $cong_viec_id, $tho_id, $tien_cong_net, $vat_tu_ngoai_net, $tong_chi, $admin_id);
                        $stmtIns->execute();
                    }
                }
            }

            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }

        header('Location: ?route=invoice.show&id=' . $id);
        exit;
    }

    /**
     * Admin từ chối chi trả cho thợ (nhưng vẫn xác nhận hóa đơn với khách).
     * Không insert chi_tra_tho / không cộng so_du cho thợ.
     */
    public function rejectPaid() {
        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';
        ensure_chi_tra_tho_release_columns();

        if (($_SESSION['vai_tro'] ?? '') !== 'admin') {
            header('Location: ?route=admin.jobs');
            exit;
        }

        $id = (int)($_POST['hoa_don_id'] ?? 0);
        if ($id <= 0) {
            header('Location: ?route=admin.jobs');
            exit;
        }

        $admin_id = (int)$_SESSION['user_id'];

        $mysqli->begin_transaction();
        try {
            // Xác nhận với khách
            $stmt = $mysqli->prepare("
                UPDATE hoa_don
                SET da_thanh_toan = 1, ngay_thanh_toan = NOW(), nguoi_xac_nhan_id = ?
                WHERE id = ?
            ");
            $stmt->bind_param("ii", $admin_id, $id);
            $stmt->execute();

            // Lấy cong_viec_id
            $stmtCv = $mysqli->prepare("
                SELECT cong_viec_id
                FROM hoa_don
                WHERE id = ?
                LIMIT 1
            ");
            $stmtCv->bind_param("i", $id);
            $stmtCv->execute();
            $rowCv = $stmtCv->get_result()->fetch_assoc();

            if ($rowCv && !empty($rowCv['cong_viec_id'])) {
                $cong_viec_id = (int)$rowCv['cong_viec_id'];

                // Cập nhật trạng thái công việc thành hoàn tất
                $stmtUpdCv = $mysqli->prepare("
                    UPDATE cong_viec
                    SET trang_thai = 'HOAN_TAT'
                    WHERE id = ?
                ");
                $stmtUpdCv->bind_param("i", $cong_viec_id);
                $stmtUpdCv->execute();

                // Đánh dấu khiếu nại đã xử lý (tuỳ trường hợp, admin quyết định từ chối)
                $stmtKnUpd = $mysqli->prepare("
                    UPDATE khieu_nai
                    SET trang_thai = 'TU_CHOI'
                    WHERE cong_viec_id = ?
                      AND trang_thai = 'MOI'
                ");
                $stmtKnUpd->bind_param("i", $cong_viec_id);
                $stmtKnUpd->execute();

                // Nếu đã có bút toán chi_tra_tho thì đánh dấu từ chối chi trả.
                $stmtMark = $mysqli->prepare("
                    UPDATE chi_tra_tho
                    SET tu_choi_chi_tra = 1
                    WHERE hoa_don_id = ?
                ");
                $stmtMark->bind_param("i", $id);
                $stmtMark->execute();

                // Ghi log trạng thái
                $status = 'HOAN_TAT';
                $stmtLog = $mysqli->prepare("
                    INSERT INTO cong_viec_log (cong_viec_id, trang_thai, user_id)
                    VALUES (?, ?, ?)
                ");
                $stmtLog->bind_param("isi", $cong_viec_id, $status, $admin_id);
                $stmtLog->execute();
            }

            // Không insert chi_tra_tho / không cộng so_du
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }

        header('Location: ?route=invoice.show&id=' . $id);
        exit;
    }
}
