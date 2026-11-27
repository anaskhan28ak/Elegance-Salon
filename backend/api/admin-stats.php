<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    echo json_encode(['error' => 'Access denied']);
    exit();
}

require_once __DIR__ . '/../config/database.php';

if (!$pdo) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

$stats = [
    'users' => (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'appointments' => (int) $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn(),
    'pending' => (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn(),
    'low_stock' => (int) $pdo->query("SELECT COUNT(*) FROM inventory WHERE quantity <= low_stock_threshold")->fetchColumn(),
    'revenue' => (float) ($pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status IN ('paid', 'completed')")->fetchColumn() ?: 0),
    'services' => (int) $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn(),
];

echo json_encode($stats);
?>
