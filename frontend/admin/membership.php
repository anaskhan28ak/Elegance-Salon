<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/includes/membership_helper.php';
$pdo = (new Database())->getConnection();
membership_ensure_schema($pdo);

$pdo->exec("ALTER TABLE membership_plans ADD COLUMN IF NOT EXISTS offer_title VARCHAR(160) NULL");
$pdo->exec("ALTER TABLE membership_plans ADD COLUMN IF NOT EXISTS offer_valid_until DATE NULL");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($action === 'approve_app' && $id) {
        approve_membership_application($pdo, $id, trim($_POST['admin_note'] ?? '') ?: null);
        echo '<div class="alert alert-success">Membership application approved and activated.</div>';
    } elseif ($action === 'reject_app' && $id) {
        reject_membership_application($pdo, $id, trim($_POST['admin_note'] ?? '') ?: null);
        echo '<div class="alert alert-warning">Membership application rejected.</div>';
    } elseif ($action === 'delete' && $id) {
        $stmt = $pdo->prepare("UPDATE membership_plans SET is_active = 0 WHERE id = ?");
        $stmt->execute([$id]);
    } else {
        $features = trim($_POST['features'] ?? '');
        $data = [
            trim($_POST['name'] ?? ''),
            trim($_POST['description'] ?? ''),
            (float)($_POST['price'] ?? 0),
            (int)($_POST['duration_months'] ?? 1),
            $features,
            $features,
            (float)($_POST['discount_percent'] ?? 0),
            trim($_POST['offer_title'] ?? ''),
            $_POST['offer_valid_until'] ?: null,
            isset($_POST['is_active']) ? 1 : 0,
        ];

        if ($id) {
            $stmt = $pdo->prepare("UPDATE membership_plans SET name=?, description=?, price=?, duration_months=?, features=?, benefits=?, discount_percent=?, offer_title=?, offer_valid_until=?, is_active=? WHERE id=?");
            $stmt->execute([...$data, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO membership_plans (name, description, price, duration_months, features, benefits, discount_percent, offer_title, offer_valid_until, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute($data);
        }
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$edit = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM membership_plans WHERE id = ?");
    $stmt->execute([$editId]);
    $edit = $stmt->fetch();
}

$plans = $pdo->query("SELECT * FROM membership_plans ORDER BY is_active DESC, id DESC")->fetchAll();

$applications = $pdo->query("
    SELECT um.id, um.user_id, um.payment_method, um.payment_status, um.status,
           um.created_at, um.admin_note,
           u.full_name, u.email, u.phone,
           mp.name AS plan_name, mp.price, mp.duration_months
    FROM user_memberships um
    JOIN users u ON um.user_id = u.id
    JOIN membership_plans mp ON um.plan_id = mp.id
    WHERE um.status = 'pending'
    ORDER BY um.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$activeMembers = $pdo->query("
    SELECT um.id, um.start_date, um.end_date, um.payment_method,
           u.full_name, u.email, mp.name AS plan_name
    FROM user_memberships um
    JOIN users u ON um.user_id = u.id
    JOIN membership_plans mp ON um.plan_id = mp.id
    WHERE um.status = 'active'
    ORDER BY um.end_date DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

$pendingCount = count($applications);
?>
<div class="top-bar">
    <div class="page-title">
        <h4>Membership Management</h4>
        <small>Manage plans and review membership applications</small>
    </div>
    <a href="membership.php" class="btn btn-pink btn-sm">New Plan</a>
</div>

<?php if ($pendingCount > 0): ?>
<div class="card-custom mb-4 border-warning">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-inbox-fill text-warning"></i> Pending Applications</span>
        <span class="badge bg-warning text-dark"><?= $pendingCount ?> waiting</span>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table-custom mb-0">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Plan</th>
                    <th>Payment</th>
                    <th>Applied</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($applications as $app): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($app['full_name']) ?></strong><br>
                        <small class="text-muted"><?= htmlspecialchars($app['email']) ?></small><br>
                        <small class="text-muted"><?= htmlspecialchars($app['phone'] ?? '-') ?></small>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($app['plan_name']) ?></strong><br>
                        <small>Rs. <?= number_format($app['price'], 0) ?> / <?= (int)$app['duration_months'] ?> mo</small>
                    </td>
                    <td><?= htmlspecialchars(ucfirst($app['payment_method'])) ?></td>
                    <td><small><?= htmlspecialchars($app['created_at']) ?></small></td>
                    <td class="d-flex gap-1 flex-wrap">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="approve_app">
                            <input type="hidden" name="id" value="<?= (int)$app['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Approve and activate this membership?')">
                                <i class="bi bi-check-lg"></i> Approve
                            </button>
                        </form>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="reject_app">
                            <input type="hidden" name="id" value="<?= (int)$app['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reject this application?')">
                                <i class="bi bi-x-lg"></i> Reject
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="alert alert-light border mb-4"><i class="bi bi-check-circle text-success"></i> No pending membership applications.</div>
<?php endif; ?>

<div class="card-custom mb-4">
    <div class="card-header">Active Members (Recent)</div>
    <div class="card-body p-0 table-responsive">
        <?php if (!$activeMembers): ?>
            <p class="p-3 text-muted mb-0">No active memberships yet.</p>
        <?php else: ?>
        <table class="table-custom mb-0">
            <thead><tr><th>Member</th><th>Plan</th><th>Valid Until</th><th>Payment</th></tr></thead>
            <tbody>
            <?php foreach ($activeMembers as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['full_name']) ?><br><small class="text-muted"><?= htmlspecialchars($m['email']) ?></small></td>
                    <td><?= htmlspecialchars($m['plan_name']) ?></td>
                    <td><?= htmlspecialchars($m['end_date']) ?></td>
                    <td><?= htmlspecialchars(ucfirst($m['payment_method'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-custom">
            <div class="card-header"><?= $edit ? 'Edit Plan' : 'Add Plan' ?></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id'] ?? '') ?>">
                    <label class="form-label">Plan Name</label>
                    <input name="name" class="form-control mb-2" placeholder="Plan Name" value="<?= htmlspecialchars($edit['name'] ?? '') ?>" required>
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control mb-2" placeholder="Description"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Price (Rs.)</label>
                            <input name="price" type="number" step="0.01" class="form-control mb-2" placeholder="Price" value="<?= htmlspecialchars($edit['price'] ?? '') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Duration (Months)</label>
                            <input name="duration_months" type="number" class="form-control mb-2" placeholder="Months" value="<?= htmlspecialchars($edit['duration_months'] ?? 1) ?>">
                        </div>
                    </div>
                    <label class="form-label">Features</label>
                    <textarea name="features" class="form-control mb-2" placeholder="Features (comma separated)"><?= htmlspecialchars($edit['features'] ?? $edit['benefits'] ?? '') ?></textarea>
                    <label class="form-label">Discount (%)</label>
                    <input name="discount_percent" type="number" step="0.01" class="form-control mb-2" placeholder="Discount %" value="<?= htmlspecialchars($edit['discount_percent'] ?? 0) ?>">
                    <label class="form-label">Offer Title</label>
                    <input name="offer_title" class="form-control mb-2" placeholder="Offer Title" value="<?= htmlspecialchars($edit['offer_title'] ?? '') ?>">
                    <label class="form-label">Offer Valid Until</label>
                    <input name="offer_valid_until" type="date" class="form-control mb-2" value="<?= htmlspecialchars($edit['offer_valid_until'] ?? '') ?>">
                    <label class="form-check mb-3"><input type="checkbox" name="is_active" class="form-check-input" <?= ($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label>
                    <button class="btn btn-pink w-100">Save Plan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-header">Membership Plans</div>
            <div class="card-body p-0">
                <table class="table-custom">
                    <thead><tr><th>Plan</th><th>Price</th><th>Discount</th><th>Offer</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach($plans as $plan): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($plan['name']) ?></strong><div class="small text-muted"><?= htmlspecialchars($plan['description'] ?? '') ?></div></td>
                            <td>Rs. <?= number_format($plan['price'], 2) ?></td>
                            <td><?= $plan['discount_percent'] ?>%</td>
                            <td><?= htmlspecialchars($plan['offer_title'] ?? '-') ?></td>
                            <td><span class="badge bg-<?= $plan['is_active'] ? 'success' : 'secondary' ?>"><?= $plan['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td class="d-flex gap-1">
                                <a href="?edit=<?= $plan['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" onsubmit="return confirm('Deactivate this plan?')">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $plan['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
