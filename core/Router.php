<?php

class Router {

    public static function web($route) {

        $routes = [

            /* ===== PUBLIC ===== */

            'home' => [
                'controller' => PostController::class,
                'method' => 'home'
            ],

            'post.detail' => [
                'controller' => PostController::class,
                'method' => 'postDetail'
            ],

            /* ===== JOB ===== */

            'job.create' => [
                'controller' => JobController::class,
                'method' => 'create',
                'middleware' => 'khach'
            ],

            'job.store' => [
                'controller' => JobController::class,
                'method' => 'store',
                'middleware' => 'khach'
            ],

            'job.success' => [
                'controller' => JobController::class,
                'method' => 'success',
                'middleware' => 'khach'
            ],

            'job.bill' => [
                'controller' => JobController::class,
                'method' => 'bill',
                'middleware' => 'khach'
            ],

            'customer.jobs' => [
                'controller' => CustomerController::class,
                'method' => 'jobs',
                'middleware' => 'khach'
            ],

            'invoice.show' => [
                'controller' => InvoiceController::class,
                'method' => 'show'
            ],

            'invoice.confirmPaid' => [
                'controller' => InvoiceController::class,
                'method' => 'confirmPaid',
                'middleware' => 'admin'
            ],

            /* ===== WORKER ===== */

            'worker.jobs' => [
                'controller' => WorkerController::class,
                'method' => 'jobs',
                'middleware' => 'tho'
            ],

            'worker.updateStatus' => [
                'controller' => WorkerController::class,
                'method' => 'updateStatus',
                'middleware' => 'tho'
            ],

            'worker.decline' => [
                'controller' => WorkerController::class,
                'method' => 'decline',
                'middleware' => 'tho'
            ],

            'worker.finish' => [
                'controller' => WorkerController::class,
                'method' => 'finishForm',
                'middleware' => 'tho'
            ],

            'worker.finishSave' => [
                'controller' => WorkerController::class,
                'method' => 'finishSave',
                'middleware' => 'tho'
            ],

            /* ===== ADMIN ===== */

            'admin.dashboard' => [
                'controller' => AdminController::class,
                'method' => 'dashboard',
                'middleware' => 'admin'
            ],

            'admin.jobs' => [
                'controller' => AdminController::class,
                'method' => 'jobs',
                'middleware' => 'admin'
            ],

            'admin.assign' => [
                'controller' => AdminController::class,
                'method' => 'assign',
                'middleware' => 'admin'
            ],

            'admin.assign.save' => [
                'controller' => AdminController::class,
                'method' => 'assignSave',
                'middleware' => 'admin'
            ],

            /* ===== DEV ===== */

            'dev.panel' => [
                'controller' => DevController::class,
                'method' => 'panel'
            ],

            'dev.login' => [
                'controller' => DevController::class,
                'method' => 'login'
            ],

            'dev.logout' => [
                'controller' => DevController::class,
                'method' => 'logout'
            ],

        ];

        if (!isset($routes[$route])) {

            echo "404 - Route not found";
            return;
        }

        $r = $routes[$route];

        if (isset($r['middleware'])) {

            switch ($r['middleware']) {

                case 'admin':
                    Middleware::requireAdmin();
                    break;

                case 'tho':
                    Middleware::requireTho();
                    break;

                case 'khach':
                    Middleware::requireKhach();
                    break;
            }
        }

        $controller = new $r['controller'];

        $method = $r['method'];

        $controller->$method();
    }
}