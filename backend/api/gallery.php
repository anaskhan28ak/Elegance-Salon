<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/paths.php';

function apiColumnExists($pdo, $table, $column) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

try {
    $pdo = (new Database())->getConnection();

    $gender = $_GET['gender'] ?? 'all';

    $hasServiceId = apiColumnExists($pdo, 'gallery', 'service_id');
    $hasStatus = apiColumnExists($pdo, 'gallery', 'status');

    if ($hasServiceId) {
        $query = "
            SELECT g.*, s.name AS service_name, s.gender_category
            FROM gallery g
            LEFT JOIN services s ON g.service_id = s.id
        ";
    } else {
        $query = "SELECT g.* FROM gallery g";
    }

    $conditions = [];
    $params = [];

    if ($hasStatus) {
        $conditions[] = "g.status = 'active'";
    }

    if ($gender !== 'all' && $hasServiceId) {
        $conditions[] = "(s.gender_category = ? OR s.gender_category = 'unisex' OR s.gender_category IS NULL)";
        $params[] = $gender;
    }

    if (!empty($conditions)) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }

    $query .= " ORDER BY g.is_featured DESC, g.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $gallery = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($gallery as &$item) {
        $item['image'] = app_normalize_web_path($item['image'] ?? '');
    }
    unset($item);

    echo json_encode($gallery);
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
