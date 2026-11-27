<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();
$stmt = $pdo->query("
    SELECT f.*, u.full_name, u.email
    FROM feedback f
    JOIN users u ON f.user_id = u.id
    ORDER BY f.created_at DESC
");
$feedback = $stmt->fetchAll();
?>
<div class="top-bar">
    <div class="page-title">
        <h4>Feedback</h4>
        <small>Customer reviews and ratings</small>
    </div>
</div>

<div class="card-custom">
    <div class="card-body p-0">
        <div class="table-responsive-custom">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Rating</th>
                        <th class="d-none d-md-table-cell">Comment</th>
                        <th>Status</th>
                        <th class="d-none d-sm-table-cell">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!$feedback): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No feedback yet</td>
                    </tr>
                    <?php endif; ?>

                    <?php foreach($feedback as $item): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($item['full_name']) ?></strong>
                            <div class="text-muted small"><?= htmlspecialchars($item['email']) ?></div>
                        </td>
                        <td>
                            <span class="text-warning">
                                <?= str_repeat('★', (int) $item['rating']) ?><?= str_repeat('☆', 5 - (int) $item['rating']) ?>
                            </span>
                        </td>
                        <td class="d-none d-md-table-cell"><?= htmlspecialchars($item['comment'] ?? '-') ?></td>
                        <td>
                            <span class="badge bg-<?= $item['is_approved'] ? 'success' : 'secondary' ?>">
                                <?= $item['is_approved'] ? 'Approved' : 'Hidden' ?>
                            </span>
                        </td>
                        <td class="d-none d-sm-table-cell"><?= date('M d, Y', strtotime($item['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
