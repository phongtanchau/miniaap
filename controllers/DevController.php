<?php

class DevController {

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