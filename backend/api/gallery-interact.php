<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/membership_helper.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Login required']);
    exit;
}

$pdo = (new Database())->getConnection();
$userId = (int) $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$galleryId = (int) ($input['gallery_id'] ?? 0);
$action = $input['action'] ?? '';

if ($galleryId <= 0 || !in_array($action, ['like', 'unlike', 'save', 'unsave'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$pdo->exec("CREATE TABLE IF NOT EXISTS gallery_likes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    gallery_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gallery_like (user_id, gallery_id)
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS gallery_saves (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    gallery_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gallery_save (user_id, gallery_id)
)");

try {
    if ($action === 'like') {
        $pdo->prepare('INSERT IGNORE INTO gallery_likes (user_id, gallery_id) VALUES (?, ?)')->execute([$userId, $galleryId]);
    } elseif ($action === 'unlike') {
        $pdo->prepare('DELETE FROM gallery_likes WHERE user_id = ? AND gallery_id = ?')->execute([$userId, $galleryId]);
    } elseif ($action === 'save') {
        $pdo->prepare('INSERT IGNORE INTO gallery_saves (user_id, gallery_id) VALUES (?, ?)')->execute([$userId, $galleryId]);
    } elseif ($action === 'unsave') {
        $pdo->prepare('DELETE FROM gallery_saves WHERE user_id = ? AND gallery_id = ?')->execute([$userId, $galleryId]);
    }

    $stmt = $pdo->prepare('SELECT 1 FROM gallery_likes WHERE user_id = ? AND gallery_id = ? LIMIT 1');
    $stmt->execute([$userId, $galleryId]);
    $liked = (bool) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT 1 FROM gallery_saves WHERE user_id = ? AND gallery_id = ? LIMIT 1');
    $stmt->execute([$userId, $galleryId]);
    $saved = (bool) $stmt->fetchColumn();

    echo json_encode(['success' => true, 'liked' => $liked, 'saved' => $saved]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
