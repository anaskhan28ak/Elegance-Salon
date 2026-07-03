<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
session_start();

require_once __DIR__ . '/../config/database.php';
$pdo = (new Database())->getConnection();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Login required']);
    exit();
}

$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

if ($isAdmin) {
    $stmt = $pdo->query("SELECT a.*, s.name as service_name, u.full_name as customer_name FROM appointments a JOIN services s ON a.service_id = s.id JOIN users u ON a.customer_id = u.id ORDER BY a.appointment_date DESC");
} else {
    $stmt = $pdo->prepare("SELECT a.*, s.name as service_name, s.price FROM appointments a JOIN services s ON a.service_id = s.id WHERE a.customer_id = ? ORDER BY a.appointment_date DESC");
    $stmt->execute([$_SESSION['user_id']]);
}

echo json_encode($stmt->fetchAll());
?>