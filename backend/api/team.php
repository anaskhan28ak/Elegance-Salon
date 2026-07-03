<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
$pdo = (new Database())->getConnection();

$gender = $_GET['gender'] ?? 'all';

$query = "SELECT u.*, t.specialization, t.experience_years FROM users u JOIN team t ON u.id = t.user_id WHERE u.role = 'stylist' AND u.is_active = 1";
$params = [];

if ($gender === 'male') {
    $query .= " AND u.gender = 'male'";
} elseif ($gender === 'female') {
    $query .= " AND u.gender = 'female'";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>