<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['error' => 'Access denied']);
    exit();
}

require_once __DIR__ . '/../config/database.php';
$pdo = (new Database())->getConnection();

$stmt = $pdo->query("SELECT id, full_name, email, phone, gender, role, created_at FROM users ORDER BY created_at DESC");
echo json_encode($stmt->fetchAll());
?>