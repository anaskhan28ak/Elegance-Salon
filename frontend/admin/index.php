<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

// Stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalAppointments = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$totalRevenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE payment_status IN ('paid', 'completed')")->fetchColumn();
$totalServices = $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
$pendingAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
$lowStock = $pdo->query("SELECT COUNT(*) FROM inventory WHERE quantity <= low_stock_threshold")->fetchColumn();
$totalStaff = $pdo->query("SELECT COUNT(*) FROM users WHERE role='stylist' OR role='receptionist'")->fetchColumn();

// Today's Appointments
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT a.*, u.full_name as customer, s.name as service FROM appointments a JOIN users u ON a.customer_id = u.id JOIN services s ON a.service_id = s.id WHERE a.appointment_date = ? ORDER BY a.appointment_time ASC LIMIT 10");
$stmt->execute([$today]);
$todayAppointments = $stmt->fetchAll();

// Recent Activities
$recentActivities = [];
$stmt = $pdo->query("SELECT 'appointment' as type, a.id, a.created_at, u.full_name as user, s.name as service FROM appointments a JOIN users u ON a.customer_id = u.id JOIN services s ON a.service_id = s.id ORDER BY a.created_at DESC LIMIT 5");
$recentActivities = array_merge($recentActivities, $stmt->fetchAll());
$stmt = $pdo->query("SELECT 'user' as type, id, created_at, full_name as user, 'registered' as service FROM users ORDER BY created_at DESC LIMIT 3");
$recentActivities = array_merge($recentActivities, $stmt->fetchAll());
usort($recentActivities, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});
$recentActivities = array_slice($recentActivities, 0, 8);
?>
<div class="top-bar">
    <div class="page-title">
        <h4>📊 Dashboard</h4>
        <small>Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>! Here's your salon overview.</small>
    </div>
    <div class="actions">
        <span class="text-muted" style="font-size:13px; white-space:nowrap;">
            <i class="bi bi-calendar3"></i> <?= date('l, M d, Y') ?>
        </span>
        <a href="../pages/index.php" class="btn btn-pink btn-sm">
            <i class="bi bi-house-door"></i> Back to Home Page
        </a>
        <button class="btn-icon" onclick="location.reload()" title="Refresh">
            <i class="bi bi-arrow-clockwise"></i>
        </button>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-3 g-md-4">
    <div class="col-6 col-xl-3 col-lg-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">Total Users</div>
                    <div class="number"><?= number_format($totalUsers) ?></div>
                    <div class="trend up"><i class="bi bi-arrow-up"></i> 12% this month</div>
                </div>
                <div class="icon pink"><i class="bi bi-people-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3 col-lg-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">Appointments</div>
                    <div class="number"><?= number_format($totalAppointments) ?></div>
                    <div class="trend up"><i class="bi bi-arrow-up"></i> 8% this month</div>
                </div>
                <div class="icon blue"><i class="bi bi-calendar-check-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3 col-lg-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">Revenue</div>
                    <div class="number">$<?= number_format($totalRevenue ?? 0, 2) ?></div>
                    <div class="trend up"><i class="bi bi-arrow-up"></i> 15% this month</div>
                </div>
                <div class="icon green"><i class="bi bi-currency-dollar"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3 col-lg-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">Services</div>
                    <div class="number"><?= number_format($totalServices) ?></div>
                    <div class="trend up"><i class="bi bi-arrow-up"></i> 2 new added</div>
                </div>
                <div class="icon orange"><i class="bi bi-scissors"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Stats Row -->
