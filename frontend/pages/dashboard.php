<?php
require_once 'theme-helper.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
if (($_SESSION['user_role'] ?? '') === 'admin') {
    header('Location: ../admin/index.php');
    exit();
}
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/includes/membership_helper.php';
$pdo = (new Database())->getConnection();
membership_ensure_schema($pdo);

if (!user_has_dashboard_access($pdo, (int) $_SESSION['user_id'], $_SESSION['user_role'] ?? 'user')) {
    $_SESSION['membership_notice'] = 'Customer dashboard is available for active Gold and Platinum members after admin approval.';
    header('Location: membership.php');
    exit();
}
?>
<!DOCTYPE html>