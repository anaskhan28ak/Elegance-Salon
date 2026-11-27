<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/includes/membership_helper.php';
$pdo = (new Database())->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ai_enabled'])) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
        setting_key VARCHAR(80) PRIMARY KEY,
        setting_value TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    $stmt = $pdo->prepare('REPLACE INTO site_settings (setting_key, setting_value) VALUES (?, ?)');
    $stmt->execute(['ai_enabled', $_POST['ai_enabled'] === '1' ? '1' : '0']);
    if (!empty($_POST['openrouter_model'])) {
        $stmt->execute(['openrouter_model', trim($_POST['openrouter_model'])]);
    }
    echo '<div class="alert alert-success">AI settings updated.</div>';
}

$aiEnabled = ai_feature_enabled($pdo);
$model = Env::get('OPENROUTER_MODEL', 'google/gemini-3.1-flash-image');
$stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'openrouter_model' LIMIT 1");
$stmt->execute();
if ($row = $stmt->fetchColumn()) {
    $model = $row;
}

$stats = ['total' => 0, 'today' => 0, 'platinum_users' => 0];
try {
    $stats['total'] = (int) $pdo->query('SELECT COUNT(*) FROM ai_generations')->fetchColumn();
    $stats['today'] = (int) $pdo->query('SELECT COUNT(*) FROM ai_generations WHERE DATE(created_at) = CURDATE()')->fetchColumn();
    $stats['platinum_users'] = (int) $pdo->query("
        SELECT COUNT(DISTINCT um.user_id) FROM user_memberships um
        JOIN membership_plans mp ON um.plan_id = mp.id
        WHERE um.status = 'active' AND um.end_date >= CURDATE()
        AND LOWER(mp.name) LIKE '%platinum%'
    ")->fetchColumn();
} catch (Exception $e) {
    // tables may not exist
}

$generations = [];
try {
    $generations = $pdo->query("
        SELECT ag.*, u.full_name, u.email
        FROM ai_generations ag
        JOIN users u ON ag.user_id = u.id
        ORDER BY ag.created_at DESC
        LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $generations = [];
}
?>
<div class="top-bar">
    <div class="page-title">
        <h4><i class="bi bi-stars"></i> AI Studio</h4>
        <small>Manage AI Try-On generations and settings</small>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3"><div class="card-custom p-3"><h3><?= $stats['total'] ?></h3><small>Total Generations</small></div></div>
    <div class="col-md-3"><div class="card-custom p-3"><h3><?= $stats['today'] ?></h3><small>Today</small></div></div>
    <div class="col-md-3"><div class="card-custom p-3"><h3><?= $stats['platinum_users'] ?></h3><small>Platinum Members</small></div></div>
    <div class="col-md-3"><div class="card-custom p-3"><h3><?= $aiEnabled ? 'ON' : 'OFF' ?></h3><small>AI Feature</small></div></div>
</div>

<div class="card-custom mb-4">
    <div class="card-header">AI Settings</div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Enable AI Try-On</label>
                <select name="ai_enabled" class="form-select">
                    <option value="1" <?= $aiEnabled ? 'selected' : '' ?>>Enabled</option>
                    <option value="0" <?= !$aiEnabled ? 'selected' : '' ?>>Disabled</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">OpenRouter Model</label>
                <input name="openrouter_model" class="form-control" value="<?= htmlspecialchars($model) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-pink w-100" type="submit">Save</button>
            </div>
        </form>
        <p class="text-muted small mt-2">API key is configured in <code>.env</code> as <code>OPENROUTER_API_KEY</code></p>
    </div>
</div>

<div class="card-custom">
    <div class="card-header">Recent AI Generations</div>
    <div class="card-body table-responsive">
        <?php if (!$generations): ?>
            <p class="text-muted">No AI generations yet. Platinum members can generate from the Gallery page.</p>
        <?php else: ?>
        <table class="table table-sm align-middle">
            <thead><tr><th>User</th><th>Style</th><th>Original</th><th>Result</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($generations as $g): ?>
                <tr>
                    <td><?= htmlspecialchars($g['full_name']) ?><br><small class="text-muted"><?= htmlspecialchars($g['email']) ?></small></td>
                    <td><?= htmlspecialchars($g['style_name'] ?? '-') ?></td>
                    <td><img src="<?= htmlspecialchars($g['original_image']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;"></td>
                    <td><img src="<?= htmlspecialchars($g['generated_image']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;"></td>
                    <td><small><?= htmlspecialchars($g['created_at']) ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
