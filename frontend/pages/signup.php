<?php require_once 'theme-helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - <?php echo htmlspecialchars(get_brand_name()); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php render_auth_styles(); ?>
    <style>
        .gender-option { cursor: pointer; padding: 15px; border: 2px solid var(--theme-border); border-radius: 15px; text-align: center; transition: 0.3s; color: var(--theme-text); }
        .gender-option:hover { border-color: var(--theme-primary); }
        .gender-option.selected { border-color: var(--theme-primary); background: rgba(245,199,106,0.08); }
        body.theme-female .gender-option.selected { background: rgba(255,107,139,0.1); }
        .gender-option i { font-size: 2rem; display: block; margin-bottom: 5px; color: var(--theme-primary); }
    </style>
</head>
<body class="auth-page theme-<?php echo $selected_theme; ?>">
    <div class="container">
        <div class="auth-card" style="max-width: 520px;">
            <div class="text-center mb-4">
                <i class="bi <?php echo htmlspecialchars($theme_details['logo']); ?> brand-icon"></i>
                <h2 class="mt-2">Create Account</h2>
                <p class="text-theme-muted">Join <?php echo htmlspecialchars(get_brand_name()); ?></p>
            </div>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            <form action="../../backend/api/auth-process.php?action=signup" method="POST">
                <div class="mb-3">
                    <input type="text" name="full_name" class="form-control" placeholder="Full Name" required>
                </div>
                <div class="mb-3">
                    <input type="email" name="email" class="form-control" placeholder="Email Address" required>
                </div>
                <div class="mb-3">
                    <input type="tel" name="phone" class="form-control" placeholder="Phone Number">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" style="color: var(--theme-text);">Gender</label>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="gender-option <?php echo $selected_theme === 'male' ? 'selected' : ''; ?>" onclick="selectGender(this, 'male')">
                                <i class="bi bi-gender-male"></i><span>Male</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="gender-option <?php echo $selected_theme === 'female' ? 'selected' : ''; ?>" onclick="selectGender(this, 'female')">
                                <i class="bi bi-gender-female"></i><span>Female</span>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="gender" id="gender" value="<?php echo $selected_theme === 'male' ? 'male' : 'female'; ?>">
                </div>
                <div class="mb-3">
                    <input type="password" name="password" class="form-control" placeholder="Password (min 6 characters)" required>
                </div>
                <div class="mb-3">
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required>
                </div>
                <button type="submit" class="btn-auth"><i class="bi bi-person-plus"></i> Create Account</button>
            </form>
            <hr class="my-4" style="border-color: var(--theme-border);">
            <div class="text-center">
                <p class="mb-0 text-theme-muted">Already have an account? <a href="login.php">Sign In</a></p>
            </div>
        </div>
    </div>
    <script>
        function selectGender(el, gender) {
            document.querySelectorAll('.gender-option').forEach(opt => opt.classList.remove('selected'));
            el.classList.add('selected');
            document.getElementById('gender').value = gender;
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
