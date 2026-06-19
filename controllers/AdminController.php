<?php

class AdminController {
    private function upsertCauHinh($ma, $gia_tri, $mo_ta = null) {
        global $mysqli;
        $ma = trim((string)$ma);
        if ($ma === '') return;
        $gia_tri = (string)$gia_tri;
        $stmt = $mysqli->prepare("SELECT ma FROM cau_hinh WHERE ma = ? LIMIT 1");
        $stmt->bind_param("s", $ma);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        if ($exists) {
            if ($mo_ta !== null) {
                $stmt2 = $mysqli->prepare("UPDATE cau_hinh SET gia_tri = ?, mo_ta = ? WHERE ma = ?");
                $stmt2->bind_param("sss", $gia_tri, $mo_ta, $ma);
            } else {
                $stmt2 = $mysqli->prepare("UPDATE cau_hinh SET gia_tri = ? WHERE ma = ?");
                $stmt2->bind_param("ss", $gia_tri, $ma);
            }
            $stmt2->execute();
        } else {
            $mo_ta = $mo_ta ?? '';
            $stmt2 = $mysqli->prepare("INSERT INTO cau_hinh (ma, gia_tri, mo_ta) VALUES (?, ?, ?)");
            $stmt2->bind_param("sss", $ma, $gia_tri, $mo_ta);
            $stmt2->execute();
        }
    }

    private function getCauHinh($ma, $mac_dinh = '0') {
        global $mysqli;
        $stmt = $mysqli->prepare("SELECT gia_tri FROM cau_hinh WHERE ma = ? LIMIT 1");
        $stmt->bind_param("s", $ma);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['gia_tri'] ?? $mac_dinh;
    }

    private function tinhGiaBanKho($gia_nhap, $thue_pct, $phi_pct) {
        $gia_nhap = (float)$gia_nhap;
        $thue_pct = (float)$thue_pct;
        $phi_pct = (float)$phi_pct;
        $gross = $gia_nhap * (1 + $thue_pct / 100) * (1 + $phi_pct / 100);
        return (int) round($gross);
    }

    public function dashboard() {
        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';
        auto_release_worker_balance();

        $stats = [
            'moi' => 0,
            'da_giao' => 0,
            'dang_lam' => 0,
            'hoan_tat' => 0,
        ];
        $res = $mysqli->query("
            SELECT trang_thai, COUNT(*) AS cnt
            FROM cong_viec
            GROUP BY trang_thai
        ");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $st = $r['trang_thai'] ?? '';
                $c = (int) $r['cnt'];
                if ($st === 'MOI') $stats['moi'] = $c;
                elseif (in_array($st, ['DA_GIAO', 'DANG_DI_CHUYEN'], true)) $stats['da_giao'] += $c;
                elseif (in_array($st, ['DANG_LAM', 'BAO_CAO', 'CHO_THANH_TOAN'], true)) $stats['dang_lam'] += $c;
                elseif ($st === 'HOAN_TAT') $stats['hoan_tat'] = $c;
            }
        }

