<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

// Monthly appointments
$monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM appointments GROUP BY month ORDER BY month DESC LIMIT 6")->fetchAll();

// Popular services
$popular = $pdo->query("SELECT s.name, COUNT(a.id) as count FROM appointments a JOIN services s ON a.service_id = s.id GROUP BY a.service_id ORDER BY count DESC LIMIT 5")->fetchAll();
$maxCount = $popular ? max(array_column($popular, 'count')) : 1;
?>
<div class="top-bar">
    <div class="page-title">
        <h4>📈 Reports</h4>
        <small>Business insights and analytics</small>
    </div>
</div>

<div class="row g-3 g-md-4">
    <div class="col-12 col-md-6">
        <div class="card-custom">
            <div class="card-header">Monthly Appointments</div>
            <div class="card-body">
                <?php foreach($monthly as $m): ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between">
                        <span><?= $m['month'] ?></span>
                        <span class="fw-bold"><?= $m['count'] ?></span>
                    </div>
                    <div class="progress" style="height:8px;">
                        <div class="progress-bar bg-pink" style="width:<?= ($m['count']/$maxCount)*100 ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="card-custom">
            <div class="card-header">Popular Services</div>
            <div class="card-body">
                <?php foreach($popular as $p): ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between">
                        <span><?= htmlspecialchars($p['name']) ?></span>
                        <span class="badge bg-pink"><?= $p['count'] ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>