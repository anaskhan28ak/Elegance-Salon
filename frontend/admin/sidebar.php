<?php
$current_page = basename($_SERVER['PHP_SELF']);
$pendingCount = 0;
$lowStockCount = 0;

// Get counts for badges
if (file_exists('../../backend/config/database.php')) {
    include __DIR__ . '/../../backend/config/database.php';
    $pdo = (new Database())->getConnection();
    $pendingCount = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
    $lowStockCount = $pdo->query("SELECT COUNT(*) FROM inventory WHERE quantity <= low_stock_threshold")->fetchColumn();
}
?>

<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- Sidebar Toggle Button (Mobile) -->
<button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
    <i class="bi bi-list"></i>
</button>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="brand">
        <div>
            <h4><i class="bi bi-flower2"></i> Elegance</h4>
            <small>Salon Management</small>
        </div>
        <button class="d-md-none btn btn-sm text-white-50" onclick="closeSidebar()" style="background:transparent;border:none;font-size:20px;">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="nav-section">Main</div>
    
    <div class="nav-item">
        <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>
    </div>
    <div class="nav-item">
        <a href="services.php" class="<?= $current_page == 'services.php' ? 'active' : '' ?>">
            <i class="bi bi-scissors"></i> Services
        </a>
    </div>
    <div class="nav-item">
        <a href="gallery.php" class="<?= $current_page == 'gallery.php' ? 'active' : '' ?>">
            <i class="bi bi-images"></i> Gallery
        </a>
    </div>
    <div class="nav-item">
        <a href="appointments.php" class="<?= $current_page == 'appointments.php' ? 'active' : '' ?>">
            <i class="bi bi-calendar3"></i> Appointments
            <?php if($pendingCount > 0): ?>
                <span class="badge"><?= $pendingCount ?></span>
            <?php endif; ?>
        </a>
    </div>
    <div class="nav-item">
        <a href="users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Users
        </a>
    </div>
    <div class="nav-item">
        <a href="staff.php" class="<?= $current_page == 'staff.php' ? 'active' : '' ?>">
            <i class="bi bi-person-badge"></i> Staff
        </a>
    </div>

    <div class="nav-divider"></div>
    <div class="nav-section">Business</div>

    <div class="nav-item">
        <a href="payments.php" class="<?= $current_page == 'payments.php' ? 'active' : '' ?>">
            <i class="bi bi-currency-dollar"></i> Payments
        </a>
    </div>
    <div class="nav-item">
        <a href="inventory.php" class="<?= $current_page == 'inventory.php' ? 'active' : '' ?>">
            <i class="bi bi-box"></i> Inventory
            <?php if($lowStockCount > 0): ?>
                <span class="badge" style="background:#ff6b8b;"><?= $lowStockCount ?></span>
            <?php endif; ?>
        </a>
    </div>
    <div class="nav-item">
        <a href="Feedback.php" class="<?= $current_page == 'Feedback.php' ? 'active' : '' ?>">
            <i class="bi bi-star"></i> Feedback
        </a>
    </div>
    <div class="nav-item">
        <a href="membership.php" class="<?= $current_page == 'membership.php' ? 'active' : '' ?>">
            <i class="bi bi-gem"></i> Membership
            <?php
            if (isset($pdo)) {
                try {
                    $pendingMembership = (int) $pdo->query("SELECT COUNT(*) FROM user_memberships WHERE status='pending'")->fetchColumn();
                    if ($pendingMembership > 0) echo '<span class="badge">' . $pendingMembership . '</span>';
                } catch (Exception $e) {}
            }
            ?>
        </a>
    </div>
    <div class="nav-item">
        <a href="ai-studio.php" class="<?= $current_page == 'ai-studio.php' ? 'active' : '' ?>">
            <i class="bi bi-stars"></i> AI Studio
        </a>
    </div>

    <div class="nav-divider"></div>
    <div class="nav-section">Analytics</div>

    <div class="nav-item">
        <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-graph-up"></i> Reports
        </a>
    </div>
    <div class="nav-item">
        <a href="settings.php" class="<?= $current_page == 'settings.php' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i> Settings
        </a>
    </div>

    <!-- User Card -->
    <div class="user-card">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['user_name'] ?? 'Admin') ?>&background=ff6b8b&color=fff&size=40&bold=true" alt="Admin">
        <div class="info">
            <div class="name"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Administrator') ?></div>
            <div class="role">Administrator</div>
        </div>
        <a href="../pages/logout.php" class="logout-btn" title="Logout">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</div>

<div class="main-content" id="mainContent">

<script>
// ===== SIDEBAR TOGGLE FUNCTIONS =====
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}

function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('active');
}

// Close sidebar on window resize (desktop)
window.addEventListener('resize', function() {
    if (window.innerWidth >= 992) {
        closeSidebar();
    }
});

// Close sidebar on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeSidebar();
});
</script>
