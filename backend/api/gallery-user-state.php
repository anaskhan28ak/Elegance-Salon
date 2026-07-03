<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['liked' => [], 'saved' => []]);
    exit;
}

$pdo = (new Database())->getConnection();
$userId = (int) $_SESSION['user_id'];

$liked = [];
$saved = [];

try {
    $stmt = $pdo->prepare('SELECT gallery_id FROM gallery_likes WHERE user_id = ?');
    $stmt->execute([$userId]);
    $liked = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $stmt = $pdo->prepare('SELECT gallery_id FROM gallery_saves WHERE user_id = ?');
    $stmt->execute([$userId]);
    $saved = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) {
    // tables may not exist yet
}

echo json_encode(['liked' => $liked, 'saved' => $saved]);
