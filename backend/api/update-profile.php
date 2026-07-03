<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Login required']);
    exit();
}

require_once __DIR__ . '/../config/database.php';
$pdo = (new Database())->getConnection();

$id = $_SESSION['user_id'];
$full_name = $_POST['full_name'];
$phone = $_POST['phone'] ?? '';
$gender = $_POST['gender'] ?? 'female';

$stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, gender = ? WHERE id = ?");
$stmt->execute([$full_name, $phone, $gender, $id]);

$_SESSION['user_name'] = $full_name;
echo json_encode(['success' => true]);
?>