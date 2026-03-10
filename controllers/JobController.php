<?php

class JobController {

    public function create() {
        global $mysqli;

        $res_dm = $mysqli->query("
            SELECT id, ten
            FROM danh_muc_dich_vu
            WHERE trang_thai = 1
            ORDER BY ten
        ");
        $danh_muc = $res_dm->fetch_all(MYSQLI_ASSOC);

        $res_bg = $mysqli->query("
            SELECT id, danh_muc_id, ten_cong_viec, don_gia
            FROM bang_gia_cong_viec
            WHERE trang_thai = 1
            ORDER BY danh_muc_id, id
        ");
        $bang_gia_all = $res_bg ? $res_bg->fetch_all(MYSQLI_ASSOC) : [];
        $bang_gia_theo_danh_muc = [];
        foreach ($bang_gia_all as $bg) {
            $dm_id = (int)$bg['danh_muc_id'];
            if (!isset($bang_gia_theo_danh_muc[$dm_id])) {
                $bang_gia_theo_danh_muc[$dm_id] = [];
            }
            $bang_gia_theo_danh_muc[$dm_id][] = $bg;
        }

        include __DIR__ . '/../views/customer/job_create.php';
    }

    public function store() {

        global $mysqli;
    
        $khach_id = intval($_SESSION['user_id'] ?? 0);
        $tieu_de = trim($_POST['tieu_de'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $dia_chi = trim($_POST['dia_chi'] ?? '');
        $danh_muc_id = intval($_POST['danh_muc_id'] ?? 0);
        $ngay_hen = trim($_POST['ngay_hen'] ?? '');
        $gio_hen = trim($_POST['gio_hen'] ?? '');
    
        // truong moi
        $vi_do = trim($_POST['vi_do'] ?? '');
        $kinh_do = trim($_POST['kinh_do'] ?? '');
    
        // bat buoc: khach da login, co tieu de, co danh muc
        // dia chi: cho phep bo trong neu da co vi do + kinh do
        $thieu_dia_chi = (!$dia_chi && (!$vi_do || !$kinh_do));

        $job_ids = array_filter(array_map('intval', $_POST['job_id'] ?? []));
        if ($khach_id <= 0 || !$tieu_de || !$danh_muc_id || $thieu_dia_chi || empty($job_ids)) {
            header("Location: ?route=job.create");
            exit;
        }
    
        $thoi_gian_hen = null;
        if ($ngay_hen && $gio_hen) {
            $thoi_gian_hen = $ngay_hen . ' ' . $gio_hen . ':00';
        }
    
        $hinh_anh_path = null;
    
        if (isset($_FILES['hinh_anh']) && $_FILES['hinh_anh']['error'] === UPLOAD_ERR_OK) {
    
            $upload_dir = __DIR__ . '/../uploads';
    
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
    
            $ext = pathinfo($_FILES['hinh_anh']['name'], PATHINFO_EXTENSION);
            $ext = strtolower($ext);
    
            $ten_file = time() . '_' . bin2hex(random_bytes(4));
    
            if ($ext) {
                $ten_file .= '.' . $ext;
            }
    
            $full_path = $upload_dir . '/' . $ten_file;
    
            if (move_uploaded_file($_FILES['hinh_anh']['tmp_name'], $full_path)) {
                $hinh_anh_path = 'uploads/' . $ten_file;
            }
        }
    
        $stmt = $mysqli->prepare("
            INSERT INTO cong_viec 
            (khach_id, danh_muc_id, tieu_de, mo_ta, dia_chi, vi_do, kinh_do, hinh_anh, thoi_gian_hen, trang_thai)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'MOI')
        ");
    
        $stmt->bind_param("iisssssss",
            $khach_id,
            $danh_muc_id,
            $tieu_de,
            $mo_ta,
            $dia_chi,
            $vi_do,
            $kinh_do,
            $hinh_anh_path,
            $thoi_gian_hen
        );
    
        $stmt->execute();
        $cong_viec_id = $mysqli->insert_id;

        foreach ($job_ids as $bid) {
            if ($bid <= 0) continue;
            $trong_goi = isset($_POST['trong_goi_' . $bid]) ? 1 : 0;
            $so_luong = max(1, (int)($_POST['so_luong_' . $bid] ?? 1));
            $stmt_ct = $mysqli->prepare("
                INSERT INTO cong_viec_chi_tiet (cong_viec_id, bang_gia_cong_viec_id, trong_goi, so_luong)
                VALUES (?, ?, ?, ?)
            ");
            $stmt_ct->bind_param("iiii", $cong_viec_id, $bid, $trong_goi, $so_luong);
            $stmt_ct->execute();
        }

        header("Location: ?route=job.bill&id=" . (int)$cong_viec_id);
        exit;
    }

    public function bill() {
        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';

        $id = (int)($_GET['id'] ?? 0);
        $khach_id = (int)($_SESSION['user_id'] ?? 0);
        if ($id <= 0 || $khach_id <= 0) {
            header("Location: ?route=job.create");
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT cv.*, dm.ten AS ten_danh_muc
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON dm.id = cv.danh_muc_id
            WHERE cv.id = ? AND cv.khach_id = ?
        ");
        $stmt->bind_param("ii", $id, $khach_id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();
        if (!$job) {
            header("Location: ?route=customer.jobs");
            exit;
        }

        $chi_tiet = [];
        $res = $mysqli->query("
            SELECT cct.id, cct.so_luong, cct.trong_goi,
                   bg.ten_cong_viec, bg.don_gia, bg.gia_tron_goi
            FROM cong_viec_chi_tiet cct
            JOIN bang_gia_cong_viec bg ON bg.id = cct.bang_gia_cong_viec_id
            WHERE cct.cong_viec_id = $id
            ORDER BY cct.id
        ");
        if ($res) {
            $chi_tiet = $res->fetch_all(MYSQLI_ASSOC);
        }

        $phi_quan_ly_pct = (float) cau_hinh('phi_quan_ly_phan_tram', '0');
        $thue_pct = (float) cau_hinh('thue_phan_tram', '0');
        $ty_le_giam_cong_tu_2 = (float) cau_hinh('ty_le_giam_cong_tu_viec_2', '20');

        $bill_lines = [];
        $tong_du_kien = 0;
        $labor_index = 0;
        foreach ($chi_tiet as $cct) {
            $sl = max(1, (int)($cct['so_luong'] ?? 1));
            $don_gia = (int)$cct['don_gia'];
            $gia_tron_goi = isset($cct['gia_tron_goi']) ? (int)$cct['gia_tron_goi'] : null;

            if (!empty($cct['trong_goi'])) {
                $gia = ($gia_tron_goi !== null && $gia_tron_goi > 0) ? $gia_tron_goi : $don_gia;
                $tt = (int) round($gia * $sl);
                $ghi_chu = 'Trọn gói';
            } else {
                if ($labor_index === 0) {
                    $tt = (int) round($don_gia * $sl * (1 + $phi_quan_ly_pct/100) * (1 + $thue_pct/100));
                    $ghi_chu = 'Đơn giá × ' . $sl;
                } else {
                    $tt = (int) round($don_gia * $sl * (1 - $ty_le_giam_cong_tu_2/100) * (1 + $phi_quan_ly_pct/100) * (1 + $thue_pct/100));
                    $ghi_chu = 'Đơn giá × ' . $sl . ' (giảm ' . (int)$ty_le_giam_cong_tu_2 . '% từ việc thứ 2)';
                }
                $labor_index++;
            }

            $tong_du_kien += $tt;
            $bill_lines[] = [
                'ten' => $cct['ten_cong_viec'],
                'so_luong' => $sl,
                'don_gia' => $don_gia,
                'thanh_tien' => $tt,
                'ghi_chu' => $ghi_chu,
                'trong_goi' => !empty($cct['trong_goi']),
            ];
        }

        include __DIR__ . '/../views/customer/job_bill.php';
    }

    public function success() {
        echo "<h3>Tao cong viec thanh cong</h3>";
    }
}