<div class="row g-3 g-md-4 mt-1">
    <div class="col-6 col-md-3">
        <a href="appointments.php?status=pending" class="text-decoration-none">
        <div class="stat-card" style="border-left: 4px solid #ff6b8b;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="label">Pending</div>
                    <div class="number" style="font-size:20px;"><?= $pendingAppointments ?></div>
                </div>
                <i class="bi bi-clock-history" style="font-size:24px;color:#ff6b8b;"></i>
            </div>
        </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="inventory.php" class="text-decoration-none">
        <div class="stat-card" style="border-left: 4px solid #f57c00;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="label">Low Stock</div>
                    <div class="number" style="font-size:20px;color:#f57c00;"><?= $lowStock ?></div>
                </div>
                <i class="bi bi-exclamation-triangle-fill" style="font-size:24px;color:#f57c00;"></i>
            </div>
        </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="staff.php" class="text-decoration-none">
        <div class="stat-card" style="border-left: 4px solid #7b1fa2;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="label">Staff</div>
                    <div class="number" style="font-size:20px;"><?= $totalStaff ?></div>
                </div>
                <i class="bi bi-person-badge" style="font-size:24px;color:#7b1fa2;"></i>
            </div>
        </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="gallery.php" class="text-decoration-none">
            <div class="stat-card" style="border-left: 4px solid #1565c0;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="label">Gallery</div>
                        <div class="number" style="font-size:20px;">Manage</div>
                    </div>
                    <i class="bi bi-images" style="font-size:24px;color:#1565c0;"></i>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Today's Appointments -->
<div class="row mt-3 mt-md-4">
    <div class="col-12">
        <div class="card-custom">
            <div class="card-header">
                <span><i class="bi bi-calendar-event me-2"></i> Today's Appointments</span>
                <a href="appointments.php" class="btn btn-sm btn-outline-pink">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive-custom">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Customer</th>
                                <th class="d-none d-sm-table-cell">Service</th>
                                <th>Status</th>
                                <th class="d-none d-md-table-cell">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($todayAppointments) > 0): ?>
                                <?php foreach($todayAppointments as $apt): ?>
                                <tr>
                                    <td><strong><?= date('h:i A', strtotime($apt['appointment_time'])) ?></strong></td>
                                    <td><?= htmlspecialchars($apt['customer']) ?></td>
                                    <td class="d-none d-sm-table-cell"><?= htmlspecialchars($apt['service']) ?></td>
                                    <td><span class="badge-status <?= $apt['status'] ?>"><?= ucfirst($apt['status']) ?></span></td>
                                    <td class="d-none d-md-table-cell">
                                        <?php if($apt['status'] == 'pending'): ?>
                                            <a href="update-status.php?id=<?= $apt['id'] ?>&status=confirmed" class="btn btn-sm btn-primary" title="Confirm"><i class="bi bi-check2"></i></a>
                                        <?php endif; ?>
                                        <?php if($apt['status'] == 'pending' || $apt['status'] == 'confirmed'): ?>
                                            <a href="update-status.php?id=<?= $apt['id'] ?>&status=completed" class="btn btn-sm btn-success" title="Complete"><i class="bi bi-check-all"></i></a>
                                        <?php endif; ?>
                                        <?php if($apt['status'] != 'cancelled' && $apt['status'] != 'completed'): ?>
                                            <a href="update-status.php?id=<?= $apt['id'] ?>&status=cancelled" class="btn btn-sm btn-danger" title="Cancel" onclick="return confirm('Cancel this appointment?')"><i class="bi bi-x"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">🎉 No appointments scheduled for today</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row mt-3 mt-md-4">
    <div class="col-12">
        <div class="card-custom">
            <div class="card-header">
                <span><i class="bi bi-clock-history me-2"></i> Recent Activity</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive-custom">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Activity</th>
                                <th class="d-none d-sm-table-cell">Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentActivities as $activity): ?>
                            <tr>
                                <td><?= htmlspecialchars($activity['user'] ?? 'Unknown') ?></td>
                                <td>
                                    <?php if($activity['type'] == 'appointment'): ?>
                                        Booked <strong><?= htmlspecialchars($activity['service'] ?? 'service') ?></strong>
                                    <?php else: ?>
                                        Registered as new user
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-sm-table-cell"><?= date('M d, h:i A', strtotime($activity['created_at'])) ?></td>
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
