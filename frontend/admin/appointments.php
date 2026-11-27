<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

$statusFilter = $_GET['status'] ?? 'all';
$allowedStatuses = ['all', 'pending', 'confirmed', 'completed', 'cancelled'];
$statusFilter = in_array($statusFilter, $allowedStatuses, true) ? $statusFilter : 'all';

$query = "SELECT a.*, u.full_name as customer, s.name as service FROM appointments a JOIN users u ON a.customer_id = u.id JOIN services s ON a.service_id = s.id";
if($statusFilter != 'all') {
    $query .= " WHERE a.status = " . $pdo->quote($statusFilter);
}
$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$stmt = $pdo->query($query);
$appointments = $stmt->fetchAll();
?>
<div class="top-bar">
    <div class="page-title">
        <h4>📅 Appointments</h4>
        <small>Manage all bookings</small>
    </div>
    <div class="actions">
        <div class="btn-group btn-group-sm flex-wrap">
            <a href="?status=all" class="btn btn-outline-secondary <?= $statusFilter == 'all' ? 'active' : '' ?>">All</a>
            <a href="?status=pending" class="btn btn-outline-warning <?= $statusFilter == 'pending' ? 'active' : '' ?>">Pending</a>
            <a href="?status=confirmed" class="btn btn-outline-primary <?= $statusFilter == 'confirmed' ? 'active' : '' ?>">Confirmed</a>
            <a href="?status=completed" class="btn btn-outline-success <?= $statusFilter == 'completed' ? 'active' : '' ?>">Completed</a>
            <a href="?status=cancelled" class="btn btn-outline-danger <?= $statusFilter == 'cancelled' ? 'active' : '' ?>">Cancelled</a>
        </div>
    </div>
</div>

<div class="card-custom">
    <div class="card-body p-0">
        <div class="table-responsive-custom">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th class="d-none d-md-table-cell">Service</th>
                        <th class="d-none d-sm-table-cell">Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th class="d-none d-lg-table-cell">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($appointments as $apt): ?>
                    <tr>
                        <td><?= $apt['id'] ?></td>
                        <td><?= htmlspecialchars($apt['customer']) ?></td>
                        <td class="d-none d-md-table-cell"><?= htmlspecialchars($apt['service']) ?></td>
                        <td class="d-none d-sm-table-cell"><?= date('M d', strtotime($apt['appointment_date'])) ?></td>
                        <td><?= date('h:i A', strtotime($apt['appointment_time'])) ?></td>
                        <td><span class="badge-status <?= $apt['status'] ?>"><?= ucfirst($apt['status']) ?></span></td>
                        <td class="d-none d-lg-table-cell">
                            <div class="d-flex gap-1 flex-wrap">
                                <?php if($apt['status'] == 'pending'): ?>
                                    <a href="update-status.php?id=<?= $apt['id'] ?>&status=confirmed" class="btn btn-sm btn-primary"><i class="bi bi-check2"></i></a>
                                <?php endif; ?>
                                <?php if($apt['status'] == 'pending' || $apt['status'] == 'confirmed'): ?>
                                    <a href="update-status.php?id=<?= $apt['id'] ?>&status=completed" class="btn btn-sm btn-success"><i class="bi bi-check-all"></i></a>
                                <?php endif; ?>
                                <?php if($apt['status'] != 'cancelled' && $apt['status'] != 'completed'): ?>
                                    <a href="update-status.php?id=<?= $apt['id'] ?>&status=cancelled" class="btn btn-sm btn-danger" onclick="return confirm('Cancel?')"><i class="bi bi-x"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
