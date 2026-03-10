<?php

class InvoiceController {

    public function show() {

        global $mysqli;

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
            SELECT hd.*, cv.tieu_de, cv.dia_chi, cv.khach_id, cv.tho_id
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

        require_once __DIR__ . '/../app/helpers.php';
        $vietqr_url = vietqr_url($hoa_don['ma_hoa_don'], (int)$hoa_don['tong_tien']);

        $da_thanh_toan = isset($hoa_don['da_thanh_toan']) ? (int)$hoa_don['da_thanh_toan'] : 0;
        $ngay_thanh_toan = $hoa_don['ngay_thanh_toan'] ?? null;
        $is_admin = ($vai_tro === 'admin');

        include __DIR__ . '/../views/invoice/show.php';
    }

    /**
     * Admin xác nhận đã thanh toán (sau khi khách chuyển khoản).
     */
    public function confirmPaid() {
        global $mysqli;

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
        $stmt = $mysqli->prepare("
            UPDATE hoa_don
            SET da_thanh_toan = 1, ngay_thanh_toan = NOW(), nguoi_xac_nhan_id = ?
            WHERE id = ?
        ");
        $stmt->bind_param("ii", $admin_id, $id);
        $stmt->execute();

        header('Location: ?route=invoice.show&id=' . $id);
        exit;
    }
}
