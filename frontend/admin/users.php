<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? 'save';
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($action === 'delete' && $id) {
            $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'User deactivated.';
        } else {
            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $gender = in_array($_POST['gender'] ?? 'female', ['male','female','other'], true) ? $_POST['gender'] : 'female';
            $role = in_array($_POST['role'] ?? 'customer', ['admin','receptionist','stylist','customer'], true) ? $_POST['role'] : 'customer';
            $active = isset($_POST['is_active']) ? 1 : 0;

            if ($id) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
                $stmt->execute([$email, $id]);
                if ($stmt->fetch()) throw new Exception('Email already used by another user.');

                $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, gender=?, role=?, is_active=? WHERE id=?");
                $stmt->execute([$name, $email, $phone, $gender, $role, $active, $id]);

                if (!empty($_POST['password'])) {
                    $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $id]);
                }
            } else {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) throw new Exception('Email already exists.');

                $password = password_hash($_POST['password'] ?: 'password', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, phone, gender, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $password, $phone, $gender, $role, $active]);
            }
            $message = 'User saved successfully.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$edit = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$editId]);
    $edit = $stmt->fetch();
}
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
?>
<div class="top-bar">
    <div class="page-title">
        <h4>Manage Users</h4>
        <small>Admin has full access to create, edit, deactivate, and reset passwords</small>
    </div>
    <a href="users.php" class="btn btn-pink btn-sm">New User</a>
</div>
<?php if($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-custom">
            <div class="card-header"><?= $edit ? 'Edit User' : 'Add User' ?></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id'] ?? '') ?>">
                    <input name="full_name" class="form-control mb-2" placeholder="Full Name" value="<?= htmlspecialchars($edit['full_name'] ?? '') ?>" required>
                    <input name="email" type="email" class="form-control mb-2" placeholder="Email" value="<?= htmlspecialchars($edit['email'] ?? '') ?>" required>
                    <input name="phone" class="form-control mb-2" placeholder="Phone" value="<?= htmlspecialchars($edit['phone'] ?? '') ?>">
                    <input name="password" type="password" class="form-control mb-2" placeholder="<?= $edit ? 'New Password (optional)' : 'Password default: password' ?>">
                    <select name="gender" class="form-select mb-2">
                        <?php foreach(['female','male','other'] as $g): ?><option value="<?= $g ?>" <?= ($edit['gender'] ?? '') === $g ? 'selected' : '' ?>><?= ucfirst($g) ?></option><?php endforeach; ?>
                    </select>
                    <select name="role" class="form-select mb-2">
                        <?php foreach(['customer','stylist','receptionist','admin'] as $r): ?><option value="<?= $r ?>" <?= ($edit['role'] ?? '') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
                    </select>
                    <label class="form-check mb-3"><input type="checkbox" name="is_active" class="form-check-input" <?= ($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label>
                    <button class="btn btn-pink w-100">Save User</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-body p-0">
                <table class="table-custom">
                    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach($users as $u): ?>
                    <tr>
                        <td>#<?= $u['id'] ?></td>
                        <td><strong><?= htmlspecialchars($u['full_name']) ?></strong><div class="small text-muted"><?= htmlspecialchars($u['phone'] ?? '-') ?></div></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= ucfirst($u['role'] ?? 'customer') ?></td>
                        <td><span class="badge bg-<?= $u['is_active'] ? 'success' : 'secondary' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                        <td class="d-flex gap-1">
                            <a href="?edit=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <form method="POST" onsubmit="return confirm('Deactivate this user?')">
                                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>">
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
