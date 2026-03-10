<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/core/Autoload.php';

$route = $_GET['route'] ?? 'home';

Router::web($route);