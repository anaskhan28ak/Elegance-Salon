<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

function ensureServiceCatalogColumns($pdo) {
    $columns = [
        'staff_role' => "`staff_role` VARCHAR(120) NULL AFTER `gender_category`",
        'products_used' => "`products_used` TEXT NULL AFTER `staff_role`",
        'benefits' => "`benefits` TEXT NULL AFTER `products_used`",
        'image' => "`image` VARCHAR(500) NULL AFTER `benefits`",
    ];

    foreach ($columns as $column => $definition) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'services'
              AND COLUMN_NAME = ?
        ");
        $stmt->execute([$column]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `services` ADD COLUMN $definition");
        }
    }
}

ensureServiceCatalogColumns($pdo);

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
$stmt->execute([$id]);
$service = $stmt->fetch();

if(!$service) {
    header("Location: services.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $duration = $_POST['duration'];
    $category = $_POST['category'];
    $gender_category = $_POST['gender_category'];
    $staff_role = $_POST['staff_role'] ?? '';
    $products_used = $_POST['products_used'] ?? '';
    $benefits = $_POST['benefits'] ?? '';
    $image = $_POST['image'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $stmt = $pdo->prepare("
        UPDATE services
        SET name=?, description=?, price=?, duration=?, category=?, gender_category=?, staff_role=?, products_used=?, benefits=?, image=?, is_active=?
        WHERE id=?
    ");
    $stmt->execute([$name, $description, $price, $duration, $category, $gender_category, $staff_role, $products_used, $benefits, $image, $is_active, $id]);
    header("Location: services.php");
    exit();
}
?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<div class="top-bar">
    <div class="page-title">
        <h4>Edit Service</h4>
        <small>Update service details</small>
    </div>
</div>
<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3"><label class="form-label">Service Name</label><input type="text" name="name" class="form-control" value="<?= htmlspecialchars($service['name']) ?>" required></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($service['description']) ?></textarea></div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label">Price (Rs.)</label><input type="number" name="price" class="form-control" step="0.01" value="<?= $service['price'] ?>" required></div>
                        <div class="col-6 mb-3"><label class="form-label">Duration (min)</label><input type="number" name="duration" class="form-control" value="<?= $service['duration'] ?>" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label">Category</label><input type="text" name="category" class="form-control" value="<?= htmlspecialchars($service['category']) ?>"></div>
                    <div class="mb-3"><label class="form-label">Gender Category</label>
                        <select name="gender_category" class="form-select">
                            <option value="unisex" <?= $service['gender_category'] == 'unisex' ? 'selected' : '' ?>>Unisex</option>
                            <option value="male" <?= $service['gender_category'] == 'male' ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= $service['gender_category'] == 'female' ? 'selected' : '' ?>>Female</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Staff Required</label><input type="text" name="staff_role" class="form-control" value="<?= htmlspecialchars($service['staff_role'] ?? '') ?>" placeholder="Stylist, Barber, Beautician"></div>
                    <div class="mb-3"><label class="form-label">Products Used</label><textarea name="products_used" class="form-control" rows="2"><?= htmlspecialchars($service['products_used'] ?? '') ?></textarea></div>
                    <div class="mb-3"><label class="form-label">Benefits</label><textarea name="benefits" class="form-control" rows="2"><?= htmlspecialchars($service['benefits'] ?? '') ?></textarea></div>
                    <div class="mb-3"><label class="form-label">Catalog Image URL</label><input type="url" name="image" class="form-control" value="<?= htmlspecialchars($service['image'] ?? '') ?>"></div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" id="isActive" <?= $service['is_active'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="isActive">Active</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-pink">Update Service</button>
                    <a href="services.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
