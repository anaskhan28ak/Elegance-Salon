<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL,
            phone VARCHAR(40) NULL,
            subject VARCHAR(200) NULL,
            message TEXT NOT NULL,
            preferred_contact VARCHAR(40) NULL,
            status ENUM('new','read','replied','closed') DEFAULT 'new',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $name = trim($_POST['full_name'] ?? $_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $preferred = trim($_POST['preferred_contact'] ?? '');

    if ($name === '' || $phone === '' || $email === '' || $subject === '' || $message === '') {
        http_response_code(422);
        echo json_encode(['error' => 'Please fill all required fields.']);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO contact_messages (name, phone, email, subject, message, preferred_contact) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $phone, $email, $subject, $message, $preferred]);
    echo json_encode(['success' => true, 'message' => 'Message sent successfully.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
