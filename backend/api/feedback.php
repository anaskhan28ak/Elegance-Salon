<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
$pdo = (new Database())->getConnection();

$stmt = $pdo->query("SELECT f.*, u.full_name FROM feedback f JOIN users u ON f.user_id = u.id WHERE f.is_approved = 1 ORDER BY f.created_at DESC LIMIT 10");
echo json_encode($stmt->fetchAll());
?>