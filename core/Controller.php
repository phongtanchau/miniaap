<?php

class Controller {

    protected function view($view, $du_lieu = []) {

        extract($du_lieu);

        $file = __DIR__ . '/../views/' . $view . '.php';

        if (file_exists($file)) {
            require $file;
        } else {
            echo "View khong ton tai: " . $view;
        }
    }

    protected function json($du_lieu, $code = 200) {

        http_response_code($code);
        header('Content-Type: application/json');

        echo json_encode($du_lieu);
        exit;
    }

    protected function redirect($route) {

        header("Location: /?route=" . $route);
        exit;
    }
}