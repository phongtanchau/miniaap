<?php

function render($view, $data = [])
{
    extract($data);

    require __DIR__ . '/../views/layout/header.php';
    require __DIR__ . '/../views/' . $view . '.php';
    require __DIR__ . '/../views/layout/footer.php';
}

/**
 * Lay gia tri cau hinh theo ma (bang cau_hinh). Tra ve string, neu khong co tra ve $mac_dinh.
 */
function cau_hinh($ma, $mac_dinh = '0') {
    static $cache = null;
    if ($cache === null) {
        global $mysqli;
        $cache = [];
        if (isset($mysqli)) {
            $res = @$mysqli->query("SELECT ma, gia_tri FROM cau_hinh");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $cache[$r['ma']] = $r['gia_tri'];
                }
            }
        }
    }
    return $cache[$ma] ?? $mac_dinh;
}

/**
 * Dữ liệu nhóm chủ đề dự phòng (khi chưa chạy migration hoặc bảng trống).
 * @return list<array{title: string, mo_ta?: string, items: list<string>}>
 */
function home_topic_groups_fallback_data(): array {
    $path = __DIR__ . '/home_topic_groups.php';
    if (!is_file($path)) {
        return [];
    }
    $data = require $path;
    return is_array($data) ? $data : [];
}

/**
 * Nhóm chủ đề trang chủ: đọc DB (nhom_chu_de_trang_chu + nhom_chu_de_dong), fallback file app/home_topic_groups.php.
 * @return list<array{id?: int, title: string, mo_ta: string, items: list<string>}>
 */
