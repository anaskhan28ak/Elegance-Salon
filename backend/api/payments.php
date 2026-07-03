<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Login required']);
    exit();
}

require_once __DIR__ . '/../config/database.php';
$pdo = (new Database())->getConnection();

$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

if ($isAdmin) {
    $stmt = $pdo->query("SELECT p.*, u.full_name as customer_name FROM payments p JOIN users u ON p.user_id = u.id ORDER BY p.payment_date DESC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY payment_date DESC");
    $stmt->execute([$_SESSION['user_id']]);
}

echo json_encode($stmt->fetchAll());
?>