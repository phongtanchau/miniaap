<?php

class AdminController {

    public function dashboard() {
        global $mysqli;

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
                (SELECT COUNT(*) FROM cong_viec_chi_tiet cct WHERE cct.cong_viec_id = cv.id AND cct.trong_goi = 1) AS co_trong_goi
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON cv.danh_muc_id = dm.id
            LEFT JOIN nguoi_dung nd ON cv.tho_id = nd.id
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
                dm.ten AS ten_danh_muc
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON cv.danh_muc_id = dm.id
            WHERE cv.id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $job = $stmt->get_result()->fetch_assoc();
    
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
}