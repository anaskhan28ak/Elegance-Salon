<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS feedback_submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_name VARCHAR(120) NOT NULL,
            contact_info VARCHAR(160) NULL,
            service_id INT NULL,
            staff_id INT NULL,
            rating TINYINT NOT NULL,
            comments TEXT NOT NULL,
            visit_date DATE NULL,
            recommend ENUM('yes','no') NULL,
            status ENUM('new','approved','hidden') DEFAULT 'new',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $name = trim($_POST['customer_name'] ?? '');
    $contact = trim($_POST['contact_info'] ?? '');
    $serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT) ?: null;
    $staffId = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT) ?: null;
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $comments = trim($_POST['comments'] ?? '');
    $visitDate = $_POST['visit_date'] ?: null;
    $recommend = in_array($_POST['recommend'] ?? '', ['yes', 'no'], true) ? $_POST['recommend'] : null;

    if ($name === '' || !$serviceId || !$rating || $rating < 1 || $rating > 5 || $comments === '') {
        http_response_code(422);
        echo json_encode(['error' => 'Please complete the required feedback fields.']);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO feedback_submissions (customer_name, contact_info, service_id, staff_id, rating, comments, visit_date, recommend) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $contact, $serviceId, $staffId, $rating, $comments, $visitDate, $recommend]);
    echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
