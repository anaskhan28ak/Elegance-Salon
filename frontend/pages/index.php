<?php require_once 'theme-helper.php'; $highlights = get_theme_highlights(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(get_brand_name()); ?> - Luxury Beauty & Grooming</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --pink: var(--theme-primary); --pink-dark: var(--theme-primary-dark); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Montserrat', sans-serif; overflow-x: hidden; }
        .hero { min-height: 100vh; display: flex; align-items: center; background: var(--theme-hero-bg); padding-top: 80px; }
        .hero h1 { font-family: var(--theme-font-heading); font-size: 4rem; font-weight: 700; color: #fff; line-height: 1.15; }
        .hero p { font-size: 1.15rem; color: rgba(255,255,255,0.9); }
        .btn-hero { background: var(--theme-primary); color: var(--theme-btn-text); padding: 14px 36px; border-radius: 50px; font-weight: 600; border: none; box-shadow: 0 5px 25px rgba(0,0,0,0.2); transition: 0.3s; text-decoration: none; display: inline-block; }
        .btn-hero:hover { transform: translateY(-3px); color: var(--theme-btn-text); box-shadow: 0 10px 35px rgba(0,0,0,0.25); }
        .btn-outline-hero { background: transparent; color: white; border: 2px solid rgba(255,255,255,0.8); padding: 12px 32px; border-radius: 50px; font-weight: 600; transition: 0.3s; text-decoration: none; display: inline-block; }
        .btn-outline-hero:hover { background: white; color: var(--theme-primary-dark); }
        .section-title { font-family: var(--theme-font-heading); font-size: 2.8rem; font-weight: 700; position: relative; color: var(--theme-text); }
        .section-title::after { content: ''; position: absolute; bottom: -10px; left: 50%; transform: translateX(-50%); width: 60px; height: 3px; background: linear-gradient(90deg, var(--pink), var(--pink-dark)); border-radius: 3px; }
        .service-card { background: var(--theme-card-bg); border-radius: 20px; overflow: hidden; transition: 0.4s; box-shadow: 0 5px 20px rgba(0,0,0,0.06); height: 100%; display: flex; flex-direction: column; border: var(--theme-card-border); }
        .service-card:hover { transform: translateY(-8px); box-shadow: 0 20px 50px rgba(0,0,0,0.12); }
        .service-card img { width: 100%; height: 220px; object-fit: cover; }
        .service-card .card-body { padding: 22px; display: flex; flex-direction: column; flex: 1; }
        .service-price { color: var(--pink); font-size: 1.4rem; font-weight: 700; }
        .gallery-preview img { width: 100%; height: 200px; object-fit: cover; border-radius: 14px; transition: 0.4s; }
        .gallery-preview img:hover { transform: scale(1.03); }
        .chatbot-toggle { position: fixed; bottom: 30px; right: 30px; background: linear-gradient(45deg, var(--pink), var(--pink-dark)); border: none; width: 60px; height: 60px; border-radius: 50%; color: var(--theme-btn-text); font-size: 1.8rem; box-shadow: 0 5px 25px rgba(0,0,0,0.2); z-index: 999; transition: 0.3s; }
        .chatbot-toggle:hover { transform: scale(1.1); }
        .chat-panel { position: fixed; right: 24px; bottom: 100px; width: min(360px, calc(100vw - 32px)); background: var(--theme-card-bg); border-radius: 18px; box-shadow: 0 18px 60px rgba(0,0,0,.2); z-index: 1000; display: none; overflow: hidden; border: var(--theme-card-border); }
        .chat-head { background: linear-gradient(45deg, var(--pink), var(--pink-dark)); color: var(--theme-btn-text); padding: 14px 16px; font-weight: 700; }
        .chat-body { height: 260px; overflow-y: auto; padding: 14px; background: var(--theme-section-bg); }
        .chat-msg { padding: 9px 12px; border-radius: 14px; margin-bottom: 8px; max-width: 85%; font-size: 14px; }
        .chat-msg.bot { background: var(--theme-card-bg); border: var(--theme-card-border); color: var(--theme-text); }
        .chat-msg.user { background: var(--pink); color: var(--theme-btn-text); margin-left: auto; }
        .chat-input { display: flex; gap: 8px; padding: 12px; border-top: 1px solid var(--theme-border); }
        @media (max-width: 768px) { .hero h1 { font-size: 2.4rem; } .hero { text-align: center; } .section-title { font-size: 2rem; } }
    </style>
    <?php render_theme_styles(); ?>
</head>
<body class="theme-<?php echo $selected_theme; ?>">
    <?php render_navbar('home'); ?>

    <section class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1><?php
                        if ($selected_theme === 'male') {
                            echo 'Precision Grooming <span style="color:var(--theme-primary);">& Styling</span>';
                        } else {
                            echo 'Where Beauty Meets <span style="color:#fff;">Elegance</span>';
                        }
                    ?></h1>
                    <p class="mt-3"><?php echo htmlspecialchars($theme_details['description']); ?></p>
                    <div class="mt-4">
                        <a href="gallery.php?ai=1" class="btn-hero me-2 mb-2"><i class="bi bi-stars"></i> Generate AI Image</a>
                        <a href="services.php" class="btn-outline-hero mb-2"><i class="bi bi-grid"></i> Our Services</a>
                    </div>
                </div>
                <div class="col-lg-6 text-center mt-4 mt-lg-0">
                    <img src="<?php echo htmlspecialchars($theme_details['banner_image']); ?>" alt="Salon Banner" class="img-fluid rounded-4 shadow-lg" style="max-height:480px; width:100%; object-fit:cover;">
                </div>
            </div>
        </div>
    </section>

    <!-- Service Icons -->
    <section class="py-5 theme-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title"><?php echo $selected_theme === 'male' ? 'Grooming Services' : 'Beauty Services'; ?></h2>
                <p class="text-theme-muted mt-3"><?php echo $selected_theme === 'male' ? 'Modern cuts, beard styling & premium grooming' : 'Elegant styling, makeup & restorative beauty care'; ?></p>
            </div>
            <div class="row g-4">
                <?php foreach ($highlights['service_icons'] as $item): ?>
                <div class="col-lg col-md-4 col-6">
                    <div class="theme-icon-card">
                        <i class="bi <?php echo htmlspecialchars($item['icon']); ?>"></i>
                        <h6 style="color: var(--theme-text); font-weight: 600;"><?php echo htmlspecialchars($item['title']); ?></h6>
                        <p class="small text-theme-muted mb-0"><?php echo htmlspecialchars($item['desc']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Signature Services -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Our Signature Services</h2>
                <p class="text-theme-muted mt-3">Expert treatments by our <?php echo $selected_theme === 'male' ? 'barbers' : 'beauticians'; ?></p>
            </div>
            <div class="row g-4" id="servicesContainer"></div>
            <div class="text-center mt-4">
                <a href="services.php" class="btn btn-outline-hero" style="border-color: var(--theme-primary); color: var(--theme-primary); background: transparent;">View All Services</a>
            </div>
        </div>
    </section>

    <!-- Promotions -->
    <section class="py-5 theme-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Special Offers</h2>
                <p class="text-theme-muted mt-3">Exclusive deals for <?php echo $selected_theme === 'male' ? 'gentlemen' : 'our beauty clients'; ?></p>
            </div>
            <div class="row g-4 justify-content-center">
                <?php foreach ($highlights['promotions'] as $promo): ?>
                <div class="col-md-5">
                    <div class="promo-card">
                        <span class="promo-badge"><?php echo htmlspecialchars($promo['badge']); ?></span>
                        <h5 style="color: var(--theme-text); font-weight: 700;"><?php echo htmlspecialchars($promo['title']); ?></h5>
                        <p class="text-theme-muted mb-2"><?php echo htmlspecialchars($promo['desc']); ?></p>
                        <strong style="color: var(--theme-primary); font-size: 1.3rem;"><?php echo htmlspecialchars($promo['price']); ?></strong>
                        <a href="book-appointment.php" class="btn btn-sm btn-theme mt-3" style="border-radius:50px;">Book Offer</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Gallery Preview -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Gallery</h2>
                <p class="text-theme-muted mt-3"><?php echo implode(' &bull; ', $highlights['gallery_labels']); ?></p>
            </div>
            <div class="row g-3 gallery-preview" id="galleryPreview"></div>
            <div class="text-center mt-4">
                <a href="gallery.php" class="btn btn-theme" style="border-radius:50px; padding: 10px 30px;">View Full Gallery</a>
            </div>
        </div>
    </section>

    <!-- Team Teaser -->
    <section class="py-5 theme-section">
        <div class="container text-center">
            <h2 class="section-title"><?php echo htmlspecialchars($highlights['staff_label']); ?></h2>
            <p class="text-theme-muted mt-3 mb-4">Meet the experts behind your transformation</p>
            <div class="row g-4 justify-content-center" id="teamPreview"></div>
            <a href="our-team.php" class="btn btn-outline-hero mt-4" style="border-color: var(--theme-primary); color: var(--theme-primary); background: transparent;">Meet Full Team</a>
        </div>
    </section>

    <?php render_footer(); ?>

    <div class="chat-panel" id="chatPanel">
        <div class="chat-head"><i class="bi bi-stars"></i> <?php echo htmlspecialchars(get_brand_name()); ?> AI</div>
        <div class="chat-body" id="chatBody">
            <div class="chat-msg bot">Hi! Ask me about <?php echo $selected_theme === 'male' ? 'grooming services, beard styling, or booking' : 'beauty services, bridal packages, or booking'; ?>.</div>
        </div>
        <form class="chat-input" id="chatForm">
            <input class="form-control" id="chatInput" placeholder="Ask something..." autocomplete="off">
            <button class="btn btn-theme" type="submit"><i class="bi bi-send"></i></button>
        </form>
    </div>
    <button class="chatbot-toggle" id="chatbotToggle" title="Chat"><i class="bi bi-chat-dots-fill"></i></button>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const themeGender = '<?php echo $selected_theme; ?>';
        const avatarBg = themeGender === 'male' ? 'f5c76a' : 'ff6b8b';

        $.ajax({
            url: '../../backend/api/services.php',
            data: { gender: themeGender },
            success: function(data) {
                let services = typeof data === 'string' ? JSON.parse(data) : data;
                let html = '';
                services.slice(0, 6).forEach(s => {
                    html += `<div class="col-lg-4 col-md-6">
                        <div class="service-card">
                            <img src="${s.image || 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=400'}" alt="${s.name}">
                            <div class="card-body">
                                <h5 style="color:var(--theme-text);">${s.name}</h5>
                                <p class="text-theme-muted small">${s.description || ''}</p>
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <span class="service-price">Rs. ${Number(s.price || 0).toLocaleString()}</span>
                                    <span class="text-theme-muted small"><i class="bi bi-clock"></i> ${s.duration} min</span>
                                </div>
                                <a href="book-appointment.php?service=${s.id}" class="btn btn-sm btn-theme w-100 mt-3" style="border-radius:50px;">Book Now</a>
                            </div>
                        </div>
                    </div>`;
                });
                $('#servicesContainer').html(html);
            }
        });

        $.ajax({
            url: '../../backend/api/gallery.php',
            data: { gender: themeGender },
            success: function(data) {
                let items = typeof data === 'string' ? JSON.parse(data) : data;
                let html = '';
                items.slice(0, 4).forEach(g => {
                    html += `<div class="col-md-3 col-6"><img src="${g.image}" alt="${g.title || ''}" class="shadow-sm"></div>`;
                });
                $('#galleryPreview').html(html || '<div class="col-12 text-center text-theme-muted">Gallery coming soon</div>');
            }
        });

        $.ajax({
            url: '../../backend/api/team.php',
            data: { gender: themeGender },
            success: function(data) {
                let team = typeof data === 'string' ? JSON.parse(data) : data;
                let html = '';
                team.slice(0, 3).forEach(t => {
                    html += `<div class="col-lg-3 col-md-4 col-6">
                        <div class="theme-icon-card">
                            <img src="${t.profile_picture || 'https://ui-avatars.com/api/?name='+encodeURIComponent(t.full_name)+'&background='+avatarBg+'&color=fff&size=120'}" alt="${t.full_name}" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--theme-primary);margin-bottom:10px;">
                            <h6 style="color:var(--theme-text);">${t.full_name}</h6>
                            <p class="small text-theme-muted mb-0">${t.specialization || ''}</p>
                        </div>
                    </div>`;
                });
                $('#teamPreview').html(html);
            }
        });

        $('#chatbotToggle').on('click', () => $('#chatPanel').toggle());
        $('#chatForm').on('submit', function(e) {
            e.preventDefault();
            const message = $('#chatInput').val().trim();
            if (!message) return;
            $('#chatBody').append(`<div class="chat-msg user">${message}</div>`);
            $('#chatInput').val('');
            $.ajax({
                url: '../../backend/api/chatbot.php',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ message, theme: themeGender }),
                success: function(res) {
                    res = typeof res === 'string' ? JSON.parse(res) : res;
                    $('#chatBody').append(`<div class="chat-msg bot">${res.reply || 'How can I help you?'}</div>`);
                    $('#chatBody').scrollTop($('#chatBody')[0].scrollHeight);
                }
            });
        });
    </script>
</body>
</html>
