<?php require_once 'theme-helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery - Elegance Salon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --pink: var(--theme-primary);
            --pink-dark: var(--theme-primary-dark);
            --pink-light: rgba(255, 107, 139, 0.2);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Montserrat', sans-serif;
            background: #f8f9fa;
            padding-top: 80px;
        }

        /* ===== NAVBAR ===== */
        .navbar {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            padding: 12px 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        .navbar-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--pink);
        }
        .navbar-brand i { color: var(--pink); }
        .nav-link {
            font-weight: 500;
            color: #333;
            margin: 0 10px;
            transition: 0.3s;
        }
        .nav-link:hover, .nav-link.active { color: var(--pink); }

        /* ===== HERO ===== */
        .gallery-hero {
            background: var(--theme-hero-bg);
            padding: 80px 0 60px;
            text-align: center;
            margin-top: -80px;
            position: relative;
            overflow: hidden;
        }
        .gallery-hero::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 60px;
            background: var(--theme-body-bg);
            border-radius: 50% 50% 0 0 / 30% 30% 0 0;
        }
        .gallery-hero h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 3.5rem;
            font-weight: 700;
            color: white;
        }
        .gallery-hero p {
            color: rgba(255,255,255,0.9);
            font-size: 1.2rem;
        }

        /* ===== FILTER ===== */
        .filter-section {
            background: var(--theme-card-bg);
            border-radius: 16px;
            padding: 18px 25px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.06);
            margin-bottom: 30px;
            text-align: center;
            border: 1px solid var(--theme-border);
        }
        .filter-btn {
            border: 2px solid var(--theme-border);
            background: transparent;
            padding: 8px 24px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s;
            color: var(--theme-text-muted);
            margin: 4px;
        }
        .filter-btn:hover {
            border-color: var(--pink);
            color: var(--pink);
        }
        .filter-btn.active {
            background: var(--theme-primary);
            border-color: var(--theme-primary);
            color: <?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>;
        }

        /* ===== GALLERY GRID ===== */
        .gallery-item {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }
        .gallery-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        .gallery-item img {
            width: 100%;
            height: 320px;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            object-position: center top;
            transition: 0.5s;
            display: block;
            background: #111;
        }
        .gallery-item:hover img {
            transform: scale(1.05);
        }

        .gallery-item .overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 30px 25px 25px;
            background: linear-gradient(transparent, rgba(0,0,0,0.85));
            color: white;
            opacity: 0;
            transition: all 0.4s;
        }
        .gallery-item:hover .overlay {
            opacity: 1;
        }
        .gallery-item .overlay h5 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .gallery-item .overlay p {
            font-size: 13px;
            opacity: 0.8;
            margin: 0;
        }
        .gallery-item .overlay .badge-category {
            background: rgba(255,255,255,0.2);
            padding: 3px 14px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 500;
            backdrop-filter: blur(5px);
            margin-top: 8px;
            display: inline-block;
        }

        /* ===== FEATURED BADGE ===== */
        .featured-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--theme-primary);
            color: <?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>;
            padding: 4px 16px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
            box-shadow: 0 3px 15px rgba(0,0,0,0.2);
            z-index: 2;
            letter-spacing: 0.5px;
        }

        /* ===== PREMIUM MODALS ===== */
        .modal-glass {
            background: rgba(15, 15, 20, 0.55);
            backdrop-filter: blur(12px);
        }
        .modal-glass .modal-content {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.35);
            border-radius: 24px;
            box-shadow: 0 25px 80px rgba(0,0,0,0.25);
            color: var(--theme-text);
        }
        body.theme-male .modal-glass .modal-content {
            background: rgba(24, 24, 28, 0.95);
            border-color: rgba(245,199,106,0.2);
        }
        .modal-platinum-badge {
            background: linear-gradient(135deg, #b8860b, #f5c76a, #fff3cd);
            color: #111;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            padding: 4px 12px;
            border-radius: 50px;
            display: inline-block;
        }
        .detail-preview-img {
            width: 100%;
            max-height: 72vh;
            object-fit: contain;
            border-radius: 16px;
            background: rgba(0,0,0,0.12);
        }
        .modal-action-btn {
            border-radius: 50px;
            padding: 10px 18px;
            font-weight: 600;
            border: 1px solid var(--theme-border);
            background: var(--theme-card-bg);
            color: var(--theme-text);
            transition: 0.25s;
        }
        .modal-action-btn:hover, .modal-action-btn.active-like, .modal-action-btn.active-save {
            border-color: var(--theme-primary);
            color: var(--theme-primary);
        }
        .btn-ai-tryon {
            background: linear-gradient(135deg, #b8860b, #f5c76a);
            color: #111;
            border: none;
            border-radius: 50px;
            padding: 12px 24px;
            font-weight: 700;
        }
        .btn-ai-tryon:hover { transform: translateY(-2px); color: #111; box-shadow: 0 8px 25px rgba(245,199,106,0.4); }
        .ai-instruction-icon {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #b8860b, #f5c76a);
            color: #111;
            font-size: 1.8rem;
            box-shadow: 0 10px 35px rgba(184,134,11,0.28);
        }
        .ai-steps {
            display: grid;
            gap: 12px;
            margin: 22px 0;
            text-align: left;
        }
        .ai-step {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(255,255,255,0.55);
            border: 1px solid rgba(255,255,255,0.35);
        }
        body.theme-male .ai-step {
            background: rgba(255,255,255,0.06);
            border-color: rgba(245,199,106,0.16);
        }
        .ai-step span {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            flex: 0 0 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--theme-primary);
            color: var(--theme-btn-text);
            font-weight: 800;
            font-size: 13px;
        }
        #resultModal .modal-dialog {
            max-width: min(1320px, calc(100vw - 32px));
        }
        #resultModal .modal-body {
            padding: 0 24px 24px;
        }
        .compare-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            align-items: start;
        }
        .compare-grid img {
            width: 100%;
            height: min(64vh, 620px);
            min-height: 420px;
            border-radius: 14px;
            object-fit: contain;
            object-position: center;
            background: rgba(0,0,0,0.18);
            display: block;
        }
        .ai-loading {
            text-align: center;
            padding: 40px;
        }
        .ai-loading .spinner-border { color: var(--theme-primary); }
        @media (max-width: 768px) {
            .compare-grid { grid-template-columns: 1fr; }
            .compare-grid img {
                height: auto;
                min-height: 0;
                max-height: 68vh;
            }
            .detail-preview-img { max-height: 68vh; }
        }

        /* ===== NO RESULTS ===== */
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: var(--theme-card-bg);
            border-radius: 20px;
            border: 1px solid var(--theme-border);
        }
        .no-results i { font-size: 4rem; color: var(--theme-border); }
        .no-results h4 { color: var(--theme-text-muted); margin-top: 15px; }

        /* ===== FOOTER ===== */
        .footer {
            background: #1a1a2e;
            color: white;
            padding: 50px 0 25px;
            margin-top: 50px;
        }
        .footer a { color: rgba(255,255,255,0.6); text-decoration: none; transition: 0.3s; }
        .footer a:hover { color: var(--pink); }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .gallery-hero h1 { font-size: 2.2rem; }
            .filter-section { padding: 12px; }
            .filter-btn { padding: 5px 14px; font-size: 12px; }
            .gallery-item img { height: 240px; }
            .detail-preview-img { max-height: 66vh; }
        }
        @media (max-width: 576px) {
            .gallery-item img { height: 220px; }
            #resultModal .modal-dialog {
                max-width: calc(100vw - 16px);
                margin-left: auto;
                margin-right: auto;
            }
            #resultModal .modal-body {
                padding: 0 14px 18px;
            }
        }
    </style>
    <?php render_theme_styles(); ?>
