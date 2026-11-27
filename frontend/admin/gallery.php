<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

include __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/includes/paths.php';
$pdo = (new Database())->getConnection();

function columnExists($pdo, $table, $column) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function tableExists($pdo, $table) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
    ");
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

function addColumnIfMissing($pdo, $table, $column, $definition) {
    if (tableExists($pdo, $table) && !columnExists($pdo, $table, $column)) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN $definition");
    }
}

function uploadGalleryImage($fieldName, $currentImage = '') {
    if (empty($_FILES[$fieldName]['name'])) {
        return $currentImage;
    }

    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Image upload failed.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $mime = mime_content_type($_FILES[$fieldName]['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new Exception('Only JPG, PNG, WEBP, and GIF images are allowed.');
    }

    $uploadDir = __DIR__ . '/../../uploads/gallery';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $fileName = 'gallery-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $target = $uploadDir . '/' . $fileName;

    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $target)) {
        throw new Exception('Could not save uploaded image.');
    }

    return app_upload_web_path('gallery', $fileName);
}

$categories = [
    "Men's Haircuts",
    'Beard Styling',
    "Women's Hairstyles",
    'Hair Coloring',
    'Makeup',
    'Nail Art',
    'Manicure & Pedicure',
    'Before & After Transformations',
    'Bridal Services',
    'Salon Interior',
    'Hair Services',
    'Face Care',
    'Waxing',
    'Hand & Foot Care',
];

$message = '';
$error = '';

try {
    addColumnIfMissing($pdo, 'gallery', 'service_id', '`service_id` INT UNSIGNED NULL AFTER `id`');
    addColumnIfMissing($pdo, 'gallery', 'status', "`status` ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER `category`");
    addColumnIfMissing($pdo, 'gallery', 'updated_at', '`updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`');
    addColumnIfMissing($pdo, 'services', 'staff_role', '`staff_role` VARCHAR(120) NULL AFTER `gender_category`');
    addColumnIfMissing($pdo, 'services', 'products_used', '`products_used` TEXT NULL AFTER `staff_role`');
    addColumnIfMissing($pdo, 'services', 'benefits', '`benefits` TEXT NULL AFTER `products_used`');
} catch (Exception $e) {
    $error = 'Database update warning: ' . $e->getMessage();
}

