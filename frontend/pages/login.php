<?php require_once 'theme-helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars(get_brand_name()); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php render_auth_styles(); ?>
</head>
<body class="auth-page theme-<?php echo $selected_theme; ?>">
    <div class="container">
        <div class="auth-card">
            <div class="text-center mb-4">
                <i class="bi <?php echo htmlspecialchars($theme_details['logo']); ?> brand-icon"></i>
                <h2 class="mt-2">Welcome Back</h2>
                <p class="text-theme-muted">Sign in to <?php echo htmlspecialchars(get_brand_name()); ?></p>
            </div>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <form action="../../backend/api/auth-process.php?action=login" method="POST">
                <div class="mb-3">
                    <input type="email" name="email" class="form-control" placeholder="Email Address" required autocomplete="email">
                </div>
                <div class="mb-3">
                    <input type="password" name="password" class="form-control" placeholder="Password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn-auth">Login <i class="bi bi-arrow-right"></i></button>
            </form>
            <hr class="my-4" style="border-color: var(--theme-border);">
            <div class="text-center">
                <p class="mb-0 text-theme-muted">New here? <a href="signup.php">Create Account</a></p>
                <p class="mt-2 mb-0"><a href="welcome.php" class="small">Choose Barber or Salon</a></p>
            </div>
            <div class="mt-3 p-3 rounded" style="background: var(--theme-section-bg);">
                <small class="text-theme-muted">Demo: admin@elegancesalon.com / password</small>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
