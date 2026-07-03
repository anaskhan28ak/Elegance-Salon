<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();
$pdo->exec("ALTER TABLE team ADD COLUMN IF NOT EXISTS salary DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER experience_years");
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? 'save';
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

        if ($action === 'fire' && $userId) {
            $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            $stmt->execute([$userId]);
            $message = 'Staff member deactivated.';
        } else {
            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $role = in_array($_POST['role'] ?? 'stylist', ['stylist','receptionist'], true) ? $_POST['role'] : 'stylist';

            if ($userId) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
                $stmt->execute([$email, $userId]);
                if ($stmt->fetch()) {
                    throw new Exception('This email is already used by another user.');
                }
                $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, role=?, is_active=? WHERE id=?");
                $stmt->execute([$name, $email, $phone, $role, isset($_POST['is_active']) ? 1 : 0, $userId]);
            } else {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $existingId = $stmt->fetchColumn();

                if ($existingId) {
                    $userId = (int)$existingId;
                    $stmt = $pdo->prepare("UPDATE users SET full_name=?, phone=?, role=?, gender=?, is_active=1 WHERE id=?");
                    $stmt->execute([$name, $phone, $role, $_POST['gender'] ?? 'female', $userId]);
                } else {
                    $password = password_hash($_POST['password'] ?: 'password', PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, role, gender, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                    $stmt->execute([$name, $email, $phone, $password, $role, $_POST['gender'] ?? 'female']);
                    $userId = (int)$pdo->lastInsertId();
                }
            }

            $stmt = $pdo->prepare("SELECT id FROM team WHERE user_id = ?");
            $stmt->execute([$userId]);
            $teamId = $stmt->fetchColumn();
            $teamData = [
                trim($_POST['specialization'] ?? ''),
                (int)($_POST['experience_years'] ?? 0),
                (float)($_POST['salary'] ?? 0),
                (float)($_POST['commission_rate'] ?? 0),
                $_POST['shift_start'] ?: '09:00',
                $_POST['shift_end'] ?: '18:00',
                $userId
            ];

            if ($teamId) {
                $stmt = $pdo->prepare("UPDATE team SET specialization=?, experience_years=?, salary=?, commission_rate=?, shift_start=?, shift_end=? WHERE user_id=?");
                $stmt->execute($teamData);
            } else {
                $stmt = $pdo->prepare("INSERT INTO team (specialization, experience_years, salary, commission_rate, shift_start, shift_end, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute($teamData);
            }
            $message = 'Staff saved successfully.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$editUser = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$edit = null;
if ($editUser) {
    $stmt = $pdo->prepare("SELECT u.*, t.specialization, t.experience_years, t.salary, t.commission_rate, t.shift_start, t.shift_end FROM users u LEFT JOIN team t ON u.id=t.user_id WHERE u.id=?");
    $stmt->execute([$editUser]);
    $edit = $stmt->fetch();
}
$staff = $pdo->query("SELECT u.*, t.specialization, t.experience_years, t.salary, t.commission_rate, t.shift_start, t.shift_end FROM users u LEFT JOIN team t ON u.id = t.user_id WHERE u.role IN ('stylist','receptionist') ORDER BY u.is_active DESC, u.full_name")->fetchAll();
?>
<div class="top-bar">
    <div class="page-title">
        <h4>Manage Staff</h4>
        <small>Hire, fire, update salary, commission, shifts, and roles</small>
    </div>
    <a href="staff.php" class="btn btn-pink btn-sm">Hire Staff</a>
</div>
<?php if($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-custom">
            <div class="card-header"><?= $edit ? 'Edit Staff' : 'Hire Staff' ?></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($edit['id'] ?? '') ?>">
                    <label class="form-label">Full Name</label>
                    <input name="full_name" class="form-control mb-2" placeholder="Full Name" value="<?= htmlspecialchars($edit['full_name'] ?? '') ?>" required>
                    <label class="form-label">Email</label>
                    <input name="email" type="email" class="form-control mb-2" placeholder="Email" value="<?= htmlspecialchars($edit['email'] ?? '') ?>" required>
                    <label class="form-label">Phone</label>
                    <input name="phone" class="form-control mb-2" placeholder="Phone" value="<?= htmlspecialchars($edit['phone'] ?? '') ?>">
                    <?php if(!$edit): ?><label class="form-label">Password</label><input name="password" type="password" class="form-control mb-2" placeholder="Password default: password"><?php endif; ?>
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select mb-2">
                        <option value="stylist" <?= ($edit['role'] ?? '') === 'stylist' ? 'selected' : '' ?>>Stylist</option>
                        <option value="receptionist" <?= ($edit['role'] ?? '') === 'receptionist' ? 'selected' : '' ?>>Receptionist</option>
                    </select>
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-select mb-2">
                        <option value="female" <?= ($edit['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                        <option value="male" <?= ($edit['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                    </select>
                    <label class="form-label">Specialization</label>
                    <input name="specialization" class="form-control mb-2" placeholder="Specialization" value="<?= htmlspecialchars($edit['specialization'] ?? '') ?>">
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Experience Years</label>
                            <input name="experience_years" type="number" class="form-control mb-2" placeholder="Years" value="<?= htmlspecialchars($edit['experience_years'] ?? 0) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Commission (%)</label>
                            <input name="commission_rate" type="number" step="0.01" class="form-control mb-2" placeholder="Commission %" value="<?= htmlspecialchars($edit['commission_rate'] ?? 0) ?>">
                        </div>
                    </div>
                    <label class="form-label">Salary (Rs.)</label>
                    <input name="salary" type="number" step="0.01" class="form-control mb-2" placeholder="Salary" value="<?= htmlspecialchars($edit['salary'] ?? 0) ?>">
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Shift Start</label>
                            <input name="shift_start" type="time" class="form-control mb-2" value="<?= htmlspecialchars($edit['shift_start'] ?? '09:00') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Shift End</label>
                            <input name="shift_end" type="time" class="form-control mb-2" value="<?= htmlspecialchars($edit['shift_end'] ?? '18:00') ?>">
                        </div>
                    </div>
                    <label class="form-check mb-3"><input type="checkbox" name="is_active" class="form-check-input" <?= ($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label>
                    <button class="btn btn-pink w-100">Save Staff</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-body p-0">
                <table class="table-custom">
                    <thead><tr><th>Name</th><th>Role</th><th>Specialization</th><th>Salary</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach($staff as $s): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($s['full_name']) ?></strong><div class="small text-muted"><?= htmlspecialchars($s['email']) ?></div></td>
                            <td><?= ucfirst($s['role']) ?></td>
                            <td><?= htmlspecialchars($s['specialization'] ?? '-') ?></td>
                            <td>Rs. <?= number_format($s['salary'] ?? 0, 2) ?></td>
                            <td><span class="badge bg-<?= $s['is_active'] ? 'success' : 'secondary' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td class="d-flex gap-1">
                                <a href="?edit=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" onsubmit="return confirm('Deactivate this staff member?')">
                                    <input type="hidden" name="action" value="fire"><input type="hidden" name="user_id" value="<?= $s['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-person-x"></i></button>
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
