<?php

function membership_ensure_schema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_memberships (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            plan_id INT UNSIGNED NOT NULL,
            start_date DATE NULL,
            end_date DATE NULL,
            payment_method VARCHAR(40) DEFAULT 'cash',
            payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
            status ENUM('pending','active','rejected','expired','cancelled') DEFAULT 'pending',
            admin_note VARCHAR(255) NULL,
            approved_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");

    $statements = [
        "ALTER TABLE user_memberships MODIFY start_date DATE NULL",
        "ALTER TABLE user_memberships MODIFY end_date DATE NULL",
        "ALTER TABLE user_memberships MODIFY status ENUM('pending','active','rejected','expired','cancelled') DEFAULT 'pending'",
        "ALTER TABLE user_memberships ADD COLUMN IF NOT EXISTS payment_method VARCHAR(40) DEFAULT 'cash'",
        "ALTER TABLE user_memberships ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') DEFAULT 'pending'",
        "ALTER TABLE user_memberships ADD COLUMN IF NOT EXISTS admin_note VARCHAR(255) NULL",
        "ALTER TABLE user_memberships ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL",
        "ALTER TABLE user_memberships ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        "ALTER TABLE membership_plans ADD COLUMN IF NOT EXISTS features LONGTEXT NULL",
        "ALTER TABLE membership_plans ADD COLUMN IF NOT EXISTS benefits TEXT NULL",
        "ALTER TABLE membership_plans ADD COLUMN IF NOT EXISTS discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00",
        "ALTER TABLE membership_plans ADD COLUMN IF NOT EXISTS offer_title VARCHAR(160) NULL",
        "ALTER TABLE membership_plans ADD COLUMN IF NOT EXISTS offer_valid_until DATE NULL",
        "UPDATE membership_plans SET features = benefits WHERE (features IS NULL OR features = '') AND benefits IS NOT NULL AND benefits != ''",
        "UPDATE membership_plans SET benefits = features WHERE (benefits IS NULL OR benefits = '') AND features IS NOT NULL AND features != ''",
    ];

    foreach ($statements as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Exception $e) {
            error_log('Membership schema update failed: ' . $e->getMessage());
        }
    }
}

function membership_normalize_tier(string $planName): string
{
    $name = strtolower(trim($planName));
    if (str_contains($name, 'platinum')) {
        return 'platinum';
    }
    if (str_contains($name, 'gold')) {
        return 'gold';
    }
    if (str_contains($name, 'silver')) {
        return 'silver';
    }
    if (str_contains($name, 'bridal')) {
        return 'gold';
    }
    return 'free';
}

function get_user_membership(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare("
        SELECT um.id AS membership_id, um.plan_id, um.start_date, um.end_date, um.status,
               um.payment_status, mp.name AS plan_name,
               COALESCE(NULLIF(mp.features, ''), NULLIF(mp.benefits, '')) AS benefits,
               mp.discount_percent
        FROM user_memberships um
        JOIN membership_plans mp ON um.plan_id = mp.id
        WHERE um.user_id = ?
          AND um.status = 'active'
          AND um.payment_status = 'paid'
          AND um.end_date >= CURDATE()
        ORDER BY um.end_date DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row['tier'] = membership_normalize_tier($row['plan_name']);
    return $row;
}

function get_user_pending_membership(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare("
        SELECT um.id AS application_id, um.plan_id, um.payment_method, um.created_at,
               mp.name AS plan_name, mp.price
        FROM user_memberships um
        JOIN membership_plans mp ON um.plan_id = mp.id
        WHERE um.user_id = ? AND um.status = 'pending'
        ORDER BY um.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $row['tier'] = membership_normalize_tier($row['plan_name']);
    }
    return $row ?: null;
}

function user_is_platinum(PDO $pdo, int $userId, ?string $role = null): bool
{
    if ($role === 'admin') {
        return true;
    }
    $membership = get_user_membership($pdo, $userId);
    return $membership && $membership['tier'] === 'platinum';
}

function user_has_dashboard_access(PDO $pdo, int $userId, ?string $role = null): bool
{
    if ($role === 'admin') {
        return true;
    }
    $membership = get_user_membership($pdo, $userId);
    if (!$membership) {
        return false;
    }
    return in_array($membership['tier'], ['gold', 'platinum'], true);
}

function membership_tier_benefits(string $tier): array
{
    return match ($tier) {
        'platinum' => ['10% discount', 'Priority booking', 'Customer dashboard', 'AI Try-On hairstyle preview', 'VIP stylists'],
        'gold' => ['15% discount', 'Priority booking', 'Customer dashboard', 'Two free services/month'],
        'silver' => ['10% off services', 'Priority booking', 'One free haircut/month'],
        default => [],
    };
}

function ai_feature_enabled(PDO $pdo): bool
{
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'ai_enabled' LIMIT 1");
        $stmt->execute();
        $value = $stmt->fetchColumn();
        return $value === null || $value === '1' || strtolower((string) $value) === 'true';
    } catch (Exception $e) {
        return true;
    }
}

function approve_membership_application(PDO $pdo, int $applicationId, ?string $adminNote = null): bool
{
    $stmt = $pdo->prepare("
        SELECT um.*, mp.duration_months
        FROM user_memberships um
        JOIN membership_plans mp ON um.plan_id = mp.id
        WHERE um.id = ? AND um.status = 'pending'
        LIMIT 1
    ");
    $stmt->execute([$applicationId]);
    $app = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$app) {
        return false;
    }

    $start = date('Y-m-d');
    $end = date('Y-m-d', strtotime('+' . (int) $app['duration_months'] . ' months'));

    $pdo->beginTransaction();
    try {
        $pdo->prepare("
            UPDATE user_memberships SET status = 'expired'
            WHERE user_id = ? AND status = 'active' AND id != ?
        ")->execute([$app['user_id'], $applicationId]);

        $pdo->prepare("
            UPDATE user_memberships
            SET status = 'active', payment_status = 'paid',
                start_date = ?, end_date = ?,
                admin_note = ?, approved_at = NOW()
            WHERE id = ?
        ")->execute([$start, $end, $adminNote, $applicationId]);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reject_membership_application(PDO $pdo, int $applicationId, ?string $adminNote = null): bool
{
    $stmt = $pdo->prepare("
        UPDATE user_memberships
        SET status = 'rejected', admin_note = ?
        WHERE id = ? AND status = 'pending'
    ");
    return $stmt->execute([$adminNote, $applicationId]);
}
