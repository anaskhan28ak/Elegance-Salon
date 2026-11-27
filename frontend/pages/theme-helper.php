<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../backend/config/database.php';

$current_script = basename($_SERVER['SCRIPT_NAME']);
$bypass_redirect_pages = ['welcome.php', 'login.php', 'signup.php'];

$selected_theme = $_SESSION['selected_theme'] ?? $_COOKIE['selected_theme'] ?? null;

if ($selected_theme === null && !in_array($current_script, $bypass_redirect_pages, true)) {
    header("Location: welcome.php");
    exit();
}

if ($selected_theme === null) {
    $selected_theme = 'female';
}

try {
    $db = (new Database())->getConnection();
    $stmt = $db->prepare("SELECT * FROM themes WHERE gender_category = ?");
    $stmt->execute([$selected_theme]);
    $theme_details = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $theme_details = null;
}

if (!$theme_details) {
    if ($selected_theme === 'male') {
        $theme_details = [
            'name' => 'Men Salon',
            'gender_category' => 'male',
            'primary_color' => '#f5c76a',
            'secondary_color' => '#151515',
            'logo' => 'bi-scissors',
            'banner_image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=1200',
            'description' => 'Precision grooming and styling for the modern gentleman.'
        ];
    } else {
        $theme_details = [
            'name' => 'Women Salon',
            'gender_category' => 'female',
            'primary_color' => '#ff6b8b',
            'secondary_color' => '#9b59b6',
            'logo' => 'bi-flower2',
            'banner_image' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=1200',
            'description' => 'Luxury hair, makeup, and beauty care treatments tailored just for you.'
        ];
    }
}

function get_brand_name() {
    global $selected_theme;
    return $selected_theme === 'male' ? 'Elegance Barber' : 'Elegance Salon';
}

function get_theme_highlights() {
    global $selected_theme;
    if ($selected_theme === 'male') {
        return [
            'tagline' => 'Precision Grooming & Styling',
            'service_icons' => [
                ['icon' => 'bi-scissors', 'title' => "Men's Haircuts", 'desc' => 'Classic & modern cuts'],
                ['icon' => 'bi-gender-male', 'title' => 'Beard Styling', 'desc' => 'Shape & define your beard'],
                ['icon' => 'bi-droplet', 'title' => 'Shaving', 'desc' => 'Hot towel & razor shave'],
                ['icon' => 'bi-palette', 'title' => 'Hair Coloring', 'desc' => 'Bold color transformations'],
                ['icon' => 'bi-stars', 'title' => 'Facial', 'desc' => 'Deep cleansing treatment'],
            ],
            'gallery_labels' => ["Men's Haircuts", 'Beard Styling', 'Hair Coloring'],
            'staff_label' => 'Our Barbers',
            'promotions' => [
                ['title' => 'Grooming Combo', 'desc' => 'Haircut + Beard Trim', 'price' => 'Rs. 750', 'badge' => 'Popular'],
                ['title' => 'Weekend Special', 'desc' => '20% off all facials', 'price' => 'Limited', 'badge' => 'Offer'],
            ],
        ];
    }
    return [
        'tagline' => 'Where Beauty Meets Elegance',
        'service_icons' => [
            ['icon' => 'bi-scissors', 'title' => 'Hair Styling', 'desc' => 'Trendy cuts & styling'],
            ['icon' => 'bi-brush', 'title' => 'Makeup', 'desc' => 'Party & bridal looks'],
            ['icon' => 'bi-hand-index-thumb', 'title' => 'Nail Art', 'desc' => 'Creative nail designs'],
            ['icon' => 'bi-gem', 'title' => 'Bridal Services', 'desc' => 'Complete bridal packages'],
            ['icon' => 'bi-droplet-half', 'title' => 'Hair Spa', 'desc' => 'Restorative treatments'],
        ],
        'gallery_labels' => ['Makeup', 'Hairstyles', 'Nail Art', 'Hair Coloring'],
        'staff_label' => 'Our Beauticians',
        'promotions' => [
            ['title' => 'Bridal Package', 'desc' => 'Makeup + Hair + Trial', 'price' => 'Rs. 35,000', 'badge' => 'Premium'],
            ['title' => 'Spa Day', 'desc' => 'Hair Spa + Manicure combo', 'price' => 'Rs. 4,000', 'badge' => 'Save 15%'],
        ],
    ];
}

