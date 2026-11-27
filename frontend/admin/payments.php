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
            $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Payment deleted.';
        } else {
            $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
            $amount = (float)($_POST['amount'] ?? 0);
            $method = in_array($_POST['payment_method'] ?? 'cash', ['cash','card','online'], true) ? $_POST['payment_method'] : 'cash';
            $status = in_array($_POST['payment_status'] ?? 'unpaid', ['paid','unpaid','partial'], true) ? $_POST['payment_status'] : 'unpaid';
            $invoice = trim($_POST['invoice_number'] ?? '') ?: ('INV-' . date('YmdHis'));

            if ($id) {
                $stmt = $pdo->prepare("UPDATE payments SET user_id=?, invoice_number=?, amount=?, total_amount=?, payment_method=?, payment_status=? WHERE id=?");
                $stmt->execute([$userId, $invoice, $amount, $amount, $method, $status, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO payments (user_id, invoice_number, amount, total_amount, payment_method, payment_status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $invoice, $amount, $amount, $method, $status]);
            }
            $message = 'Payment saved.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$edit = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$editId]);
    $edit = $stmt->fetch();
}
$users = $pdo->query("SELECT id, full_name, email FROM users ORDER BY full_name")->fetchAll();
$payments = $pdo->query("SELECT p.*, u.full_name as user FROM payments p JOIN users u ON p.user_id = u.id ORDER BY p.id DESC")->fetchAll();
?>
<div class="top-bar">
    <div class="page-title">
        <h4>Manage Payments</h4>
        <small>Create, edit, delete, and update payment status</small>
    </div>
    <a href="payments.php" class="btn btn-pink btn-sm">New Payment</a>
</div>
<?php if($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-custom">
            <div class="card-header"><?= $edit ? 'Edit Payment' : 'Add Payment' ?></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id'] ?? '') ?>">
                    <label class="form-label">Customer/User</label>
                    <select name="user_id" class="form-select mb-2" required>
                        <option value="">Select User</option>
                        <?php foreach($users as $u): ?><option value="<?= $u['id'] ?>" <?= (string)($edit['user_id'] ?? '') === (string)$u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['full_name']) ?> - <?= htmlspecialchars($u['email']) ?></option><?php endforeach; ?>
                    </select>
                    <label class="form-label">Invoice Number</label>
                    <input name="invoice_number" class="form-control mb-2" placeholder="Invoice Number" value="<?= htmlspecialchars($edit['invoice_number'] ?? '') ?>">
                    <label class="form-label">Amount (Rs.)</label>
                    <input name="amount" type="number" step="0.01" class="form-control mb-2" placeholder="Amount" value="<?= htmlspecialchars($edit['amount'] ?? '') ?>" required>
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method" class="form-select mb-2">
                        <?php foreach(['cash','card','online'] as $m): ?><option value="<?= $m ?>" <?= ($edit['payment_method'] ?? '') === $m ? 'selected' : '' ?>><?= ucfirst($m) ?></option><?php endforeach; ?>
                    </select>
                    <label class="form-label">Payment Status</label>
                    <select name="payment_status" class="form-select mb-3">
                        <?php foreach(['unpaid','partial','paid'] as $s): ?><option value="<?= $s ?>" <?= ($edit['payment_status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-pink w-100">Save Payment</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-body p-0">
                <table class="table-custom">
                    <thead><tr><th>Invoice</th><th>User</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach($payments as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['invoice_number']) ?></strong><div class="small text-muted"><?= ucfirst($p['payment_method']) ?></div></td>
                        <td><?= htmlspecialchars($p['user']) ?></td>
                        <td>Rs. <?= number_format($p['amount'], 2) ?></td>
                        <td><span class="badge-status <?= $p['payment_status'] ?>"><?= ucfirst($p['payment_status']) ?></span></td>
                        <td><?= date('M d, Y', strtotime($p['payment_date'] ?? $p['created_at'])) ?></td>
                        <td class="d-flex gap-1">
                            <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <form method="POST" onsubmit="return confirm('Delete this payment?')">
                                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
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
