<?php
session_start();

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../controllers/WorkerController.php';

header('Content-Type: application/json');

$route = $_GET['route'] ?? '';

switch ($route) {

    case 'worker.finish_submit':
        echo json_encode((new WorkerController())->xuLyHoanThanh());
        break;

    default:
        echo json_encode(['error' => 'API not found']);
}