function get_gallery_filters() {
    global $selected_theme;
    if ($selected_theme === 'male') {
        return [
            ['filter' => 'all', 'icon' => 'bi-grid', 'label' => 'All'],
            ['filter' => "Men's Haircuts", 'icon' => 'bi-scissors', 'label' => "Men's Haircuts"],
            ['filter' => 'Beard Styling', 'icon' => 'bi-gender-male', 'label' => 'Beard Styles'],
            ['filter' => 'Hair Coloring', 'icon' => 'bi-palette', 'label' => 'Hair Transformations'],
        ];
    }
    return [
        ['filter' => 'all', 'icon' => 'bi-grid', 'label' => 'All'],
        ['filter' => 'Makeup', 'icon' => 'bi-brush', 'label' => 'Bridal Makeup'],
        ['filter' => 'Hairstyles', 'icon' => 'bi-scissors', 'label' => 'Hairstyles'],
        ['filter' => 'Manicure & Pedicure', 'icon' => 'bi-hand-index-thumb', 'label' => 'Nail Art'],
        ['filter' => 'Hair Coloring', 'icon' => 'bi-palette', 'label' => 'Hair Coloring'],
    ];
}

function render_theme_styles() {
    global $selected_theme, $theme_details;
    $primary = $theme_details['primary_color'];
    $secondary = $theme_details['secondary_color'];

    if ($selected_theme === 'male') {
        $bg = '#111112';
        $body_bg = '#151518';
        $card_bg = '#1c1c20';
        $section_bg = '#111114';
        $text = '#ffffff';
        $text_muted = '#aaaaaa';
        $border = '#2a2a30';
        $card_border = '1px solid #2a2a30';
        $navbar_bg = 'rgba(17, 17, 20, 0.97)';
        $hero_bg = 'linear-gradient(135deg, #0d0d0f 0%, #1c1c22 50%, #252530 100%)';
        $footer_bg = '#0a0a0c';
        $accent = '#f5c76a';
        $accent_secondary = '#d4a843';
        $btn_text = '#111111';
        $font_heading = "'Montserrat', sans-serif";
    } else {
        $bg = '#ffffff';
        $body_bg = '#fdf6f8';
        $card_bg = '#ffffff';
        $section_bg = '#fff5f7';
        $text = '#333333';
        $text_muted = '#6c757d';
        $border = '#f0d4dc';
        $card_border = '1px solid #f5e0e6';
        $navbar_bg = 'rgba(255, 255, 255, 0.97)';
        $hero_bg = 'linear-gradient(135deg, #ff9a9e 0%, #c471ed 50%, #fecfef 100%)';
        $footer_bg = '#2d1b3d';
        $accent = '#ff6b8b';
        $accent_secondary = '#b76e79';
        $btn_text = '#ffffff';
        $font_heading = "'Cormorant Garamond', serif";
    }

    echo "
    <style>
        :root {
            --theme-primary: {$primary};
            --theme-primary-dark: {$secondary};
            --theme-bg: {$bg};
            --theme-body-bg: {$body_bg};
            --theme-section-bg: {$section_bg};
            --theme-card-bg: {$card_bg};
            --theme-text: {$text};
            --theme-text-muted: {$text_muted};
            --theme-border: {$border};
            --theme-card-border: {$card_border};
            --theme-navbar-bg: {$navbar_bg};
            --theme-hero-bg: {$hero_bg};
            --theme-footer-bg: {$footer_bg};
            --theme-accent: {$accent};
            --theme-accent-secondary: {$accent_secondary};
            --theme-btn-text: {$btn_text};
            --theme-font-heading: {$font_heading};
        }

        body {
            background-color: var(--theme-body-bg) !important;
            color: var(--theme-text) !important;
        }
        body.theme-male {
            font-family: 'Montserrat', sans-serif;
            letter-spacing: 0.02em;
        }
        body.theme-male h1, body.theme-male h2, body.theme-male h3,
        body.theme-male .section-title, body.theme-male .navbar-brand {
            font-weight: 700 !important;
            letter-spacing: 0.04em;
        }
        body.theme-female {
            font-family: 'Montserrat', sans-serif;
        }
        body.theme-female h1, body.theme-female h2, body.theme-female .section-title {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 600;
        }

        .navbar {
            background: var(--theme-navbar-bg) !important;
            border-bottom: 1px solid var(--theme-border) !important;
            backdrop-filter: blur(10px);
        }
        .navbar-brand {
            color: var(--theme-primary) !important;
            font-family: var(--theme-font-heading);
        }
        .navbar-brand i { color: var(--theme-primary) !important; }
        .nav-link { color: var(--theme-text) !important; }
        .nav-link:hover, .nav-link.active { color: var(--theme-primary) !important; }
        body.theme-male .navbar-toggler { border-color: var(--theme-border); }
        body.theme-male .navbar-toggler-icon {
            filter: invert(1);
        }

        .theme-section {
            background: var(--theme-section-bg) !important;
        }
        .text-theme-muted { color: var(--theme-text-muted) !important; }

        .footer {
            background-color: var(--theme-footer-bg) !important;
            border-top: 1px solid var(--theme-border) !important;
            color: rgba(255,255,255,0.85) !important;
        }
        .footer a { color: rgba(255,255,255,0.65) !important; }
        .footer a:hover { color: var(--theme-primary) !important; }

        .btn-pink, .btn-primary, .btn-theme {
            background: var(--theme-primary) !important;
            border-color: var(--theme-primary) !important;
            color: var(--theme-btn-text) !important;
        }
        .btn-pink:hover, .btn-primary:hover, .btn-theme:hover {
            background: var(--theme-primary-dark) !important;
            border-color: var(--theme-primary-dark) !important;
            color: var(--theme-btn-text) !important;
        }

        .form-control, .form-select {
            background-color: var(--theme-card-bg);
            color: var(--theme-text);
            border-color: var(--theme-border);
        }
        .form-control:focus, .form-select:focus {
            background-color: var(--theme-card-bg);
            color: var(--theme-text);
            border-color: var(--theme-primary);
            box-shadow: 0 0 0 0.2rem rgba(245, 199, 106, 0.15);
        }
        body.theme-female .form-control:focus,
        body.theme-female .form-select:focus {
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 139, 0.15);
        }

        .nav-salon-switch {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 50px;
            border: 1px solid var(--theme-border);
            font-size: 13px;
            font-weight: 600;
            color: var(--theme-text) !important;
            text-decoration: none;
            transition: 0.25s;
        }
        .nav-salon-switch:hover {
            border-color: var(--theme-primary);
            color: var(--theme-primary) !important;
            background: rgba(0,0,0,0.03);
        }
        body.theme-male .nav-salon-switch:hover {
            background: rgba(255,255,255,0.06);
        }

        .theme-icon-card {
            background: var(--theme-card-bg);
            border: var(--theme-card-border);
            border-radius: 16px;
            padding: 28px 20px;
            text-align: center;
            transition: 0.35s;
            height: 100%;
        }
        .theme-icon-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.12);
        }
        .theme-icon-card i {
            font-size: 2.2rem;
            color: var(--theme-primary);
            margin-bottom: 12px;
            display: block;
        }
        .promo-card {
            background: var(--theme-card-bg);
            border: var(--theme-card-border);
            border-radius: 16px;
            padding: 24px;
            position: relative;
            overflow: hidden;
            height: 100%;
        }
        body.theme-male .promo-card {
            border-left: 4px solid var(--theme-primary);
        }
        body.theme-female .promo-card {
            border-left: 4px solid var(--theme-accent-secondary);
        }
        .promo-badge {
            background: var(--theme-primary);
            color: var(--theme-btn-text);
            font-size: 11px;
            font-weight: 700;
            padding: 3px 12px;
            border-radius: 50px;
            display: inline-block;
            margin-bottom: 10px;
        }
    </style>
    ";
}

