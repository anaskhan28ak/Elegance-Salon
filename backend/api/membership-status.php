<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/membership_helper.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'logged_in' => false,
        'tier' => 'free',
        'is_platinum' => false,
        'can_use_ai' => false,
        'has_dashboard' => false,
    ]);
    exit;
}

$pdo = (new Database())->getConnection();
membership_ensure_schema($pdo);
$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['user_role'] ?? 'user';

$membership = get_user_membership($pdo, $userId);
$pending = get_user_pending_membership($pdo, $userId);
$tier = $membership['tier'] ?? 'free';
$isPlatinum = user_is_platinum($pdo, $userId, $role);
$hasDashboard = user_has_dashboard_access($pdo, $userId, $role);
$aiEnabled = ai_feature_enabled($pdo);

echo json_encode([
    'logged_in' => true,
    'tier' => $tier,
    'plan_name' => $membership['plan_name'] ?? null,
    'end_date' => $membership['end_date'] ?? null,
    'is_platinum' => $isPlatinum,
    'has_dashboard' => $hasDashboard,
    'can_use_ai' => $aiEnabled && $isPlatinum,
    'ai_enabled' => $aiEnabled,
    'pending_application' => $pending,
    'benefits' => $membership ? membership_tier_benefits($tier) : [],
    'user_name' => $_SESSION['user_name'] ?? '',
]);
