<?php

class WorkerController {

    public function jobs() {

        global $mysqli;

        $tho_id = (int) $_SESSION['user_id'];

        $stmt = $mysqli->prepare("
            SELECT 
                cv.*, 
                dm.ten AS ten_danh_muc,
                hd.tong_tien AS hoa_don_tong
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON cv.danh_muc_id = dm.id
            LEFT JOIN hoa_don hd ON hd.cong_viec_id = cv.id
            WHERE cv.tho_id = ?
            ORDER BY 
                CASE cv.trang_thai
                    WHEN 'DA_GIAO' THEN 1
                    WHEN 'DANG_DI_CHUYEN' THEN 2
                    WHEN 'DANG_LAM' THEN 3
                    WHEN 'BAO_CAO' THEN 4
                    WHEN 'CHO_THANH_TOAN' THEN 5
                    WHEN 'HOAN_TAT' THEN 6
                    ELSE 7
                END,
                cv.id DESC
        ");
        $stmt->bind_param("i", $tho_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $jobs = $result->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/worker/worker_jobs.php';
    }

    public function updateStatus(){

        global $mysqli;
    
        $job_id = intval($_POST['job_id']);
        $status = $_POST['status'];
        $user_id = $_SESSION['user_id'];
    
        /* cập nhật trạng thái */
    
        $stmt = $mysqli->prepare("
            UPDATE cong_viec
            SET trang_thai = ?
            WHERE id = ? AND tho_id = ?
        ");
        $stmt->bind_param("sii", $status, $job_id, $user_id);
        $stmt->execute();
    
    
        /* nếu bắt đầu làm */
    
        if($status == 'DANG_LAM'){
    
            $stmt = $mysqli->prepare("
                UPDATE cong_viec
                SET bat_dau_luc = NOW()
                WHERE id = ? AND tho_id = ?
            ");
            $stmt->bind_param("ii", $job_id, $user_id);
            $stmt->execute();
        }
    
    
        /* nếu hoàn thành */
    
        if($status == 'CHO_THANH_TOAN'){
    
            $stmt = $mysqli->prepare("
                UPDATE cong_viec
                SET hoan_thanh_luc = NOW()
                WHERE id = ? AND tho_id = ?
            ");
            $stmt->bind_param("ii", $job_id, $user_id);
            $stmt->execute();
        }
    
    
        /* ghi log */
    
        $stmt = $mysqli->prepare("
            INSERT INTO cong_viec_log
            (cong_viec_id, trang_thai, user_id)
            VALUES (?,?,?)
        ");
    
        $stmt->bind_param("isi", $job_id, $status, $user_id);
        $stmt->execute();

        header("Location: ?route=worker.jobs");
    }

    public function decline() {

        global $mysqli;

        $job_id = intval($_POST['job_id'] ?? 0);
        $tho_id = (int) $_SESSION['user_id'];

        if ($job_id <= 0) {
            header("Location: ?route=worker.jobs");
            exit;
        }

        $stmt = $mysqli->prepare("
            UPDATE cong_viec 
            SET tho_id = NULL, trang_thai = 'MOI' 
            WHERE id = ? AND tho_id = ?
        ");
        $stmt->bind_param("ii", $job_id, $tho_id);
        $stmt->execute();

        $stmt2 = $mysqli->prepare("
            INSERT INTO cong_viec_log (cong_viec_id, trang_thai, user_id) VALUES (?, 'THO_BAO_BAN', ?)
        ");
        $stmt2->bind_param("ii", $job_id, $tho_id);
        $stmt2->execute();

        header("Location: ?route=worker.jobs");
        exit;
    }
    
    public function finishForm(){
    
        global $mysqli;
    
        $job_id = intval($_GET['id'] ?? 0);
        
        $db = $mysqli;

        $stmt = $db->prepare("
        SELECT cv.*, nd.ho_ten, nd.so_dien_thoai
        FROM cong_viec cv
        LEFT JOIN nguoi_dung nd ON nd.id = cv.khach_id
        WHERE cv.id = ?
        ");
        
        $stmt->bind_param("i", $job_id);
        $stmt->execute();
        
        $job = $stmt->get_result()->fetch_assoc();
        if(!$job){
            echo "Công việc không tồn tại";
            return;
        }
        $tho_id = $job['tho_id'];
        $vat_tu = [];
        
        if ($job && $job['tho_id']) {
            $result = $db->query("
            SELECT vtt.vat_tu_id, vtt.so_luong, vtk.ten, vtk.don_vi, vtk.gia_ban
            FROM vat_tu_tho vtt
            JOIN vat_tu_kho vtk ON vtk.id = vtt.vat_tu_id
            WHERE vtt.tho_id = $tho_id
            ");
            $vat_tu = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        }

        $chi_tiet_cong_viec = [];
        $res_ct = $db->query("
            SELECT cct.*, bg.ten_cong_viec, bg.don_gia, bg.gia_tron_goi, cct.trong_goi
            FROM cong_viec_chi_tiet cct
            JOIN bang_gia_cong_viec bg ON bg.id = cct.bang_gia_cong_viec_id
            WHERE cct.cong_viec_id = " . (int)$job_id . "
            ORDER BY cct.id
        ");
        if ($res_ct) {
            $chi_tiet_cong_viec = $res_ct->fetch_all(MYSQLI_ASSOC);
        }

        $bang_gia = [];
        $result = $db->query("SELECT * FROM bang_gia_cong_viec WHERE trang_thai = 1");
        if ($result) {
            $bang_gia = $result->fetch_all(MYSQLI_ASSOC);
        }

        $tien_cong_chinh = null;
        if (empty($chi_tiet_cong_viec) && $job && !empty($bang_gia)) {
            $dm_id = (int)($job['danh_muc_id'] ?? 0);
            foreach ($bang_gia as $bg) {
                if ((int)$bg['danh_muc_id'] !== $dm_id) continue;
                $is_chinh = isset($bg['is_tien_cong_chinh']) ? (int)$bg['is_tien_cong_chinh'] : 0;
                if ($is_chinh) { $tien_cong_chinh = $bg; break; }
                if ($tien_cong_chinh === null) $tien_cong_chinh = $bg;
            }
        }

        include __DIR__ . '/../views/worker/worker_finish_form.php';
    }
    
    public function finishSave(){
        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';

        $job_id = intval($_POST['cong_viec_id']);
        $tho_id = (int) $_SESSION['user_id'];
        $so_luong_cv = max(1, (int)($_POST['so_luong'] ?? 1));

        $stmt_job = $mysqli->prepare("SELECT danh_muc_id FROM cong_viec WHERE id = ? AND tho_id = ?");
        $stmt_job->bind_param("ii", $job_id, $tho_id);
        $stmt_job->execute();
        $job_row = $stmt_job->get_result()->fetch_assoc();
        $danh_muc_id = $job_row ? (int)$job_row['danh_muc_id'] : 0;

        $chi_tiet_cong_viec = [];
        $res_ct = @$mysqli->query("
            SELECT cct.id, cct.cong_viec_id, cct.bang_gia_cong_viec_id, cct.trong_goi, cct.so_luong,
                   bg.ten_cong_viec, bg.don_gia, bg.gia_tron_goi
            FROM cong_viec_chi_tiet cct
            JOIN bang_gia_cong_viec bg ON bg.id = cct.bang_gia_cong_viec_id
            WHERE cct.cong_viec_id = $job_id
            ORDER BY cct.id
        ");
        if ($res_ct) {
            $chi_tiet_cong_viec = $res_ct->fetch_all(MYSQLI_ASSOC);
        }

        if (empty($chi_tiet_cong_viec)) {
            $mysqli->query("UPDATE cong_viec SET so_luong = $so_luong_cv WHERE id = $job_id AND tho_id = $tho_id");
        }

        $thue_pct = (float) cau_hinh('thue_phan_tram', '0');
        $ty_le_giam_pct = (float) cau_hinh('ty_le_giam_phat_sinh_phan_tram', '0');
        $phi_quan_ly_pct = (float) cau_hinh('phi_quan_ly_phan_tram', '0');
        $ty_le_giam_cong_tu_2 = (float) cau_hinh('ty_le_giam_cong_tu_viec_2', '20');

        $hinh_hoan_thanh = null;
        if (!empty($_FILES['hinh_hoan_thanh']['tmp_name']) && $_FILES['hinh_hoan_thanh']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['hinh_hoan_thanh']['name'], PATHINFO_EXTENSION) ?: 'jpg');
            $ten = 'hoan_thanh_' . $job_id . '_' . time() . '.' . $ext;
            $path = $upload_dir . '/' . $ten;
            if (move_uploaded_file($_FILES['hinh_hoan_thanh']['tmp_name'], $path)) {
                $hinh_hoan_thanh = 'uploads/' . $ten;
            }
        }

        // tao hoa don
        $ma = 'HD' . time();
        $stmt_hd = $mysqli->prepare("INSERT INTO hoa_don (cong_viec_id, ma_hoa_don) VALUES (?, ?)");
        $stmt_hd->bind_param("is", $job_id, $ma);
        $stmt_hd->execute();
        $hoa_don_id = $mysqli->insert_id;

        $tong = 0;
        $tien_vat_tu = 0;
        $tien_cong = 0;

        // ====================
        // 1 vat tu kho
        // ====================
    
        if(!empty($_POST['vat_tu_id']))
        {
            foreach($_POST['vat_tu_id'] as $k=>$inv)
            {
                $qty = intval($_POST['vat_tu_qty'][$k]);
    
                if($inv && $qty)
                {
                    $vt = $mysqli->query("SELECT * FROM vat_tu_kho WHERE id=$inv")->fetch_assoc();
    
                    $ten = $vt['ten'];
                    $gia = $vt['gia_ban'];
    
                    $tt = $qty * $gia;
                    $tong += $tt;
                    $tien_vat_tu += $tt;
    
                    $stmt = $mysqli->prepare("
                        INSERT INTO chi_tiet_hoa_don
                        (hoa_don_id,loai,mo_ta,so_luong,don_gia,thanh_tien)
                        VALUES (?,?,?,?,?,?)
                        ");
                        
                        $type = 'VAT_TU';
                        $stmt->bind_param("issidd",$hoa_don_id,$type,$ten,$qty,$gia,$tt);
                        $stmt->execute();
    
                    // tru kho
                    $mysqli->query("
                        UPDATE vat_tu_kho
                        SET so_luong = so_luong - $qty
                        WHERE id=$inv
                    ");
                }
            }
        }
    
        // ====================
        // 2 vật tư ngoài
        // ====================
    
        if(!empty($_POST['ext_name']))
        {
            foreach($_POST['ext_name'] as $k=>$name)
            {
                $qty = (int)($_POST['ext_qty'][$k] ?? 0);
                $price = (int)($_POST['ext_price'][$k] ?? 0);
                $name = trim($name ?? '');
                if($name && $qty > 0)
                {
                    $tt = (int) round(($qty * $price) * (1 + $thue_pct / 100));
                    $tong += $tt;
                    $tien_vat_tu += $tt;
                    $stmt_ext = $mysqli->prepare("
                        INSERT INTO chi_tiet_hoa_don (hoa_don_id,loai,mo_ta,so_luong,don_gia,thanh_tien)
                        VALUES (?,'VAT_TU',?,?,?,?)
                    ");
                    $stmt_ext->bind_param("isiii", $hoa_don_id, $name, $qty, $price, $tt);
                    $stmt_ext->execute();
                }
            }
        }
    
        // ====================
        // 3 công phát sinh
        // ====================
    
        if(!empty($_POST['phat_sinh']))
        {
            foreach($_POST['phat_sinh'] as $sid)
            {
                $sid = (int)$sid;
                $e = $mysqli->query("SELECT * FROM bang_gia_cong_viec WHERE id=$sid")->fetch_assoc();
                if (!$e) continue;
                $ten = $e['ten_cong_viec'];
                $gia = (int)$e['don_gia'];
                $tt = (int) round($gia * (1 - $ty_le_giam_pct / 100));
                $tong += $tt;
                $tien_cong += $tt;
                $stmt_ps = $mysqli->prepare("
                    INSERT INTO chi_tiet_hoa_don (hoa_don_id,loai,mo_ta,so_luong,don_gia,thanh_tien)
                    VALUES (?,'CONG_VIEC',?,1,?,?)
                ");
                $stmt_ps->bind_param("isii", $hoa_don_id, $ten, $gia, $tt);
                $stmt_ps->execute();
            }
        }

        // 4a Don moi: tien theo cong_viec_chi_tiet (tron goi = gia x sl; khong tron goi = cong thuc viec 1 full, viec 2+ giam %)
        if (!empty($chi_tiet_cong_viec)) {
            $labor_index = 0;
            foreach ($chi_tiet_cong_viec as $cct) {
                $sl = max(1, (int)($_POST['so_luong_ct_' . $cct['id']] ?? $cct['so_luong'] ?? 1));
                $mysqli->query("UPDATE cong_viec_chi_tiet SET so_luong = $sl WHERE id = " . (int)$cct['id']);

                $ten = $cct['ten_cong_viec'];
                $don_gia = (int)$cct['don_gia'];
                $gia_tron_goi = isset($cct['gia_tron_goi']) ? (int)$cct['gia_tron_goi'] : null;

                if (!empty($cct['trong_goi'])) {
                    $gia = ($gia_tron_goi !== null && $gia_tron_goi > 0) ? $gia_tron_goi : $don_gia;
                    $tt = (int) round($gia * $sl);
                    $unit_price = $gia;
                } else {
                    if ($labor_index === 0) {
                        $tt = (int) round($don_gia * $sl * (1 + $phi_quan_ly_pct/100) * (1 + $thue_pct/100));
                    } else {
                        $tt = (int) round($don_gia * $sl * (1 - $ty_le_giam_cong_tu_2/100) * (1 + $phi_quan_ly_pct/100) * (1 + $thue_pct/100));
                    }
                    $labor_index++;
                    $unit_price = $don_gia;
                }

                $tong += $tt;
                $tien_cong += $tt;
                $stmt_line = $mysqli->prepare("
                    INSERT INTO chi_tiet_hoa_don (hoa_don_id, loai, mo_ta, so_luong, don_gia, thanh_tien)
                    VALUES (?, 'CONG_VIEC', ?, ?, ?, ?)
                ");
                $stmt_line->bind_param("isiii", $hoa_don_id, $ten, $sl, $unit_price, $tt);
                $stmt_line->execute();
            }
        } else {
            // 4b Don cu: tien cong tu bang gia (1 dong theo danh muc)
            $tien_cong_val = 0;
            if ($danh_muc_id > 0) {
                $res_bg = $mysqli->query("
                    SELECT * FROM bang_gia_cong_viec 
                    WHERE danh_muc_id = $danh_muc_id AND trang_thai = 1 
                    ORDER BY id ASC
                ");
                $rows_bg = $res_bg ? $res_bg->fetch_all(MYSQLI_ASSOC) : [];
                $row_bg = null;
                foreach ($rows_bg as $r) {
                    if (isset($r['is_tien_cong_chinh']) && (int)$r['is_tien_cong_chinh'] === 1) {
                        $row_bg = $r;
                        break;
                    }
                    if ($row_bg === null) $row_bg = $r;
                }
                if ($row_bg) {
                    $don_gia = (int)$row_bg['don_gia'];
                    $dv = isset($row_bg['don_vi']) ? $row_bg['don_vi'] : 'lan';
                    $labor_base = ($dv === 'cai') ? ($don_gia * $so_luong_cv) : $don_gia;
                    $tien_cong_val = (int) round($labor_base * (1 + $phi_quan_ly_pct/100) * (1 + $thue_pct/100));
                    $tong += $tien_cong_val;
                    $tien_cong += $tien_cong_val;
                    $ten_tc = $row_bg['ten_cong_viec'] ?? 'Tien cong';
                    $stmt_tc = $mysqli->prepare("
                        INSERT INTO chi_tiet_hoa_don (hoa_don_id, loai, mo_ta, so_luong, don_gia, thanh_tien)
                        VALUES (?, 'CONG_VIEC', ?, ?, ?, ?)
                    ");
                    $stmt_tc->bind_param("isiii", $hoa_don_id, $ten_tc, $so_luong_cv, $don_gia, $tien_cong_val);
                    $stmt_tc->execute();
                }
            }
        }

        // cap nhat tong tien (tien_vat_tu, tien_cong tinh tu chi_tiet khi xem hoa don)
        $stmt_up = $mysqli->prepare("UPDATE hoa_don SET tong_tien = ? WHERE id = ?");
        $stmt_up->bind_param("ii", $tong, $hoa_don_id);
        $stmt_up->execute();
    
        // cập nhật trạng thái job và ảnh hoàn thành (nếu có)
        if ($hinh_hoan_thanh) {
            $stmt = $mysqli->prepare("UPDATE cong_viec SET trang_thai = 'CHO_THANH_TOAN', hinh_hoan_thanh = ? WHERE id = ? AND tho_id = ?");
            $stmt->bind_param("sii", $hinh_hoan_thanh, $job_id, $tho_id);
            $stmt->execute();
        } else {
            $stmt = $mysqli->prepare("UPDATE cong_viec SET trang_thai = 'CHO_THANH_TOAN' WHERE id = ? AND tho_id = ?");
            $stmt->bind_param("ii", $job_id, $tho_id);
            $stmt->execute();
        }

        header("Location: ?route=worker.jobs");
    }
}