        // Tổng giá trị hàng tồn theo giá nhập (kho + đang giữ tại thợ)
        $inv_stats = ['gia_tri_tong' => 0];
        $rInv = @$mysqli->query("
            SELECT
                COALESCE((SELECT SUM(vtk.so_luong * vtk.gia_nhap) FROM vat_tu_kho vtk), 0)
                + COALESCE((
                    SELECT SUM(vtt.so_luong * vtk2.gia_nhap)
                    FROM vat_tu_tho vtt
                    INNER JOIN vat_tu_kho vtk2 ON vtk2.id = vtt.vat_tu_id
                ), 0) AS v
        ");
        if ($rInv && ($x = $rInv->fetch_assoc())) {
            $inv_stats['gia_tri_tong'] = (int)($x['v'] ?? 0);
        }

        include __DIR__ . '/../views/admin/admin_dashboard.php';
    }
    public function jobs() {
    
        global $mysqli;
    
        $stmt = $mysqli->prepare("
            SELECT 
                cv.*, 
                dm.ten AS ten_danh_muc,
                nd.ho_ten AS ten_tho,
                hd.id AS hoa_don_id,
                COALESCE(hd.da_thanh_toan, 0) AS hoa_don_da_thanh_toan,
                kh.trang_thai AS khach_trang_thai,
                kh.ho_ten AS ten_khach,
                kh.so_dien_thoai AS sdt_khach,
                (SELECT COUNT(*) FROM cong_viec_chi_tiet cct WHERE cct.cong_viec_id = cv.id AND cct.trong_goi = 1) AS co_trong_goi
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON cv.danh_muc_id = dm.id
            LEFT JOIN nguoi_dung nd ON cv.tho_id = nd.id
            LEFT JOIN nguoi_dung kh ON kh.id = cv.khach_id AND kh.vai_tro = 'khach'
            LEFT JOIN hoa_don hd ON hd.cong_viec_id = cv.id
            ORDER BY cv.id DESC
        ");
    
        $stmt->execute();
        $result = $stmt->get_result();
        $jobs = $result->fetch_all(MYSQLI_ASSOC);
    
        include __DIR__ . '/../views/admin/admin_jobs.php';
    }
    
    public function assign() {

        global $mysqli;
    
        $id = intval($_GET['id']);
    
        // Lay cong viec kem thong tin danh muc
        $stmt = $mysqli->prepare("
            SELECT 
                cv.*, 
                dm.ten AS ten_danh_muc,
                kh.trang_thai AS khach_trang_thai,
                kh.ho_ten AS ten_khach,
                kh.so_dien_thoai AS sdt_khach
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON cv.danh_muc_id = dm.id
            LEFT JOIN nguoi_dung kh ON kh.id = cv.khach_id AND kh.vai_tro = 'khach'
            WHERE cv.id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();
    
        $khach_trang_thai = (int)($job['khach_trang_thai'] ?? 1);
        if ($khach_trang_thai === 0) {
            header("Location: ?route=admin.jobs");
            exit;
        }

        $danh_muc_id = intval($job['danh_muc_id'] ?? 0);

        // Lay danh sach tho phu hop danh muc cong viec
        if ($danh_muc_id > 0) {

            $stmtTho = $mysqli->prepare("
                SELECT 
                    nd.*,
                    nd.dia_chi,
                    COUNT(
                        CASE 
                            WHEN cv2.trang_thai IN ('DANG_DI_CHUYEN','DANG_LAM','CHO_THANH_TOAN','BAO_CAO') 
                            THEN 1 
                        END
                    ) AS so_cv_dang_lam
                FROM nguoi_dung nd
                JOIN tho_danh_muc tdm ON tdm.tho_id = nd.id AND tdm.danh_muc_id = ?
                LEFT JOIN cong_viec cv2 
                    ON cv2.tho_id = nd.id 
                    AND cv2.trang_thai IN ('DANG_DI_CHUYEN','DANG_LAM','CHO_THANH_TOAN','BAO_CAO')
                WHERE nd.vai_tro = 'tho'
                  AND nd.trang_thai = 1
                GROUP BY nd.id
                ORDER BY so_cv_dang_lam ASC, nd.ho_ten ASC
            ");

            $stmtTho->bind_param("i", $danh_muc_id);
            $stmtTho->execute();
            $tho = $stmtTho->get_result();

        } else {

            // Truong hop cong viec chua co danh muc: lay tat ca tho
            $tho = $mysqli->query("
                SELECT 
                    nd.*,
                    nd.dia_chi,
                    0 AS so_cv_dang_lam
                FROM nguoi_dung nd
                WHERE nd.vai_tro = 'tho'
                  AND nd.trang_thai = 1
                ORDER BY nd.ho_ten ASC
            ");
        }
        
        include __DIR__ . '/../views/admin/admin_assign.php';
    }
    
    public function assignSave() {

        global $mysqli;
    
        $job_id = intval($_POST['job_id']);
        $tho_id = intval($_POST['tho_id']);   // QUAN TRỌNG
    
        $stmt = $mysqli->prepare("
            UPDATE cong_viec 
            SET tho_id = ?, 
                trang_thai = 'DA_GIAO',
                ngay_giao = NOW()
            WHERE id = ?
        ");
    
        $stmt->bind_param("ii", $tho_id, $job_id);
        $stmt->execute();

        $admin_id = (int) ($_SESSION['user_id'] ?? 0);
        $stmt_log = $mysqli->prepare("
            INSERT INTO cong_viec_log (cong_viec_id, trang_thai, user_id)
            VALUES (?, 'DA_GIAO', ?)
        ");
        $stmt_log->bind_param("ii", $job_id, $admin_id);
        $stmt_log->execute();

        header("Location: ?route=admin.jobs");
        exit;
    }

    public function customers() {
        global $mysqli;

        $q = trim($_GET['q'] ?? '');
        $like = '%' . $q . '%';

        $paidSub = "
            SELECT cv.khach_id, SUM(hd.tong_tien) AS tong_da_tt
            FROM cong_viec cv
            JOIN hoa_don hd ON hd.cong_viec_id = cv.id
            WHERE COALESCE(hd.da_thanh_toan, 0) = 1
            GROUP BY cv.khach_id
        ";

        if ($q !== '') {
            $stmt = $mysqli->prepare("
                SELECT
                    nd.id, nd.ho_ten, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai, nd.ngay_tao,
                    COALESCE(paid.tong_da_tt, 0) AS tong_da_tt
                FROM nguoi_dung nd
                LEFT JOIN ({$paidSub}) paid ON paid.khach_id = nd.id
                WHERE nd.vai_tro = 'khach'
                  AND (nd.ho_ten LIKE ? OR nd.dia_chi LIKE ?)
                ORDER BY nd.ho_ten ASC
            ");
            $stmt->bind_param("ss", $like, $like);
        } else {
            $stmt = $mysqli->prepare("
                SELECT
                    nd.id, nd.ho_ten, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai, nd.ngay_tao,
                    COALESCE(paid.tong_da_tt, 0) AS tong_da_tt
                FROM nguoi_dung nd
                LEFT JOIN ({$paidSub}) paid ON paid.khach_id = nd.id
                WHERE nd.vai_tro = 'khach'
                ORDER BY nd.ho_ten ASC
            ");
        }

        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Gợi ý tìm nhanh (tên + địa chỉ)
        $suggestCustomers = [];
        $resSug = $mysqli->query("
            SELECT id, ho_ten, dia_chi
            FROM nguoi_dung
            WHERE vai_tro = 'khach'
            ORDER BY ho_ten ASC
            LIMIT 60
        ");
        if ($resSug) {
            $suggestCustomers = $resSug->fetch_all(MYSQLI_ASSOC);
        }

        // Khách hàng không tốt: có ít nhất 1 khiếu nại nội bộ
        $badCustomers = [];
        $stmtBad = $mysqli->prepare("
            SELECT
                nd.id, nd.ho_ten, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai,
                COUNT(k.id) AS so_khieu_nai,
                MAX(k.created_at) AS last_created_at,
                SUBSTRING_INDEX(
                    GROUP_CONCAT(k.noi_dung ORDER BY k.created_at DESC SEPARATOR ' || '),
                    ' || ', 1
                ) AS noi_dung_gan_nhat
            FROM nguoi_dung nd
            JOIN khieu_nai k ON k.khach_id = nd.id
            WHERE nd.vai_tro = 'khach'
            GROUP BY nd.id
            ORDER BY so_khieu_nai DESC, nd.ho_ten ASC
        ");
        $stmtBad->execute();
        $badCustomers = $stmtBad->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/admin/admin_customers.php';
    }

    public function customerEdit() {
        global $mysqli;

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.customers"); exit; }

        $stmt = $mysqli->prepare("
            SELECT id, ho_ten, so_dien_thoai, dia_chi, trang_thai, ngay_tao
            FROM nguoi_dung
            WHERE id = ? AND vai_tro = 'khach'
            LIMIT 1
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $customer = $stmt->get_result()->fetch_assoc();

        if (!$customer) { header("Location: ?route=admin.customers"); exit; }

        $mode = 'edit';
        include __DIR__ . '/../views/admin/admin_customer_form.php';
    }

    public function customerUpdate() {
        global $mysqli;

        $id = (int)($_POST['id'] ?? 0);
        $ho_ten = trim($_POST['ho_ten'] ?? '');
        $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
        $dia_chi = trim($_POST['dia_chi'] ?? '');
        $trang_thai = (int)($_POST['trang_thai'] ?? 1);
        $trang_thai = ($trang_thai === 1) ? 1 : 0;

        if ($id <= 0) { header("Location: ?route=admin.customers"); exit; }
        if ($ho_ten === '' || $so_dien_thoai === '') {
            header("Location: ?route=admin.customers.edit&id=" . $id);
            exit;
        }

        $stmt = $mysqli->prepare("
            UPDATE nguoi_dung
            SET ho_ten = ?, so_dien_thoai = ?, dia_chi = ?, trang_thai = ?
            WHERE id = ? AND vai_tro = 'khach'
        ");
        $stmt->bind_param("ssisi", $ho_ten, $so_dien_thoai, $dia_chi, $trang_thai, $id);
        $stmt->execute();

        header("Location: ?route=admin.customers");
        exit;
    }

    public function workers() {
        global $mysqli;

        $q = trim($_GET['q'] ?? '');
        $like = '%' . $q . '%';

        if ($q !== '') {
            $stmt = $mysqli->prepare("
                SELECT
                    nd.id, nd.ho_ten, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai,
                    COALESCE(nd.so_du, 0) AS so_du,
                    nd.ngay_tao,
                    GROUP_CONCAT(DISTINCT dm.ten SEPARATOR ', ') AS chuyen_mon
                FROM nguoi_dung nd
                LEFT JOIN tho_danh_muc tdm ON tdm.tho_id = nd.id
                LEFT JOIN danh_muc_dich_vu dm ON dm.id = tdm.danh_muc_id AND dm.trang_thai = 1
                WHERE nd.vai_tro = 'tho'
                  AND (
                    nd.ho_ten LIKE ?
                    OR nd.so_dien_thoai LIKE ?
                    OR nd.dia_chi LIKE ?
                    OR dm.ten LIKE ?
                  )
                GROUP BY nd.id
                ORDER BY nd.ho_ten ASC
            ");
            $stmt->bind_param("ssss", $like, $like, $like, $like);
        } else {
            $stmt = $mysqli->prepare("
                SELECT
                    nd.id, nd.ho_ten, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai,
                    COALESCE(nd.so_du, 0) AS so_du,
                    nd.ngay_tao,
                    GROUP_CONCAT(DISTINCT dm.ten SEPARATOR ', ') AS chuyen_mon
                FROM nguoi_dung nd
                LEFT JOIN tho_danh_muc tdm ON tdm.tho_id = nd.id
                LEFT JOIN danh_muc_dich_vu dm ON dm.id = tdm.danh_muc_id AND dm.trang_thai = 1
                WHERE nd.vai_tro = 'tho'
                GROUP BY nd.id
                ORDER BY nd.ho_ten ASC
            ");
        }

        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Gợi ý tìm nhanh (tên/chuyên môn/địa chỉ)
        $suggestWorkers = [];
        $stmtSug = $mysqli->prepare("
            SELECT
                nd.id, nd.ho_ten, nd.dia_chi,
                COALESCE(nd.so_du, 0) AS so_du,
                GROUP_CONCAT(DISTINCT dm.ten SEPARATOR ', ') AS chuyen_mon
            FROM nguoi_dung nd
            LEFT JOIN tho_danh_muc tdm ON tdm.tho_id = nd.id
            LEFT JOIN danh_muc_dich_vu dm ON dm.id = tdm.danh_muc_id AND dm.trang_thai = 1
            WHERE nd.vai_tro = 'tho'
            GROUP BY nd.id
            ORDER BY nd.ho_ten ASC
            LIMIT 70
        ");
        $stmtSug->execute();
        $suggestWorkers = $stmtSug->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/admin/admin_workers.php';
    }

    // =========================
    // THỢ - CHI TIẾT + CHẤT LƯỢNG
    // =========================
    public function workerDetail() {
        global $mysqli;

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            header("Location: ?route=admin.workers");
            exit;
        }

        $stmt = $mysqli->prepare("
            SELECT id, ho_ten, so_dien_thoai, dia_chi, trang_thai, COALESCE(so_du,0) AS so_du, ngay_tao
            FROM nguoi_dung
            WHERE id = ? AND vai_tro = 'tho'
            LIMIT 1
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $worker = $stmt->get_result()->fetch_assoc();
        if (!$worker) {
            header("Location: ?route=admin.workers");
            exit;
        }

        // Chuyên môn
        $stmtSpec = $mysqli->prepare("
            SELECT dm.id, dm.ten, dm.icon
            FROM tho_danh_muc tdm
            JOIN danh_muc_dich_vu dm ON dm.id = tdm.danh_muc_id
            WHERE tdm.tho_id = ? AND dm.trang_thai = 1
            ORDER BY dm.ten ASC
        ");
        $stmtSpec->bind_param("i", $id);
        $stmtSpec->execute();
        $specialties = $stmtSpec->get_result()->fetch_all(MYSQLI_ASSOC);

        // Lịch sử làm việc (lấy hóa đơn mới nhất của mỗi job để hiển thị nhanh)
        $stmtJobs = $mysqli->prepare("
            SELECT
                cv.id AS cong_viec_id,
                cv.tieu_de,
                cv.dia_chi,
                cv.trang_thai,
                cv.ngay_tao,
                dm.ten AS ten_danh_muc,
                hd.id AS hoa_don_id,
                COALESCE(hd.da_thanh_toan,0) AS da_thanh_toan,
                COALESCE(hd.tong_tien,0) AS tong_tien_hoa_don,
                hd.ngay_thanh_toan
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON dm.id = cv.danh_muc_id
            LEFT JOIN hoa_don hd ON hd.id = (
                SELECT h2.id
                FROM hoa_don h2
                WHERE h2.cong_viec_id = cv.id
                ORDER BY h2.id DESC
                LIMIT 1
            )
            WHERE cv.tho_id = ?
            ORDER BY cv.id DESC
            LIMIT 80
        ");
        $stmtJobs->bind_param("i", $id);
        $stmtJobs->execute();
        $historyJobs = $stmtJobs->get_result()->fetch_all(MYSQLI_ASSOC);

        // Đánh giá
        $stmtRating = $mysqli->prepare("
            SELECT
                COALESCE(AVG(dg.so_sao),0) AS avg_rating,
                COUNT(*) AS cnt_rating
            FROM danh_gia dg
            WHERE dg.tho_id = ?
        ");
        $stmtRating->bind_param("i", $id);
        $stmtRating->execute();
        $ratingSummary = $stmtRating->get_result()->fetch_assoc() ?: ['avg_rating'=>0,'cnt_rating'=>0];

        $stmtRatingList = $mysqli->prepare("
            SELECT
                dg.id,
                dg.cong_viec_id,
                dg.khach_id,
                kh.ho_ten AS ten_khach,
                dg.so_sao,
                dg.noi_dung,
                dg.ngay_tao,
                cv.tieu_de AS tieu_de_cong_viec
            FROM danh_gia dg
            JOIN nguoi_dung kh ON kh.id = dg.khach_id
            LEFT JOIN cong_viec cv ON cv.id = dg.cong_viec_id
            WHERE dg.tho_id = ?
            ORDER BY dg.ngay_tao DESC, dg.id DESC
            LIMIT 60
        ");
        $stmtRatingList->bind_param("i", $id);
        $stmtRatingList->execute();
        $ratingList = $stmtRatingList->get_result()->fetch_all(MYSQLI_ASSOC);

        // Doanh thu (net + hoàn vật tư ngoài net) theo chi_tra_tho
        $stmtRevenue = $mysqli->prepare("
            SELECT
                COALESCE(SUM(tong_chi),0) AS doanh_thu,
                COUNT(*) AS so_lan_chi_tra
            FROM chi_tra_tho
            WHERE tho_id = ?
        ");
        $stmtRevenue->bind_param("i", $id);
        $stmtRevenue->execute();
        $revenue = $stmtRevenue->get_result()->fetch_assoc() ?: ['doanh_thu'=>0,'so_lan_chi_tra'=>0];

        include __DIR__ . '/../views/admin/admin_worker_detail.php';
    }

    public function workerQualitySave() {
        global $mysqli;
        $id = (int)($_POST['id'] ?? 0);
        $trang_thai = (int)($_POST['trang_thai'] ?? 1);
        if ($id <= 0) { header("Location: ?route=admin.workers"); exit; }
        $trang_thai = ($trang_thai === 1) ? 1 : 0;

        $stmt = $mysqli->prepare("UPDATE nguoi_dung SET trang_thai = ? WHERE id = ? AND vai_tro = 'tho'");
        $stmt->bind_param("ii", $trang_thai, $id);
        $stmt->execute();

        header("Location: ?route=admin.workers.detail&id=" . $id);
        exit;
    }

    public function workerDeleteDo() {
        global $mysqli;
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.workers"); exit; }

        // Soft delete: tắt hoạt động để không làm vỡ dữ liệu lịch sử
        $stmt = $mysqli->prepare("UPDATE nguoi_dung SET trang_thai = 0 WHERE id = ? AND vai_tro = 'tho'");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        header("Location: ?route=admin.workers");
        exit;
    }

    // =========================
    // WORKERS: Create / Edit
    // =========================
    public function workerCreate() {
        global $mysqli;

        $stmtDm = $mysqli->prepare("SELECT id, ten, icon FROM danh_muc_dich_vu WHERE trang_thai = 1 ORDER BY ten ASC, id DESC");
        $stmtDm->execute();
        $danh_muc = $stmtDm->get_result()->fetch_all(MYSQLI_ASSOC);

        $mode = 'create';
        $worker = [
            'id' => 0,
            'ho_ten' => '',
            'so_dien_thoai' => '',
            'dia_chi' => '',
            'trang_thai' => 1,
            'so_du' => 0,
        ];
        $selectedDanhMuc = [];

        include __DIR__ . '/../views/admin/admin_worker_form.php';
    }

    public function workerSave() {
        global $mysqli;

        $ho_ten = trim($_POST['ho_ten'] ?? '');
        $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
        $dia_chi = trim($_POST['dia_chi'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;
        $danh_mucs = $_POST['danh_muc_id'] ?? [];
        if (!is_array($danh_mucs)) $danh_mucs = [];

        if ($ho_ten === '' || $so_dien_thoai === '') {
            header("Location: ?route=admin.workers.create");
            exit;
        }

        // Lọc danh mục hợp lệ
        $danh_muc_ids = array_values(array_filter(array_map('intval', $danh_mucs), fn($v) => $v > 0));

        $mysqli->begin_transaction();
        try {
            $stmt = $mysqli->prepare("
                INSERT INTO nguoi_dung (ho_ten, so_dien_thoai, vai_tro, dia_chi, trang_thai, so_du, so_du_cap_nhat_luc)
                VALUES (?, ?, 'tho', ?, ?, 0, NULL)
            ");
            $stmt->bind_param("sssi", $ho_ten, $so_dien_thoai, $dia_chi, $trang_thai);
            $stmt->execute();
            $tho_id = (int)$mysqli->insert_id;

            if (!empty($danh_muc_ids)) {
                $stmtMap = $mysqli->prepare("INSERT INTO tho_danh_muc (tho_id, danh_muc_id) VALUES (?, ?)");
                foreach ($danh_muc_ids as $dm_id) {
                    $stmtMap->bind_param("ii", $tho_id, $dm_id);
                    $stmtMap->execute();
                }
            }

            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }

        header("Location: ?route=admin.workers");
        exit;
    }

    public function workerEdit() {
        global $mysqli;

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.workers"); exit; }

        $stmt = $mysqli->prepare("SELECT id, ho_ten, so_dien_thoai, dia_chi, trang_thai, COALESCE(so_du,0) AS so_du FROM nguoi_dung WHERE id = ? AND vai_tro='tho' LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $worker = $stmt->get_result()->fetch_assoc();
        if (!$worker) { header("Location: ?route=admin.workers"); exit; }

        $stmtDm = $mysqli->prepare("SELECT id, ten, icon FROM danh_muc_dich_vu WHERE trang_thai = 1 ORDER BY ten ASC, id DESC");
        $stmtDm->execute();
        $danh_muc = $stmtDm->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmtSel = $mysqli->prepare("SELECT danh_muc_id FROM tho_danh_muc WHERE tho_id = ?");
        $stmtSel->bind_param("i", $id);
        $stmtSel->execute();
        $selectedDanhMuc = array_map(fn($r) => (int)($r['danh_muc_id'] ?? 0), $stmtSel->get_result()->fetch_all(MYSQLI_ASSOC));
        $selectedDanhMuc = array_values(array_filter($selectedDanhMuc, fn($v) => $v > 0));

        $mode = 'edit';

        include __DIR__ . '/../views/admin/admin_worker_form.php';
    }

    public function workerUpdate() {
        global $mysqli;

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.workers"); exit; }

        $ho_ten = trim($_POST['ho_ten'] ?? '');
        $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
        $dia_chi = trim($_POST['dia_chi'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;
        $danh_mucs = $_POST['danh_muc_id'] ?? [];
        if (!is_array($danh_mucs)) $danh_mucs = [];

        if ($ho_ten === '' || $so_dien_thoai === '') {
            header("Location: ?route=admin.workers.edit&id=" . $id);
            exit;
        }

        $danh_muc_ids = array_values(array_filter(array_map('intval', $danh_mucs), fn($v) => $v > 0));

        $mysqli->begin_transaction();
        try {
            $stmt = $mysqli->prepare("
                UPDATE nguoi_dung
                SET ho_ten = ?, so_dien_thoai = ?, dia_chi = ?, trang_thai = ?
                WHERE id = ? AND vai_tro = 'tho'
            ");
            $stmt->bind_param("sssii", $ho_ten, $so_dien_thoai, $dia_chi, $trang_thai, $id);
            $stmt->execute();

            $stmtDel = $mysqli->prepare("DELETE FROM tho_danh_muc WHERE tho_id = ?");
            $stmtDel->bind_param("i", $id);
            $stmtDel->execute();

            if (!empty($danh_muc_ids)) {
                $stmtMap = $mysqli->prepare("INSERT INTO tho_danh_muc (tho_id, danh_muc_id) VALUES (?, ?)");
                foreach ($danh_muc_ids as $dm_id) {
                    $stmtMap->bind_param("ii", $id, $dm_id);
                    $stmtMap->execute();
                }
            }

            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }

        header("Location: ?route=admin.workers.detail&id=" . $id);
        exit;
    }

    public function inventory() {
        global $mysqli;

        $q = trim($_GET['q'] ?? '');
        $nhom_id = (int)($_GET['nhom_id'] ?? 0);
        $like = '%' . $q . '%';

        // Config % (VAT_TU kho)
        $kho_thue_pct = (float) $this->getCauHinh('vat_tu_kho_thue_phan_tram', '0');
        $kho_phi_pct = (float) $this->getCauHinh('vat_tu_kho_phi_phan_tram', '0');
        // Vật tư ngoài (thợ nhập tay) — cùng logic WorkerController
        $thue_fb = $this->getCauHinh('thue_phan_tram', '0');
        $ngoai_thue_pct = (float) $this->getCauHinh('vat_tu_ngoai_thue_phan_tram', $thue_fb);
        $ngoai_phi_pct = (float) $this->getCauHinh('vat_tu_ngoai_phi_phan_tram', '0');
        $du_phong_bao_hanh_pct = (float) $this->getCauHinh('du_phong_bao_hanh_phan_tram', '0');

        // Nhóm vật tư
        $resN = @$mysqli->query("SELECT id, ten FROM vat_tu_nhom WHERE trang_thai = 1 ORDER BY ten");
        $nhom = $resN ? $resN->fetch_all(MYSQLI_ASSOC) : [];

        // List vật tư
        $where = [];
        $params = [];
        $types = '';
        if ($q !== '') {
            $where[] = "vtk.ten LIKE ?";
            $params[] = $like;
            $types .= 's';
        }
        if ($nhom_id > 0) {
            $where[] = "vtk.nhom_id = ?";
            $params[] = $nhom_id;
            $types .= 'i';
        }
        // Lọc: hết tồn kho nhưng vẫn còn hàng đang giữ tại thợ (để mua bổ sung)
        $het_kho_con_tho = (int)($_GET['het_kho'] ?? 0);
        if ($het_kho_con_tho === 1) {
            $where[] = "COALESCE(vtk.so_luong, 0) = 0";
            $where[] = "EXISTS (SELECT 1 FROM vat_tu_tho vtt WHERE vtt.vat_tu_id = vtk.id AND COALESCE(vtt.so_luong, 0) > 0)";
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sql = "
            SELECT
                vtk.id, vtk.ten, vtk.mo_ta, vtk.don_vi, vtk.gia_nhap, vtk.gia_ban, vtk.so_luong, vtk.trang_thai,
                vtk.nhom_id, vtk.nha_cung_cap, vtk.ngay_nhap,
                vn.ten AS ten_nhom,
                COALESCE((
                    SELECT SUM(vtt.so_luong)
                    FROM vat_tu_tho vtt
                    WHERE vtt.vat_tu_id = vtk.id
                ), 0) AS ton_tho
            FROM vat_tu_kho vtk
            LEFT JOIN vat_tu_nhom vn ON vn.id = vtk.nhom_id
            $whereSql
            ORDER BY COALESCE(vn.ten,'') ASC, vtk.ten ASC, vtk.id DESC
        ";
        $stmt = $mysqli->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/admin/admin_inventory.php';
    }

    public function inventoryConfigSave() {
        global $mysqli;

        $thue = (float)($_POST['vat_tu_kho_thue_phan_tram'] ?? 0);
        $phi = (float)($_POST['vat_tu_kho_phi_phan_tram'] ?? 0);
        $thue = max(0, min(100, $thue));
        $phi = max(0, min(200, $phi));

        $ngoai_thue = (float)($_POST['vat_tu_ngoai_thue_phan_tram'] ?? 0);
        $ngoai_phi = (float)($_POST['vat_tu_ngoai_phi_phan_tram'] ?? 0);
        $du_phong = (float)($_POST['du_phong_bao_hanh_phan_tram'] ?? 0);
        $ngoai_thue = max(0, min(100, $ngoai_thue));
        $ngoai_phi = max(0, min(200, $ngoai_phi));
        $du_phong = max(0, min(100, $du_phong));

        $this->upsertCauHinh('vat_tu_kho_thue_phan_tram', (string)$thue, '% thuế áp cho vật tư kho khi tính giá bán');
        $this->upsertCauHinh('vat_tu_kho_phi_phan_tram', (string)$phi, '% phí áp cho vật tư kho khi tính giá bán');
        $this->upsertCauHinh('vat_tu_ngoai_thue_phan_tram', (string)$ngoai_thue, '% thuế áp cho vật tư ngoài (giá nhập thợ)');
        $this->upsertCauHinh('vat_tu_ngoai_phi_phan_tram', (string)$ngoai_phi, '% phí áp cho vật tư ngoài (giá nhập thợ)');
        $this->upsertCauHinh('du_phong_bao_hanh_phan_tram', (string)$du_phong, '% dự phòng bảo hành trên vật tư ngoài');

        // Recalc gia_ban cho toàn bộ vật tư
        $res = $mysqli->query("SELECT id, gia_nhap FROM vat_tu_kho");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $id = (int)$r['id'];
                $gia_nhap = (int)($r['gia_nhap'] ?? 0);
                $gia_ban = $this->tinhGiaBanKho($gia_nhap, $thue, $phi);
                $stmt = $mysqli->prepare("UPDATE vat_tu_kho SET gia_ban = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("ii", $gia_ban, $id);
                $stmt->execute();
            }
        }

        header("Location: ?route=admin.inventory");
        exit;
    }

    public function inventoryCreate() {
        global $mysqli;
        require_once __DIR__ . '/../app/vat_tu_the.php';
        $resN = @$mysqli->query("SELECT id, ten FROM vat_tu_nhom WHERE trang_thai = 1 ORDER BY ten");
        $nhom = $resN ? $resN->fetch_all(MYSQLI_ASSOC) : [];
        $nhom_the_by_group = [];
        if (vat_tu_the_tables_ready($mysqli)) {
            foreach ($nhom as $n) {
                $nid = (int)$n['id'];
                $nhom_the_by_group[$nid] = vat_tu_nhom_the_list($mysqli, $nid);
            }
        }
        $mo_ta_form = '';
        $item = ['id'=>0,'ten'=>'','mo_ta'=>'','don_vi'=>'','gia_nhap'=>0,'gia_ban'=>0,'so_luong'=>0,'trang_thai'=>1,'nhom_id'=>null,'nha_cung_cap'=>'','ngay_nhap'=>null];
        $mode = 'create';
        include __DIR__ . '/../views/admin/admin_inventory_form.php';
    }

    public function inventorySave() {
        global $mysqli;
        $ten = trim($_POST['ten'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $don_vi = trim($_POST['don_vi'] ?? '');
        $nhom_id = (int)($_POST['nhom_id'] ?? 0);
        $nha_cung_cap = trim($_POST['nha_cung_cap'] ?? '');
        $ngay_nhap = trim($_POST['ngay_nhap'] ?? '');
        $gia_nhap = (int)($_POST['gia_nhap'] ?? 0);
        $so_luong = (int)($_POST['so_luong'] ?? 0);
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;

        if ($ten === '' || $don_vi === '') {
            header("Location: ?route=admin.inventory.create");
            exit;
        }

        $thue = (float) $this->getCauHinh('vat_tu_kho_thue_phan_tram', '0');
        $phi = (float) $this->getCauHinh('vat_tu_kho_phi_phan_tram', '0');
        $gia_ban = $this->tinhGiaBanKho($gia_nhap, $thue, $phi);

        $nhom_id_val = $nhom_id > 0 ? $nhom_id : null;
        $stmt = $mysqli->prepare("
            INSERT INTO vat_tu_kho (ten, mo_ta, don_vi, gia_nhap, gia_ban, so_luong, trang_thai, nhom_id, nha_cung_cap, ngay_nhap, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("sssiiiisss", $ten, $mo_ta, $don_vi, $gia_nhap, $gia_ban, $so_luong, $trang_thai, $nhom_id_val, $nha_cung_cap, $ngay_nhap);
        $stmt->execute();
        $newId = (int)$mysqli->insert_id;

        require_once __DIR__ . '/../app/vat_tu_the.php';
        if ($newId > 0 && vat_tu_the_tables_ready($mysqli)) {
            vat_tu_save_mo_ta($mysqli, $newId, $nhom_id, $mo_ta);
        }

        header("Location: ?route=admin.inventory");
        exit;
    }

    public function inventoryEdit() {
        global $mysqli;
        require_once __DIR__ . '/../app/vat_tu_the.php';
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.inventory"); exit; }

        $stmt = $mysqli->prepare("SELECT * FROM vat_tu_kho WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        if (!$item) { header("Location: ?route=admin.inventory"); exit; }

        $resN = @$mysqli->query("SELECT id, ten FROM vat_tu_nhom WHERE trang_thai = 1 ORDER BY ten");
        $nhom = $resN ? $resN->fetch_all(MYSQLI_ASSOC) : [];
        $nhom_the_by_group = [];
        if (vat_tu_the_tables_ready($mysqli)) {
            foreach ($nhom as $n) {
                $nid = (int)$n['id'];
                $nhom_the_by_group[$nid] = vat_tu_nhom_the_list($mysqli, $nid);
            }
        }
        $mo_ta_form = vat_tu_mo_ta_for_form($mysqli, $id, (string)($item['mo_ta'] ?? ''));
        $mode = 'edit';
        include __DIR__ . '/../views/admin/admin_inventory_form.php';
    }

    public function inventoryUpdate() {
        global $mysqli;
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.inventory"); exit; }

        $ten = trim($_POST['ten'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $don_vi = trim($_POST['don_vi'] ?? '');
        $nhom_id = (int)($_POST['nhom_id'] ?? 0);
        $nha_cung_cap = trim($_POST['nha_cung_cap'] ?? '');
        $ngay_nhap = trim($_POST['ngay_nhap'] ?? '');
        $gia_nhap = (int)($_POST['gia_nhap'] ?? 0);
        $so_luong = (int)($_POST['so_luong'] ?? 0);
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;

        $thue = (float) $this->getCauHinh('vat_tu_kho_thue_phan_tram', '0');
        $phi = (float) $this->getCauHinh('vat_tu_kho_phi_phan_tram', '0');
        $gia_ban = $this->tinhGiaBanKho($gia_nhap, $thue, $phi);

        $nhom_id_val = $nhom_id > 0 ? $nhom_id : null;
        $stmt = $mysqli->prepare("
            UPDATE vat_tu_kho
            SET ten = ?, mo_ta = ?, don_vi = ?, gia_nhap = ?, gia_ban = ?, so_luong = ?, trang_thai = ?, nhom_id = ?, nha_cung_cap = ?, ngay_nhap = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("sssiiiisssi", $ten, $mo_ta, $don_vi, $gia_nhap, $gia_ban, $so_luong, $trang_thai, $nhom_id_val, $nha_cung_cap, $ngay_nhap, $id);
        $stmt->execute();

        require_once __DIR__ . '/../app/vat_tu_the.php';
        if (vat_tu_the_tables_ready($mysqli)) {
            vat_tu_save_mo_ta($mysqli, $id, $nhom_id, $mo_ta);
        }

        header("Location: ?route=admin.inventory");
        exit;
    }

    public function inventoryDeleteConfirm() {
        global $mysqli;
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.inventory"); exit; }

        $stmt = $mysqli->prepare("SELECT id, ten, so_luong FROM vat_tu_kho WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        if (!$item) { header("Location: ?route=admin.inventory"); exit; }

        $res = $mysqli->query("SELECT COALESCE(SUM(so_luong),0) AS sl_tho FROM vat_tu_tho WHERE vat_tu_id = " . (int)$id);
        $row = $res ? $res->fetch_assoc() : ['sl_tho'=>0];
        $sl_tho = (int)($row['sl_tho'] ?? 0);

        include __DIR__ . '/../views/admin/admin_inventory_delete.php';
    }

    public function inventoryDeleteDo() {
        global $mysqli;
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.inventory"); exit; }

        $stmt = $mysqli->prepare("DELETE FROM vat_tu_kho WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        header("Location: ?route=admin.inventory");
        exit;
    }

    public function inventoryIssue() {
        global $mysqli;

        $tho_id = (int)($_GET['tho_id'] ?? 0);

        $resTho = $mysqli->query("SELECT id, ho_ten FROM nguoi_dung WHERE vai_tro='tho' AND trang_thai=1 ORDER BY ho_ten");
        $tho = $resTho ? $resTho->fetch_all(MYSQLI_ASSOC) : [];

        $resVt = $mysqli->query("SELECT id, ten, don_vi, so_luong FROM vat_tu_kho WHERE trang_thai=1 ORDER BY ten");
        $vat_tu = $resVt ? $resVt->fetch_all(MYSQLI_ASSOC) : [];

        $worker_items = [];
        $history = [];
        if ($tho_id > 0) {
            $res = $mysqli->query("
                SELECT vtt.vat_tu_id, vtt.so_luong, vtk.ten, vtk.don_vi
                FROM vat_tu_tho vtt
                JOIN vat_tu_kho vtk ON vtk.id = vtt.vat_tu_id
                WHERE vtt.tho_id = $tho_id
                ORDER BY vtk.ten
            ");
            $worker_items = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

            $resH = $mysqli->query("
                SELECT * FROM lich_su_vat_tu
                WHERE tho_id = $tho_id
                ORDER BY id DESC
                LIMIT 50
            ");
            $history = $resH ? $resH->fetch_all(MYSQLI_ASSOC) : [];
        }

        include __DIR__ . '/../views/admin/admin_inventory_issue.php';
    }

    public function inventoryIssueSave() {
        global $mysqli;
        $tho_id = (int)($_POST['tho_id'] ?? 0);
        $vat_tu_id = (int)($_POST['vat_tu_id'] ?? 0);
        $qty = (int)($_POST['so_luong'] ?? 0);
        $ghi_chu = trim($_POST['ghi_chu'] ?? '');

        if ($tho_id <= 0 || $vat_tu_id <= 0 || $qty <= 0) {
            header("Location: ?route=admin.inventory.issue&tho_id=" . $tho_id);
            exit;
        }

        $mysqli->begin_transaction();
        try {
            // Check tồn kho
            $stmt = $mysqli->prepare("SELECT so_luong FROM vat_tu_kho WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $vat_tu_id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $inStock = (int)($row['so_luong'] ?? 0);
            if ($inStock < $qty) {
                $mysqli->rollback();
                header("Location: ?route=admin.inventory.issue&tho_id=" . $tho_id);
                exit;
            }

            // Trừ kho
            $stmt = $mysqli->prepare("UPDATE vat_tu_kho SET so_luong = so_luong - ? WHERE id = ?");
            $stmt->bind_param("ii", $qty, $vat_tu_id);
            $stmt->execute();

            // Cộng cho thợ (upsert)
            $stmt = $mysqli->prepare("SELECT id, so_luong FROM vat_tu_tho WHERE tho_id = ? AND vat_tu_id = ? LIMIT 1");
            $stmt->bind_param("ii", $tho_id, $vat_tu_id);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            if ($existing) {
                $stmt = $mysqli->prepare("UPDATE vat_tu_tho SET so_luong = so_luong + ? WHERE id = ?");
                $idRow = (int)$existing['id'];
                $stmt->bind_param("ii", $qty, $idRow);
                $stmt->execute();
            } else {
                $stmt = $mysqli->prepare("INSERT INTO vat_tu_tho (tho_id, vat_tu_id, so_luong) VALUES (?, ?, ?)");
                $stmt->bind_param("iii", $tho_id, $vat_tu_id, $qty);
                $stmt->execute();
            }

            // Log lịch sử
            $loai = 'CAP_CHO_THO';
            $stmt = $mysqli->prepare("
                INSERT INTO lich_su_vat_tu (loai, vat_tu_id, tho_id, so_luong, ghi_chu)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("siiis", $loai, $vat_tu_id, $tho_id, $qty, $ghi_chu);
            $stmt->execute();

            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }

        header("Location: ?route=admin.inventory.issue&tho_id=" . $tho_id);
        exit;
    }

    /**
     * Danh sách vật tư còn đang giữ tại thợ (đã cấp, chưa dùng hết — so_luong > 0 trong vat_tu_tho).
     */
    public function inventoryWorkerHoldings() {
        global $mysqli;

        $stmt = $mysqli->prepare("
            SELECT
                nd.id AS tho_id,
                nd.ho_ten,
                vtt.vat_tu_id,
                vtt.so_luong,
                vtk.ten AS ten_vat_tu,
                vtk.don_vi,
                vtk.gia_ban
            FROM vat_tu_tho vtt
            INNER JOIN nguoi_dung nd ON nd.id = vtt.tho_id AND nd.vai_tro = 'tho'
            LEFT JOIN vat_tu_kho vtk ON vtk.id = vtt.vat_tu_id
            WHERE vtt.so_luong > 0
            ORDER BY nd.ho_ten ASC, COALESCE(vtk.ten, '') ASC, vtt.vat_tu_id ASC
        ");
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $by_worker = [];
        foreach ($rows as $r) {
            $tid = (int)($r['tho_id'] ?? 0);
            if ($tid <= 0) {
                continue;
            }
            if (!isset($by_worker[$tid])) {
                $by_worker[$tid] = [
                    'tho_id' => $tid,
                    'ho_ten' => (string)($r['ho_ten'] ?? ''),
                    'items' => [],
                ];
            }
            $by_worker[$tid]['items'][] = $r;
        }

        include __DIR__ . '/../views/admin/admin_inventory_worker_holdings.php';
    }

    // =========================
    // INVENTORY GROUPS (vat_tu_nhom)
    // =========================

    public function inventoryGroups() {
        global $mysqli;

        $q = trim($_GET['q'] ?? '');
        $like = '%' . $q . '%';

        if ($q !== '') {
            $stmt = $mysqli->prepare("
                SELECT id, ten, trang_thai, created_at
                FROM vat_tu_nhom
                WHERE ten LIKE ?
                ORDER BY ten ASC, id DESC
            ");
            $stmt->bind_param("s", $like);
        } else {
            $stmt = $mysqli->prepare("
                SELECT id, ten, trang_thai, created_at
                FROM vat_tu_nhom
                ORDER BY ten ASC, id DESC
            ");
        }
        $stmt->execute();
        $groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/admin/admin_inventory_groups.php';
    }

    public function inventoryGroupsSave() {
        global $mysqli;
        $ten = trim($_POST['ten'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;
        if ($ten === '') { header("Location: ?route=admin.inventory.groups"); exit; }

        $stmt = $mysqli->prepare("INSERT INTO vat_tu_nhom (ten, trang_thai, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("si", $ten, $trang_thai);
        $stmt->execute();

        header("Location: ?route=admin.inventory.groups");
        exit;
    }

    public function inventoryGroupsEdit() {
        global $mysqli;
        require_once __DIR__ . '/../app/vat_tu_the.php';
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.inventory.groups"); exit; }

        $stmt = $mysqli->prepare("SELECT id, ten, trang_thai FROM vat_tu_nhom WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $group = $stmt->get_result()->fetch_assoc();
        if (!$group) { header("Location: ?route=admin.inventory.groups"); exit; }

        $group_tags = vat_tu_nhom_the_list($mysqli, $id, false);

        include __DIR__ . '/../views/admin/admin_inventory_group_form.php';
    }

    public function inventoryGroupsUpdate() {
        global $mysqli;
        $id = (int)($_POST['id'] ?? 0);
        $ten = trim($_POST['ten'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;
        if ($id <= 0 || $ten === '') { header("Location: ?route=admin.inventory.groups"); exit; }

        $stmt = $mysqli->prepare("UPDATE vat_tu_nhom SET ten = ?, trang_thai = ? WHERE id = ?");
        $stmt->bind_param("sii", $ten, $trang_thai, $id);
        $stmt->execute();

        header("Location: ?route=admin.inventory.groups");
        exit;
    }

    public function inventoryGroupsDeleteConfirm() {
        global $mysqli;
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.inventory.groups"); exit; }

        $stmt = $mysqli->prepare("SELECT id, ten FROM vat_tu_nhom WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $group = $stmt->get_result()->fetch_assoc();
        if (!$group) { header("Location: ?route=admin.inventory.groups"); exit; }

        $stmt2 = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM vat_tu_kho WHERE nhom_id = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $row = $stmt2->get_result()->fetch_assoc() ?: ['cnt'=>0];
        $cnt_items = (int)($row['cnt'] ?? 0);

        include __DIR__ . '/../views/admin/admin_inventory_group_delete.php';
    }

    public function inventoryGroupsDeleteDo() {
        global $mysqli;
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.inventory.groups"); exit; }

        // Unlink items first (keep materials, just remove group)
        $stmt = $mysqli->prepare("UPDATE vat_tu_kho SET nhom_id = NULL WHERE nhom_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $stmt2 = $mysqli->prepare("DELETE FROM vat_tu_nhom WHERE id = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();

        require_once __DIR__ . '/../app/vat_tu_the.php';
        if (vat_tu_the_tables_ready($mysqli)) {
            @$mysqli->query("DELETE FROM vat_tu_nhom_the WHERE nhom_id = " . (int)$id);
        }

        header("Location: ?route=admin.inventory.groups");
        exit;
    }

    public function inventoryGroupTagSave() {
        global $mysqli;
        require_once __DIR__ . '/../app/vat_tu_the.php';
        $nhom_id = (int)($_POST['nhom_id'] ?? 0);
        $ma = vat_tu_the_normalize_ma((string)($_POST['ma'] ?? ''));
        $ten = trim($_POST['ten'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;

        if ($nhom_id <= 0 || $ma === '' || $ten === '') {
            header("Location: ?route=admin.inventory.groups.edit&id=" . $nhom_id);
            exit;
        }

        if (!vat_tu_the_tables_ready($mysqli)) {
            header("Location: ?route=admin.inventory.groups.edit&id=" . $nhom_id);
            exit;
        }

        if (vat_tu_the_tables_ready($mysqli)) {
            $stmt = $mysqli->prepare("
                INSERT INTO vat_tu_nhom_the (nhom_id, ma, ten, trang_thai)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE ten = VALUES(ten), trang_thai = VALUES(trang_thai)
            ");
            $stmt->bind_param('issi', $nhom_id, $ma, $ten, $trang_thai);
            $stmt->execute();
        }

        header("Location: ?route=admin.inventory.groups.edit&id=" . $nhom_id);
        exit;
    }

    public function inventoryGroupTagDelete() {
        global $mysqli;
        require_once __DIR__ . '/../app/vat_tu_the.php';
        $nhom_id = (int)($_POST['nhom_id'] ?? 0);
        $tag_id = (int)($_POST['tag_id'] ?? 0);

        if ($nhom_id > 0 && $tag_id > 0 && vat_tu_the_tables_ready($mysqli)) {
            $delVal = $mysqli->prepare("DELETE FROM vat_tu_kho_the WHERE the_id = ?");
            $delVal->bind_param('i', $tag_id);
            $delVal->execute();

            $del = $mysqli->prepare("DELETE FROM vat_tu_nhom_the WHERE id = ? AND nhom_id = ?");
            $del->bind_param('ii', $tag_id, $nhom_id);
            $del->execute();
        }

        header("Location: ?route=admin.inventory.groups.edit&id=" . $nhom_id);
        exit;
    }

    public function labor() {
        global $mysqli;

        // Danh mục công việc (nhóm)
        $stmtDm = $mysqli->prepare("SELECT id, ten, icon, trang_thai FROM danh_muc_dich_vu ORDER BY ten ASC, id DESC");
        $stmtDm->execute();
        $danh_muc = $stmtDm->get_result()->fetch_all(MYSQLI_ASSOC);

        // Cấu hình V2 cho tiền công
        $thue_fallback = $this->getCauHinh('thue_phan_tram', '0');
        $phi_fallback = $this->getCauHinh('phi_quan_ly_phan_tram', '0');
        $ty_le_fallback = $this->getCauHinh('ty_le_giam_cong_tu_viec_2', '20');

        $tien_cong_thue_pct = (float) $this->getCauHinh('tien_cong_thue_phan_tram', $thue_fallback);
        $tien_cong_phi_pct = (float) $this->getCauHinh('tien_cong_phi_phan_tram', $phi_fallback);
        $tien_cong_ty_le_viec_tu_2 = (float) $this->getCauHinh('tien_cong_ty_le_viec_tu_2', $ty_le_fallback);
        $tien_cong_ty_le_phat_sinh = (float) $this->getCauHinh(
            'tien_cong_ty_le_phat_sinh',
            $this->getCauHinh('ty_le_giam_phat_sinh_phan_tram', (string)$tien_cong_ty_le_viec_tu_2)
        );

        $stmt = $mysqli->prepare("
            SELECT bg.*, dm.ten AS ten_danh_muc
            FROM bang_gia_cong_viec bg
            LEFT JOIN danh_muc_dich_vu dm ON dm.id = bg.danh_muc_id
            ORDER BY bg.danh_muc_id ASC, bg.id ASC
        ");
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/admin/admin_labor.php';
    }

    public function laborConfigSave() {
        global $mysqli;

        $thue = (float)($_POST['tien_cong_thue_phan_tram'] ?? 0);
        $phi = (float)($_POST['tien_cong_phi_phan_tram'] ?? 0);
        $ty_le = (float)($_POST['tien_cong_ty_le_viec_tu_2'] ?? 0);
        $ty_le_phat_sinh = (float)($_POST['tien_cong_ty_le_phat_sinh'] ?? 0);

        $thue = max(0, min(100, $thue));
        $phi = max(0, min(200, $phi));
        $ty_le = max(0, min(100, $ty_le));
        $ty_le_phat_sinh = max(0, min(100, $ty_le_phat_sinh));

        $this->upsertCauHinh('tien_cong_thue_phan_tram', (string)$thue, '% thuế áp cho tiền công khi tính cho khách');
        $this->upsertCauHinh('tien_cong_phi_phan_tram', (string)$phi, '% phí áp cho tiền công khi tính cho khách');
        $this->upsertCauHinh('tien_cong_ty_le_viec_tu_2', (string)$ty_le, '% giảm tiền công từ việc thứ 2 trở đi');
        $this->upsertCauHinh('tien_cong_ty_le_phat_sinh', (string)$ty_le_phat_sinh, '% giảm tiền công cho hạng mục phát sinh (trước phí/thuế)');

        header("Location: ?route=admin.labor");
        exit;
    }

    public function laborCreate() {
        global $mysqli;

        $stmtDm = $mysqli->prepare("SELECT id, ten FROM danh_muc_dich_vu WHERE trang_thai = 1 ORDER BY ten ASC, id DESC");
        $stmtDm->execute();
        $danh_muc = $stmtDm->get_result()->fetch_all(MYSQLI_ASSOC);

        $item = [
            'id' => 0,
            'danh_muc_id' => (int)($_GET['danh_muc_id'] ?? 0),
            'ten_cong_viec' => '',
            'don_gia' => 0,
            'don_vi' => 'lan',
            'trang_thai' => 1,
        ];
        $mode = 'create';

        include __DIR__ . '/../views/admin/admin_labor_form.php';
    }

    public function laborSave() {
        global $mysqli;

        $danh_muc_id = (int)($_POST['danh_muc_id'] ?? 0);
        $ten_cong_viec = trim($_POST['ten_cong_viec'] ?? '');
        $don_vi = trim($_POST['don_vi'] ?? 'lan');
        $don_gia = (int)($_POST['don_gia'] ?? 0);
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;

        if ($danh_muc_id <= 0 || $ten_cong_viec === '' || $don_gia <= 0 || !in_array($don_vi, ['lan','cai'], true)) {
            header("Location: ?route=admin.labor.create");
            exit;
        }

        $stmt = $mysqli->prepare("
            INSERT INTO bang_gia_cong_viec
                (danh_muc_id, ten_cong_viec, don_gia, gia_tron_goi, don_vi, is_tien_cong_chinh, trang_thai)
            VALUES
                (?, ?, ?, NULL, ?, 0, ?)
        ");
        $stmt->bind_param("isisi", $danh_muc_id, $ten_cong_viec, $don_gia, $don_vi, $trang_thai);
        $stmt->execute();

        header("Location: ?route=admin.labor");
        exit;
    }

    public function laborEdit() {
        global $mysqli;

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.labor"); exit; }

        $stmt = $mysqli->prepare("SELECT * FROM bang_gia_cong_viec WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        if (!$item) { header("Location: ?route=admin.labor"); exit; }

        $stmtDm = $mysqli->prepare("SELECT id, ten FROM danh_muc_dich_vu WHERE trang_thai = 1 ORDER BY ten ASC, id DESC");
        $stmtDm->execute();
        $danh_muc = $stmtDm->get_result()->fetch_all(MYSQLI_ASSOC);

        $mode = 'edit';

        include __DIR__ . '/../views/admin/admin_labor_form.php';
    }

    public function laborUpdate() {
        global $mysqli;

        $id = (int)($_POST['id'] ?? 0);
        $danh_muc_id = (int)($_POST['danh_muc_id'] ?? 0);
        $ten_cong_viec = trim($_POST['ten_cong_viec'] ?? '');
        $don_vi = trim($_POST['don_vi'] ?? 'lan');
        $don_gia = (int)($_POST['don_gia'] ?? 0);
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;

        if ($id <= 0 || $danh_muc_id <= 0 || $ten_cong_viec === '' || $don_gia <= 0 || !in_array($don_vi, ['lan','cai'], true)) {
            header("Location: ?route=admin.labor");
            exit;
        }

        $stmt = $mysqli->prepare("
            UPDATE bang_gia_cong_viec
            SET danh_muc_id = ?, ten_cong_viec = ?, don_gia = ?, don_vi = ?, trang_thai = ?,
                gia_tron_goi = NULL, is_tien_cong_chinh = 0
            WHERE id = ?
        ");
        $stmt->bind_param("isisii", $danh_muc_id, $ten_cong_viec, $don_gia, $don_vi, $trang_thai, $id);
        $stmt->execute();

        header("Location: ?route=admin.labor");
        exit;
    }

    public function laborDeleteConfirm() {
        global $mysqli;

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.labor"); exit; }

        $stmt = $mysqli->prepare("SELECT id, ten_cong_viec, don_vi, don_gia FROM bang_gia_cong_viec WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        if (!$item) { header("Location: ?route=admin.labor"); exit; }

        $stmt2 = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM cong_viec_chi_tiet WHERE bang_gia_cong_viec_id = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $row = $stmt2->get_result()->fetch_assoc() ?: ['cnt' => 0];
        $cnt_used = (int)($row['cnt'] ?? 0);

        include __DIR__ . '/../views/admin/admin_labor_delete.php';
    }

    public function laborDeleteDo() {
        global $mysqli;

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.labor"); exit; }

        // Soft-delete: tắt trạng thái để không ảnh hưởng dữ liệu lịch sử
        $stmt = $mysqli->prepare("UPDATE bang_gia_cong_viec SET trang_thai = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        header("Location: ?route=admin.labor");
        exit;
    }

    // =========================
    // LABOR GROUPS (danh_muc_dich_vu)
    // =========================

    public function laborGroups() {
        global $mysqli;

        $q = trim($_GET['q'] ?? '');
        $like = '%' . $q . '%';

        if ($q !== '') {
            $stmt = $mysqli->prepare("
                SELECT id, ten, icon, mo_ta, trang_thai
                FROM danh_muc_dich_vu
                WHERE ten LIKE ?
                ORDER BY ten ASC, id DESC
            ");
            $stmt->bind_param("s", $like);
        } else {
            $stmt = $mysqli->prepare("
                SELECT id, ten, icon, mo_ta, trang_thai
                FROM danh_muc_dich_vu
                ORDER BY ten ASC, id DESC
            ");
        }

        $stmt->execute();
        $groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/admin/admin_labor_groups.php';
    }

    public function laborGroupsSave() {
        global $mysqli;

        $ten = trim($_POST['ten'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;

        if ($ten === '') { header("Location: ?route=admin.labor.groups"); exit; }

        $stmt = $mysqli->prepare("INSERT INTO danh_muc_dich_vu (ten, icon, mo_ta, trang_thai) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $ten, $icon, $mo_ta, $trang_thai);
        $stmt->execute();

        header("Location: ?route=admin.labor.groups");
        exit;
    }

    public function laborGroupsEdit() {
        global $mysqli;

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.labor.groups"); exit; }

        $stmt = $mysqli->prepare("SELECT * FROM danh_muc_dich_vu WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $group = $stmt->get_result()->fetch_assoc();
        if (!$group) { header("Location: ?route=admin.labor.groups"); exit; }

        $mode = 'edit';
        include __DIR__ . '/../views/admin/admin_labor_group_form.php';
    }

    public function laborGroupsUpdate() {
        global $mysqli;

        $id = (int)($_POST['id'] ?? 0);
        $ten = trim($_POST['ten'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;

        if ($id <= 0 || $ten === '') { header("Location: ?route=admin.labor.groups"); exit; }

        $stmt = $mysqli->prepare("
            UPDATE danh_muc_dich_vu
            SET ten = ?, icon = ?, mo_ta = ?, trang_thai = ?
            WHERE id = ?
        ");
        $stmt->bind_param("sssii", $ten, $icon, $mo_ta, $trang_thai, $id);
        $stmt->execute();

        header("Location: ?route=admin.labor.groups");
        exit;
    }

    public function laborGroupsDeleteConfirm() {
        global $mysqli;

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.labor.groups"); exit; }

        $stmt = $mysqli->prepare("SELECT id, ten, icon, trang_thai FROM danh_muc_dich_vu WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $group = $stmt->get_result()->fetch_assoc();
        if (!$group) { header("Location: ?route=admin.labor.groups"); exit; }

        // Nếu còn dữ liệu tham chiếu, vẫn chỉ tắt (soft) để không làm gãy luồng hiển thị lịch sử.
        $stmt2 = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM bang_gia_cong_viec WHERE danh_muc_id = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $row = $stmt2->get_result()->fetch_assoc() ?: ['cnt' => 0];
        $cnt_used = (int)($row['cnt'] ?? 0);

        include __DIR__ . '/../views/admin/admin_labor_group_delete.php';
    }

    public function laborGroupsDeleteDo() {
        global $mysqli;

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { header("Location: ?route=admin.labor.groups"); exit; }

        // Soft-delete: tắt trạng thái nhóm
        $stmt = $mysqli->prepare("UPDATE danh_muc_dich_vu SET trang_thai = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        header("Location: ?route=admin.labor.groups");
        exit;
    }

    public function revenue() {
        global $mysqli;
        require_once __DIR__ . '/../app/helpers.php';

        $stmt = $mysqli->prepare("
            SELECT
                COUNT(*) AS so_hd,
                SUM(CASE WHEN COALESCE(da_thanh_toan,0)=1 THEN tong_tien ELSE 0 END) AS tong_da_tt,
                SUM(CASE WHEN COALESCE(da_thanh_toan,0)=0 THEN tong_tien ELSE 0 END) AS tong_chua_tt
            FROM hoa_don
        ");
        $stmt->execute();
        $summary = $stmt->get_result()->fetch_assoc() ?: ['so_hd'=>0,'tong_da_tt'=>0,'tong_chua_tt'=>0];

        $stmt2 = $mysqli->prepare("
            SELECT
                hd.id, hd.ma_hoa_don, hd.tong_tien, hd.da_thanh_toan, hd.ngay_tao,
                cv.tieu_de,
                nd.ho_ten AS ten_tho
            FROM hoa_don hd
            JOIN cong_viec cv ON cv.id = hd.cong_viec_id
            LEFT JOIN nguoi_dung nd ON nd.id = cv.tho_id
            ORDER BY hd.id DESC
            LIMIT 200
        ");
        $stmt2->execute();
        $rows = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

        $ex = revenue_sql_tax_fee_line_expressions('cth');
        $d = revenue_sql_recognition_date('hd');
        $thue_vt = $ex['thue_vat_tu'];
        $phi_vt = $ex['phi_vat_tu'];
        $thue_c = $ex['thue_cong'];
        $phi_c = $ex['phi_cong'];

        $taxFeePaid = [
            'doanh_thu' => 0.0,
            'thue_vat_tu' => 0.0,
            'thue_cong' => 0.0,
            'phi_vat_tu' => 0.0,
            'phi_cong' => 0.0,
            'ok' => false,
        ];

        $sqlTax = "
            SELECT
                SUM(CASE WHEN COALESCE(hd.da_thanh_toan,0)=1 THEN cth.thanh_tien ELSE 0 END) AS doanh_thu,
                SUM(CASE WHEN COALESCE(hd.da_thanh_toan,0)=1 THEN ({$thue_vt}) ELSE 0 END) AS thue_vat_tu,
                SUM(CASE WHEN COALESCE(hd.da_thanh_toan,0)=1 THEN ({$thue_c}) ELSE 0 END) AS thue_cong,
                SUM(CASE WHEN COALESCE(hd.da_thanh_toan,0)=1 THEN ({$phi_vt}) ELSE 0 END) AS phi_vat_tu,
                SUM(CASE WHEN COALESCE(hd.da_thanh_toan,0)=1 THEN ({$phi_c}) ELSE 0 END) AS phi_cong
            FROM chi_tiet_hoa_don cth
            JOIN hoa_don hd ON hd.id = cth.hoa_don_id
        ";
        $resTax = @$mysqli->query($sqlTax);
        if ($resTax) {
            $r = $resTax->fetch_assoc() ?: [];
            $taxFeePaid['doanh_thu'] = (float)($r['doanh_thu'] ?? 0);
            $taxFeePaid['thue_vat_tu'] = (float)($r['thue_vat_tu'] ?? 0);
            $taxFeePaid['thue_cong'] = (float)($r['thue_cong'] ?? 0);
            $taxFeePaid['phi_vat_tu'] = (float)($r['phi_vat_tu'] ?? 0);
            $taxFeePaid['phi_cong'] = (float)($r['phi_cong'] ?? 0);
            $taxFeePaid['ok'] = true;
        }

        $mode = $_GET['mode'] ?? 'month';
        if (!in_array($mode, ['month', 'quarter', 'year'], true)) {
            $mode = 'month';
        }
        $y = (int)($_GET['y'] ?? date('Y'));
        if ($y < 2000 || $y > 2100) {
            $y = (int)date('Y');
        }

        $periodRows = [];
        $periodTitle = '';

        if ($taxFeePaid['ok']) {
            if ($mode === 'month') {
                $sqlP = "
                    SELECT
                        MONTH({$d}) AS pnum,
                        SUM(cth.thanh_tien) AS doanh_thu,
                        SUM({$thue_vt}) AS thue_vat_tu,
                        SUM({$thue_c}) AS thue_cong,
                        SUM({$phi_vt}) AS phi_vat_tu,
                        SUM({$phi_c}) AS phi_cong
                    FROM chi_tiet_hoa_don cth
                    JOIN hoa_don hd ON hd.id = cth.hoa_don_id
                    WHERE COALESCE(hd.da_thanh_toan,0) = 1
                      AND YEAR({$d}) = " . (int)$y . "
                    GROUP BY MONTH({$d})
                    ORDER BY pnum ASC
                ";
                $rp = @$mysqli->query($sqlP);
                $byM = [];
                if ($rp) {
                    while ($row = $rp->fetch_assoc()) {
                        $m = (int)($row['pnum'] ?? 0);
                        if ($m >= 1 && $m <= 12) {
                            $byM[$m] = $row;
                        }
                    }
                }
                for ($mi = 1; $mi <= 12; $mi++) {
                    $r0 = $byM[$mi] ?? null;
                    $periodRows[] = [
                        'key' => $mi,
                        'label' => 'Tháng ' . $mi,
                        'doanh_thu' => (float)($r0['doanh_thu'] ?? 0),
                        'thue_vat_tu' => (float)($r0['thue_vat_tu'] ?? 0),
                        'thue_cong' => (float)($r0['thue_cong'] ?? 0),
                        'phi_vat_tu' => (float)($r0['phi_vat_tu'] ?? 0),
                        'phi_cong' => (float)($r0['phi_cong'] ?? 0),
                    ];
                }
                $periodTitle = 'Theo tháng — năm ' . $y;
            } elseif ($mode === 'quarter') {
                $sqlP = "
                    SELECT
                        QUARTER({$d}) AS pnum,
                        SUM(cth.thanh_tien) AS doanh_thu,
                        SUM({$thue_vt}) AS thue_vat_tu,
                        SUM({$thue_c}) AS thue_cong,
                        SUM({$phi_vt}) AS phi_vat_tu,
                        SUM({$phi_c}) AS phi_cong
                    FROM chi_tiet_hoa_don cth
                    JOIN hoa_don hd ON hd.id = cth.hoa_don_id
                    WHERE COALESCE(hd.da_thanh_toan,0) = 1
                      AND YEAR({$d}) = " . (int)$y . "
                    GROUP BY QUARTER({$d})
                    ORDER BY pnum ASC
                ";
                $rp = @$mysqli->query($sqlP);
                $byQ = [1 => null, 2 => null, 3 => null, 4 => null];
                if ($rp) {
                    while ($row = $rp->fetch_assoc()) {
                        $q = (int)($row['pnum'] ?? 0);
                        if ($q >= 1 && $q <= 4) {
                            $byQ[$q] = $row;
                        }
                    }
                }
                for ($qi = 1; $qi <= 4; $qi++) {
                    $r0 = $byQ[$qi];
                    $periodRows[] = [
                        'key' => $qi,
                        'label' => 'Quý ' . $qi,
                        'doanh_thu' => (float)($r0['doanh_thu'] ?? 0),
                        'thue_vat_tu' => (float)($r0['thue_vat_tu'] ?? 0),
                        'thue_cong' => (float)($r0['thue_cong'] ?? 0),
                        'phi_vat_tu' => (float)($r0['phi_vat_tu'] ?? 0),
                        'phi_cong' => (float)($r0['phi_cong'] ?? 0),
                    ];
                }
                $periodTitle = 'Theo quý — năm ' . $y;
            } else {
                $yFrom = $y - 4;
                $sqlP = "
                    SELECT
                        YEAR({$d}) AS pnum,
                        SUM(cth.thanh_tien) AS doanh_thu,
                        SUM({$thue_vt}) AS thue_vat_tu,
                        SUM({$thue_c}) AS thue_cong,
                        SUM({$phi_vt}) AS phi_vat_tu,
                        SUM({$phi_c}) AS phi_cong
                    FROM chi_tiet_hoa_don cth
                    JOIN hoa_don hd ON hd.id = cth.hoa_don_id
                    WHERE COALESCE(hd.da_thanh_toan,0) = 1
                      AND YEAR({$d}) >= " . (int)$yFrom . "
                      AND YEAR({$d}) <= " . (int)$y . "
                    GROUP BY YEAR({$d})
                    ORDER BY pnum ASC
                ";
                $rp = @$mysqli->query($sqlP);
                if ($rp) {
                    while ($row = $rp->fetch_assoc()) {
                        $yr = (int)($row['pnum'] ?? 0);
                        if ($yr <= 0) {
                            continue;
                        }
                        $periodRows[] = [
                            'key' => $yr,
                            'label' => 'Năm ' . $yr,
                            'doanh_thu' => (float)($row['doanh_thu'] ?? 0),
                            'thue_vat_tu' => (float)($row['thue_vat_tu'] ?? 0),
                            'thue_cong' => (float)($row['thue_cong'] ?? 0),
                            'phi_vat_tu' => (float)($row['phi_vat_tu'] ?? 0),
                            'phi_cong' => (float)($row['phi_cong'] ?? 0),
                        ];
                    }
                }
                $periodTitle = 'Theo năm (' . $yFrom . ' — ' . $y . ')';
            }
        }

        include __DIR__ . '/../views/admin/admin_revenue.php';
    }

    // =========================
    // BLOG POSTS (bai_viet)
    // =========================

    private function slugify($text) {
        $text = trim((string)$text);
        $text = mb_strtolower($text, 'UTF-8');
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
            'đ'=>'d'
        ];
        $text = strtr($text, $map);
        $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
        $text = trim($text, '-');
        return $text ?: 'bai-viet';
    }

    private function uniqueSlug($baseSlug, $excludeId = 0) {
        global $mysqli;
        $slug = $baseSlug;
        $i = 1;
        while (true) {
            if ($excludeId > 0) {
                $stmt = $mysqli->prepare("SELECT id FROM bai_viet WHERE slug = ? AND id <> ? LIMIT 1");
                $stmt->bind_param("si", $slug, $excludeId);
            } else {
                $stmt = $mysqli->prepare("SELECT id FROM bai_viet WHERE slug = ? LIMIT 1");
                $stmt->bind_param("s", $slug);
            }
            $stmt->execute();
            $exists = $stmt->get_result()->fetch_assoc();
            if (!$exists) return $slug;
            $i++;
            $slug = $baseSlug . '-' . $i;
        }
    }

    private function savePostImage($file) {
        if (!isset($file) || !is_array($file)) return null;
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;

        $upload_dir = __DIR__ . '/../uploads/posts';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if ($ext === '') $ext = 'jpg';
        $name = 'post_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $full = $upload_dir . '/' . $name;

        if (move_uploaded_file($file['tmp_name'], $full)) {
            return 'uploads/posts/' . $name;
        }
        return null;
    }

    /**
     * Upload ảnh trong nội dung bài viết (TinyMCE). Trả JSON { location: "/uploads/..." }.
     */
    public function postImageUpload() {
        header('Content-Type: application/json; charset=utf-8');

        if (($_SESSION['vai_tro'] ?? '') !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }

        $f = $_FILES['file'] ?? null;
        if (!$f || !is_array($f) || (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['error' => 'Không có file']);
            exit;
        }

        $okMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mime = '';
        if (function_exists('finfo_open')) {
            $fi = new \finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $fi->file($f['tmp_name']);
        }
        if ($mime === '' || !in_array($mime, $okMime, true)) {
            $ext = strtolower(pathinfo((string)($f['name'] ?? ''), PATHINFO_EXTENSION));
            $map = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
            if (isset($map[$ext])) {
                $mime = $map[$ext];
            }
        }
        if (!in_array($mime, $okMime, true)) {
            http_response_code(400);
            echo json_encode(['error' => 'Chỉ chấp nhận ảnh JPG, PNG, GIF, WebP']);
            exit;
        }

        $path = $this->savePostImage($f);
        if (!$path) {
            http_response_code(500);
            echo json_encode(['error' => 'Lưu file thất bại']);
            exit;
        }

        $loc = '/' . ltrim(str_replace('\\', '/', $path), '/');
        echo json_encode(['location' => $loc]);
        exit;
    }

    public function posts() {
        global $mysqli;

        $q = trim($_GET['q'] ?? '');
        $like = '%' . $q . '%';
        $hasNhomCol = $this->baiVietHasNhomCol();
        $nhomJoin = $hasNhomCol
            ? 'LEFT JOIN nhom_chu_de_trang_chu ncd ON ncd.id = bv.nhom_chu_de_id'
            : '';
        $nhomSelect = $hasNhomCol ? ', ncd.ten AS ten_nhom_chu_de' : '';
        $fromAlias = $hasNhomCol ? 'bai_viet bv' : 'bai_viet';
        $cols = $hasNhomCol
            ? 'bv.id, bv.tieu_de, bv.slug, bv.tom_tat, bv.hinh_anh, bv.video_url, bv.trang_thai, bv.created_at'
            : 'id, tieu_de, slug, tom_tat, hinh_anh, video_url, trang_thai, created_at';

        if ($q !== '') {
            $where = $hasNhomCol
                ? 'WHERE bv.tieu_de LIKE ? OR bv.tom_tat LIKE ?'
                : 'WHERE tieu_de LIKE ? OR tom_tat LIKE ?';
            $stmt = $mysqli->prepare("
                SELECT {$cols}{$nhomSelect}
                FROM {$fromAlias}
                {$nhomJoin}
                {$where}
                ORDER BY " . ($hasNhomCol ? 'bv.id' : 'id') . " DESC
            ");
            $stmt->bind_param("ss", $like, $like);
        } else {
            $stmt = $mysqli->prepare("
                SELECT {$cols}{$nhomSelect}
                FROM {$fromAlias}
                {$nhomJoin}
                ORDER BY " . ($hasNhomCol ? 'bv.id' : 'id') . " DESC
            ");
        }

        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        include __DIR__ . '/../views/admin/admin_posts.php';
    }

    private function baiVietHasNhomCol(): bool
    {
        global $mysqli;
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        $rc = @$mysqli->query("SHOW COLUMNS FROM bai_viet LIKE 'nhom_chu_de_id'");
        return $has = ($rc && $rc->num_rows > 0);
    }

    /** @return array{baiVietNhomCol:bool, nhomChuDeList:list<array>, mysqliDbName:string} */
    private function postFormViewVars(): array
    {
        global $mysqli;
        $baiVietNhomCol = $this->baiVietHasNhomCol();
        $mysqliDbName = defined('DB_NAME') ? (string) DB_NAME : '';
        $nhomChuDeList = [];
        if ($baiVietNhomCol && $this->homeTopicsTableReady()) {
            $res = @$mysqli->query("SELECT id, ten FROM nhom_chu_de_trang_chu WHERE trang_thai = 1 ORDER BY thu_tu ASC, id ASC");
            if ($res) {
                $nhomChuDeList = $res->fetch_all(MYSQLI_ASSOC) ?: [];
            }
        }
        return [
            'baiVietNhomCol' => $baiVietNhomCol,
            'nhomChuDeList' => $nhomChuDeList,
            'mysqliDbName' => $mysqliDbName,
        ];
    }

    public function postCreate() {
        $post = [
            'id' => 0,
            'tieu_de' => '',
            'slug' => '',
            'tom_tat' => '',
            'noi_dung' => '',
            'hinh_anh' => '',
            'video_url' => '',
            'trang_thai' => 1,
            'nhom_chu_de_id' => 0,
        ];
        $mode = 'create';
        extract($this->postFormViewVars(), EXTR_SKIP);
        include __DIR__ . '/../views/admin/admin_post_form.php';
    }

    public function postSave() {
        global $mysqli;
        require_once __DIR__ . '/../app/post_html.php';

        $tieu_de = trim($_POST['tieu_de'] ?? '');
        $tom_tat = trim($_POST['tom_tat'] ?? '');
        $noi_dung = sanitize_post_html($_POST['noi_dung'] ?? '');
        $video_url = trim($_POST['video_url'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;
        $nhom_chu_de_id = max(0, (int) ($_POST['nhom_chu_de_id'] ?? 0));

        if ($tieu_de === '') {
            header('Location: ?route=admin.posts.create');
            exit;
        }

        $baseSlug = $this->slugify($_POST['slug'] ?? $tieu_de);
        $slug = $this->uniqueSlug($baseSlug);
        $img = $this->savePostImage($_FILES['hinh_anh'] ?? null);

        if ($this->baiVietHasNhomCol()) {
            $stmt = $mysqli->prepare("
                INSERT INTO bai_viet (tieu_de, slug, nhom_chu_de_id, tom_tat, noi_dung, hinh_anh, video_url, trang_thai)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssissssi", $tieu_de, $slug, $nhom_chu_de_id, $tom_tat, $noi_dung, $img, $video_url, $trang_thai);
        } else {
            $stmt = $mysqli->prepare("
                INSERT INTO bai_viet (tieu_de, slug, tom_tat, noi_dung, hinh_anh, video_url, trang_thai)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssssssi", $tieu_de, $slug, $tom_tat, $noi_dung, $img, $video_url, $trang_thai);
        }
        $stmt->execute();

        header('Location: ?route=admin.posts');
        exit;
    }

    public function postEdit() {
        global $mysqli;

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ?route=admin.posts');
            exit;
        }

        $stmt = $mysqli->prepare("SELECT * FROM bai_viet WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $post = $stmt->get_result()->fetch_assoc();
        if (!$post) {
            header('Location: ?route=admin.posts');
            exit;
        }

        $mode = 'edit';
        extract($this->postFormViewVars(), EXTR_SKIP);
        include __DIR__ . '/../views/admin/admin_post_form.php';
    }

    public function postUpdate() {
        global $mysqli;
        require_once __DIR__ . '/../app/post_html.php';

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ?route=admin.posts');
            exit;
        }

        $tieu_de = trim($_POST['tieu_de'] ?? '');
        $tom_tat = trim($_POST['tom_tat'] ?? '');
        $noi_dung = sanitize_post_html($_POST['noi_dung'] ?? '');
        $video_url = trim($_POST['video_url'] ?? '');
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;
        $nhom_chu_de_id = max(0, (int) ($_POST['nhom_chu_de_id'] ?? 0));

        $stmtOld = $mysqli->prepare("SELECT hinh_anh FROM bai_viet WHERE id = ? LIMIT 1");
        $stmtOld->bind_param("i", $id);
        $stmtOld->execute();
        $old = $stmtOld->get_result()->fetch_assoc() ?: [];
        $imgOld = (string)($old['hinh_anh'] ?? '');

        $baseSlug = $this->slugify($_POST['slug'] ?? $tieu_de);
        $slug = $this->uniqueSlug($baseSlug, $id);
        $imgNew = $this->savePostImage($_FILES['hinh_anh'] ?? null);
        $img = $imgNew ?: $imgOld;

        if ($this->baiVietHasNhomCol()) {
            $stmt = $mysqli->prepare("
                UPDATE bai_viet
                SET tieu_de = ?, slug = ?, nhom_chu_de_id = ?, tom_tat = ?, noi_dung = ?, hinh_anh = ?, video_url = ?, trang_thai = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->bind_param("ssissssii", $tieu_de, $slug, $nhom_chu_de_id, $tom_tat, $noi_dung, $img, $video_url, $trang_thai, $id);
        } else {
            $stmt = $mysqli->prepare("
                UPDATE bai_viet
                SET tieu_de = ?, slug = ?, tom_tat = ?, noi_dung = ?, hinh_anh = ?, video_url = ?, trang_thai = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->bind_param("ssssssii", $tieu_de, $slug, $tom_tat, $noi_dung, $img, $video_url, $trang_thai, $id);
        }
        $stmt->execute();

        header('Location: ?route=admin.posts');
        exit;
    }

    public function postToggle() {
        global $mysqli;

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ?route=admin.posts');
            exit;
        }
        $stmt = $mysqli->prepare("UPDATE bai_viet SET trang_thai = CASE WHEN trang_thai=1 THEN 0 ELSE 1 END, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        header('Location: ?route=admin.posts');
        exit;
    }

    public function adminPasswordForm() {
        global $mysqli;

        $id = (int)($_SESSION['user_id'] ?? 0);
        if ($id <= 0 || ($_SESSION['vai_tro'] ?? '') !== 'admin') {
            header('Location: ?route=admin.login');
            exit;
        }

        $hasPassword = false;
        $hasMatKhauCol = false;
        $rc = @$mysqli->query("SHOW COLUMNS FROM nguoi_dung LIKE 'mat_khau_hash'");
        if ($rc && $rc->num_rows > 0) {
            $hasMatKhauCol = true;
            $stmt = $mysqli->prepare("SELECT mat_khau_hash FROM nguoi_dung WHERE id = ? AND vai_tro = 'admin' LIMIT 1");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row) {
                $h = (string)($row['mat_khau_hash'] ?? '');
                $hasPassword = ($h !== '');
            }
        }

        $err = $_GET['err'] ?? '';

        include __DIR__ . '/../views/admin/admin_password.php';
    }

    public function adminPasswordSave() {
        global $mysqli;

        $id = (int)($_SESSION['user_id'] ?? 0);
        if ($id <= 0 || ($_SESSION['vai_tro'] ?? '') !== 'admin') {
            header('Location: ?route=admin.login');
            exit;
        }

        $old = (string)($_POST['mat_khau_cu'] ?? '');
        $new = (string)($_POST['mat_khau_moi'] ?? '');
        $new2 = (string)($_POST['mat_khau_moi2'] ?? '');

        if ($new === '' || $new !== $new2) {
            header('Location: ?route=admin.password&err=mismatch');
            exit;
        }
        if (strlen($new) < 8) {
            header('Location: ?route=admin.password&err=short');
            exit;
        }

        $stmt = $mysqli->prepare("SELECT mat_khau_hash FROM nguoi_dung WHERE id = ? AND vai_tro = 'admin' LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) {
            header('Location: ?route=admin.dashboard');
            exit;
        }
        $curHash = (string)($row['mat_khau_hash'] ?? '');

        if ($curHash !== '' && !password_verify($old, $curHash)) {
            header('Location: ?route=admin.password&err=old');
            exit;
        }

        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $stmtU = $mysqli->prepare("UPDATE nguoi_dung SET mat_khau_hash = ? WHERE id = ? AND vai_tro = 'admin'");
        $stmtU->bind_param('si', $newHash, $id);
        $stmtU->execute();

        header('Location: ?route=admin.password&ok=1');
        exit;
    }

    // =========================
    // Chủ đề trang chủ (nhom_chu_de_trang_chu / nhom_chu_de_dong)
    // =========================

    private function homeTopicsTableReady(): bool {
        global $mysqli;
        $rc = @$mysqli->query("SHOW TABLES LIKE 'nhom_chu_de_trang_chu'");
        return $rc && $rc->num_rows > 0;
    }

    /** @return list<array{noi_dung: string, thu_tu: int}> */
    private function homeTopicsParseLines(string $text): array {
        $lines = preg_split('/\r\n|\r|\n/', $text);
        $out = [];
        $i = 0;
        foreach ($lines as $line) {
            $line = trim((string)$line);
            if ($line === '') {
                continue;
            }
            if (function_exists('mb_substr')) {
                $line = mb_substr($line, 0, 500, 'UTF-8');
            } else {
                $line = substr($line, 0, 500);
            }
            $out[] = ['noi_dung' => $line, 'thu_tu' => $i];
            $i++;
        }
        return $out;
    }

    public function homeTopics() {
        global $mysqli;

        $tableOk = $this->homeTopicsTableReady();
        $groups = [];
        if ($tableOk) {
            $res = @$mysqli->query("SELECT id, ten, mo_ta, thu_tu, trang_thai FROM nhom_chu_de_trang_chu ORDER BY thu_tu ASC, id ASC");
            if ($res) {
                $groups = $res->fetch_all(MYSQLI_ASSOC);
            }
        }

        $introTitle = (string) $this->getCauHinh('home_nhom_chu_de_tieu_de', '');
        $introBody = (string) $this->getCauHinh('home_nhom_chu_de_mo_ta', '');
        $ok = isset($_GET['ok']) ? (string) $_GET['ok'] : '';
        $err = isset($_GET['err']) ? (string) $_GET['err'] : '';

        include __DIR__ . '/../views/admin/admin_home_topics.php';
    }

    public function homeTopicsIntroSave() {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: ?route=admin.homeTopics');
            exit;
        }
        $tieu_de = trim($_POST['tieu_de'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $this->upsertCauHinh('home_nhom_chu_de_tieu_de', $tieu_de, 'Tiêu đề section nhóm chủ đề trên trang chủ');
        $this->upsertCauHinh('home_nhom_chu_de_mo_ta', $mo_ta, 'Đoạn mô tả dưới tiêu đề section');
        header('Location: ?route=admin.homeTopics&ok=intro');
        exit;
    }

    public function homeTopicsCreate() {
        if (!$this->homeTopicsTableReady()) {
            header('Location: ?route=admin.homeTopics&err=no_table');
            exit;
        }
        $group = [
            'id' => 0,
            'ten' => '',
            'mo_ta' => '',
            'thu_tu' => 0,
            'trang_thai' => 1,
            'dong_text' => '',
        ];
        $mode = 'create';
        include __DIR__ . '/../views/admin/admin_home_topic_form.php';
    }

    public function homeTopicsSave() {
        global $mysqli;
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: ?route=admin.homeTopics');
            exit;
        }
        if (!$this->homeTopicsTableReady()) {
            header('Location: ?route=admin.homeTopics&err=no_table');
            exit;
        }
        $ten = trim($_POST['ten'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $thu_tu = (int) ($_POST['thu_tu'] ?? 0);
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;
        $dong_text = (string) ($_POST['dong_text'] ?? '');
        if ($ten === '') {
            header('Location: ?route=admin.homeTopics.create');
            exit;
        }

        $lines = $this->homeTopicsParseLines($dong_text);

        $mysqli->begin_transaction();
        try {
            $stmt = $mysqli->prepare("INSERT INTO nhom_chu_de_trang_chu (ten, mo_ta, thu_tu, trang_thai) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssii', $ten, $mo_ta, $thu_tu, $trang_thai);
            $stmt->execute();
            $nid = (int) $mysqli->insert_id;

            foreach ($lines as $ln) {
                $ins = $mysqli->prepare("INSERT INTO nhom_chu_de_dong (nhom_id, noi_dung, thu_tu, trang_thai) VALUES (?, ?, ?, 1)");
                $nd = $ln['noi_dung'];
                $tt = (int) $ln['thu_tu'];
                $ins->bind_param('isi', $nid, $nd, $tt);
                $ins->execute();
            }
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }

        header('Location: ?route=admin.homeTopics&ok=created');
        exit;
    }

    public function homeTopicsEdit() {
        global $mysqli;
        if (!$this->homeTopicsTableReady()) {
            header('Location: ?route=admin.homeTopics&err=no_table');
            exit;
        }
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ?route=admin.homeTopics');
            exit;
        }
        $stmt = $mysqli->prepare("SELECT id, ten, mo_ta, thu_tu, trang_thai FROM nhom_chu_de_trang_chu WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $group = $stmt->get_result()->fetch_assoc();
        if (!$group) {
            header('Location: ?route=admin.homeTopics');
            exit;
        }

        $dongLines = [];
        $stmt2 = $mysqli->prepare("SELECT noi_dung FROM nhom_chu_de_dong WHERE nhom_id = ? ORDER BY thu_tu ASC, id ASC");
        $stmt2->bind_param('i', $id);
        $stmt2->execute();
        $r2 = $stmt2->get_result();
        while ($row = $r2->fetch_assoc()) {
            $dongLines[] = (string) ($row['noi_dung'] ?? '');
        }
        $group['dong_text'] = implode("\n", $dongLines);

        $mode = 'edit';
        include __DIR__ . '/../views/admin/admin_home_topic_form.php';
    }

    public function homeTopicsUpdate() {
        global $mysqli;
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: ?route=admin.homeTopics');
            exit;
        }
        if (!$this->homeTopicsTableReady()) {
            header('Location: ?route=admin.homeTopics&err=no_table');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        $ten = trim($_POST['ten'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $thu_tu = (int) ($_POST['thu_tu'] ?? 0);
        $trang_thai = isset($_POST['trang_thai']) ? 1 : 0;
        $dong_text = (string) ($_POST['dong_text'] ?? '');
        if ($id <= 0 || $ten === '') {
            header('Location: ?route=admin.homeTopics.edit&id=' . max(0, $id));
            exit;
        }

        $lines = $this->homeTopicsParseLines($dong_text);

        $mysqli->begin_transaction();
        try {
            $stmt = $mysqli->prepare("UPDATE nhom_chu_de_trang_chu SET ten = ?, mo_ta = ?, thu_tu = ?, trang_thai = ? WHERE id = ?");
            $stmt->bind_param('ssiii', $ten, $mo_ta, $thu_tu, $trang_thai, $id);
            $stmt->execute();

            $del = $mysqli->prepare("DELETE FROM nhom_chu_de_dong WHERE nhom_id = ?");
            $del->bind_param('i', $id);
            $del->execute();

            foreach ($lines as $ln) {
                $ins = $mysqli->prepare("INSERT INTO nhom_chu_de_dong (nhom_id, noi_dung, thu_tu, trang_thai) VALUES (?, ?, ?, 1)");
                $nd = $ln['noi_dung'];
                $tt = (int) $ln['thu_tu'];
                $ins->bind_param('isi', $id, $nd, $tt);
                $ins->execute();
            }
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }

        header('Location: ?route=admin.homeTopics&ok=updated');
        exit;
    }

    public function homeTopicsDeleteDo() {
        global $mysqli;
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: ?route=admin.homeTopics');
            exit;
        }
        if (!$this->homeTopicsTableReady()) {
            header('Location: ?route=admin.homeTopics&err=no_table');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ?route=admin.homeTopics');
            exit;
        }
        $stmt = $mysqli->prepare("DELETE FROM nhom_chu_de_trang_chu WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        header('Location: ?route=admin.homeTopics&ok=deleted');
        exit;
    }
}