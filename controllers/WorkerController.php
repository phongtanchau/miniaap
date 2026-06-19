<?php

class WorkerController {

    /**
     * Có cột vat_tu_kho_id trên chi_tiet_hoa_don (migration sql/chi_tiet_vat_tu_kho_id.sql).
     */
    private function chiTietHasVatTuKhoIdColumn($mysqli) {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $r = @$mysqli->query("SHOW COLUMNS FROM chi_tiet_hoa_don LIKE 'vat_tu_kho_id'");
        $cache = $r && $r->num_rows > 0;
        return $cache;
    }

    /**
     * Trước khi xóa chi tiết hóa đơn chưa thanh toán (thợ sửa báo cáo), hoàn tồn:
     * - Dòng có vat_tu_kho_id: hoàn vat_tu_tho (đã trừ ở lần lưu trước).
     * - Dòng legacy (không ref): hoàn vat_tu_kho (logic cũ đã trừ kho khi báo cáo — tránh lệch kho).
     */
    private function restoreInventoryBeforeInvoiceDetailDelete($mysqli, $hoa_don_id, $tho_id) {
        $hasCol = $this->chiTietHasVatTuKhoIdColumn($mysqli);
        $sql = $hasCol
            ? "SELECT mo_ta, so_luong, vat_tu_kho_id FROM chi_tiet_hoa_don
               WHERE hoa_don_id = ? AND loai = 'VAT_TU' AND nguon = 'KHO'"
            : "SELECT mo_ta, so_luong FROM chi_tiet_hoa_don
               WHERE hoa_don_id = ? AND loai = 'VAT_TU' AND nguon = 'KHO'";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("i", $hoa_don_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $qty = max(0, (int)($row['so_luong'] ?? 0));
            if ($qty <= 0) {
                continue;
            }
            $ten = trim((string)($row['mo_ta'] ?? ''));
            $vatTuKhoId = $hasCol ? (int)($row['vat_tu_kho_id'] ?? 0) : 0;

            if ($hasCol && $vatTuKhoId > 0) {
                $stmtU = $mysqli->prepare("
                    UPDATE vat_tu_tho
                    SET so_luong = so_luong + ?
                    WHERE tho_id = ? AND vat_tu_id = ?
                ");
                $stmtU->bind_param("iii", $qty, $tho_id, $vatTuKhoId);
                $stmtU->execute();
                continue;
            }

            if ($hasCol && $vatTuKhoId <= 0) {
                // Dòng cũ trước khi có ref: logic cũ trừ nhầm kho — hoàn lại kho.
                if ($ten === '') {
                    continue;
                }
                $stmtR = $mysqli->prepare("SELECT id FROM vat_tu_kho WHERE ten = ? ORDER BY id ASC LIMIT 1");
                $stmtR->bind_param("s", $ten);
                $stmtR->execute();
                $fk = $stmtR->get_result()->fetch_assoc();
                $kid = $fk ? (int)$fk['id'] : 0;
                if ($kid <= 0) {
                    continue;
                }
                $stmtK = $mysqli->prepare("UPDATE vat_tu_kho SET so_luong = so_luong + ? WHERE id = ?");
                $stmtK->bind_param("ii", $qty, $kid);
                $stmtK->execute();
                continue;
            }

            // Chưa có cột vat_tu_kho_id: hoàn vat_tu_tho theo tên (tránh trừ trùng khi sửa báo cáo).
            if ($ten === '') {
                continue;
            }
            $stmtR = $mysqli->prepare("SELECT id FROM vat_tu_kho WHERE ten = ? ORDER BY id ASC LIMIT 1");
            $stmtR->bind_param("s", $ten);
            $stmtR->execute();
            $fk = $stmtR->get_result()->fetch_assoc();
            $kid = $fk ? (int)$fk['id'] : 0;
            if ($kid <= 0) {
                continue;
            }
            $stmtU = $mysqli->prepare("
                UPDATE vat_tu_tho
                SET so_luong = so_luong + ?
                WHERE tho_id = ? AND vat_tu_id = ?
            ");
            $stmtU->bind_param("iii", $qty, $tho_id, $kid);
            $stmtU->execute();
        }
    }

    /** Tổng SL vật tư kho đang ghi trên hóa đơn chưa thanh toán (sẽ hoàn về túi thợ khi sửa báo cáo). */
    private function getVatTuReservedOnUnpaidInvoice($mysqli, $hoa_don_id, $vat_tu_id) {
        $hasCol = $this->chiTietHasVatTuKhoIdColumn($mysqli);
        if ($hasCol) {
            $stmt = $mysqli->prepare("
                SELECT COALESCE(SUM(so_luong), 0) AS s
                FROM chi_tiet_hoa_don
                WHERE hoa_don_id = ? AND loai = 'VAT_TU' AND nguon = 'KHO' AND vat_tu_kho_id = ?
            ");
            $stmt->bind_param("ii", $hoa_don_id, $vat_tu_id);
        } else {
            $stmt = $mysqli->prepare("
                SELECT COALESCE(SUM(cth.so_luong), 0) AS s
                FROM chi_tiet_hoa_don cth
                INNER JOIN vat_tu_kho vk ON vk.ten = cth.mo_ta AND vk.id = ?
                WHERE cth.hoa_don_id = ? AND cth.loai = 'VAT_TU' AND cth.nguon = 'KHO'
            ");
            $stmt->bind_param("ii", $vat_tu_id, $hoa_don_id);
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int)($row['s'] ?? 0);
    }

    public function jobs() {

        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';
        auto_release_worker_balance();

        $tho_id = (int) $_SESSION['user_id'];

        $so_du = 0;
        $stmtBal = $mysqli->prepare("SELECT COALESCE(so_du,0) AS so_du FROM nguoi_dung WHERE id = ? AND vai_tro = 'tho' LIMIT 1");
        $stmtBal->bind_param("i", $tho_id);
        $stmtBal->execute();
        $rowBal = $stmtBal->get_result()->fetch_assoc();
        if ($rowBal) {
            $so_du = (int)$rowBal['so_du'];
        }

        $stmt = $mysqli->prepare("
            SELECT 
                cv.*, 
                dm.ten AS ten_danh_muc,
                hd.tong_tien AS hoa_don_tong
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON cv.danh_muc_id = dm.id
            LEFT JOIN hoa_don hd ON hd.cong_viec_id = cv.id
                AND hd.id = (SELECT MAX(h2.id) FROM hoa_don h2 WHERE h2.cong_viec_id = cv.id)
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

    public function wallet() {
        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';
        auto_release_worker_balance();
        ensure_chi_tra_tho_release_columns();

        $tho_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($tho_id <= 0) {
            header("Location: ?route=dev.panel");
            exit;
        }

        $so_du = 0;
        $stmtBal = $mysqli->prepare("SELECT COALESCE(so_du,0) AS so_du FROM nguoi_dung WHERE id = ? AND vai_tro = 'tho' LIMIT 1");
        $stmtBal->bind_param("i", $tho_id);
        $stmtBal->execute();
        $rowBal = $stmtBal->get_result()->fetch_assoc();
        if ($rowBal) {
            $so_du = (int)$rowBal['so_du'];
        }

        $stmt = $mysqli->prepare("
            SELECT
                ctt.*,
                hd.ma_hoa_don,
                cv.tieu_de
            FROM chi_tra_tho ctt
            JOIN hoa_don hd ON hd.id = ctt.hoa_don_id
            JOIN cong_viec cv ON cv.id = ctt.cong_viec_id
            WHERE ctt.tho_id = ?
            ORDER BY ctt.hoa_don_id DESC
        ");
        $stmt->bind_param("i", $tho_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/worker/worker_wallet.php';
    }

    public function updateStatus(){

        global $mysqli;
    
        $job_id = (int)($_POST['job_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $user_id = (int)($_SESSION['user_id'] ?? 0);

        if ($job_id <= 0 || $user_id <= 0) {
            header("Location: ?route=worker.jobs");
            exit;
        }

        // Lấy trạng thái hiện tại để kiểm soát chuyển trạng thái
        $stmtGet = $mysqli->prepare("SELECT trang_thai FROM cong_viec WHERE id = ? AND tho_id = ? LIMIT 1");
        $stmtGet->bind_param("ii", $job_id, $user_id);
        $stmtGet->execute();
        $cur = $stmtGet->get_result()->fetch_assoc();
        $currentStatus = $cur['trang_thai'] ?? null;
        if (!$currentStatus) {
            header("Location: ?route=worker.jobs");
            exit;
        }

        // Chỉ cho thợ chuyển các bước "đi làm" cơ bản.
        // - HOAN_TAT: do admin xác nhận thanh toán chuyển.
        // - CHO_THANH_TOAN: do form báo cáo (finishSave) tạo hóa đơn và set trạng thái.
        $allowedTransitions = [
            'DA_GIAO' => ['DANG_DI_CHUYEN'],
            'DANG_DI_CHUYEN' => ['DANG_LAM'],
        ];
        if (!isset($allowedTransitions[$currentStatus]) || !in_array($status, $allowedTransitions[$currentStatus], true)) {
            header("Location: ?route=worker.jobs");
            exit;
        }
    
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
        exit;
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

        $job_id = (int)($_GET['id'] ?? 0);
        $tho_id = (int)($_SESSION['user_id'] ?? 0);
        if ($job_id <= 0 || $tho_id <= 0) {
            header('Location: ?route=worker.jobs');
            exit;
        }

        $db = $mysqli;
        $stmt = $db->prepare("
            SELECT cv.*, nd.ho_ten, nd.so_dien_thoai
            FROM cong_viec cv
            LEFT JOIN nguoi_dung nd ON nd.id = cv.khach_id
            WHERE cv.id = ? AND cv.tho_id = ?
        ");
        $stmt->bind_param("ii", $job_id, $tho_id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();
        if (!$job) {
            header('Location: ?route=worker.jobs');
            exit;
        }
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

        // Chỉ cho phép báo cáo/tạo hóa đơn khi job thuộc thợ và đang ở trạng thái hợp lệ
        $stmtState = $mysqli->prepare("
            SELECT trang_thai
            FROM cong_viec
            WHERE id = ? AND tho_id = ?
            LIMIT 1
        ");
        $stmtState->bind_param("ii", $job_id, $tho_id);
        $stmtState->execute();
        $stateRow = $stmtState->get_result()->fetch_assoc();
        $curState = $stateRow['trang_thai'] ?? null;
        if (!$curState || !in_array($curState, ['DANG_LAM', 'BAO_CAO', 'CHO_THANH_TOAN'], true)) {
            header("Location: ?route=worker.jobs");
            exit;
        }

        // Nếu hóa đơn đã được xác nhận thanh toán, không cho chỉnh sửa/báo cáo lại
        $stmtPaid = $mysqli->prepare("
            SELECT COALESCE(MAX(da_thanh_toan), 0) AS da_thanh_toan
            FROM hoa_don
            WHERE cong_viec_id = ?
        ");
        $stmtPaid->bind_param("i", $job_id);
        $stmtPaid->execute();
        $paidRow = $stmtPaid->get_result()->fetch_assoc();
        $isPaid = isset($paidRow['da_thanh_toan']) ? (int)$paidRow['da_thanh_toan'] : 0;
        if ($isPaid === 1) {
            header("Location: ?route=worker.jobs");
            exit;
        }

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

        // V2: tách cấu hình theo mảng + fallback key cũ để tương thích
        $vat_tu_ngoai_thue_pct = (float) cau_hinh('vat_tu_ngoai_thue_phan_tram', cau_hinh('thue_phan_tram', '0'));
        $vat_tu_ngoai_phi_pct  = (float) cau_hinh('vat_tu_ngoai_phi_phan_tram', '0');

        $tien_cong_thue_pct = (float) cau_hinh('tien_cong_thue_phan_tram', cau_hinh('thue_phan_tram', '0'));
        $tien_cong_phi_pct  = (float) cau_hinh('tien_cong_phi_phan_tram', cau_hinh('phi_quan_ly_phan_tram', '0'));
        $tien_cong_ty_le_viec_tu_2 = (float) cau_hinh('tien_cong_ty_le_viec_tu_2', cau_hinh('ty_le_giam_cong_tu_viec_2', '20'));
        // Phát sinh: theo mô tả mới, tính như việc thứ 2+; nếu có key riêng thì ưu tiên dùng.
        $tien_cong_ty_le_phat_sinh = (float) cau_hinh('tien_cong_ty_le_phat_sinh', cau_hinh('ty_le_giam_phat_sinh_phan_tram', (string)$tien_cong_ty_le_viec_tu_2));

        // Dự phòng bảo hành cho vật tư ngoài (nếu bạn vẫn muốn dùng)
        $du_phong_bao_hanh_pct = (float) cau_hinh('du_phong_bao_hanh_phan_tram', '0');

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

        // Tạo / cập nhật hóa đơn:
        // - Nếu đã có hóa đơn CHƯA thanh toán cho công việc này: tái sử dụng để tránh tạo trùng.
        // - Nếu chưa có: tạo mới.
        $hoa_don_id = 0;
        $stmtFindHd = $mysqli->prepare("
            SELECT id
            FROM hoa_don
            WHERE cong_viec_id = ?
              AND COALESCE(da_thanh_toan, 0) = 0
              AND trang_thai = 'CHUA_THANH_TOAN'
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmtFindHd->bind_param("i", $job_id);
        $stmtFindHd->execute();
        $foundHd = $stmtFindHd->get_result()->fetch_assoc();

        // Nhu cầu vật tư mang theo (gom theo mã vật tư)
        $needVatTu = [];
        if (!empty($_POST['vat_tu_id'])) {
            foreach ($_POST['vat_tu_id'] as $k => $inv) {
                $inv = (int)$inv;
                $qty = max(0, (int)($_POST['vat_tu_qty'][$k] ?? 0));
                if ($inv > 0 && $qty > 0) {
                    $needVatTu[$inv] = ($needVatTu[$inv] ?? 0) + $qty;
                }
            }
        }

        $editing_hoa_don_id = ($foundHd && !empty($foundHd['id'])) ? (int)$foundHd['id'] : 0;

        if (!empty($needVatTu)) {
            foreach ($needVatTu as $vid => $need) {
                $stmtP = $mysqli->prepare("
                    SELECT COALESCE(so_luong, 0) AS sl
                    FROM vat_tu_tho
                    WHERE tho_id = ? AND vat_tu_id = ?
                    LIMIT 1
                ");
                $stmtP->bind_param("ii", $tho_id, $vid);
                $stmtP->execute();
                $pocket = (int)($stmtP->get_result()->fetch_assoc()['sl'] ?? 0);
                $reserved = 0;
                if ($editing_hoa_don_id > 0) {
                    $reserved = $this->getVatTuReservedOnUnpaidInvoice($mysqli, $editing_hoa_don_id, $vid);
                }
                if ($pocket + $reserved < $need) {
                    header("Location: ?route=worker.finishForm&id=" . $job_id . "&err=vt_thieu");
                    exit;
                }
            }
        }

        if ($foundHd && !empty($foundHd['id'])) {
            $hoa_don_id = (int)$foundHd['id'];
            // Hoàn tồn thợ/kho theo dòng chi tiết cũ (trước khi xóa)
            $this->restoreInventoryBeforeInvoiceDetailDelete($mysqli, $hoa_don_id, $tho_id);
            // Xóa chi tiết cũ để tính lại (thợ có thể cập nhật báo cáo nhiều lần trước khi khách thanh toán)
            $stmtDel = $mysqli->prepare("DELETE FROM chi_tiet_hoa_don WHERE hoa_don_id = ?");
            $stmtDel->bind_param("i", $hoa_don_id);
            $stmtDel->execute();
            // Reset tổng tiền
            $stmtReset = $mysqli->prepare("UPDATE hoa_don SET tong_tien = 0 WHERE id = ?");
            $stmtReset->bind_param("i", $hoa_don_id);
            $stmtReset->execute();
        } else {
            $ma = 'HD' . time();
            $stmt_hd = $mysqli->prepare("INSERT INTO hoa_don (cong_viec_id, ma_hoa_don) VALUES (?, ?)");
            $stmt_hd->bind_param("is", $job_id, $ma);
            $stmt_hd->execute();
            $hoa_don_id = (int)$mysqli->insert_id;
        }

        $tong = 0;
        $tong_goc = 0;
        $tong_thue = 0;
        $tong_phi = 0;
        $tien_vat_tu = 0;
        $tien_cong = 0;

        // ====================
        // 1 vat tu kho (đã cấp cho thợ — trừ vat_tu_tho; kho đã trừ khi admin cấp)
        // ====================

        $chiTietHasVatTuKhoId = $this->chiTietHasVatTuKhoIdColumn($mysqli);

        if (!empty($_POST['vat_tu_id'])) {
            foreach ($_POST['vat_tu_id'] as $k => $inv) {
                $inv = (int)$inv;
                $qty = (int)($_POST['vat_tu_qty'][$k] ?? 0);

                if ($inv <= 0 || $qty <= 0) {
                    continue;
                }

                $stmtVt = $mysqli->prepare("SELECT id, ten, gia_ban FROM vat_tu_kho WHERE id = ? LIMIT 1");
                $stmtVt->bind_param("i", $inv);
                $stmtVt->execute();
                $vt = $stmtVt->get_result()->fetch_assoc();
                if (!$vt) {
                    continue;
                }

                $ten = (string)$vt['ten'];
                $gia_ban = (int)($vt['gia_ban'] ?? 0);
                if ($gia_ban <= 0) {
                    continue;
                }

                // Trừ tồn mang theo thợ (đã kiểm tra đủ trước khi xóa chi tiết cũ)
                $stmtTru = $mysqli->prepare("
                    UPDATE vat_tu_tho
                    SET so_luong = so_luong - ?
                    WHERE tho_id = ? AND vat_tu_id = ? AND so_luong >= ?
                ");
                $stmtTru->bind_param("iiii", $qty, $tho_id, $inv, $qty);
                $stmtTru->execute();
                if ($stmtTru->affected_rows < 1) {
                    header("Location: ?route=worker.finishForm&id=" . $job_id . "&err=vt_thieu");
                    exit;
                }

                $stmtDel0 = $mysqli->prepare("DELETE FROM vat_tu_tho WHERE tho_id = ? AND vat_tu_id = ? AND so_luong <= 0");
                $stmtDel0->bind_param("ii", $tho_id, $inv);
                $stmtDel0->execute();

                $loaiLs = 'THO_SU_DUNG';
                $ghiChuLs = 'cong_viec_id=' . $job_id;
                $stmtLs = $mysqli->prepare("
                    INSERT INTO lich_su_vat_tu (loai, vat_tu_id, tho_id, so_luong, ghi_chu)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmtLs->bind_param("siiis", $loaiLs, $inv, $tho_id, $qty, $ghiChuLs);
                $stmtLs->execute();

                // Vật tư kho: gia_ban đã bao gồm thuế/phí theo mô tả của bạn -> không cộng thêm
                $gia_goc = $gia_ban;
                $thue_pct = 0.0;
                $phi_pct = 0.0;
                $don_gia_gross = $gia_ban;
                $base = $gia_goc * $qty;
                $tt = $don_gia_gross * $qty;

                $tong += $tt;
                $tong_goc += $base;
                $tien_vat_tu += $tt;

                if ($chiTietHasVatTuKhoId) {
                    $stmt = $mysqli->prepare("
                        INSERT INTO chi_tiet_hoa_don
                        (hoa_don_id, loai, nguon, mo_ta, so_luong, don_gia, gia_goc, thue_pct, phi_pct, thanh_tien, vat_tu_kho_id)
                        VALUES (?, 'VAT_TU', 'KHO', ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("isiiiddii", $hoa_don_id, $ten, $qty, $don_gia_gross, $gia_goc, $thue_pct, $phi_pct, $tt, $inv);
                } else {
                    $stmt = $mysqli->prepare("
                        INSERT INTO chi_tiet_hoa_don
                        (hoa_don_id, loai, nguon, mo_ta, so_luong, don_gia, gia_goc, thue_pct, phi_pct, thanh_tien)
                        VALUES (?, 'VAT_TU', 'KHO', ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("isiiiddi", $hoa_don_id, $ten, $qty, $don_gia_gross, $gia_goc, $thue_pct, $phi_pct, $tt);
                }
                $stmt->execute();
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
                    // Vật tư ngoài: gross = base + thuế + phí (+ dự phòng nếu dùng)
                    $gia_goc = $price;
                    $thue_pct = $vat_tu_ngoai_thue_pct;
                    $phi_pct = $vat_tu_ngoai_phi_pct;

                    $base = $gia_goc * $qty;
                    $thue = (int) round($base * ($thue_pct / 100));
                    $phi = (int) round(($base + $thue) * ($phi_pct / 100));
                    $du_phong = (int) round(($base + $thue + $phi) * ($du_phong_bao_hanh_pct / 100));
                    $tt = $base + $thue + $phi + $du_phong;
                    $don_gia_gross = (int) round($tt / max(1, $qty));

                    $tong += $tt;
                    $tong_goc += $base;
                    $tong_thue += $thue;
                    $tong_phi += ($phi + $du_phong);
                    $tien_vat_tu += $tt;

                    $stmt_ext = $mysqli->prepare("
                        INSERT INTO chi_tiet_hoa_don
                        (hoa_don_id, loai, nguon, mo_ta, so_luong, don_gia, gia_goc, thue_pct, phi_pct, thanh_tien)
                        VALUES (?, 'VAT_TU', 'NGOAI', ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt_ext->bind_param("siiidddi", $hoa_don_id, $name, $qty, $don_gia_gross, $gia_goc, $thue_pct, $phi_pct, $tt);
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
                // Việc phát sinh: tính như việc thứ 2+ (giảm %) rồi + thuế/phí tiền công
                $gia_goc = (int) round($gia * (1 - $tien_cong_ty_le_phat_sinh / 100));
                $sl = 1;
                $base = $gia_goc * $sl;
                // Theo mô tả: phí áp vào tiền công trước, rồi thuế áp lên tiền công sau phí
                $phi = (int) round($base * ($tien_cong_phi_pct / 100));
                $thue = (int) round(($base + $phi) * ($tien_cong_thue_pct / 100));
                $tt = $base + $phi + $thue;
                $don_gia_gross = $tt;

                $tong += $tt;
                $tong_goc += $base;
                $tong_thue += $thue;
                $tong_phi += $phi;
                $tien_cong += $tt;

                $stmt_ps = $mysqli->prepare("
                    INSERT INTO chi_tiet_hoa_don
                    (hoa_don_id, loai, nguon, mo_ta, so_luong, don_gia, gia_goc, thue_pct, phi_pct, thanh_tien)
                    VALUES (?, 'CONG_VIEC', NULL, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt_ps->bind_param("siiidddi", $hoa_don_id, $ten, $sl, $don_gia_gross, $gia_goc, $tien_cong_thue_pct, $tien_cong_phi_pct, $tt);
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
                    // Trọn gói: coi như đơn giá đã là gross cuối cùng, không cộng thêm thuế/phí
                    $don_gia_gross = ($gia_tron_goi !== null && $gia_tron_goi > 0) ? $gia_tron_goi : $don_gia;
                    $gia_goc = $don_gia_gross;
                    $thue = 0;
                    $phi = 0;
                    $base = $gia_goc * $sl;
                    $tt = $base;
                    $thue_pct_line = 0.0;
                    $phi_pct_line = 0.0;
                } else {
                    // Tiền công: áp giảm từ việc thứ 2+ lên giá gốc, sau đó cộng thuế/phí
                    $gia_goc = $don_gia;
                    if ($labor_index > 0) {
                        $gia_goc = (int) round($gia_goc * (1 - $tien_cong_ty_le_viec_tu_2 / 100));
                    }
                    $labor_index++;
                    $base = $gia_goc * $sl;
                    // Theo mô tả: phí áp vào tiền công trước, rồi thuế áp lên tiền công sau phí
                    $phi = (int) round($base * ($tien_cong_phi_pct / 100));
                    $thue = (int) round(($base + $phi) * ($tien_cong_thue_pct / 100));
                    $tt = $base + $phi + $thue;
                    $don_gia_gross = (int) round($tt / max(1, $sl));
                    $thue_pct_line = $tien_cong_thue_pct;
                    $phi_pct_line = $tien_cong_phi_pct;
                }

                $tong += $tt;
                $tien_cong += $tt;
                $tong_goc += $base;
                $tong_thue += $thue;
                $tong_phi += $phi;

                $stmt_line = $mysqli->prepare("
                    INSERT INTO chi_tiet_hoa_don
                    (hoa_don_id, loai, nguon, mo_ta, so_luong, don_gia, gia_goc, thue_pct, phi_pct, thanh_tien)
                    VALUES (?, 'CONG_VIEC', NULL, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt_line->bind_param("siiidddi", $hoa_don_id, $ten, $sl, $don_gia_gross, $gia_goc, $thue_pct_line, $phi_pct_line, $tt);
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
                    $base = (int) $labor_base;
                    // Theo mô tả: phí áp vào tiền công trước, rồi thuế áp lên tiền công sau phí
                    $phi = (int) round($base * ($tien_cong_phi_pct / 100));
                    $thue = (int) round(($base + $phi) * ($tien_cong_thue_pct / 100));
                    $tien_cong_val = $base + $phi + $thue;
                    $tong += $tien_cong_val;
                    $tien_cong += $tien_cong_val;
                    $tong_goc += $base;
                    $tong_thue += $thue;
                    $tong_phi += $phi;
                    $ten_tc = $row_bg['ten_cong_viec'] ?? 'Tien cong';
                    $don_gia_gross = (int) round($tien_cong_val / max(1, $so_luong_cv));
                    $stmt_tc = $mysqli->prepare("
                        INSERT INTO chi_tiet_hoa_don
                        (hoa_don_id, loai, nguon, mo_ta, so_luong, don_gia, gia_goc, thue_pct, phi_pct, thanh_tien)
                        VALUES (?, 'CONG_VIEC', NULL, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt_tc->bind_param("siiidddi", $hoa_don_id, $ten_tc, $so_luong_cv, $don_gia_gross, $don_gia, $tien_cong_thue_pct, $tien_cong_phi_pct, $tien_cong_val);
                    $stmt_tc->execute();
                }
            }
        }

        // Cập nhật tổng tiền & tổng gốc/thuế/phí (nếu DB đã chạy script V2 có các cột này)
        $stmt_up = $mysqli->prepare("
            UPDATE hoa_don
            SET tong_tien = ?, tong_tien_goc = ?, tong_thue = ?, tong_phi = ?
            WHERE id = ?
        ");
        $stmt_up->bind_param("iiiii", $tong, $tong_goc, $tong_thue, $tong_phi, $hoa_don_id);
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