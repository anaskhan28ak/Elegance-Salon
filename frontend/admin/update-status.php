<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$status = $_GET['status'] ?? '';
$allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];

if (!$id || !in_array($status, $allowedStatuses, true)) {
    header("Location: appointments.php");
    exit();
}

$stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
$stmt->execute([$status, $id]);

header("Location: appointments.php");
exit();
?>
