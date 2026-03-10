<?php

require_once __DIR__ . '/../app/db.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$zalo_id = $data['zalo_id'] ?? null;
$name = $data['name'] ?? null;

if (!$zalo_id) {
    echo json_encode(['error' => 'Missing zalo_id']);
    exit;
}

// Tìm user
$stmt = $pdo->prepare("SELECT * FROM users WHERE zalo_id = ?");
$stmt->execute([$zalo_id]);
$user = $stmt->fetch();

if (!$user) {
    $stmt = $pdo->prepare("INSERT INTO users (zalo_id, name, role) VALUES (?, ?, 'customer')");
    $stmt->execute([$zalo_id, $name]);
    $user_id = $pdo->lastInsertId();
} else {
    $user_id = $user['id'];
}

$_SESSION['user_id'] = $user_id;
$_SESSION['role'] = $user['role'] ?? 'customer';

echo json_encode(['success' => true]);