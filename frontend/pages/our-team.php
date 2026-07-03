<?php require_once 'theme-helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Team - Elegance Salon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --pink: var(--theme-primary);
            --pink-dark: var(--theme-primary-dark);
        }
        body { font-family: 'Segoe UI', sans-serif; background: #f8f9fa; }
        .navbar { background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); box-shadow: 0 2px 20px rgba(0,0,0,0.08); padding: 15px 0; }
        .navbar-brand { font-size: 1.8rem; font-weight: 700; color: var(--pink); }
        .navbar-brand i { color: var(--pink); }
        .nav-link { font-weight: 500; color: #333; margin: 0 10px; transition: 0.3s; }
        .nav-link:hover { color: var(--pink); }
        .section-title { font-family: 'Cormorant Garamond', serif; font-size: 2.8rem; font-weight: 700; position: relative; }
        .section-title::after { content: ''; position: absolute; bottom: -10px; left: 50%; transform: translateX(-50%); width: 60px; height: 3px; background: linear-gradient(90deg, var(--pink), var(--pink-dark)); border-radius: 3px; }
        .team-card { text-align: center; padding: 30px; background: var(--theme-card-bg); border-radius: 20px; transition: 0.4s; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: var(--theme-card-border); }
        .team-card:hover { transform: translateY(-10px); box-shadow: 0 20px 50px rgba(0,0,0,0.1); }
        .team-card img { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid var(--pink); margin-bottom: 15px; }
        .team-card .social-links a { color: var(--theme-text-muted); margin: 0 8px; transition: 0.3s; }
        .team-card .social-links a:hover { color: var(--pink); }
        .footer { background: #1a1a2e; color: white; padding: 60px 0 30px; }
        .footer a { color: rgba(255,255,255,0.7); text-decoration: none; transition: 0.3s; }
        .footer a:hover { color: var(--pink); }
    </style>
    <?php render_theme_styles(); ?>
</head>
<body class="theme-<?php echo $selected_theme; ?>">
    <?php render_navbar('team'); ?>

    <section class="py-5" style="margin-top:80px;">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title" style="color: var(--theme-text);"><?php echo htmlspecialchars(get_theme_highlights()['staff_label']); ?></h2>
                <p class="text-muted">Passionate professionals dedicated to your styling and beauty</p>
            </div>
            <div class="row g-4 justify-content-center" id="teamContainer"></div>
        </div>
    </section>

    <?php render_footer(); ?>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $.ajax({
            url: '../../backend/api/team.php',
            type: 'GET',
            data: { gender: '<?php echo $selected_theme; ?>' },
            success: function(data) {
                let team = typeof data === 'string' ? JSON.parse(data) : data;
                let html = '';
                team.forEach(t => {
                    html += `
                        <div class="col-lg-4 col-md-6">
                            <div class="team-card">
                                <img src="${t.profile_picture || 'https://ui-avatars.com/api/?name='+t.full_name+'&background=' + ('<?php echo $selected_theme === 'male' ? 'f5c76a' : 'ff6b8b'; ?>') + '&color=fff&size=150'}" alt="${t.full_name}">
                                <h5 style="color: var(--theme-text); font-weight: 700; margin-top: 10px;">${t.full_name}</h5>
                                <p class="text-muted small">${t.specialization || 'Salon Expert'}</p>
                                <p class="text-muted small"><i class="bi bi-star"></i> ${t.experience_years || 0} years experience</p>
                                <div class="social-links mt-3">
                                    <a href="#"><i class="bi bi-instagram"></i></a>
                                    <a href="#"><i class="bi bi-facebook"></i></a>
                                    <a href="#"><i class="bi bi-twitter"></i></a>
                                </div>
                            </div>
                        </div>
                    `;
                });
                $('#teamContainer').html(html || '<div class="col-12 text-center"><p style="color: var(--theme-text);">No team members found</p></div>');
            }
        });
    </script>
</body>
</html>
