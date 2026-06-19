<?php

class PostController {

    public function home() {

        global $mysqli;

        // Danh mục đặt đơn (có giá / gán thợ) — chỉ hiển thị nhóm đang bật
        $dv = $mysqli->query("SELECT id, ten AS ten_danh_muc, mo_ta FROM danh_muc_dich_vu WHERE trang_thai = 1 ORDER BY id DESC");
        $danh_muc = $dv ? $dv->fetch_all(MYSQLI_ASSOC) : [];

        // Lấy công trình (bảng có thể chưa tồn tại)
        $cong_trinh = [];
        $ct = @$mysqli->query("SELECT id, tieu_de, hinh_anh, ngay_hoan_thanh FROM cong_trinh ORDER BY id DESC LIMIT 6");
        if ($ct) {
            $cong_trinh = $ct->fetch_all(MYSQLI_ASSOC);
        }

        $cong_trinh_count = 0;
        $ctCount = @$mysqli->query("SELECT COUNT(*) AS tong_cong_trinh FROM cong_trinh");
        if ($ctCount) {
            $row = $ctCount->fetch_assoc();
            $cong_trinh_count = (int)($row['tong_cong_trinh'] ?? 0);
        }

        // Thống kê theo thực tế (cong_viec)
        $stats = [
            'tong_don' => 0,
            'dang_thuc_hien' => 0,
            'da_hoan_thanh' => 0,
            'cho_thanh_toan' => 0
        ];
        $resStats = @$mysqli->query("
            SELECT
                COUNT(*) AS tong_don,
                SUM(CASE WHEN trang_thai IN ('DA_GIAO','DANG_DI_CHUYEN','DANG_LAM','BAO_CAO','CHO_THANH_TOAN') THEN 1 ELSE 0 END) AS dang_thuc_hien,
                SUM(CASE WHEN trang_thai = 'HOAN_TAT' THEN 1 ELSE 0 END) AS da_hoan_thanh,
                SUM(CASE WHEN trang_thai = 'CHO_THANH_TOAN' THEN 1 ELSE 0 END) AS cho_thanh_toan
            FROM cong_viec
            WHERE trang_thai <> 'HUY'
        ");
        if ($resStats) {
            $stats = $resStats->fetch_assoc() ?: $stats;
            $stats['tong_don'] = (int)($stats['tong_don'] ?? 0);
            $stats['dang_thuc_hien'] = (int)($stats['dang_thuc_hien'] ?? 0);
            $stats['da_hoan_thanh'] = (int)($stats['da_hoan_thanh'] ?? 0);
            $stats['cho_thanh_toan'] = (int)($stats['cho_thanh_toan'] ?? 0);
        }

        // Cập nhật hình ảnh mới từ báo cáo của thợ
        $updates = [];
        $resUpd = @$mysqli->query("
            SELECT
                cv.id,
                cv.tieu_de,
                cv.trang_thai,
                cv.hinh_hoan_thanh,
                cv.hoan_thanh_luc,
                cv.ngay_tao,
                dm.ten AS ten_danh_muc
            FROM cong_viec cv
            LEFT JOIN danh_muc_dich_vu dm ON dm.id = cv.danh_muc_id
            WHERE cv.hinh_hoan_thanh IS NOT NULL
              AND cv.hinh_hoan_thanh <> ''
              AND cv.trang_thai IN ('CHO_THANH_TOAN','HOAN_TAT')
            ORDER BY COALESCE(cv.hoan_thanh_luc, cv.ngay_tao) DESC
            LIMIT 8
        ");
        if ($resUpd) {
            $updates = $resUpd->fetch_all(MYSQLI_ASSOC);
        }

        // Trích nhận xét tốt từ khách (danh_gia)
        $testimonials = [];
        $resTt = @$mysqli->query("
            SELECT
                dg.so_sao,
                dg.noi_dung,
                dg.ngay_tao,
                kh.ho_ten AS ten_khach,
                cv.tieu_de AS tieu_de_cong_viec
            FROM danh_gia dg
            JOIN nguoi_dung kh ON kh.id = dg.khach_id
            JOIN cong_viec cv ON cv.id = dg.cong_viec_id
            WHERE dg.so_sao >= 4
            ORDER BY dg.ngay_tao DESC
            LIMIT 6
        ");
        if ($resTt) {
            $testimonials = $resTt->fetch_all(MYSQLI_ASSOC);
        }

        // Lấy bài viết blog (nếu có bảng)
        $posts = [];
        $res = @$mysqli->query("
            SELECT id, tieu_de, slug, tom_tat, hinh_anh, video_url, created_at
            FROM bai_viet
            WHERE trang_thai = 1
            ORDER BY id DESC
            LIMIT 10
        ");
        if ($res) {
            $posts = $res->fetch_all(MYSQLI_ASSOC);
        }

        require_once __DIR__ . '/../app/helpers.php';
        $contactHotline = trim((string) cau_hinh('hotline', ''));
        $contactEmail = trim((string) cau_hinh('email_lien_he', ''));
        $contactAddress = trim((string) cau_hinh('dia_chi_lien_he', ''));

        $statsSlides = [
            ['label' => 'Đơn hoàn thành', 'value' => (int) ($stats['da_hoan_thanh'] ?? 0), 'sub' => 'Đơn đã đóng'],
            ['label' => 'Đang thực hiện', 'value' => (int) ($stats['dang_thuc_hien'] ?? 0), 'sub' => 'Đang triển khai'],
            ['label' => 'Công trình / dự án', 'value' => (int) $cong_trinh_count, 'sub' => 'Hạng mục đã làm'],
            ['label' => 'Tổng đơn đặt', 'value' => (int) ($stats['tong_don'] ?? 0), 'sub' => 'Không tính Hủy'],
        ];

        $homeTopicGroups = home_fetch_topic_groups($mysqli);
        $homeTopicSectionTitle = trim((string) cau_hinh('home_nhom_chu_de_tieu_de', ''));
        if ($homeTopicSectionTitle === '') {
            $homeTopicSectionTitle = 'Các nhóm công việc đang triển khai';
        }
        $homeTopicSectionLead = trim((string) cau_hinh('home_nhom_chu_de_mo_ta', ''));

        include __DIR__ . '/../views/public/home.php';
    }

    public function postDetail() {
        global $mysqli;

        $slug = trim($_GET['slug'] ?? '');
        $id = (int)($_GET['id'] ?? 0);

        $post = null;
        if ($slug !== '') {
            $stmt = $mysqli->prepare("
                SELECT id, tieu_de, slug, tom_tat, noi_dung, hinh_anh, video_url, created_at
                FROM bai_viet
                WHERE slug = ? AND trang_thai = 1
                LIMIT 1
            ");
            $stmt->bind_param("s", $slug);
            $stmt->execute();
            $post = $stmt->get_result()->fetch_assoc() ?: null;
        } elseif ($id > 0) {
            $stmt = $mysqli->prepare("
                SELECT id, tieu_de, slug, tom_tat, noi_dung, hinh_anh, video_url, created_at
                FROM bai_viet
                WHERE id = ? AND trang_thai = 1
                LIMIT 1
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $post = $stmt->get_result()->fetch_assoc() ?: null;
        }

        if (!$post) {
            header("Location: ?route=home");
            exit;
        }

        include __DIR__ . '/../views/public/post_detail.php';
    }
}