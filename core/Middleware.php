<?php

class Middleware {

    public static function requireLogin() {

        if (!isset($_SESSION['user_id'])) {

            self::xuLyChuaDangNhap();
        }
    }

    public static function requireRole($vai_tro) {

        if (!isset($_SESSION['user_id'])) {
            self::xuLyChuaDangNhap();
        }

        if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== $vai_tro) {

            self::json([
                'error' => 'Ban khong co quyen truy cap'
            ], 403);
        }
    }

    public static function requireAdmin() {
        self::requireRole('admin');
    }

    public static function requireTho() {
        self::requireRole('tho');
    }

    public static function requireKhach() {
        self::requireRole('khach');
    }

    private static function xuLyChuaDangNhap() {

        if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {

            self::json([
                'error' => 'Ban chua dang nhap'
            ], 401);

        } else {

            $route = $_GET['route'] ?? '';
            if (is_string($route) && str_starts_with($route, 'admin.')) {
                $next = rawurlencode($route);
                header("Location: ?route=admin.login&next=" . $next);
            } else {
                header("Location: ?route=dev.panel");
            }
            exit;

        }
    }

    private static function json($data, $code = 200) {

        http_response_code($code);

        header('Content-Type: application/json');

        echo json_encode($data);

        exit;
    }
}