function render_auth_styles() {
    global $selected_theme, $theme_details;
    render_theme_styles();
    $logo_icon = $theme_details['logo'] ?? 'bi-flower2';
    $brand = get_brand_name();
    if ($selected_theme === 'male') {
        $bg = 'linear-gradient(135deg, #0d0d0f 0%, #1c1c22 100%)';
        $card_bg = 'rgba(28, 28, 32, 0.95)';
    } else {
        $bg = 'linear-gradient(135deg, #ff9a9e 0%, #c471ed 100%)';
        $card_bg = 'rgba(255, 255, 255, 0.95)';
    }
    echo "
    <style>
        body.auth-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: {$bg} !important;
            font-family: 'Montserrat', sans-serif;
            padding: 40px 0;
        }
        .auth-card {
            background: {$card_bg};
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.25);
            max-width: 480px;
            margin: 0 auto;
            border: var(--theme-card-border);
            color: var(--theme-text);
        }
        .auth-card .brand-icon {
            font-size: 3rem;
            color: var(--theme-primary);
        }
        .auth-card h2 { color: var(--theme-primary); }
        .auth-card a { color: var(--theme-primary); font-weight: 600; }
        .btn-auth {
            background: var(--theme-primary);
            border: none;
            border-radius: 50px;
            padding: 12px;
            font-weight: 600;
            color: var(--theme-btn-text);
            width: 100%;
            transition: 0.3s;
        }
        .btn-auth:hover {
            background: var(--theme-primary-dark);
            transform: translateY(-2px);
            color: var(--theme-btn-text);
        }
    </style>
    ";
}

