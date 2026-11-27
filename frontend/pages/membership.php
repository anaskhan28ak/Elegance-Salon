<?php require_once 'theme-helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership - Elegance Salon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root { --pink: var(--theme-primary); --pink-dark: var(--theme-primary-dark); }
        body { font-family: 'Segoe UI', sans-serif; background: #f8f9fa; }
        .section-title { font-family: 'Cormorant Garamond', serif; font-size: 2.8rem; font-weight: 700; position: relative; }
        .membership-card { background: var(--theme-card-bg); border-radius: 25px; padding: 35px; text-align: center; transition: 0.3s; height: 100%; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: var(--theme-card-border); color: var(--theme-text); }
        .membership-card:hover { transform: translateY(-10px); box-shadow: 0 20px 50px rgba(0,0,0,0.12); }
        .membership-card.popular { border: 3px solid var(--pink); position: relative; }
        .membership-card .popular-badge { position: absolute; top: -12px; right: 20px; background: var(--pink); color: <?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>; padding: 3px 20px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .membership-card .price { font-size: 3rem; font-weight: 700; color: var(--pink); }
        .membership-card .features { list-style: none; padding: 0; text-align: left; }
        .membership-card .features li { padding: 8px 0; border-bottom: 1px solid var(--theme-border); }
        .membership-card .features li i { color: var(--pink); margin-right: 10px; }
        .status-banner { border-radius: 16px; padding: 16px 20px; margin-bottom: 24px; border: 1px solid var(--theme-border); background: var(--theme-card-bg); }
        .form-select { background-color: var(--theme-card-bg); color: var(--theme-text); border-color: var(--theme-border); }
    </style>
    <?php render_theme_styles(); ?>
</head>
<body class="theme-<?php echo $selected_theme; ?>">
    <?php render_navbar('membership'); ?>

    <section class="py-5" style="margin-top:80px; background: var(--theme-hero-bg);">
        <div class="container">
            <?php if(isset($_SESSION['membership_notice'])): ?>
                <div class="alert alert-warning text-center mb-4">
                    <?= htmlspecialchars($_SESSION['membership_notice']); unset($_SESSION['membership_notice']); ?>
                </div>
            <?php endif; ?>

            <div id="membershipStatusBanner" class="status-banner d-none"></div>

            <div class="text-center mb-5">
                <h2 class="section-title text-white">Membership Plans</h2>
                <p class="text-white-50 mt-3">Apply for a plan — admin will review and activate your membership.</p>
            </div>
            <div class="row g-4" id="membershipContainer"></div>
        </div>
    </section>

    <?php render_footer(); ?>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let userStatus = {};

        function showStatusBanner(status) {
            const $b = $('#membershipStatusBanner');
            if (status.pending_application) {
                $b.removeClass('d-none alert-success').addClass('alert alert-warning')
                    .html(`<i class="bi bi-hourglass-split"></i> <strong>Application Pending:</strong> You applied for <strong>${status.pending_application.plan_name}</strong>. Please wait for admin approval.`);
                return;
            }
            if (status.tier && status.tier !== 'free') {
                let perks = (status.benefits || []).join(' • ');
                $b.removeClass('d-none alert-warning').addClass('alert alert-success')
                    .html(`<i class="bi bi-patch-check-fill"></i> <strong>Active ${status.plan_name}</strong> until ${status.end_date}. ${perks}`);
                return;
            }
            $b.addClass('d-none');
        }

        function loadUserStatus() {
            $.getJSON('../../backend/api/membership-status.php', function(data) {
                userStatus = data;
                showStatusBanner(data);
                if (data.pending_application) {
                    $('.buy-plan').prop('disabled', true).text('Application Pending');
                }
            });
        }

        $.ajax({
            url: '../../backend/api/membership.php',
            success: function(data) {
                let plans = typeof data === 'string' ? JSON.parse(data) : data;
                let html = '';
                plans.forEach((p, index) => {
                    const popular = index === 1 ? 'popular' : '';
                    let features = [];
                    try { features = typeof p.features === 'string' ? JSON.parse(p.features || '[]') : (p.benefits || '').split(',').map(s => s.trim()).filter(Boolean); } catch(e) {
                        features = (p.benefits || '').split(',').map(s => s.trim()).filter(Boolean);
                    }
                    html += `
                        <div class="col-lg-4 col-md-6">
                            <div class="membership-card ${popular}">
                                ${popular ? '<span class="popular-badge">Most Popular</span>' : ''}
                                <h4>${p.name}</h4>
                                <div class="price">Rs. ${Number(p.price).toLocaleString()}</div>
                                <p class="text-muted small">${p.duration_months} months</p>
                                <ul class="features">
                                    ${features.map(f => `<li><i class="bi bi-check-circle-fill"></i> ${f}</li>`).join('')}
                                </ul>
                                <select class="form-select mb-2 mt-3 payment-method">
                                    <option value="cash">Pay at Salon</option>
                                    <option value="easypaisa">Easypaisa</option>
                                    <option value="jazzcash">JazzCash</option>
                                    <option value="bank">Bank Transfer</option>
                                </select>
                                <button class="btn buy-plan" data-plan="${p.id}" data-name="${p.name}"
                                    style="background:var(--theme-primary);color:<?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>;border-radius:50px;padding:10px 30px;width:100%;border:none;font-weight:600;">
                                    Apply for Membership
                                </button>
                            </div>
                        </div>`;
                });
                $('#membershipContainer').html(html || '<div class="col-12 text-center"><p class="text-white">No plans found</p></div>');
                loadUserStatus();
            }
        });

        $(document).on('click', '.buy-plan', function() {
            const $btn = $(this);
            if (userStatus.pending_application) {
                alert('You already have a pending application. Please wait for admin approval.');
                return;
            }
            if (userStatus.tier && userStatus.tier !== 'free') {
                if (!confirm('You already have an active membership. Apply for a different plan?')) return;
            }
            const planId = $btn.data('plan');
            const method = $btn.closest('.membership-card').find('.payment-method').val();
            $btn.prop('disabled', true).text('Submitting...');

            $.post('../../backend/api/membership-payment.php', { plan_id: planId, payment_method: method }, function(res) {
                res = typeof res === 'string' ? JSON.parse(res) : res;
                if (res.success) {
                    alert(res.message);
                    $.getJSON('../../backend/api/membership-status.php', function(data) {
                        userStatus = data;
                        showStatusBanner(data);
                        if (data.pending_application) {
                            $('.buy-plan').prop('disabled', true).text('Application Pending');
                        } else {
                            $('.buy-plan').prop('disabled', false).text('Apply for Membership');
                        }
                    });
                } else {
                    alert(res.error || 'Could not submit application.');
                    $btn.prop('disabled', false).text('Apply for Membership');
                }
            }).fail(function(xhr) {
                let res = {};
                try { res = JSON.parse(xhr.responseText); } catch(e) {}
                alert(res.error || 'Please login first.');
                if (xhr.status === 401) window.location.href = 'login.php';
                $btn.prop('disabled', false).text('Apply for Membership');
            });
        });

    </script>
</body>
</html>
