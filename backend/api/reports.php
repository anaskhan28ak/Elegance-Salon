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

// Monthly appointments
$monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM appointments GROUP BY month ORDER BY month DESC LIMIT 6")->fetchAll();

// Popular services
$popular = $pdo->query("SELECT s.name, COUNT(a.id) as count FROM appointments a JOIN services s ON a.service_id = s.id GROUP BY a.service_id ORDER BY count DESC LIMIT 5")->fetchAll();

echo json_encode([
    'monthly' => $monthly,
    'popular' => $popular
]);
?>