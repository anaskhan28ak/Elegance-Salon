<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>
<?php
include __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();

$pdo->exec("
    CREATE TABLE IF NOT EXISTS site_settings (
        setting_key VARCHAR(80) PRIMARY KEY,
        setting_value TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )
");

$defaults = [
    'salon_name' => 'Elegance Salon',
    'address' => 'ABC Salon, Gulshan-e-Iqbal, Karachi',
    'phone' => '+92 300 1234567',
    'email' => 'info@abcsalon.com',
    'weekday_hours' => 'Monday - Saturday: 10:00 AM - 10:00 PM',
    'sunday_hours' => 'Sunday: 12:00 PM - 8:00 PM',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("REPLACE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $key => $value) {
        $stmt->execute([$key, $_POST[$key] ?? $value]);
    }
    echo '<div class="alert alert-success">Settings saved successfully.</div>';
}

$settings = $defaults;
$rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
foreach ($rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<div class="top-bar">
    <div class="page-title">
        <h4>System Settings</h4>
        <small>Configure salon contact information and working hours</small>
    </div>
</div>

<form method="POST" class="row g-4">
    <div class="col-md-6">
        <div class="card-custom">
            <div class="card-header">Salon Information</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Salon Name</label><input name="salon_name" class="form-control" value="<?= htmlspecialchars($settings['salon_name']) ?>"></div>
                <div class="mb-3"><label class="form-label">Address</label><input name="address" class="form-control" value="<?= htmlspecialchars($settings['address']) ?>"></div>
                <div class="mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= htmlspecialchars($settings['phone']) ?>"></div>
                <div class="mb-3"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="<?= htmlspecialchars($settings['email']) ?>"></div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card-custom">
            <div class="card-header">Working Hours</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Weekdays</label><input name="weekday_hours" class="form-control" value="<?= htmlspecialchars($settings['weekday_hours']) ?>"></div>
                <div class="mb-3"><label class="form-label">Sunday</label><input name="sunday_hours" class="form-control" value="<?= htmlspecialchars($settings['sunday_hours']) ?>"></div>
                <button class="btn btn-pink" type="submit">Save Changes</button>
            </div>
        </div>
    </div>
</form>

<?php include 'footer.php'; ?>