</head>
<body class="theme-<?php echo $selected_theme; ?>">

    <?php render_navbar('gallery'); ?>

    <!-- ===== HERO SECTION ===== -->
    <section class="gallery-hero">
        <div class="container">
            <h1 style="color: #fff;">📸 Our Gallery</h1>
            <p class="text-white-50">Explore our stunning transformations and beautiful work</p>
        </div>
    </section>

    <!-- ===== GALLERY SECTION ===== -->
    <section class="py-4">
        <div class="container">

            <!-- Filter -->
            <div class="filter-section">
                <div class="d-flex flex-wrap justify-content-center gap-1">
                    <?php foreach (get_gallery_filters() as $i => $f): ?>
                    <button class="filter-btn <?php echo $i === 0 ? 'active' : ''; ?>" data-filter="<?php echo htmlspecialchars($f['filter']); ?>">
                        <i class="bi <?php echo htmlspecialchars($f['icon']); ?>"></i> <?php echo htmlspecialchars($f['label']); ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Gallery Grid -->
            <div class="row g-4" id="galleryContainer">
                <!-- Gallery loaded via AJAX -->
            </div>

        </div>
    </section>

    <!-- Gallery Detail Modal -->
    <div class="modal fade modal-glass" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" id="detailTitle">Gallery</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-0">
                    <img id="detailImage" class="detail-preview-img mb-3" src="" alt="">
                    <p class="text-theme-muted mb-2" id="detailDesc"></p>
                    <span class="badge rounded-pill" style="background:var(--theme-primary);color:var(--theme-btn-text);" id="detailCategory"></span>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button class="modal-action-btn" id="btnLike"><i class="bi bi-heart"></i> Like</button>
                        <button class="modal-action-btn" id="btnSave"><i class="bi bi-bookmark"></i> Save</button>
                        <button class="btn-ai-tryon ms-auto" id="btnTryAi"><i class="bi bi-stars"></i> Try This Style With AI</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Instructions Modal -->
    <div class="modal fade modal-glass" id="aiInstructionsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-center p-3">
                <div class="modal-body">
                    <div class="ai-instruction-icon mb-3"><i class="bi bi-magic"></i></div>
                    <h4 class="fw-bold">Generate Your AI Style Preview</h4>
                    <p class="text-theme-muted mb-0">Select any gallery style, upload your clear photo, and let AI show your salon transformation.</p>
                    <div class="ai-steps">
                        <div class="ai-step"><span>1</span><div><strong>Choose a gallery style</strong><br><small class="text-theme-muted">Click any look you want to try.</small></div></div>
                        <div class="ai-step"><span>2</span><div><strong>Click Try This Style With AI</strong><br><small class="text-theme-muted">Platinum membership is required for generation.</small></div></div>
                        <div class="ai-step"><span>3</span><div><strong>Upload a front-facing photo</strong><br><small class="text-theme-muted">Use JPG, PNG, or WEBP with good lighting.</small></div></div>
                        <div class="ai-step"><span>4</span><div><strong>Generate and book</strong><br><small class="text-theme-muted">Preview the result, then book the selected style.</small></div></div>
                    </div>
                    <button class="btn btn-ai-tryon w-100" data-bs-dismiss="modal">Start From Gallery</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Platinum Upgrade Modal -->
    <div class="modal fade modal-glass" id="upgradeModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-center p-2">
                <div class="modal-body">
                    <span class="modal-platinum-badge mb-3">PLATINUM EXCLUSIVE</span>
                    <h4 class="fw-bold mt-2">Upgrade to Platinum Membership</h4>
                    <p class="text-theme-muted">Access AI Hairstyle Visualization — upload your photo and preview salon styles instantly.</p>
                    <ul class="list-unstyled text-start my-4">
                        <li class="mb-2"><i class="bi bi-check-circle-fill" style="color:var(--theme-primary);"></i> AI Try-On with your photo</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill" style="color:var(--theme-primary);"></i> Save generated previews</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill" style="color:var(--theme-primary);"></i> VIP booking & 25% off services</li>
                    </ul>
                    <a href="membership.php" class="btn btn-ai-tryon w-100 mb-2">Upgrade to Platinum</a>
                    <button class="btn btn-outline-secondary w-100 rounded-pill" data-bs-dismiss="modal">Maybe Later</button>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Generator Modal -->
    <div class="modal fade modal-glass" id="aiModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <div>
                        <span class="modal-platinum-badge">PLATINUM AI</span>
                        <h5 class="modal-title fw-bold mt-2">AI Style Generator</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="aiForm">
                        <input type="hidden" id="aiGalleryId" name="gallery_id">
                        <input type="hidden" id="aiStyleName" name="style_name">
                        <input type="hidden" id="aiStyleImage" name="style_image">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Upload Photo (JPG, PNG, WEBP)</label>
                            <input type="file" class="form-control" name="photo" id="aiPhoto" accept=".jpg,.jpeg,.png,.webp" required>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Gender</label>
                                <select class="form-select" name="gender" id="aiGender">
                                    <option value="female">Female</option>
                                    <option value="male">Male</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Face Shape</label>
                                <select class="form-select" name="face_shape" id="aiFaceShape">
                                    <option value="oval">Oval</option>
                                    <option value="round">Round</option>
                                    <option value="square">Square</option>
                                    <option value="diamond">Diamond</option>
                                    <option value="heart">Heart</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Hair Length</label>
                                <select class="form-select" name="hair_length" id="aiHairLength">
                                    <option value="short">Short</option>
                                    <option value="medium">Medium</option>
                                    <option value="long">Long</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3 mt-3">
                            <label class="form-label">Selected Gallery Style</label>
                            <input type="text" class="form-control" id="aiStyleDisplay" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Optional Custom Instructions</label>
                            <textarea class="form-control" name="prompt" id="aiPrompt" rows="2" placeholder="e.g. softer layers, rose gold highlights, neat beard line..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-ai-tryon w-100" id="btnGenerateAi">
                            <i class="bi bi-magic"></i> Generate AI Preview
                        </button>
                    </form>
                    <div class="ai-loading d-none" id="aiLoading">
                        <div class="spinner-border mb-3"></div>
                        <p class="text-theme-muted">Creating your salon-quality preview... This may take up to 60 seconds.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Result Modal -->
    <div class="modal fade modal-glass" id="resultModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Your AI Preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="compare-grid mb-4">
                        <div>
                            <p class="small fw-bold mb-2">Original</p>
                            <img id="resultOriginal" src="" alt="Original">
                        </div>
                        <div>
                            <p class="small fw-bold mb-2">AI Preview</p>
                            <img id="resultGenerated" src="" alt="Generated">
                        </div>
                    </div>
                    <p class="text-center text-theme-muted mb-4">Would you like to book this style?</p>
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <a id="btnBookStyle" class="btn btn-ai-tryon" href="#"><i class="bi bi-calendar-check"></i> Book Appointment</a>
                        <button class="modal-action-btn" id="btnDownloadResult"><i class="bi bi-download"></i> Download</button>
                        <button class="modal-action-btn" id="btnShareResult"><i class="bi bi-share"></i> Share</button>
                        <button class="modal-action-btn" data-bs-dismiss="modal"><i class="bi bi-bookmark"></i> Save For Later</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Login prompt modal -->
    <div class="modal fade modal-glass" id="loginModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-center p-3">
                <div class="modal-body">
                    <i class="bi bi-person-lock fs-1" style="color:var(--theme-primary);"></i>
                    <h5 class="mt-3 fw-bold">Login Required</h5>
                    <p class="text-theme-muted">Please login to like, save, or use AI Try-On features.</p>
                    <a href="login.php" class="btn btn-ai-tryon w-100 mt-2">Login</a>
                </div>
            </div>
        </div>
    </div>

    <?php render_footer(); ?>

    <!-- ===== SCRIPTS ===== -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            let currentFilter = 'all';
            let galleryItems = [];
            let currentItem = null;
            let membershipStatus = { logged_in: false, can_use_ai: false, is_platinum: false };
            let userLikes = [];
            let userSaves = [];
            const themeGender = '<?php echo $selected_theme; ?>';

            const detailModal = new bootstrap.Modal('#detailModal');
            const upgradeModal = new bootstrap.Modal('#upgradeModal');
            const aiModal = new bootstrap.Modal('#aiModal');
            const aiInstructionsModal = new bootstrap.Modal('#aiInstructionsModal');
            const resultModal = new bootstrap.Modal('#resultModal');
            const loginModal = new bootstrap.Modal('#loginModal');
            const openAiInstructions = new URLSearchParams(window.location.search).get('ai') === '1';

            function loadMembershipStatus() {
                $.getJSON('../../backend/api/membership-status.php', function(data) {
                    membershipStatus = data;
                });
            }

            function loadUserGalleryState() {
                $.getJSON('../../backend/api/gallery-user-state.php', function(data) {
                    userLikes = data.liked || [];
                    userSaves = data.saved || [];
                });
            }

            function loadGallery(filter = 'all') {
                $.ajax({
                    url: '../../backend/api/gallery.php',
                    type: 'GET',
                    data: { gender: themeGender },
                    cache: false,
                    dataType: 'json',
                    success: function(data) {
                        galleryItems = data;
                        let filtered = data;
                        if (filter !== 'all') {
                            filtered = filtered.filter(g => g.category === filter);
                        }

                        let html = '';
                        if (!filtered.length) {
                            html = `<div class="col-12"><div class="no-results"><i class="bi bi-images"></i><h4>No images found</h4></div></div>`;
                        } else {
                            filtered.forEach(g => {
                                html += `
                                    <div class="col-lg-4 col-md-6 gallery-item" data-id="${g.id}">
                                        ${parseInt(g.is_featured) === 1 ? '<span class="featured-badge"><i class="bi bi-star-fill"></i> Featured</span>' : ''}
                                        <img src="${g.image}" alt="${g.title || 'Gallery'}" loading="lazy">
                                        <div class="overlay">
                                            <h5>${g.title || 'Untitled'}</h5>
                                            <p>${g.description || ''}</p>
                                            <span class="badge-category"><i class="bi bi-tag"></i> ${g.category || 'General'}</span>
                                        </div>
                                    </div>`;
                            });
                        }
                        $('#galleryContainer').html(html);
                    }
                });
            }

            function openDetail(item) {
                currentItem = item;
                $('#detailImage').attr('src', item.image);
                $('#detailTitle').text(item.title || 'Gallery Style');
                $('#detailDesc').text(item.description || '');
                $('#detailCategory').text(item.category || 'General');
                $('#btnLike').toggleClass('active-like', userLikes.includes(parseInt(item.id)));
                $('#btnSave').toggleClass('active-save', userSaves.includes(parseInt(item.id)));
                detailModal.show();
            }

            function requireLogin() {
                if (!membershipStatus.logged_in) {
                    loginModal.show();
                    return false;
                }
                return true;
            }

            $('.filter-btn').click(function() {
                $('.filter-btn').removeClass('active');
                $(this).addClass('active');
                currentFilter = $(this).data('filter');
                loadGallery(currentFilter);
            });

            $(document).on('click', '.gallery-item', function() {
                const id = parseInt($(this).data('id'));
                const item = galleryItems.find(g => parseInt(g.id) === id);
                if (item) openDetail(item);
            });

            $('#btnLike').click(function() {
                if (!requireLogin() || !currentItem) return;
                const id = parseInt(currentItem.id);
                const action = userLikes.includes(id) ? 'unlike' : 'like';
                $.ajax({
                    url: '../../backend/api/gallery-interact.php',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ gallery_id: id, action }),
                    success: function(res) {
                        if (res.liked) userLikes.push(id);
                        else userLikes = userLikes.filter(x => x !== id);
                        $('#btnLike').toggleClass('active-like', res.liked);
                    }
                });
            });

            $('#btnSave').click(function() {
                if (!requireLogin() || !currentItem) return;
                const id = parseInt(currentItem.id);
                const action = userSaves.includes(id) ? 'unsave' : 'save';
                $.ajax({
                    url: '../../backend/api/gallery-interact.php',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ gallery_id: id, action }),
                    success: function(res) {
                        if (res.saved) userSaves.push(id);
                        else userSaves = userSaves.filter(x => x !== id);
                        $('#btnSave').toggleClass('active-save', res.saved);
                    }
                });
            });

            $('#btnTryAi').click(function() {
                if (!requireLogin() || !currentItem) return;
                if (!membershipStatus.can_use_ai) {
                    upgradeModal.show();
                    return;
                }
                $('#aiGalleryId').val(currentItem.id);
                $('#aiStyleName').val(currentItem.title || 'Salon Style');
                $('#aiStyleImage').val(currentItem.image);
                $('#aiStyleDisplay').val(currentItem.title || 'Salon Style');
                $('#aiGender').val(themeGender);
                $('#aiPhoto').val('');
                $('#aiPrompt').val('');
                $('#aiLoading').addClass('d-none');
                $('#aiForm').removeClass('d-none');
                detailModal.hide();
                aiModal.show();
            });

            $('#aiForm').submit(function(e) {
                e.preventDefault();
                if (!membershipStatus.can_use_ai) {
                    upgradeModal.show();
                    return;
                }
                const formData = new FormData(this);
                $('#aiForm').addClass('d-none');
                $('#aiLoading').removeClass('d-none');
                $('#btnGenerateAi').prop('disabled', true);

                $.ajax({
                    url: '../../backend/api/ai-generate.php',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        aiModal.hide();
                        $('#resultOriginal').attr('src', res.original_image);
                        $('#resultGenerated').attr('src', res.generated_image);
                        const styleName = encodeURIComponent(res.style_name || 'AI Style');
                        $('#btnBookStyle').attr('href', `book-appointment.php?ai_style=${styleName}&gallery_id=${currentItem.id}&notes=AI preview: ${res.style_name}`);
                        resultModal.show();
                    },
                    error: function(xhr) {
                        let res = {};
                        try { res = JSON.parse(xhr.responseText); } catch (e) {}
                        if (res.error === 'platinum_required') upgradeModal.show();
                        else alert(res.error || 'AI generation failed. Please try again.');
                        $('#aiForm').removeClass('d-none');
                        $('#aiLoading').addClass('d-none');
                    },
                    complete: function() {
                        $('#btnGenerateAi').prop('disabled', false);
                    }
                });
            });

            $('#btnDownloadResult').click(function() {
                const link = document.createElement('a');
                link.href = $('#resultGenerated').attr('src');
                link.download = 'elegance-ai-preview.png';
                link.click();
            });

            $('#btnShareResult').click(function() {
                const url = $('#resultGenerated').attr('src');
                if (navigator.share) {
                    navigator.share({ title: 'My Elegance Salon AI Preview', url });
                } else {
                    navigator.clipboard.writeText(window.location.origin + url);
                    alert('Preview link copied!');
                }
            });

            loadMembershipStatus();
            loadUserGalleryState();
            loadGallery('all');

            if (openAiInstructions) {
                setTimeout(function() {
                    aiInstructionsModal.show();
                }, 450);
            }
        });
    </script>
</body>
</html>