function render_navbar($active_page = '') {
    global $selected_theme, $theme_details;
    $logo_icon = $theme_details['logo'] ?? 'bi-flower2';
    $logo_text = get_brand_name();
    $is_logged_in = isset($_SESSION['user_id']);
    $is_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    ?>
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi <?php echo htmlspecialchars($logo_icon); ?>"></i> <?php echo htmlspecialchars($logo_text); ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item"><a class="nav-link <?php echo $active_page === 'home' ? 'active' : ''; ?>" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $active_page === 'services' ? 'active' : ''; ?>" href="services.php">Services</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $active_page === 'gallery' ? 'active' : ''; ?>" href="gallery.php">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $active_page === 'book' ? 'active' : ''; ?>" href="book-appointment.php">Book</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $active_page === 'team' ? 'active' : ''; ?>" href="our-team.php">Team</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $active_page === 'membership' ? 'active' : ''; ?>" href="membership.php">Membership</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $active_page === 'contact' ? 'active' : ''; ?>" href="contact.php">Contact</a></li>

                    <li class="nav-item ms-lg-2 my-2 my-lg-0">
                        <a class="nav-salon-switch" href="welcome.php" title="Choose Elegance Barber or Elegance Salon">
                            <i class="bi bi-grid-1x2-fill" style="color: var(--theme-primary);"></i>
                            <span>Choose Salon</span>
                        </a>
                    </li>

                    <?php if ($is_logged_in): ?>
                        <li class="nav-item dropdown ms-lg-3">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" style="background-color: var(--theme-card-bg); border-color: var(--theme-border);">
                                <li><a class="dropdown-item" style="color: var(--theme-text);" href="profile.php"><i class="bi bi-person"></i> Profile</a></li>
                                <li><a class="dropdown-item" style="color: var(--theme-text);" href="dashboard.php"><i class="bi bi-grid"></i> Dashboard</a></li>
                                <?php if ($is_admin): ?>
                                    <li><hr class="dropdown-divider" style="border-color: var(--theme-border);"></li>
                                    <li><a class="dropdown-item" style="color: var(--theme-text);" href="../admin/index.php"><i class="bi bi-shield-lock"></i> Admin Panel</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider" style="border-color: var(--theme-border);"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item ms-lg-3"><a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
                        <li class="nav-item"><a class="btn btn-pink ms-lg-2" href="signup.php" style="border-radius:50px;padding:8px 20px;">Sign Up</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <?php
}

function render_footer() {
    global $theme_details;
    $logo_icon = $theme_details['logo'] ?? 'bi-flower2';
    $logo_text = get_brand_name();
    ?>
    <footer class="footer mt-auto py-5">
        <div class="container">
            <div class="row g-4 text-start">
                <div class="col-lg-4 col-md-6">
                    <h4 class="mb-3" style="color: var(--theme-primary);"><i class="bi <?php echo htmlspecialchars($logo_icon); ?>"></i> <?php echo htmlspecialchars($logo_text); ?></h4>
                    <p style="color: var(--theme-text-muted);"><?php echo htmlspecialchars($theme_details['description']); ?></p>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <h5 style="color: rgba(255,255,255,0.9);">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="gallery.php">Gallery</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <h5 style="color: rgba(255,255,255,0.9);">Support</h5>
                    <ul class="list-unstyled">
                        <li><a href="book-appointment.php">Book Now</a></li>
                        <li><a href="membership.php">Membership</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-6">
                    <h5 style="color: rgba(255,255,255,0.9);">Newsletter</h5>
                    <div class="input-group">
                        <input type="email" class="form-control" placeholder="Your Email" style="background-color: rgba(255,255,255,0.1); color: #fff; border-color: var(--theme-border);">
                        <button class="btn btn-pink" type="button">Subscribe</button>
                    </div>
                </div>
            </div>
            <hr class="mt-4" style="border-color: var(--theme-border);">
            <div class="text-center">
                <p class="mb-0" style="color: var(--theme-text-muted);">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($logo_text); ?>. All Rights Reserved.</p>
            </div>
        </div>
    </footer>
    <?php
}
?>
