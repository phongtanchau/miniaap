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

            'customer.create' => [
                'controller' => CustomerController::class,
                'method' => 'create',
                'middleware' => 'khach'
            ],

            'customer.store' => [
                'controller' => CustomerController::class,
                'method' => 'store',
                'middleware' => 'khach'
            ],

            'customer.success' => [
                'controller' => CustomerController::class,
                'method' => 'success',
                'middleware' => 'khach'
            ],

            'customer.bill' => [
                'controller' => CustomerController::class,
                'method' => 'bill',
                'middleware' => 'khach'
            ],

            'customer.jobs' => [
                'controller' => CustomerController::class,
                'method' => 'jobs',
                'middleware' => 'khach'
            ],

            'customer.reviews' => [
                'controller' => CustomerController::class,
                'method' => 'reviews',
                'middleware' => 'khach'
            ],

            'customer.rate' => [
                'controller' => CustomerController::class,
                'method' => 'rate',
                'middleware' => 'khach'
            ],

            'customer.rate.save' => [
                'controller' => CustomerController::class,
                'method' => 'rateSave',
                'middleware' => 'khach'
            ],

            'customer.complaint' => [
                'controller' => CustomerController::class,
                'method' => 'complaint',
                'middleware' => 'khach'
            ],

            'customer.complaint.save' => [
                'controller' => CustomerController::class,
                'method' => 'complaintSave',
                'middleware' => 'khach'
            ],

            'customer.cancel' => [
                'controller' => CustomerController::class,
                'method' => 'cancel',
                'middleware' => 'khach'
            ],

            'customer.cancel.save' => [
                'controller' => CustomerController::class,
                'method' => 'cancelSave',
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

            'invoice.rejectPaid' => [
                'controller' => InvoiceController::class,
                'method' => 'rejectPaid',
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

            'worker.wallet' => [
                'controller' => WorkerController::class,
                'method' => 'wallet',
                'middleware' => 'tho'
            ],

            /* ===== ADMIN ===== */

            'admin.login' => [
                'controller' => DevController::class,
                'method' => 'adminLogin',
            ],

            'admin.login.save' => [
                'controller' => DevController::class,
                'method' => 'adminLoginSave',
            ],

            'admin.password' => [
                'controller' => AdminController::class,
                'method' => 'adminPasswordForm',
                'middleware' => 'admin'
            ],

            'admin.password.save' => [
                'controller' => AdminController::class,
                'method' => 'adminPasswordSave',
                'middleware' => 'admin'
            ],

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

            'admin.customers' => [
                'controller' => AdminController::class,
                'method' => 'customers',
                'middleware' => 'admin'
            ],

            'admin.customers.edit' => [
                'controller' => AdminController::class,
                'method' => 'customerEdit',
                'middleware' => 'admin'
            ],

            'admin.customers.update' => [
                'controller' => AdminController::class,
                'method' => 'customerUpdate',
                'middleware' => 'admin'
            ],

            'admin.workers' => [
                'controller' => AdminController::class,
                'method' => 'workers',
                'middleware' => 'admin'
            ],

            'admin.workers.detail' => [
                'controller' => AdminController::class,
                'method' => 'workerDetail',
                'middleware' => 'admin'
            ],

            'admin.workers.quality.save' => [
                'controller' => AdminController::class,
                'method' => 'workerQualitySave',
                'middleware' => 'admin'
            ],

            'admin.workers.delete.do' => [
                'controller' => AdminController::class,
                'method' => 'workerDeleteDo',
                'middleware' => 'admin'
            ],

            'admin.workers.create' => [
                'controller' => AdminController::class,
                'method' => 'workerCreate',
                'middleware' => 'admin'
            ],

            'admin.workers.save' => [
                'controller' => AdminController::class,
                'method' => 'workerSave',
                'middleware' => 'admin'
            ],

            'admin.workers.edit' => [
                'controller' => AdminController::class,
                'method' => 'workerEdit',
                'middleware' => 'admin'
            ],

            'admin.workers.update' => [
                'controller' => AdminController::class,
                'method' => 'workerUpdate',
                'middleware' => 'admin'
            ],

            'admin.inventory' => [
                'controller' => AdminController::class,
                'method' => 'inventory',
                'middleware' => 'admin'
            ],

            'admin.inventory.configSave' => [
                'controller' => AdminController::class,
                'method' => 'inventoryConfigSave',
                'middleware' => 'admin'
            ],

            'admin.inventory.create' => [
                'controller' => AdminController::class,
                'method' => 'inventoryCreate',
                'middleware' => 'admin'
            ],

            'admin.inventory.save' => [
                'controller' => AdminController::class,
                'method' => 'inventorySave',
                'middleware' => 'admin'
            ],

            'admin.inventory.edit' => [
                'controller' => AdminController::class,
                'method' => 'inventoryEdit',
                'middleware' => 'admin'
            ],

            'admin.inventory.update' => [
                'controller' => AdminController::class,
                'method' => 'inventoryUpdate',
                'middleware' => 'admin'
            ],

            'admin.inventory.delete' => [
                'controller' => AdminController::class,
                'method' => 'inventoryDeleteConfirm',
                'middleware' => 'admin'
            ],

            'admin.inventory.delete.do' => [
                'controller' => AdminController::class,
                'method' => 'inventoryDeleteDo',
                'middleware' => 'admin'
            ],

            'admin.inventory.issue' => [
                'controller' => AdminController::class,
                'method' => 'inventoryIssue',
                'middleware' => 'admin'
            ],

            'admin.inventory.issueSave' => [
                'controller' => AdminController::class,
                'method' => 'inventoryIssueSave',
                'middleware' => 'admin'
            ],

            'admin.inventory.workerHoldings' => [
                'controller' => AdminController::class,
                'method' => 'inventoryWorkerHoldings',
                'middleware' => 'admin'
            ],

            'admin.inventory.groups' => [
                'controller' => AdminController::class,
                'method' => 'inventoryGroups',
                'middleware' => 'admin'
            ],

            'admin.inventory.groups.save' => [
                'controller' => AdminController::class,
                'method' => 'inventoryGroupsSave',
                'middleware' => 'admin'
            ],

            'admin.inventory.groups.edit' => [
                'controller' => AdminController::class,
                'method' => 'inventoryGroupsEdit',
                'middleware' => 'admin'
            ],

            'admin.inventory.groups.update' => [
                'controller' => AdminController::class,
                'method' => 'inventoryGroupsUpdate',
                'middleware' => 'admin'
            ],

            'admin.inventory.groups.delete' => [
                'controller' => AdminController::class,
                'method' => 'inventoryGroupsDeleteConfirm',
                'middleware' => 'admin'
            ],

            'admin.inventory.groups.delete.do' => [
                'controller' => AdminController::class,
                'method' => 'inventoryGroupsDeleteDo',
                'middleware' => 'admin'
            ],

            'admin.inventory.groups.tagSave' => [
                'controller' => AdminController::class,
                'method' => 'inventoryGroupTagSave',
                'middleware' => 'admin'
            ],

            'admin.inventory.groups.tagDelete' => [
                'controller' => AdminController::class,
                'method' => 'inventoryGroupTagDelete',
                'middleware' => 'admin'
            ],

            'admin.labor' => [
                'controller' => AdminController::class,
                'method' => 'labor',
                'middleware' => 'admin'
            ],

            'admin.labor.configSave' => [
                'controller' => AdminController::class,
                'method' => 'laborConfigSave',
                'middleware' => 'admin'
            ],

            'admin.labor.create' => [
                'controller' => AdminController::class,
                'method' => 'laborCreate',
                'middleware' => 'admin'
            ],

            'admin.labor.save' => [
                'controller' => AdminController::class,
                'method' => 'laborSave',
                'middleware' => 'admin'
            ],

            'admin.labor.edit' => [
                'controller' => AdminController::class,
                'method' => 'laborEdit',
                'middleware' => 'admin'
            ],

            'admin.labor.update' => [
                'controller' => AdminController::class,
                'method' => 'laborUpdate',
                'middleware' => 'admin'
            ],

            'admin.labor.delete' => [
                'controller' => AdminController::class,
                'method' => 'laborDeleteConfirm',
                'middleware' => 'admin'
            ],

            'admin.labor.delete.do' => [
                'controller' => AdminController::class,
                'method' => 'laborDeleteDo',
                'middleware' => 'admin'
            ],

            'admin.labor.groups' => [
                'controller' => AdminController::class,
                'method' => 'laborGroups',
                'middleware' => 'admin'
            ],

            'admin.labor.groups.save' => [
                'controller' => AdminController::class,
                'method' => 'laborGroupsSave',
                'middleware' => 'admin'
            ],

            'admin.labor.groups.edit' => [
                'controller' => AdminController::class,
                'method' => 'laborGroupsEdit',
                'middleware' => 'admin'
            ],

            'admin.labor.groups.update' => [
                'controller' => AdminController::class,
                'method' => 'laborGroupsUpdate',
                'middleware' => 'admin'
            ],

            'admin.labor.groups.delete' => [
                'controller' => AdminController::class,
                'method' => 'laborGroupsDeleteConfirm',
                'middleware' => 'admin'
            ],

            'admin.labor.groups.delete.do' => [
                'controller' => AdminController::class,
                'method' => 'laborGroupsDeleteDo',
                'middleware' => 'admin'
            ],

            'admin.revenue' => [
                'controller' => AdminController::class,
                'method' => 'revenue',
                'middleware' => 'admin'
            ],

            'admin.posts' => [
                'controller' => AdminController::class,
                'method' => 'posts',
                'middleware' => 'admin'
            ],

            'admin.posts.create' => [
                'controller' => AdminController::class,
                'method' => 'postCreate',
                'middleware' => 'admin'
            ],

            'admin.posts.save' => [
                'controller' => AdminController::class,
                'method' => 'postSave',
                'middleware' => 'admin'
            ],

            'admin.posts.edit' => [
                'controller' => AdminController::class,
                'method' => 'postEdit',
                'middleware' => 'admin'
            ],

            'admin.posts.update' => [
                'controller' => AdminController::class,
                'method' => 'postUpdate',
                'middleware' => 'admin'
            ],

            'admin.posts.toggle' => [
                'controller' => AdminController::class,
                'method' => 'postToggle',
                'middleware' => 'admin'
            ],

            'admin.posts.uploadImage' => [
                'controller' => AdminController::class,
                'method' => 'postImageUpload',
                'middleware' => 'admin'
            ],

            'admin.homeTopics' => [
                'controller' => AdminController::class,
                'method' => 'homeTopics',
                'middleware' => 'admin'
            ],

            'admin.homeTopics.introSave' => [
                'controller' => AdminController::class,
                'method' => 'homeTopicsIntroSave',
                'middleware' => 'admin'
            ],

            'admin.homeTopics.create' => [
                'controller' => AdminController::class,
                'method' => 'homeTopicsCreate',
                'middleware' => 'admin'
            ],

            'admin.homeTopics.save' => [
                'controller' => AdminController::class,
                'method' => 'homeTopicsSave',
                'middleware' => 'admin'
            ],

            'admin.homeTopics.edit' => [
                'controller' => AdminController::class,
                'method' => 'homeTopicsEdit',
                'middleware' => 'admin'
            ],

            'admin.homeTopics.update' => [
                'controller' => AdminController::class,
                'method' => 'homeTopicsUpdate',
                'middleware' => 'admin'
            ],

            'admin.homeTopics.delete.do' => [
                'controller' => AdminController::class,
                'method' => 'homeTopicsDeleteDo',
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