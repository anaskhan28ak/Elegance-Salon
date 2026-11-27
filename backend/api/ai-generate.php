<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/membership_helper.php';
require_once __DIR__ . '/../includes/openrouter_client.php';
require_once __DIR__ . '/../includes/paths.php';

function ai_public_error_message(string $message): string
{
    $lower = strtolower($message);
    if (str_contains($lower, 'missing authentication') || str_contains($lower, 'not authenticated')) {
        return 'AI generation is currently unavailable because the OpenRouter API key is missing or invalid. Replace OPENROUTER_API_KEY in .env with a valid funded OpenRouter key.';
    }

    if (str_contains($lower, 'insufficient credits') || str_contains($lower, 'requires more credits')) {
        return 'AI generation is currently unavailable because the OpenRouter API key has no credits. Add credits to the OpenRouter account or replace OPENROUTER_API_KEY in .env with a funded key.';
    }

    return $message;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please login to use AI Try-On.']);
    exit;
}

$pdo = (new Database())->getConnection();
$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['user_role'] ?? 'user';

if (!ai_feature_enabled($pdo)) {
    http_response_code(403);
    echo json_encode(['error' => 'AI features are temporarily disabled.']);
    exit;
}

if (!user_is_platinum($pdo, $userId, $role)) {
    http_response_code(403);
    echo json_encode(['error' => 'platinum_required', 'message' => 'Upgrade to Platinum Membership to access AI Hairstyle Visualization.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST required']);
    exit;
}

$gender = $_POST['gender'] ?? 'female';
$faceShape = $_POST['face_shape'] ?? 'oval';
$hairLength = $_POST['hair_length'] ?? 'medium';
$styleName = trim($_POST['style_name'] ?? 'Salon Style');
$galleryId = (int) ($_POST['gallery_id'] ?? 0);
$styleId = (int) ($_POST['style_id'] ?? 0);
$customPrompt = trim($_POST['prompt'] ?? '');
$styleImageUrl = trim($_POST['style_image'] ?? '');

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Please upload a clear front-facing photo (JPG, PNG, or WEBP).']);
    exit;
}

$file = $_FILES['photo'];
$allowed = ['image/jpeg', 'image/png', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Only JPG, PNG, and WEBP images are allowed.']);
    exit;
}

$uploadDir = app_project_root() . '/uploads/ai/originals';
$genDir = app_project_root() . '/uploads/ai/generated';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
if (!is_dir($genDir)) {
    mkdir($genDir, 0755, true);
}

$ext = match ($mime) {
    'image/png' => 'png',
    'image/webp' => 'webp',
    default => 'jpg',
};

$originalName = 'orig_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$originalPath = $uploadDir . '/' . $originalName;
if (!move_uploaded_file($file['tmp_name'], $originalPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save uploaded photo.']);
    exit;
}

$membership = get_user_membership($pdo, $userId);
$membershipId = $membership['membership_id'] ?? null;

$prompt = $customPrompt !== '' ? $customPrompt : "Salon-quality {$styleName} preview for {$gender} client with {$faceShape} face and {$hairLength} hair.";

try {
    $client = new OpenRouterClient();
    $result = $client->generateHairstylePreview(
        $originalPath,
        $styleImageUrl,
        $prompt,
        $gender,
        $faceShape,
        $hairLength,
        $styleName
    );

    $genName = 'gen_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.png';
    $genPath = $genDir . '/' . $genName;
    file_put_contents($genPath, $result['image_data']);

    $originalWeb = app_upload_web_path('ai/originals', $originalName);
    $generatedWeb = app_upload_web_path('ai/generated', $genName);

    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_generations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        membership_id INT UNSIGNED NULL,
        style_id INT UNSIGNED NULL,
        gallery_id INT UNSIGNED NULL,
        original_image VARCHAR(500) NOT NULL,
        generated_image VARCHAR(500) NOT NULL,
        prompt TEXT NULL,
        gender VARCHAR(20) NULL,
        face_shape VARCHAR(40) NULL,
        hair_length VARCHAR(40) NULL,
        style_name VARCHAR(160) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $stmt = $pdo->prepare("
        INSERT INTO ai_generations
        (user_id, membership_id, style_id, gallery_id, original_image, generated_image, prompt, gender, face_shape, hair_length, style_name)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId,
        $membershipId,
        $styleId > 0 ? $styleId : null,
        $galleryId > 0 ? $galleryId : null,
        $originalWeb,
        $generatedWeb,
        $prompt,
        $gender,
        $faceShape,
        $hairLength,
        $styleName,
    ]);

    echo json_encode([
        'success' => true,
        'generation_id' => (int) $pdo->lastInsertId(),
        'original_image' => $originalWeb,
        'generated_image' => $generatedWeb,
        'style_name' => $styleName,
    ]);
} catch (Exception $e) {
    error_log('AI Generate: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => ai_public_error_message($e->getMessage())]);
}
