<?php
require_once 'theme-helper.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once __DIR__ . '/../../backend/config/database.php';
$pdo = (new Database())->getConnection();
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
$avatarBg = $selected_theme === 'male' ? 'f5c76a' : 'ff6b8b';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo htmlspecialchars(get_brand_name()); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root { --pink: var(--theme-primary); --pink-dark: var(--theme-primary-dark); }
        .profile-card { background: var(--theme-card-bg); border: var(--theme-card-border); border-radius: 24px; padding: 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); margin-top: 100px; color: var(--theme-text); }
        .profile-img { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid var(--pink); }
        .btn-update { background: var(--theme-primary); border: none; border-radius: 50px; padding: 12px; font-weight: 600; color: var(--theme-btn-text); width: 100%; transition: 0.3s; }
        .btn-update:hover { background: var(--theme-primary-dark); transform: translateY(-2px); color: var(--theme-btn-text); }
    </style>
    <?php render_theme_styles(); ?>
</head>
<body class="theme-<?php echo $selected_theme; ?>">
    <?php render_navbar('profile'); ?>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="profile-card text-center">
                    <img src="<?= htmlspecialchars($user['profile_picture'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user['full_name']).'&background='.$avatarBg.'&color=fff&size=120') ?>" class="profile-img" alt="Profile">
                    <h3 class="mt-3"><?= htmlspecialchars($user['full_name']) ?></h3>
                    <p class="text-theme-muted"><?= htmlspecialchars($user['email']) ?></p>
                    <form id="profileForm">
                        <div class="row text-start">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="mb-3 text-start">
                            <label class="form-label">Gender</label>
                            <div class="d-flex gap-3 flex-wrap">
                                <div class="form-check"><input class="form-check-input" type="radio" name="gender" value="male" <?= $user['gender'] === 'male' ? 'checked' : '' ?>> <label class="form-check-label">Male</label></div>
                                <div class="form-check"><input class="form-check-input" type="radio" name="gender" value="female" <?= $user['gender'] === 'female' ? 'checked' : '' ?>> <label class="form-check-label">Female</label></div>
                                <div class="form-check"><input class="form-check-input" type="radio" name="gender" value="other" <?= $user['gender'] === 'other' ? 'checked' : '' ?>> <label class="form-check-label">Other</label></div>
                            </div>
                        </div>
                        <button type="submit" class="btn-update"><i class="bi bi-check-circle"></i> Update Profile</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php render_footer(); ?>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $('#profileForm').submit(function(e) {
            e.preventDefault();
            $.post('../../backend/api/update-profile.php', $(this).serialize(), function() {
                alert('Profile updated successfully!');
                location.reload();
            });
        });
    </script>
</body>
</html>