function home_fetch_topic_groups($mysqli): array {
    if (!isset($mysqli)) {
        return home_topic_groups_fallback_data();
    }
    $rc = @$mysqli->query("SHOW TABLES LIKE 'nhom_chu_de_trang_chu'");
    if (!$rc || $rc->num_rows === 0) {
        return home_topic_groups_fallback_data();
    }
    $res = @$mysqli->query("
        SELECT id, ten, mo_ta, thu_tu
        FROM nhom_chu_de_trang_chu
        WHERE trang_thai = 1
        ORDER BY thu_tu ASC, id ASC
    ");
    if (!$res) {
        return home_topic_groups_fallback_data();
    }
    $out = [];
    while ($row = $res->fetch_assoc()) {
        $nid = (int)$row['id'];
        $items = [];
        $stmt = $mysqli->prepare("
            SELECT noi_dung FROM nhom_chu_de_dong
            WHERE nhom_id = ? AND trang_thai = 1
            ORDER BY thu_tu ASC, id ASC
        ");
        if ($stmt) {
            $stmt->bind_param('i', $nid);
            $stmt->execute();
            $dr = $stmt->get_result();
            while ($d = $dr->fetch_assoc()) {
                $items[] = (string)($d['noi_dung'] ?? '');
            }
            $stmt->close();
        }
        $out[] = [
            'id' => $nid,
            'title' => (string)($row['ten'] ?? ''),
            'mo_ta' => (string)($row['mo_ta'] ?? ''),
            'items' => $items,
        ];
    }
    if ($out === []) {
        return home_topic_groups_fallback_data();
    }
    return $out;
}

/**
 * Tao URL anh VietQR de khach thanh toan.
 * Tra ve null neu chua cau hinh account_no.
 */
function vietqr_url($ma_hoa_don, $tong_tien_vnd)
{
    $cfg = file_exists(__DIR__ . '/bank_config.php') ? require __DIR__ . '/bank_config.php' : [];
    $bank_id = $cfg['bank_id'] ?? 'TCB';
    $account_no = trim($cfg['account_no'] ?? '');
    $account_name = $cfg['account_name'] ?? '';
    $template = $cfg['template'] ?? 'compact';
    if ($account_no === '') {
        return null;
    }
    $amount = (int) $tong_tien_vnd;
    $add_info = $ma_hoa_don;
    return 'https://img.vietqr.io/image/' . $bank_id . '-' . $account_no . '-' . $template . '.jpg?amount=' . $amount . '&addInfo=' . rawurlencode($add_info) . '&accountName=' . rawurlencode($account_name);
}

/**
 * Đảm bảo bảng chi_tra_tho có cột quản lý release số dư.
 */
function ensure_chi_tra_tho_release_columns()
{
    global $mysqli;
    if (!isset($mysqli)) return;

    $has_da_cong = false;
    $has_tu_choi = false;

    $res = @$mysqli->query("SHOW COLUMNS FROM chi_tra_tho LIKE 'da_cong_so_du'");
    if ($res && $res->fetch_assoc()) $has_da_cong = true;

    $res2 = @$mysqli->query("SHOW COLUMNS FROM chi_tra_tho LIKE 'tu_choi_chi_tra'");
    if ($res2 && $res2->fetch_assoc()) $has_tu_choi = true;

    if (!$has_da_cong) {
        @$mysqli->query("ALTER TABLE chi_tra_tho ADD COLUMN da_cong_so_du TINYINT(1) NOT NULL DEFAULT 0");
        @$mysqli->query("ALTER TABLE chi_tra_tho ADD COLUMN ngay_cong_so_du DATETIME NULL DEFAULT NULL");
    }
    if (!$has_tu_choi) {
        @$mysqli->query("ALTER TABLE chi_tra_tho ADD COLUMN tu_choi_chi_tra TINYINT(1) NOT NULL DEFAULT 0");
    }
}

/**
 * Tự động chuyển tiền vào số dư thợ nếu:
 * - hóa đơn đã thanh toán
 * - đã qua 15 ngày từ cong_viec.hoan_thanh_luc
 * - không có khiếu nại MOI
 * - chưa bị từ chối chi trả
 * - chưa từng cộng số dư
 */
function auto_release_worker_balance()
{
    global $mysqli;
    if (!isset($mysqli)) return;

    ensure_chi_tra_tho_release_columns();

    $sql = "
        SELECT
            ctt.hoa_don_id,
            ctt.tho_id,
            ctt.tong_chi
        FROM chi_tra_tho ctt
        JOIN hoa_don hd ON hd.id = ctt.hoa_don_id
        JOIN cong_viec cv ON cv.id = ctt.cong_viec_id
        WHERE COALESCE(hd.da_thanh_toan,0) = 1
          AND COALESCE(ctt.da_cong_so_du,0) = 0
          AND COALESCE(ctt.tu_choi_chi_tra,0) = 0
          AND cv.hoan_thanh_luc IS NOT NULL
          AND DATE_ADD(cv.hoan_thanh_luc, INTERVAL 15 DAY) <= NOW()
          AND NOT EXISTS (
              SELECT 1
              FROM khieu_nai kn
              WHERE kn.cong_viec_id = ctt.cong_viec_id
                AND kn.trang_thai = 'MOI'
          )
        ORDER BY ctt.hoa_don_id ASC
        LIMIT 200
    ";
    $res = @$mysqli->query($sql);
    if (!$res) return;

    while ($row = $res->fetch_assoc()) {
        $hoa_don_id = (int)($row['hoa_don_id'] ?? 0);
        $tho_id = (int)($row['tho_id'] ?? 0);
        $tong_chi = (int)($row['tong_chi'] ?? 0);
        if ($hoa_don_id <= 0 || $tho_id <= 0 || $tong_chi <= 0) continue;

        $mysqli->begin_transaction();
        try {
            // khóa row để tránh cộng trùng nếu nhiều request cùng lúc
            $stmtLock = $mysqli->prepare("
                SELECT da_cong_so_du, tu_choi_chi_tra
                FROM chi_tra_tho
                WHERE hoa_don_id = ?
                FOR UPDATE
            ");
            $stmtLock->bind_param("i", $hoa_don_id);
            $stmtLock->execute();
            $locked = $stmtLock->get_result()->fetch_assoc();
            $da_cong = (int)($locked['da_cong_so_du'] ?? 0);
            $tu_choi = (int)($locked['tu_choi_chi_tra'] ?? 0);
            if ($da_cong === 1 || $tu_choi === 1) {
                $mysqli->commit();
                continue;
            }

            $stmtBal = $mysqli->prepare("
                UPDATE nguoi_dung
                SET so_du = COALESCE(so_du,0) + ?, so_du_cap_nhat_luc = NOW()
                WHERE id = ? AND vai_tro = 'tho'
            ");
            $stmtBal->bind_param("ii", $tong_chi, $tho_id);
            $stmtBal->execute();

            $stmtDone = $mysqli->prepare("
                UPDATE chi_tra_tho
                SET da_cong_so_du = 1, ngay_cong_so_du = NOW()
                WHERE hoa_don_id = ?
            ");
            $stmtDone->bind_param("i", $hoa_don_id);
            $stmtDone->execute();

            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
        }
    }
}

/**
 * Thông báo việc cấp bách cho admin (chuông trên menu).
 * Gồm: khiếu nại MOI, đơn mới chờ giao thợ (MOI), hóa đơn chưa thanh toán (CHO_THANH_TOAN + chưa xác nhận TT).
 * Có thể mở rộng thêm loại sau này.
 *
 * @return array{count:int, complaints:array, new_jobs:array, unpaid_invoices:array}
 */
function admin_fetch_urgent_notifications()
{
    global $mysqli;
    $empty = [
        'count' => 0,
        'complaints' => [],
        'new_jobs' => [],
        'unpaid_invoices' => [],
    ];
    if (!isset($mysqli)) {
        return $empty;
    }

    $complaints = [];
    $stmtUrg = $mysqli->prepare("
        SELECT
            kn.id AS khieu_nai_id,
            kn.noi_dung AS noi_dung_khieu_nai,
            cv.id AS cong_viec_id,
            cv.tieu_de,
            cv.hoan_thanh_luc,
            DATE_ADD(cv.hoan_thanh_luc, INTERVAL 15 DAY) AS hold_until,
            kh.ho_ten AS ten_khach,
            nd.ho_ten AS ten_tho,
            hd.id AS hoa_don_id,
            hd.ma_hoa_don,
            hd.tong_tien,
            COALESCE(hd.da_thanh_toan,0) AS da_thanh_toan
        FROM khieu_nai kn
        JOIN cong_viec cv ON cv.id = kn.cong_viec_id
        JOIN nguoi_dung kh ON kh.id = cv.khach_id
        LEFT JOIN nguoi_dung nd ON nd.id = cv.tho_id
        JOIN hoa_don hd ON hd.id = (
            SELECT h2.id
            FROM hoa_don h2
            WHERE h2.cong_viec_id = cv.id
            ORDER BY h2.id DESC
            LIMIT 1
        )
        WHERE kn.trang_thai = 'MOI'
        ORDER BY kn.id DESC
        LIMIT 30
    ");
    if ($stmtUrg) {
        $stmtUrg->execute();
        $complaints = $stmtUrg->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    $new_jobs = [];
    $stmtMoi = $mysqli->prepare("
        SELECT cv.id AS cong_viec_id, cv.tieu_de, cv.ngay_tao, kh.ho_ten AS ten_khach
        FROM cong_viec cv
        JOIN nguoi_dung kh ON kh.id = cv.khach_id
        WHERE cv.trang_thai = 'MOI'
        ORDER BY cv.id DESC
        LIMIT 25
    ");
    if ($stmtMoi) {
        $stmtMoi->execute();
        $new_jobs = $stmtMoi->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    $unpaid_invoices = [];
    $stmtUnpaid = $mysqli->prepare("
        SELECT
            cv.id AS cong_viec_id,
            cv.tieu_de,
            kh.ho_ten AS ten_khach,
            hd.id AS hoa_don_id,
            hd.ma_hoa_don,
            hd.tong_tien,
            COALESCE(hd.da_thanh_toan,0) AS da_thanh_toan
        FROM cong_viec cv
        JOIN nguoi_dung kh ON kh.id = cv.khach_id
        JOIN hoa_don hd ON hd.id = (
            SELECT h2.id
            FROM hoa_don h2
            WHERE h2.cong_viec_id = cv.id
            ORDER BY h2.id DESC
            LIMIT 1
        )
        WHERE cv.trang_thai = 'CHO_THANH_TOAN'
          AND COALESCE(hd.da_thanh_toan,0) = 0
          AND NOT EXISTS (
              SELECT 1 FROM khieu_nai kn
              WHERE kn.cong_viec_id = cv.id AND kn.trang_thai = 'MOI'
          )
        ORDER BY cv.id DESC
        LIMIT 25
    ");
    if ($stmtUnpaid) {
        $stmtUnpaid->execute();
        $unpaid_invoices = $stmtUnpaid->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    $count = count($complaints) + count($new_jobs) + count($unpaid_invoices);

    return [
        'count' => $count,
        'complaints' => $complaints,
        'new_jobs' => $new_jobs,
        'unpaid_invoices' => $unpaid_invoices,
    ];
}

/**
 * Biểu thức SQL: giá trị cơ sở 1 dòng chi_tiet_hoa_don (gia_goc * sl, fallback don_gia).
 */
function revenue_sql_cth_base_expr($alias = 'cth')
{
    return "(COALESCE(NULLIF({$alias}.gia_goc,0), {$alias}.don_gia) * COALESCE({$alias}.so_luong,0))";
}

/**
 * Tách thuế / phí theo đúng công thức WorkerController (vật tư ngoài + tiền công).
 * Vật tư kho (VAT_TU + KHO): giá đã gộp thuế/phí → không tách dòng → 0 ở đây.
 *
 * Trả về mảng chuỗi SQL dùng trong SUM(...).
 */
function revenue_sql_tax_fee_line_expressions($alias = 'cth')
{
    $b = revenue_sql_cth_base_expr($alias);

    // VAT_TU ngoài: thue = base * thue%; phi = (base + thue) * phi%
    $thue_vt_ngoai = "CASE
        WHEN {$alias}.loai = 'VAT_TU' AND {$alias}.nguon = 'NGOAI' THEN
            ROUND({$b} * COALESCE({$alias}.thue_pct,0) / 100)
        ELSE 0
    END";

    $phi_vt_ngoai = "CASE
        WHEN {$alias}.loai = 'VAT_TU' AND {$alias}.nguon = 'NGOAI' THEN
            ROUND(({$b} + ROUND({$b} * COALESCE({$alias}.thue_pct,0) / 100)) * COALESCE({$alias}.phi_pct,0) / 100)
        ELSE 0
    END";

    // Tiền công: phi = base * phi%; thue = (base + phi) * thue%
    $phi_cong = "CASE
        WHEN {$alias}.loai = 'CONG_VIEC' THEN
            ROUND({$b} * COALESCE({$alias}.phi_pct,0) / 100)
        ELSE 0
    END";

    $thue_cong = "CASE
        WHEN {$alias}.loai = 'CONG_VIEC' THEN
            ROUND(({$b} + ROUND({$b} * COALESCE({$alias}.phi_pct,0) / 100)) * COALESCE({$alias}.thue_pct,0) / 100)
        ELSE 0
    END";

    return [
        'thue_vat_tu' => $thue_vt_ngoai,
        'phi_vat_tu' => $phi_vt_ngoai,
        'thue_cong' => $thue_cong,
        'phi_cong' => $phi_cong,
    ];
}

/**
 * Ngày ghi nhận doanh thu (ưu tiên ngày xác nhận thanh toán).
 */
function revenue_sql_recognition_date($alias = 'hd')
{
    return "COALESCE({$alias}.ngay_thanh_toan, {$alias}.ngay_tao)";
}

require_once __DIR__ . '/post_html.php';