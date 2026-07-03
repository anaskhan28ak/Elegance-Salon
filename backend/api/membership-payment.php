<?php
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/membership_helper.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please login to apply for membership.']);
    exit();
}

try {
    $pdo = (new Database())->getConnection();
    membership_ensure_schema($pdo);

    $planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
    $paymentMethod = trim($_POST['payment_method'] ?? 'cash');

    if (!$planId) {
        http_response_code(422);
        echo json_encode(['error' => 'Please select a membership plan.']);
        exit();
    }

    $stmt = $pdo->prepare('SELECT * FROM membership_plans WHERE id = ? AND is_active = 1');
    $stmt->execute([$planId]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$plan) {
        http_response_code(404);
        echo json_encode(['error' => 'Membership plan not found.']);
        exit();
    }

    $userId = (int) $_SESSION['user_id'];

    $active = get_user_membership($pdo, $userId);
    if ($active && (int) $active['plan_id'] === $planId) {
        echo json_encode([
            'success' => false,
            'error' => 'You already have an active ' . $active['plan_name'] . ' membership.',
        ]);
        exit();
    }

    $pending = get_user_pending_membership($pdo, $userId);
    if ($pending) {
        echo json_encode([
            'success' => false,
            'error' => 'You already have a pending application for ' . $pending['plan_name'] . '. Please wait for admin approval.',
            'pending' => true,
        ]);
        exit();
    }

    $stmt = $pdo->prepare("
        INSERT INTO user_memberships (user_id, plan_id, start_date, end_date, payment_method, payment_status, status)
        VALUES (?, ?, NULL, NULL, ?, 'pending', 'pending')
    ");
    $stmt->execute([$userId, $planId, $paymentMethod]);

    echo json_encode([
        'success' => true,
        'application_id' => (int) $pdo->lastInsertId(),
        'plan_name' => $plan['name'],
        'message' => 'Your membership application for ' . $plan['name'] . ' has been submitted successfully. Admin will review and activate your membership soon.',
    ]);
} catch (Exception $e) {
    error_log('Membership application failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not submit application. Please try again.']);
}
