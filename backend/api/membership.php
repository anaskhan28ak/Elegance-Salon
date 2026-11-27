<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/membership_helper.php';
$pdo = (new Database())->getConnection();
membership_ensure_schema($pdo);

$stmt = $pdo->query("SELECT * FROM membership_plans WHERE is_active = 1");
$plans = $stmt->fetchAll();

foreach ($plans as &$plan) {
    $featureText = $plan['features'] ?: ($plan['benefits'] ?? '');
    $decoded = json_decode((string) $featureText, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $features = $decoded;
    } else {
        $features = array_filter(array_map('trim', explode(',', (string) $featureText)));
    }

    $plan['features'] = json_encode(array_values($features));
    $plan['benefits'] = implode(', ', $features);
}

echo json_encode($plans);
?>
