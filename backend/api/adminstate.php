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

$users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$appointments = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE payment_status IN ('paid', 'completed')")->fetchColumn();
$services = $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();

echo json_encode([
    'users' => $users,
    'appointments' => $appointments,
    'revenue' => $revenue ?? 0,
    'services' => $services
]);
?>
