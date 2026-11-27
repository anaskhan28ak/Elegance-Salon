<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($action === 'delete' && $id) {
        $stmt = $pdo->prepare("DELETE FROM inventory WHERE id = ?");
        $stmt->execute([$id]);
    } else {
        $data = [
            trim($_POST['product_name'] ?? ''),
            trim($_POST['category'] ?? ''),
            (int)($_POST['quantity'] ?? 0),
            (int)($_POST['low_stock_threshold'] ?? 5),
            (float)($_POST['unit_price'] ?? 0),
            trim($_POST['supplier'] ?? ''),
            $_POST['last_restocked'] ?: null,
        ];

        if ($id) {
            $stmt = $pdo->prepare("UPDATE inventory SET product_name=?, category=?, quantity=?, low_stock_threshold=?, unit_price=?, supplier=?, last_restocked=? WHERE id=?");
            $stmt->execute(array_merge($data, [$id]));
        } else {
            $stmt = $pdo->prepare("INSERT INTO inventory (product_name, category, quantity, low_stock_threshold, unit_price, supplier, last_restocked) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute($data);
        }
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$edit = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM inventory WHERE id = ?");
    $stmt->execute([$editId]);
    $edit = $stmt->fetch();
}
$items = $pdo->query("SELECT * FROM inventory ORDER BY quantity ASC")->fetchAll();
?>
<div class="top-bar">
    <div class="page-title">
        <h4><i class="bi bi-box"></i> Inventory</h4>
        <small>Track stock, suppliers, prices, and low-stock alerts</small>
    </div>
    <a href="inventory.php" class="btn btn-pink btn-sm">New Item</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-custom">
            <div class="card-header"><?= $edit ? 'Edit Item' : 'Add Item' ?></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id'] ?? '') ?>">
                    <label class="form-label">Product Name</label>
                    <input name="product_name" class="form-control mb-2" placeholder="Product Name" value="<?= htmlspecialchars($edit['product_name'] ?? '') ?>" required>
                    <label class="form-label">Category</label>
                    <input name="category" class="form-control mb-2" placeholder="Category" value="<?= htmlspecialchars($edit['category'] ?? '') ?>">
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Quantity</label>
                            <input name="quantity" type="number" class="form-control mb-2" placeholder="Qty" value="<?= htmlspecialchars($edit['quantity'] ?? 0) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Low Stock Alert At</label>
                            <input name="low_stock_threshold" type="number" class="form-control mb-2" placeholder="Low At" value="<?= htmlspecialchars($edit['low_stock_threshold'] ?? 5) ?>">
                        </div>
                    </div>
                    <label class="form-label">Unit Price (Rs.)</label>
                    <input name="unit_price" type="number" step="0.01" class="form-control mb-2" placeholder="Unit Price" value="<?= htmlspecialchars($edit['unit_price'] ?? 0) ?>">
                    <label class="form-label">Supplier</label>
                    <input name="supplier" class="form-control mb-2" placeholder="Supplier" value="<?= htmlspecialchars($edit['supplier'] ?? '') ?>">
                    <label class="form-label">Last Restocked</label>
                    <input name="last_restocked" type="date" class="form-control mb-3" value="<?= htmlspecialchars($edit['last_restocked'] ?? '') ?>">
                    <button class="btn btn-pink w-100">Save Item</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-custom">
            <div class="card-body p-0">
                <div class="table-responsive-custom">
                    <table class="table-custom">
                        <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Supplier</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach($items as $item): $isLow = $item['quantity'] <= $item['low_stock_threshold']; ?>
                            <tr class="<?= $isLow ? 'table-danger' : '' ?>">
                                <td><strong><?= htmlspecialchars($item['product_name']) ?></strong><div class="small text-muted"><?= htmlspecialchars($item['category'] ?? '-') ?></div></td>
                                <td><?= (int)$item['quantity'] ?></td>
                                <td>Rs. <?= number_format($item['unit_price'] ?? 0, 2) ?></td>
                                <td><?= htmlspecialchars($item['supplier'] ?? '-') ?></td>
                                <td><span class="badge bg-<?= $isLow ? 'danger' : 'success' ?>"><?= $isLow ? 'Low' : 'In Stock' ?></span></td>
                                <td class="d-flex gap-1">
                                    <a href="?edit=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" onsubmit="return confirm('Delete this item?')">
                                        <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $item['id'] ?>">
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
</div>

<?php include 'footer.php'; ?>
