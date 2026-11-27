<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

function ensureServiceCatalogColumns($pdo) {
    $columns = [
        'staff_role' => "`staff_role` VARCHAR(120) NULL AFTER `gender_category`",
        'products_used' => "`products_used` TEXT NULL AFTER `staff_role`",
        'benefits' => "`benefits` TEXT NULL AFTER `products_used`",
        'image' => "`image` VARCHAR(500) NULL AFTER `benefits`",
    ];

    foreach ($columns as $column => $definition) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'services'
              AND COLUMN_NAME = ?
        ");
        $stmt->execute([$column]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `services` ADD COLUMN $definition");
        }
    }
}

ensureServiceCatalogColumns($pdo);

$name = $_POST['name'];
$description = $_POST['description'] ?? '';
$price = $_POST['price'];
$duration = $_POST['duration'];
$category = $_POST['category'] ?? '';
$gender_category = $_POST['gender_category'] ?? 'unisex';
$staff_role = $_POST['staff_role'] ?? '';
$products_used = $_POST['products_used'] ?? '';
$benefits = $_POST['benefits'] ?? '';
$image = $_POST['image'] ?? '';

$stmt = $pdo->prepare("
    INSERT INTO services
    (name, description, price, duration, category, gender_category, staff_role, products_used, benefits, image)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([$name, $description, $price, $duration, $category, $gender_category, $staff_role, $products_used, $benefits, $image]);

header("Location: services.php");
exit();
?>
