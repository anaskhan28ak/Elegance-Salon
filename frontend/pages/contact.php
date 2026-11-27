<?php require_once 'theme-helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Elegance Salon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --pink: var(--theme-primary);
            --pink-dark: var(--theme-primary-dark);
        }
        body { font-family:'Segoe UI',sans-serif; background:#f8f9fa; }
        .navbar { background:rgba(255,255,255,.95); box-shadow:0 2px 20px rgba(0,0,0,.08); padding:15px 0; }
        .navbar-brand { font-size:1.8rem; font-weight:700; color:var(--pink); }
        .nav-link { font-weight:500; color:#333; margin:0 10px; }
        .nav-link.active,.nav-link:hover { color:var(--pink); }
        .panel { background:var(--theme-card-bg); border-radius:18px; padding:28px; box-shadow:0 10px 35px rgba(0,0,0,.07); height:100%; border: var(--theme-card-border); color: var(--theme-text); }
        .btn-send { background:var(--theme-primary); border:0; border-radius:50px; padding:12px 20px; color:<?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>; font-weight:700; }
        .btn-send:hover { background:var(--theme-primary-dark); }
        .info-card { display:flex; gap:14px; background:var(--theme-card-bg); border-radius:14px; padding:16px; margin-bottom:12px; border: var(--theme-card-border); color: var(--theme-text); }
        .info-card i { color:var(--pink); font-size:24px; }
        .form-control, .form-select { background-color: var(--theme-card-bg); color: var(--theme-text); border-color: var(--theme-border); }
        .form-control:focus, .form-select:focus { background-color: var(--theme-card-bg); color: var(--theme-text); border-color: var(--pink); }
        .footer { background:#1a1a2e; color:white; padding:35px 0; margin-top:40px; }
    </style>
    <?php render_theme_styles(); ?>
</head>
<body class="theme-<?php echo $selected_theme; ?>">

<?php render_navbar('contact'); ?>

<main class="container" style="margin-top:105px;">
    <div class="row g-4 text-start">
        <div class="col-lg-4">
            <h1 class="fw-bold" style="color: var(--theme-text);">Contact Us</h1>
            <p class="text-muted">Send inquiries, ask appointment questions, or share feedback after your visit.</p>
            <div class="info-card"><i class="bi bi-geo-alt-fill"></i><div><strong>Address</strong><br>ABC Salon, Gulshan-e-Iqbal, Karachi</div></div>
            <div class="info-card"><i class="bi bi-telephone-fill"></i><div><strong>Phone</strong><br>+92 300 1234567</div></div>
            <div class="info-card"><i class="bi bi-envelope-fill"></i><div><strong>Email</strong><br>info@abcsalon.com</div></div>
            <div class="info-card"><i class="bi bi-clock-fill"></i><div><strong>Hours</strong><br>Mon-Sat 10:00 AM - 10:00 PM<br>Sunday 12:00 PM - 8:00 PM</div></div>
        </div>

        <div class="col-lg-4">
            <div class="panel">
                <h4>Send Message</h4>
                <form id="contactForm">
                    <input name="full_name" class="form-control mb-2" placeholder="Full Name" required>
                    <input name="phone" class="form-control mb-2" placeholder="Phone Number" required>
                    <input name="email" type="email" class="form-control mb-2" placeholder="Email Address" required>
                    <input name="subject" class="form-control mb-2" placeholder="Subject" required>
                    <select name="preferred_contact" class="form-select mb-2">
                        <option value="">Preferred Contact Method</option>
                        <option value="phone">Phone</option>
                        <option value="email">Email</option>
                        <option value="whatsapp">WhatsApp</option>
                    </select>
                    <textarea name="message" class="form-control mb-3" rows="5" placeholder="Message" required></textarea>
                    <button class="btn-send w-100">Send Message</button>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="panel">
                <h4>Service Feedback</h4>
                <form id="feedbackForm">
                    <input name="customer_name" class="form-control mb-2" placeholder="Customer Name" required>
                    <input name="contact_info" class="form-control mb-2" placeholder="Phone or Email">
                    <select name="service_id" id="feedbackService" class="form-select mb-2" required><option value="">Select Service</option></select>
                    <select name="staff_id" id="feedbackStaff" class="form-select mb-2"><option value="">Select Staff</option></select>
                    <select name="rating" class="form-select mb-2" required>
                        <option value="">Rating</option>
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Very Good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>
                    </select>
                    <input name="visit_date" type="date" class="form-control mb-2">
                    <select name="recommend" class="form-select mb-2">
                        <option value="">Would you recommend us?</option>
                        <option value="yes">Yes</option>
                        <option value="no">No</option>
                    </select>
                    <textarea name="comments" class="form-control mb-3" rows="4" placeholder="Feedback Comment" required></textarea>
                    <button class="btn-send w-100">Submit Feedback</button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php render_footer(); ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function submitAjax(form, url) {
    $.post(url, $(form).serialize(), function(res) {
        res = typeof res === 'string' ? JSON.parse(res) : res;
        alert(res.message || 'Saved successfully.');
        form.reset();
    }).fail(function(xhr) {
        let res = xhr.responseJSON || {};
        alert(res.error || 'Request failed.');
    });
}

$('#contactForm').on('submit', function(e) {
    e.preventDefault();
    submitAjax(this, '../../backend/api/contact-submit.php');
});
$('#feedbackForm').on('submit', function(e) {
    e.preventDefault();
    submitAjax(this, '../../backend/api/feedback-submit.php');
});

$.getJSON('../../backend/api/services.php', { gender: '<?php echo $selected_theme; ?>' }, function(data) {
    data.forEach(s => $('#feedbackService').append(`<option value="${s.id}">${s.name}</option>`));
});
$.getJSON('../../backend/api/team.php', { gender: '<?php echo $selected_theme; ?>' }, function(data) {
    data.forEach(s => $('#feedbackStaff').append(`<option value="${s.id}">${s.full_name}</option>`));
});
</script>
</body>
</html>
