<?php

class DevController {

    private static function normalizePhoneDigits($s) {
        $s = trim((string)$s);
        $d = preg_replace('/\D+/', '', $s);
        if ($d === '') {
            return '';
        }
        if (strlen($d) === 9 && $d[0] === '9') {
            $d = '0' . $d;
        }
        if (strlen($d) === 11 && strncmp($d, '84', 2) === 0) {
            $d = '0' . substr($d, 2);
        }
        return $d;
    }

    /**
     * Đăng nhập admin bằng SĐT + mật khẩu (bcrypt trong nguoi_dung.mat_khau_hash).
     */
    public function adminLogin() {
        global $mysqli;

        if (!empty($_SESSION['user_id']) && ($_SESSION['vai_tro'] ?? '') === 'admin') {
            $next = $_GET['next'] ?? 'admin.dashboard';
            if (!is_string($next) || $next === '' || str_starts_with($next, 'admin.login')) {
                $next = 'admin.dashboard';
            }
            header('Location: ?route=' . rawurlencode($next));
            exit;
        }

        $err = isset($_GET['err']) ? (string)$_GET['err'] : '';
        $next = $_GET['next'] ?? 'admin.dashboard';
        if (!is_string($next) || $next === '' || str_starts_with($next, 'admin.login')) {
            $next = 'admin.dashboard';
        }

        $hasMatKhauCol = false;
        $rc = @$mysqli->query("SHOW COLUMNS FROM nguoi_dung LIKE 'mat_khau_hash'");
        if ($rc) {
            $hasMatKhauCol = $rc->num_rows > 0;
        }

        // Chưa có admin nào có mat_khau_hash → không thể đăng nhập bằng form (phải đặt mật khẩu trước)
        $adminCoMatKhauCount = 0;
        $chuaDatMatKhauHeThong = false;
        if ($hasMatKhauCol) {
            $rCnt = @$mysqli->query("
                SELECT COUNT(*) AS c
                FROM nguoi_dung
                WHERE vai_tro = 'admin'
                  AND trang_thai = 1
                  AND mat_khau_hash IS NOT NULL
                  AND mat_khau_hash != ''
            ");
            if ($rCnt && ($x = $rCnt->fetch_assoc())) {
                $adminCoMatKhauCount = (int)($x['c'] ?? 0);
            }
            $chuaDatMatKhauHeThong = $adminCoMatKhauCount === 0;
        }

        include __DIR__ . '/../views/admin/admin_login.php';
    }

    public function adminLoginSave() {
        global $mysqli;

        $next = $_POST['next'] ?? 'admin.dashboard';
        if (!is_string($next) || $next === '' || str_starts_with($next, 'admin.login')) {
            $next = 'admin.dashboard';
        }

        if (!empty($_SESSION['admin_login_locked_until']) && time() < (int)$_SESSION['admin_login_locked_until']) {
            header('Location: ?route=admin.login&err=locked&next=' . rawurlencode($next));
            exit;
        }

        $phone = self::normalizePhoneDigits($_POST['so_dien_thoai'] ?? '');
        $password = (string)($_POST['mat_khau'] ?? '');

        if ($phone === '' || $password === '') {
            header('Location: ?route=admin.login&err=invalid&next=' . rawurlencode($next));
            exit;
        }

        $rc = @$mysqli->query("SHOW COLUMNS FROM nguoi_dung LIKE 'mat_khau_hash'");
        $hasMatKhauCol = $rc && $rc->num_rows > 0;
        if ($hasMatKhauCol) {
            $rCnt = @$mysqli->query("
                SELECT COUNT(*) AS c
                FROM nguoi_dung
                WHERE vai_tro = 'admin'
                  AND trang_thai = 1
                  AND mat_khau_hash IS NOT NULL
                  AND mat_khau_hash != ''
            ");
            $n = 0;
            if ($rCnt && ($x = $rCnt->fetch_assoc())) {
                $n = (int)($x['c'] ?? 0);
            }
            if ($n === 0) {
                header('Location: ?route=admin.login&err=nopass&next=' . rawurlencode($next));
                exit;
            }
        }

        $res = @$mysqli->query("
            SELECT id, mat_khau_hash, so_dien_thoai
            FROM nguoi_dung
            WHERE vai_tro = 'admin'
              AND trang_thai = 1
              AND mat_khau_hash IS NOT NULL
              AND mat_khau_hash != ''
        ");
        $row = null;
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                if (self::normalizePhoneDigits($r['so_dien_thoai'] ?? '') !== $phone) {
                    continue;
                }
                if (password_verify($password, (string)($r['mat_khau_hash'] ?? ''))) {
                    $row = $r;
                    break;
                }
            }
        }

        $ok = $row !== null;

        if (!$ok) {
            $_SESSION['admin_login_fails'] = (int)($_SESSION['admin_login_fails'] ?? 0) + 1;
            if ($_SESSION['admin_login_fails'] >= 5) {
                $_SESSION['admin_login_locked_until'] = time() + 900;
                $_SESSION['admin_login_fails'] = 0;
            }
            header('Location: ?route=admin.login&err=bad&next=' . rawurlencode($next));
            exit;
        }

        $_SESSION['admin_login_fails'] = 0;
        unset($_SESSION['admin_login_locked_until']);

        $_SESSION['user_id'] = (int)$row['id'];
        $_SESSION['vai_tro'] = 'admin';

        header('Location: ?route=' . rawurlencode($next));
        exit;
    }

    public function panel(){

        global $mysqli;

        $users = $mysqli->query("
            SELECT id, ho_ten, vai_tro
            FROM nguoi_dung
            ORDER BY vai_tro, id
        ");

        include __DIR__ . '/../views/dev/dev_panel.php';
    }


    public function login(){

        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $role = $_GET['role'] ?? null;

        if ($id <= 0 || $role === null || $role === '') {
            header("Location: ?route=dev.panel");
            exit;
        }

        $_SESSION['user_id'] = $id;
        $_SESSION['vai_tro'] = $role;

        header("Location: ?route=dev.panel");
        exit;
    }


    public function logout(){

        $_SESSION = [];
        session_destroy();

        header("Location: ?route=dev.panel");
        exit;
    }

}