$galleryHasServiceId = columnExists($pdo, 'gallery', 'service_id');
$galleryHasStatus = columnExists($pdo, 'gallery', 'status');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
                $stmt->execute([$id]);
                $message = 'Gallery item deleted.';
            }
        }

        if ($action === 'save') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT) ?: null;
            $title = trim($_POST['title'] ?? '');
            $category = trim($_POST['category'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
            $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
            $currentImage = trim($_POST['current_image'] ?? '');
            $image = uploadGalleryImage('image_file', $currentImage);

            if ($image === '' && trim($_POST['image_url'] ?? '') !== '') {
                $image = trim($_POST['image_url']);
            }

            if ($title === '' || $category === '' || $image === '') {
                throw new Exception('Title, category, and image are required.');
            }

            if ($id) {
                $fields = ['title = ?', 'category = ?', 'description = ?', 'image = ?', 'is_featured = ?'];
                $values = [$title, $category, $description, $image, $isFeatured];

                if ($galleryHasServiceId) {
                    array_unshift($fields, 'service_id = ?');
                    array_unshift($values, $serviceId);
                }

                if ($galleryHasStatus) {
                    $fields[] = 'status = ?';
                    $values[] = $status;
                }

                $values[] = $id;
                $stmt = $pdo->prepare("UPDATE gallery SET " . implode(', ', $fields) . " WHERE id = ?");
                $stmt->execute($values);
                $message = 'Gallery item updated.';
            } else {
                $columns = ['title', 'category', 'description', 'image', 'is_featured'];
                $values = [$title, $category, $description, $image, $isFeatured];

                if ($galleryHasServiceId) {
                    array_unshift($columns, 'service_id');
                    array_unshift($values, $serviceId);
                }

                if ($galleryHasStatus) {
                    $columns[] = 'status';
                    $values[] = $status;
                }

                $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                $stmt = $pdo->prepare("INSERT INTO gallery (" . implode(', ', $columns) . ") VALUES ($placeholders)");
                $stmt->execute($values);
                $message = 'Gallery item added.';
            }

            if ($serviceId && isset($_POST['sync_service_image'])) {
                $stmt = $pdo->prepare("UPDATE services SET image = ?, category = ? WHERE id = ?");
                $stmt->execute([$image, $category, $serviceId]);
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editItem = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM gallery WHERE id = ?");
    $stmt->execute([$editId]);
    $editItem = $stmt->fetch();
}

$services = $pdo->query("SELECT id, name, category, gender_category FROM services ORDER BY name")->fetchAll();
if ($galleryHasServiceId) {
    $gallery = $pdo->query("
        SELECT g.*, s.name AS service_name, s.gender_category
        FROM gallery g
        LEFT JOIN services s ON g.service_id = s.id
        ORDER BY g.created_at DESC, g.id DESC
    ")->fetchAll();
} else {
    $gallery = $pdo->query("
        SELECT g.*, NULL AS service_name, NULL AS gender_category
        FROM gallery g
        ORDER BY g.created_at DESC, g.id DESC
    ")->fetchAll();
}

foreach ($gallery as &$item) {
    $item['image'] = app_normalize_web_path($item['image'] ?? '');
}
unset($item);
if ($editItem) {
    $editItem['image'] = app_normalize_web_path($editItem['image'] ?? '');
}

include 'header.php';
include 'sidebar.php';
?>

<style>
    .gallery-thumb {
        width: 86px;
        height: 64px;
        object-fit: cover;
        border-radius: 8px;
        background: #f2f2f2;
    }
    .catalog-grid {
        display: grid;
        grid-template-columns: minmax(280px, 420px) minmax(0, 1fr);
        gap: 18px;
        align-items: start;
    }
    .form-hint {
        font-size: 12px;
        color: #6c757d;
    }
    @media (max-width: 992px) {
        .catalog-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="top-bar">
    <div class="page-title">
        <h4><i class="bi bi-images"></i> Gallery Catalog</h4>
        <small>Upload images by service and category, then control what appears on the public gallery.</small>
    </div>
    <div class="actions">
        <?php if($editItem): ?>
            <a href="gallery.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-lg"></i> New Item</a>
        <?php endif; ?>
        <a href="../pages/gallery.php" target="_blank" class="btn btn-pink btn-sm"><i class="bi bi-eye"></i> View Gallery</a>
    </div>
</div>

<?php if($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>
<?php if($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="catalog-grid">
    <div class="card-custom">
        <div class="card-header"><?= $editItem ? 'Edit Gallery Item' : 'Add Gallery Item' ?></div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id'] ?? '') ?>">
                <input type="hidden" name="current_image" value="<?= htmlspecialchars($editItem['image'] ?? '') ?>">

                <div class="mb-3">
                    <label class="form-label">Image Title</label>
                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editItem['title'] ?? '') ?>" placeholder="Fade Cut, Bridal Makeup, Hair Highlights" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <input list="galleryCategories" name="category" class="form-control" value="<?= htmlspecialchars($editItem['category'] ?? '') ?>" placeholder="Select or type category" required>
                    <datalist id="galleryCategories">
                        <?php foreach($categories as $category): ?>
                            <option value="<?= htmlspecialchars($category) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                    <div class="form-hint">Example: Men's Haircuts, Beard Styling, Makeup, Bridal Services.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Related Service</label>
                    <select name="service_id" class="form-select">
                        <option value="">No specific service</option>
                        <?php foreach($services as $service): ?>
                            <option value="<?= $service['id'] ?>" <?= (string)($editItem['service_id'] ?? '') === (string)$service['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($service['name']) ?> - <?= htmlspecialchars($service['category'] ?? 'General') ?> (<?= ucfirst($service['gender_category'] ?? 'unisex') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Short detail shown on gallery overlay"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Upload Image</label>
                    <input type="file" name="image_file" class="form-control" accept="image/*">
                    <div class="form-hint">JPG, PNG, WEBP, or GIF. Leave empty while editing to keep current image.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Image URL</label>
                    <input type="url" name="image_url" class="form-control" value="<?= htmlspecialchars(($editItem && strpos($editItem['image'], 'http') === 0) ? $editItem['image'] : '') ?>" placeholder="Optional external image URL">
                </div>

                <?php if(!empty($editItem['image'])): ?>
                    <div class="mb-3">
                        <img src="<?= htmlspecialchars($editItem['image']) ?>" class="gallery-thumb" alt="Current image">
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?= ($editItem['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editItem['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-6 mb-3 d-flex align-items-end">
                        <div class="form-check">
                            <input type="checkbox" name="is_featured" class="form-check-input" id="isFeatured" <?= !empty($editItem['is_featured']) ? 'checked' : '' ?>>
                            <label for="isFeatured" class="form-check-label">Featured</label>
                        </div>
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input type="checkbox" name="sync_service_image" class="form-check-input" id="syncServiceImage" checked>
                    <label for="syncServiceImage" class="form-check-label">Also update linked service catalog image/category</label>
                </div>

                <button class="btn btn-pink w-100" type="submit">
                    <i class="bi bi-save"></i> <?= $editItem ? 'Update Item' : 'Add Item' ?>
                </button>
            </form>
        </div>
    </div>

    <div class="card-custom">
        <div class="card-header">Gallery Items</div>
        <div class="card-body p-0">
            <div class="table-responsive-custom">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Title</th>
                            <th class="d-none d-md-table-cell">Category</th>
                            <th class="d-none d-lg-table-cell">Service</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!$gallery): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No gallery items yet</td></tr>
                        <?php endif; ?>
                        <?php foreach($gallery as $item): ?>
                            <tr>
                                <td><img src="<?= htmlspecialchars($item['image']) ?>" class="gallery-thumb" alt="<?= htmlspecialchars($item['title']) ?>"></td>
                                <td>
                                    <strong><?= htmlspecialchars($item['title']) ?></strong>
                                    <?php if($item['is_featured']): ?>
                                        <div class="small text-warning"><i class="bi bi-star-fill"></i> Featured</div>
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-md-table-cell"><?= htmlspecialchars($item['category'] ?? '-') ?></td>
                                <td class="d-none d-lg-table-cell"><?= htmlspecialchars($item['service_name'] ?? '-') ?></td>
                                <td>
                                    <span class="badge bg-<?= ($item['status'] ?? 'active') === 'active' ? 'success' : 'secondary' ?>">
                                        <?= ucfirst($item['status'] ?? 'active') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="gallery.php?edit=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" onsubmit="return confirm('Delete this gallery item?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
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
