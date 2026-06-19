<?php

class CustomerController {

    public function create() {
        global $mysqli;

        $res_dm = $mysqli->query("
            SELECT id, ten
            FROM danh_muc_dich_vu
            WHERE trang_thai = 1
            ORDER BY ten
        ");
        $danh_muc = $res_dm ? $res_dm->fetch_all(MYSQLI_ASSOC) : [];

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

        include __DIR__ . '/../views/customer/customer_create.php';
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
    
        $vi_do = trim($_POST['vi_do'] ?? '');
        $kinh_do = trim($_POST['kinh_do'] ?? '');
    
        $thieu_dia_chi = (!$dia_chi && (!$vi_do || !$kinh_do));

        $job_ids = array_filter(array_map('intval', $_POST['job_id'] ?? []));
        if ($khach_id <= 0 || !$tieu_de || !$danh_muc_id || $thieu_dia_chi || empty($job_ids)) {
            header("Location: ?route=customer.create");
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

        header("Location: ?route=customer.bill&id=" . (int)$cong_viec_id);
        exit;
    }

    public function bill() {
        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';

        $id = (int)($_GET['id'] ?? 0);
        $khach_id = (int)($_SESSION['user_id'] ?? 0);
        if ($id <= 0 || $khach_id <= 0) {
            header("Location: ?route=customer.create");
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

        // V2: tách cấu hình tiền công riêng. Có fallback sang key cũ để tương thích.
        $phi_quan_ly_pct = (float) cau_hinh('tien_cong_phi_phan_tram', cau_hinh('phi_quan_ly_phan_tram', '0'));
        $thue_pct = (float) cau_hinh('tien_cong_thue_phan_tram', cau_hinh('thue_phan_tram', '0'));
        $ty_le_giam_cong_tu_2 = (float) cau_hinh('tien_cong_ty_le_viec_tu_2', cau_hinh('ty_le_giam_cong_tu_viec_2', '20'));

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
                $base = $don_gia * $sl;
                if ($labor_index > 0) {
                    $base = (int) round($base * (1 - $ty_le_giam_cong_tu_2 / 100));
                    $ghi_chu = 'Đơn giá × ' . $sl . ' (giảm ' . (int)$ty_le_giam_cong_tu_2 . '% từ việc thứ 2)';
                } else {
                    $ghi_chu = 'Đơn giá × ' . $sl;
                }
                // Theo mô tả: phí áp vào tiền công trước, rồi thuế áp lên tiền công sau phí
                $phi = (int) round($base * ($phi_quan_ly_pct / 100));
                $thue = (int) round(($base + $phi) * ($thue_pct / 100));
                $tt = $base + $phi + $thue;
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

        include __DIR__ . '/../views/customer/customer_bill.php';
    }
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
                cv.hoan_thanh_luc,
                dm.ten AS ten_danh_muc,
                nd.ho_ten AS ten_tho,
                nd.so_dien_thoai AS sdt_tho,
                dg_khach.so_sao AS so_sao_cua_toi,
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
            LEFT JOIN danh_gia dg_khach 
                ON dg_khach.cong_viec_id = cv.id 
                AND dg_khach.khach_id = ?
            LEFT JOIN (
                SELECT tho_id, ROUND(AVG(so_sao), 1) AS so_sao_tb 
                FROM danh_gia 
                GROUP BY tho_id
            ) dg ON dg.tho_id = cv.tho_id
            LEFT JOIN hoa_don hd ON hd.cong_viec_id = cv.id
                AND hd.id = (SELECT MAX(h2.id) FROM hoa_don h2 WHERE h2.cong_viec_id = cv.id)
            WHERE cv.khach_id = ?
            ORDER BY cv.id DESC
        ");
        $stmt->bind_param("ii", $khach_id, $khach_id);
        $stmt->execute();
        $jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/customer/customer_jobs.php';
    }

    public function rate() {

        global $mysqli;

        $khach_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($khach_id <= 0) {
            header('Location: ?route=dev.panel');
            exit;
        }

        $job_id = (int) ($_GET['id'] ?? 0);
        if ($job_id <= 0) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT cv.*, dm.ten AS ten_danh_muc, nd.ho_ten AS ten_tho
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON dm.id = cv.danh_muc_id
            LEFT JOIN nguoi_dung nd ON nd.id = cv.tho_id
            WHERE cv.id = ? 
              AND cv.khach_id = ?
              AND cv.tho_id IS NOT NULL
              AND cv.trang_thai IN ('CHO_THANH_TOAN','HOAN_TAT')
        ");
        $stmt->bind_param("ii", $job_id, $khach_id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();

        if (!$job) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $co_the_danh_gia = true;
        if (!empty($job['hoan_thanh_luc']) || !empty($job['ngay_tao'])) {
            $ref = !empty($job['hoan_thanh_luc']) ? $job['hoan_thanh_luc'] : $job['ngay_tao'];
            $ht = new DateTime($ref);
            $now = new DateTime();
            $diffDays = (int)$now->diff($ht)->days;
            if ($diffDays > 15) {
                $co_the_danh_gia = false;
            }
        }

        $stmt2 = $mysqli->prepare("
            SELECT * 
            FROM danh_gia 
            WHERE cong_viec_id = ? AND khach_id = ?
            LIMIT 1
        ");
        $stmt2->bind_param("ii", $job_id, $khach_id);
        $stmt2->execute();
        $rating = $stmt2->get_result()->fetch_assoc() ?: null;

        // Nếu đã quá 15 ngày và chưa từng đánh giá thì không cho vào form
        if (!$co_the_danh_gia && !$rating) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        include __DIR__ . '/../views/customer/customer_rating.php';
    }

    public function rateSave() {

        global $mysqli;

        $khach_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($khach_id <= 0) {
            header('Location: ?route=dev.panel');
            exit;
        }

        $job_id = (int) ($_POST['cong_viec_id'] ?? 0);
        $so_sao = (int) ($_POST['so_sao'] ?? 0);
        $noi_dung = trim($_POST['noi_dung'] ?? '');

        if ($job_id <= 0 || $so_sao < 1 || $so_sao > 5) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT cv.id, cv.tho_id, cv.hoan_thanh_luc, cv.ngay_tao
            FROM cong_viec cv
            WHERE cv.id = ? 
              AND cv.khach_id = ?
              AND cv.tho_id IS NOT NULL
              AND cv.trang_thai IN ('CHO_THANH_TOAN','HOAN_TAT')
        ");
        $stmt->bind_param("ii", $job_id, $khach_id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();

        if (!$job) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        if (!empty($job['hoan_thanh_luc']) || !empty($job['ngay_tao'])) {
            $ref = !empty($job['hoan_thanh_luc']) ? $job['hoan_thanh_luc'] : $job['ngay_tao'];
            $ht = new DateTime($ref);
            $now = new DateTime();
            $diffDays = (int)$now->diff($ht)->days;
            if ($diffDays > 15) {
                header('Location: ?route=customer.jobs');
                exit;
            }
        }

        $tho_id = (int) $job['tho_id'];

        $stmtCheck = $mysqli->prepare("
            SELECT id 
            FROM danh_gia 
            WHERE cong_viec_id = ? AND khach_id = ?
            LIMIT 1
        ");
        $stmtCheck->bind_param("ii", $job_id, $khach_id);
        $stmtCheck->execute();
        $existing = $stmtCheck->get_result()->fetch_assoc();

        if ($existing) {
            $stmtUpd = $mysqli->prepare("
                UPDATE danh_gia
                SET so_sao = ?, noi_dung = ?
                WHERE id = ?
            ");
            $id = (int) $existing['id'];
            $stmtUpd->bind_param("isi", $so_sao, $noi_dung, $id);
            $stmtUpd->execute();
        } else {
            $stmtIns = $mysqli->prepare("
                INSERT INTO danh_gia (cong_viec_id, tho_id, khach_id, so_sao, noi_dung)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtIns->bind_param("iiiis", $job_id, $tho_id, $khach_id, $so_sao, $noi_dung);
            $stmtIns->execute();
        }

        header('Location: ?route=customer.reviews');
        exit;
    }

    public function reviews() {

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
                cv.dia_chi,
                cv.trang_thai,
                cv.thoi_gian_hen,
                dm.ten AS ten_danh_muc,
                nd.ho_ten AS ten_tho,
                dg_khach.so_sao AS so_sao_cua_toi,
                COALESCE(dg.so_sao_tb, 0) AS so_sao_tb
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON cv.danh_muc_id = dm.id
            LEFT JOIN nguoi_dung nd ON cv.tho_id = nd.id
            LEFT JOIN danh_gia dg_khach 
                ON dg_khach.cong_viec_id = cv.id 
                AND dg_khach.khach_id = ?
            LEFT JOIN (
                SELECT tho_id, ROUND(AVG(so_sao), 1) AS so_sao_tb 
                FROM danh_gia 
                GROUP BY tho_id
            ) dg ON dg.tho_id = cv.tho_id
            WHERE cv.khach_id = ?
              AND cv.tho_id IS NOT NULL
              AND cv.trang_thai IN ('CHO_THANH_TOAN','HOAN_TAT')
            ORDER BY cv.id DESC
        ");
        $stmt->bind_param("ii", $khach_id, $khach_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $chua_danh_gia = [];
        $da_danh_gia = [];
        foreach ($rows as $r) {
            $so_sao = isset($r['so_sao_cua_toi']) ? (int)$r['so_sao_cua_toi'] : 0;
            if ($so_sao > 0) {
                $da_danh_gia[] = $r;
            } else {
                $chua_danh_gia[] = $r;
            }
        }

        include __DIR__ . '/../views/customer/customer_reviews.php';
    }

    public function complaint() {

        global $mysqli;

        $khach_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($khach_id <= 0) {
            header('Location: ?route=dev.panel');
            exit;
        }

        $job_id = (int) ($_GET['id'] ?? 0);
        if ($job_id <= 0) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT cv.*, dm.ten AS ten_danh_muc, nd.ho_ten AS ten_tho
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON dm.id = cv.danh_muc_id
            LEFT JOIN nguoi_dung nd ON nd.id = cv.tho_id
            WHERE cv.id = ?
              AND cv.khach_id = ?
              AND cv.tho_id IS NOT NULL
              AND cv.trang_thai IN ('CHO_THANH_TOAN','HOAN_TAT')
        ");
        $stmt->bind_param("ii", $job_id, $khach_id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();

        if (!$job) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $stmt2 = $mysqli->prepare("
            SELECT *
            FROM danh_gia
            WHERE cong_viec_id = ? AND khach_id = ?
            LIMIT 1
        ");
        $stmt2->bind_param("ii", $job_id, $khach_id);
        $stmt2->execute();
        $rating = $stmt2->get_result()->fetch_assoc() ?: null;

        if (!$rating) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        // Lấy khiếu nại (nếu đã gửi trước đó)
        $stmtKn = $mysqli->prepare("
            SELECT *
            FROM khieu_nai
            WHERE cong_viec_id = ? AND khach_id = ?
            LIMIT 1
        ");
        $stmtKn->bind_param("ii", $job_id, $khach_id);
        $stmtKn->execute();
        $complaint = $stmtKn->get_result()->fetch_assoc() ?: null;

        include __DIR__ . '/../views/customer/customer_complaint.php';
    }

    public function complaintSave() {

        global $mysqli;

        $khach_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($khach_id <= 0) {
            header('Location: ?route=dev.panel');
            exit;
        }

        $job_id = (int) ($_POST['cong_viec_id'] ?? 0);
        $noi_dung = trim($_POST['noi_dung'] ?? '');

        if ($job_id <= 0 || $noi_dung === '') {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT cv.id, cv.tho_id
            FROM cong_viec cv
            WHERE cv.id = ?
              AND cv.khach_id = ?
              AND cv.tho_id IS NOT NULL
              AND cv.trang_thai IN ('CHO_THANH_TOAN','HOAN_TAT')
        ");
        $stmt->bind_param("ii", $job_id, $khach_id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();

        if (!$job) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $tho_id = (int) $job['tho_id'];

        // Nếu đã có khiếu nại thì cập nhật, ngược lại insert mới
        $stmtCheck = $mysqli->prepare("
            SELECT id
            FROM khieu_nai
            WHERE cong_viec_id = ? AND khach_id = ?
            LIMIT 1
        ");
        $stmtCheck->bind_param("ii", $job_id, $khach_id);
        $stmtCheck->execute();
        $existing = $stmtCheck->get_result()->fetch_assoc();

        if ($existing) {
            $kid = (int)$existing['id'];
            $stmtUpd = $mysqli->prepare("
                UPDATE khieu_nai
                SET noi_dung = ?, trang_thai = 'MOI'
                WHERE id = ?
            ");
            $stmtUpd->bind_param("si", $noi_dung, $kid);
            $stmtUpd->execute();
        } else {
            $stmtIns = $mysqli->prepare("
                INSERT INTO khieu_nai (cong_viec_id, khach_id, tho_id, noi_dung, trang_thai)
                VALUES (?, ?, ?, ?, 'MOI')
            ");
            $stmtIns->bind_param("iiis", $job_id, $khach_id, $tho_id, $noi_dung);
            $stmtIns->execute();
        }

        header('Location: ?route=customer.jobs');
        exit;
    }

    /**
     * Màn hình khách báo hủy yêu cầu.
     */
    public function cancel() {

        global $mysqli;

        $khach_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($khach_id <= 0) {
            header('Location: ?route=dev.panel');
            exit;
        }

        $job_id = (int) ($_GET['id'] ?? 0);
        if ($job_id <= 0) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT cv.*, dm.ten AS ten_danh_muc
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON dm.id = cv.danh_muc_id
            WHERE cv.id = ?
              AND cv.khach_id = ?
              AND cv.trang_thai IN ('MOI','DA_GIAO','DANG_DI_CHUYEN','DANG_LAM','BAO_CAO')
        ");
        $stmt->bind_param("ii", $job_id, $khach_id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();

        if (!$job) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        include __DIR__ . '/../views/customer/customer_cancel.php';
    }

    /**
     * Lưu lý do hủy và cập nhật trạng thái công việc sang HUY.
     */
    public function cancelSave() {

        global $mysqli;

        $khach_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($khach_id <= 0) {
            header('Location: ?route=dev.panel');
            exit;
        }

        $job_id = (int) ($_POST['cong_viec_id'] ?? 0);
        $noi_dung = trim($_POST['ly_do'] ?? '');

        if ($job_id <= 0) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT id, tho_id, trang_thai
            FROM cong_viec
            WHERE id = ?
              AND khach_id = ?
              AND trang_thai IN ('MOI','DA_GIAO','DANG_DI_CHUYEN','DANG_LAM','BAO_CAO')
        ");
        $stmt->bind_param("ii", $job_id, $khach_id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();

        if (!$job) {
            header('Location: ?route=customer.jobs');
            exit;
        }

        // Cập nhật trạng thái sang HUY
        $stmtUpd = $mysqli->prepare("
            UPDATE cong_viec
            SET trang_thai = 'HUY'
            WHERE id = ?
        ");
        $stmtUpd->bind_param("i", $job_id);
        $stmtUpd->execute();

        // Ghi log trạng thái
        $user_id = $khach_id;
        $status = 'HUY';
        $stmtLog = $mysqli->prepare("
            INSERT INTO cong_viec_log (cong_viec_id, trang_thai, user_id)
            VALUES (?, ?, ?)
        ");
        $stmtLog->bind_param("isi", $job_id, $status, $user_id);
        $stmtLog->execute();

        // Lưu thêm lý do vào bảng khiếu nại để admin dễ theo dõi (nếu có nội dung)
        if ($noi_dung !== '') {
            $tho_id = isset($job['tho_id']) ? (int)$job['tho_id'] : 0;
            $stmtKn = $mysqli->prepare("
                INSERT INTO khieu_nai (cong_viec_id, khach_id, tho_id, noi_dung, trang_thai)
                VALUES (?, ?, ?, ?, 'MOI')
            ");
            $stmtKn->bind_param("iiis", $job_id, $khach_id, $tho_id, $noi_dung);
            $stmtKn->execute();
        }

        header('Location: ?route=customer.jobs');
        exit;
    }
}
