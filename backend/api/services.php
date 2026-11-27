<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/paths.php';

try {
    $pdo = (new Database())->getConnection();

    $gender = $_GET['gender'] ?? 'all';
    $category_id = $_GET['category_id'] ?? 'all';
    $category = trim($_GET['category'] ?? '');

    $query = "SELECT * FROM services WHERE is_active = 1";
    $params = [];

    // FIXED gender logic
    if ($gender !== 'all') {
        $query .= " AND (gender_category = ? OR gender_category = 'unisex')";
        $params[] = $gender;
    }

    // FIXED category logic
    if ($category !== '' && $category !== 'all') {
        $query .= " AND (category = ? OR category_id IN (SELECT id FROM service_categories WHERE name = ?))";
        $params[] = $category;
        $params[] = $category;
    } elseif (!empty($category_id) && $category_id !== 'all') {
        $query .= " AND category_id = ?";
        $params[] = $category_id;
    }

    $query .= " ORDER BY name";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);

    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($services as &$service) {
        $service['image'] = app_normalize_web_path($service['image'] ?? '');
    }
    unset($service);

    // fallback data
    if (!$services) {
        $services = [
            [
                'id' => 1,
                'name' => 'Classic Haircut',
                'description' => 'Professional haircut styled to perfection',
                'duration' => 45,
                'price' => 45,
                'category_id' => 1,
                'gender_category' => 'unisex',
                'image' => 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=400'
            ],
            [
                'id' => 2,
                'name' => 'Bridal Makeup',
                'description' => 'Full glam makeup',
                'duration' => 90,
                'price' => 120,
                'category_id' => 3,
                'gender_category' => 'female',
                'image' => 'https://images.unsplash.com/photo-1519419161489-e2c8a87b2f4f?w=400'
            ],
            [
                'id' => 3,
                'name' => 'Men Beard Trim',
                'description' => 'Beard shaping & grooming',
                'duration' => 30,
                'price' => 35,
                'category_id' => 4,
                'gender_category' => 'male',
                'image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=400'
            ]
        ];
    }

    echo json_encode($services);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
