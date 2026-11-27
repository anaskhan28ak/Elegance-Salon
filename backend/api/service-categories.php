<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';

$gender = $_GET['gender'] ?? 'female';
$genderAliases = match ($gender) {
    'male' => ['male', 'men', 'unisex'],
    'female' => ['female', 'women', 'unisex'],
    default => ['male', 'female', 'men', 'women', 'unisex'],
};

try {
    $pdo = (new Database())->getConnection();

    if ($gender === 'all') {
        $stmt = $pdo->query("
            SELECT MIN(id) AS id, category AS name, 'all' AS gender
            FROM services
            WHERE is_active = 1 AND category IS NOT NULL AND category != ''
            GROUP BY category
            ORDER BY category
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT MIN(id) AS id, category AS name, ? AS gender
            FROM services
            WHERE is_active = 1
              AND (gender_category = ? OR gender_category = 'unisex')
              AND category IS NOT NULL
              AND category != ''
            GROUP BY category
            ORDER BY category
        ");
        $stmt->execute([$gender, $gender]);
    }

    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$categories) {
        $categories = [
            ['id' => 1, 'name' => 'Hair Services', 'gender' => 'female'],
            ['id' => 2, 'name' => 'Skin Care', 'gender' => 'female'],
            ['id' => 3, 'name' => 'Makeup Services', 'gender' => 'female'],
            ['id' => 4, 'name' => 'Beard Services', 'gender' => 'male'],
            ['id' => 5, 'name' => 'Grooming', 'gender' => 'male'],
            ['id' => 6, 'name' => 'Skin Care', 'gender' => 'unisex']
        ];
    }

    echo json_encode($categories);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
