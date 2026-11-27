<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();
$stmt = $pdo->query("SELECT * FROM services ORDER BY id DESC");
$services = $stmt->fetchAll();
?>
<div class="top-bar">
    <div class="page-title">
        <h4>💇 Services</h4>
        <small>Manage your salon services</small>
    </div>
    <div class="actions">
        <button class="btn btn-pink" data-bs-toggle="modal" data-bs-target="#addServiceModal">
            <i class="bi bi-plus-lg"></i> <span class="d-none d-sm-inline">Add Service</span>
        </button>
    </div>
</div>

<div class="card-custom">
    <div class="card-body p-0">
        <div class="table-responsive-custom">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th class="d-none d-md-table-cell">Price</th>
                        <th class="d-none d-lg-table-cell">Duration</th>
                        <th class="d-none d-xl-table-cell">Category</th>
                        <th class="d-none d-xl-table-cell">Staff</th>
                        <th>Gender</th>
                        <th class="d-none d-sm-table-cell">Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($services as $s): ?>
                    <tr>
                        <td><?= $s['id'] ?></td>
                        <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                        <td class="d-none d-md-table-cell">$<?= number_format($s['price'], 2) ?></td>
                        <td class="d-none d-lg-table-cell"><?= $s['duration'] ?>m</td>
                        <td class="d-none d-xl-table-cell"><?= htmlspecialchars($s['category'] ?? '-') ?></td>
                        <td class="d-none d-xl-table-cell"><?= htmlspecialchars($s['staff_role'] ?? '-') ?></td>
                        <td>
                            <span class="badge bg-<?= $s['gender_category'] == 'male' ? 'info' : ($s['gender_category'] == 'female' ? 'danger' : 'secondary') ?>">
                                <?= ucfirst($s['gender_category'] ?? 'unisex') ?>
                            </span>
                        </td>
                        <td class="d-none d-sm-table-cell">
                            <span class="badge bg-<?= $s['is_active'] ? 'success' : 'danger' ?>">
                                <?= $s['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <a href="edit-service.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <a href="delete-service.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Service Modal -->
<div class="modal fade" id="addServiceModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i> Add New Service</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="add-service.php">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label class="form-label">Service Name</label>
                            <input type="text" name="name" class="form-control" placeholder="Service Name" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" placeholder="Description" rows="2"></textarea>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Price (Rs.)</label>
                            <input type="number" name="price" class="form-control" placeholder="Price" step="0.01" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Duration (minutes)</label>
                            <input type="number" name="duration" class="form-control" placeholder="Duration (min)" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" placeholder="Category">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Salon Type</label>
                            <select name="gender_category" class="form-select">
                                <option value="unisex">Unisex</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Staff Required</label>
                            <input type="text" name="staff_role" class="form-control" placeholder="Stylist, Barber, Beautician">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Products Used</label>
                            <textarea name="products_used" class="form-control" placeholder="Products Used" rows="2"></textarea>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Benefits</label>
                            <textarea name="benefits" class="form-control" placeholder="Benefits" rows="2"></textarea>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Catalog Image URL</label>
                            <input type="url" name="image" class="form-control" placeholder="Catalog Image URL">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pink">Add Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
