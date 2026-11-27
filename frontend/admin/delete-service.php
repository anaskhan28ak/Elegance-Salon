<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id) {
    $stmt = $pdo->prepare("UPDATE services SET is_active = 0 WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: services.php");
exit();
?>
