<?php require_once 'theme-helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - Elegance Salon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --pink: var(--theme-primary);
            --pink-dark: var(--theme-primary-dark);
            --ink: #1d1d24;
        }
        body { font-family:'Segoe UI',sans-serif; background:#f8f9fa; }
        .navbar { background:rgba(255,255,255,.96); box-shadow:0 2px 20px rgba(0,0,0,.08); padding:15px 0; }
        .navbar-brand { font-size:1.8rem; font-weight:700; color:var(--pink); }
        .nav-link { font-weight:500; color:#333; margin:0 10px; }
        .nav-link:hover,.nav-link.active { color:var(--pink); }
        .page-head { margin-top:82px; padding:42px 0; background: var(--theme-hero-bg); }
        .gender-btn.active-female { background:var(--theme-primary); color:#fff; border-color:var(--theme-primary); }
        .gender-btn.active-male { background:#151515; color:#f5c76a; border-color:#151515; }
        .category-btn.active { background:var(--theme-primary); color:white; border-color:var(--theme-primary); }
        .service-card { height:100%; background:var(--theme-card-bg); border:1px solid var(--theme-border); border-radius:16px; overflow:hidden; box-shadow:0 6px 24px rgba(0,0,0,.05); display:flex; flex-direction:column; }
        .service-card img { width:100%; height:190px; object-fit:cover; background:#eee; }
        .service-card .body { padding:18px; display:flex; flex-direction:column; flex:1; }
        .service-card p { color:var(--theme-text-muted); min-height:48px; }
        .price { color:var(--pink); font-size:1.25rem; font-weight:800; }
        .footer { background:#1a1a2e; color:white; padding:35px 0; margin-top:40px; }
    </style>
    <?php render_theme_styles(); ?>
</head>
<body class="theme-<?php echo $selected_theme; ?>">
<?php render_navbar('services'); ?>

<section class="page-head">
    <div class="container text-center">
        <h1 class="fw-bold" style="color: #fff;">Service Catalog</h1>
        <p class="text-white-50 mb-0">Browse services for your selected salon profile.</p>
    </div>
</section>

<main class="container py-4">
    <div id="categoryContainer" class="d-flex flex-wrap justify-content-center gap-2 mb-4"></div>
    <div id="servicesContainer" class="row g-4"></div>
</main>

<?php render_footer(); ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(function () {
    let currentGender = '<?php echo $selected_theme; ?>';

    function money(value) {
        return 'Rs. ' + Number(value || 0).toLocaleString();
    }

    function loadCategories(gender) {
        $.getJSON('../../backend/api/service-categories.php', { gender }, function(data) {
            let html = '<button class="btn btn-outline-secondary category-btn active" data-category="all">All</button>';
            data.forEach(c => html += `<button class="btn btn-outline-secondary category-btn" data-category="${c.name}">${c.name}</button>`);
            $('#categoryContainer').html(html);
        });
    }

    function loadServices(gender, category = 'all') {
        $('#servicesContainer').html('<div class="col-12 text-center py-5">Loading...</div>');
        $.getJSON('../../backend/api/services.php', { gender, category: category }, function(data) {
            if (!data.length) {
                $('#servicesContainer').html('<div class="col-12 text-center py-5">No services found.</div>');
                return;
            }

            let html = '';
            data.forEach(s => {
                html += `
                    <div class="col-md-6 col-xl-4">
                        <div class="service-card">
                            <img src="${s.image || 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=600'}" alt="${s.name}">
                            <div class="body">
                                <div class="d-flex justify-content-between gap-2">
                                    <h5 class="fw-bold" style="color: var(--theme-text);">${s.name}</h5>
                                    <span class="badge bg-light text-dark">${s.gender_category || 'unisex'}</span>
                                </div>
                                <p style="color: var(--theme-text-muted);">${s.description || ''}</p>
                                <div class="small text-muted mb-2"><i class="bi bi-person-badge"></i> ${s.staff_role || 'Salon Expert'}</div>
                                <div class="small text-muted mb-2"><i class="bi bi-box"></i> ${s.products_used || 'Professional products'}</div>
                                <div class="mt-auto d-flex justify-content-between align-items-center">
                                    <span class="price">${money(s.price)}</span>
                                    <span class="text-muted"><i class="bi bi-clock"></i> ${s.duration || 30} min</span>
                                </div>
                                <a href="book-appointment.php?service=${s.id}" class="btn btn-sm mt-3 text-white" style="background:var(--theme-primary);border-radius:50px;">Book Now</a>
                            </div>
                        </div>
                    </div>`;
            });
            $('#servicesContainer').html(html);
        });
    }

    $(document).on('click', '.category-btn', function() {
        $('.category-btn').removeClass('active');
        $(this).addClass('active');
        loadServices(currentGender, $(this).data('category'));
    });

    loadCategories(currentGender);
    loadServices(currentGender);
});
</script>
</body>
</html>
