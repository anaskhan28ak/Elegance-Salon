<?php require_once 'theme-helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Elegance Salon</title>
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

        .booking-hero {
            background: var(--theme-hero-bg);
            padding: 80px 0 60px;
            text-align: center;
            margin-top: -80px;
            position: relative;
            overflow: hidden;
        }
        .booking-hero::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 60px;
            background: var(--theme-body-bg);
            border-radius: 50% 50% 0 0 / 30% 30% 0 0;
        }
        .booking-hero h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 3.5rem;
            font-weight: 700;
            color: white;
        }
        .booking-hero p {
            color: rgba(255,255,255,0.9);
            font-size: 1.2rem;
        }

        .booking-form-wrapper {
            background: var(--theme-card-bg);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            margin-bottom: 40px;
            border: var(--theme-card-border);
        }
        .booking-form-wrapper .section-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--theme-text);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--theme-border);
        }
        .booking-form-wrapper .section-title i {
            color: var(--pink);
            margin-right: 10px;
        }
        .form-control, .form-select {
            border-radius: 12px;
            padding: 12px 16px;
            border: 2px solid var(--theme-border);
            transition: all 0.3s;
            font-size: 14px;
            background-color: var(--theme-card-bg);
            color: var(--theme-text);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--pink);
            box-shadow: 0 0 0 4px rgba(255,107,139,0.1);
            background-color: var(--theme-card-bg);
            color: var(--theme-text);
        }
        .form-label {
            font-weight: 600;
            font-size: 13px;
            color: var(--theme-text-muted);
            margin-bottom: 6px;
        }
        .form-label .required {
            color: #dc3545;
            margin-left: 4px;
        }

        .status-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .status-option {
            padding: 8px 20px;
            border-radius: 50px;
            border: 2px solid var(--theme-border);
            background: transparent;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.3s;
            cursor: pointer;
            color: var(--theme-text);
        }
        .status-option:hover { border-color: var(--pink); }
        .status-option.active {
            border-color: var(--pink);
            background: var(--pink);
            color: <?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>;
        }
        .status-option.pending { border-color: #ffc107; color: #ffc107; }
        .status-option.pending.active { background: #ffc107; color: white; }
        .status-option.confirmed { border-color: #0d6efd; color: #0d6efd; }
        .status-option.confirmed.active { background: #0d6efd; color: white; }
        .status-option.completed { border-color: #198754; color: #198754; }
        .status-option.completed.active { background: #198754; color: white; }
        .status-option.cancelled { border-color: #dc3545; color: #dc3545; }
        .status-option.cancelled.active { background: #dc3545; color: white; }

        .payment-status-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .payment-status-option {
            padding: 8px 20px;
            border-radius: 50px;
            border: 2px solid var(--theme-border);
            background: transparent;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.3s;
            cursor: pointer;
            color: var(--theme-text);
        }
        .payment-status-option:hover { border-color: var(--pink); }
        .payment-status-option.active {
            border-color: var(--pink);
            background: var(--pink);
            color: <?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>;
        }
        .payment-status-option.paid { border-color: #198754; color: #198754; }
        .payment-status-option.paid.active { background: #198754; color: white; }
        .payment-status-option.unpaid { border-color: #dc3545; color: #dc3545; }
        .payment-status-option.unpaid.active { background: #dc3545; color: white; }
        .payment-status-option.partial { border-color: #ffc107; color: #ffc107; }
        .payment-status-option.partial.active { background: #ffc107; color: white; }

        .btn-book {
            background: var(--theme-primary);
            border: none;
            border-radius: 50px;
            padding: 14px 35px;
            font-weight: 600;
            font-size: 16px;
            color: <?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>;
            transition: all 0.3s;
            width: 100%;
        }
        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.2);
            color: <?php echo $selected_theme === 'male' ? '#111' : '#fff'; ?>;
        }
        .btn-reset {
            border: 2px solid var(--theme-border);
            border-radius: 50px;
            padding: 14px 35px;
            font-weight: 600;
            font-size: 16px;
            background: transparent;
            color: var(--theme-text-muted);
            transition: all 0.3s;
            width: 100%;
        }
        .btn-reset:hover {
            border-color: #dc3545;
            color: #dc3545;
        }

        .summary-box {
            background: var(--theme-card-bg);
            border-radius: 16px;
            padding: 25px;
            border: 2px solid var(--theme-border);
            position: sticky;
            top: 100px;
            color: var(--theme-text);
        }
        .summary-box h5 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 15px;
        }
        .summary-box .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid var(--theme-border);
            font-size: 14px;
        }
        .summary-box .summary-item:last-child { border-bottom: none; }
        .summary-box .summary-total {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--pink);
        }

        .footer {
            background: #1a1a2e;
            color: white;
            padding: 50px 0 25px;
            margin-top: 50px;
        }
        .footer a { color: rgba(255,255,255,0.6); text-decoration: none; transition: 0.3s; }
        .footer a:hover { color: var(--pink); }

        @media (max-width: 768px) {
            .booking-hero h1 { font-size: 2.2rem; }
            .booking-form-wrapper { padding: 20px; }
            .status-options { gap: 6px; }
            .status-option { padding: 5px 14px; font-size: 12px; }
            .payment-status-options { gap: 6px; }
            .payment-status-option { padding: 5px 14px; font-size: 12px; }
        }
        @media (max-width: 576px) {
            .booking-form-wrapper { padding: 15px; }
        }
    </style>
    <?php render_theme_styles(); ?>
</head>
<body class="theme-<?php echo $selected_theme; ?>">

    <?php render_navbar('book'); ?>

    <!-- ===== HERO ===== -->
    <section class="booking-hero">
        <div class="container">
            <h1 style="color: #fff;">📅 Book Appointment</h1>
            <p class="text-white-50">Schedule your luxury beauty experience with us</p>
        </div>
    </section>

    <!-- ===== BOOKING FORM ===== -->
    <section class="py-4">
        <div class="container">
            <div class="row g-4">

                <!-- ===== FORM ===== -->
                <div class="col-lg-8">
                    <div class="booking-form-wrapper">
                        <form id="bookingForm">

                            <!-- CUSTOMER INFORMATION -->
                            <div class="section-title"><i class="bi bi-person"></i> Customer Information</div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Customer Name <span class="required">*</span></label>
                                    <input type="text" class="form-control" id="customerName" placeholder="Full Name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Mobile Number <span class="required">*</span></label>
                                    <input type="tel" class="form-control" id="mobileNumber" placeholder="03XX-XXXXXXX" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="emailAddress" placeholder="example@email.com">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Gender <span class="required">*</span></label>
                                    <select class="form-select" id="gender">
                                        <option value="">Select</option>
                                        <option value="male" <?php echo $selected_theme === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo $selected_theme === 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="date" class="form-control" id="dob">
                                </div>
                            </div>

                            <!-- APPOINTMENT DETAILS -->
                            <div class="section-title mt-4"><i class="bi bi-calendar-check"></i> Appointment Details</div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Appointment Date <span class="required">*</span></label>
                                    <input type="date" class="form-control" id="appointmentDate" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Appointment Time <span class="required">*</span></label>
                                    <select class="form-select" id="appointmentTime" required>
                                        <option value="">Select Time</option>
                                        <option value="09:00">09:00 AM</option>
                                        <option value="10:00">10:00 AM</option>
                                        <option value="11:00">11:00 AM</option>
                                        <option value="12:00">12:00 PM</option>
                                        <option value="13:00">01:00 PM</option>
                                        <option value="14:00">02:00 PM</option>
                                        <option value="15:00">03:00 PM</option>
                                        <option value="16:00">04:00 PM</option>
                                        <option value="17:00">05:00 PM</option>
                                        <option value="18:00">06:00 PM</option>
                                        <option value="19:00">07:00 PM</option>
                                    </select>
                                </div>
                            </div>

                            <!-- SERVICE SELECTION -->
                            <div class="section-title mt-4"><i class="bi bi-scissors"></i> Service Selection</div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Service Category</label>
                                    <select class="form-select" id="serviceCategory">
                                        <option value="">Loading categories...</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Service Name <span class="required">*</span></label>
                                    <select class="form-select" id="serviceName" required>
                                        <option value="">-- Select Service --</option>
                                    </select>
                                </div>
                            </div>

                            <!-- STAFF SELECTION -->
                            <div class="row g-3 mt-2">
                                <div class="col-md-6">
                                    <label class="form-label">Preferred Staff/Stylist</label>
                                    <select class="form-select" id="preferredStaff">
                                        <option value="">-- Any Staff --</option>
                                    </select>
                                </div>
                            </div>

                            <!-- APPOINTMENT STATUS -->
                            <div class="section-title mt-4"><i class="bi bi-check-circle"></i> Appointment Status</div>
                            <div class="status-options">
                                <span class="status-option pending active" data-status="pending">Pending</span>
                                <span class="status-option confirmed" data-status="confirmed">Confirmed</span>
                                <span class="status-option completed" data-status="completed">Completed</span>
                                <span class="status-option cancelled" data-status="cancelled">Cancelled</span>
                            </div>
                            <input type="hidden" id="appointmentStatus" value="pending">

                            <!-- PAYMENT INFORMATION -->
                            <div class="section-title mt-4"><i class="bi bi-credit-card"></i> Payment Information</div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Service Price (Rs.)</label>
                                    <input type="number" class="form-control" id="servicePrice" placeholder="0.00" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Discount (%)</label>
                                    <input type="number" class="form-control" id="discount" placeholder="0" value="0" step="0.01">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Total Amount (Rs.)</label>
                                    <input type="number" class="form-control" id="totalAmount" placeholder="0.00" readonly>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-6">
                                    <label class="form-label">Payment Method <span class="required">*</span></label>
                                    <select class="form-select" id="paymentMethod">
                                        <option value="cash">Cash</option>
                                        <option value="card">Card</option>
                                        <option value="online">Online Payment</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Payment Status</label>
                                    <div class="payment-status-options">
                                        <span class="payment-status-option unpaid active" data-status="unpaid">Unpaid</span>
                                        <span class="payment-status-option paid" data-status="paid">Paid</span>
                                        <span class="payment-status-option partial" data-status="partial">Partial</span>
                                    </div>
                                    <input type="hidden" id="paymentStatus" value="unpaid">
                                </div>
                            </div>

                            <!-- ADDITIONAL INFORMATION -->
                            <div class="section-title mt-4"><i class="bi bi-info-circle"></i> Additional Information</div>
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label">Special Instructions / Notes</label>
                                    <textarea class="form-control" id="notes" rows="3" placeholder="Any special requests or notes..."></textarea>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-6">
                                    <label class="form-label">Booking Source</label>
                                    <select class="form-select" id="bookingSource">
                                        <option value="website">Website</option>
                                        <option value="walk-in">Walk-in</option>
                                        <option value="phone">Phone Call</option>
                                        <option value="app">Mobile App</option>
                                    </select>
                                </div>
                            </div>

                            <!-- BUTTONS -->
                            <div class="row g-3 mt-4">
                                <div class="col-md-6">
                                    <button type="submit" class="btn-book"><i class="bi bi-calendar-check"></i> Book Appointment</button>
                                </div>
                                <div class="col-md-6">
                                    <button type="reset" class="btn-reset"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                                </div>
                            </div>

                            <?php if(!isset($_SESSION['user_id'])): ?>
                                <div class="alert alert-warning mt-3">
                                    <i class="bi bi-info-circle"></i> Please <a href="login.php" class="fw-bold">login</a> to book an appointment.
                                </div>
                            <?php endif; ?>

                        </form>
                    </div>
                </div>

                <!-- ===== SUMMARY ===== -->
                <div class="col-lg-4">
                    <div class="summary-box">
                        <h5><i class="bi bi-receipt"></i> Booking Summary</h5>
                        <div class="summary-item">
                            <span>Customer</span>
                            <span id="summaryCustomer">-</span>
                        </div>
                        <div class="summary-item">
                            <span>Service</span>
                            <span id="summaryService">-</span>
                        </div>
                        <div class="summary-item">
                            <span>Stylist</span>
                            <span id="summaryStaff">-</span>
                        </div>
                        <div class="summary-item">
                            <span>Date & Time</span>
                            <span id="summaryDateTime">-</span>
                        </div>
                        <div class="summary-item">
                            <span>Status</span>
                            <span id="summaryStatus">-</span>
                        </div>
                        <div class="summary-item">
                            <span>Payment Method</span>
                            <span id="summaryPayment">-</span>
                        </div>
                        <div class="summary-item" style="border-bottom: 2px solid var(--theme-border); padding-bottom: 12px;">
                            <span>Payment Status</span>
                            <span id="summaryPaymentStatus">-</span>
                        </div>
                        <div class="summary-item mt-2">
                            <span class="fw-bold">Total Amount</span>
                            <span class="summary-total" id="summaryTotal">Rs. 0</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <?php render_footer(); ?>

    <!-- ===== SCRIPTS ===== -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            const selectedTheme = '<?php echo $selected_theme; ?>';

            // ===== SET MIN DATE =====
            var today = new Date().toISOString().split('T')[0];
            $('#appointmentDate').attr('min', today);

            // ===== LOAD CATEGORIES =====
            function loadCategories() {
                $.ajax({
                    url: '../../backend/api/service-categories.php',
                    type: 'GET',
                    data: { gender: selectedTheme },
                    dataType: 'json',
                    success: function(data) {
                        let options = '<option value="">All Categories</option>';
                        data.forEach(c => {
                            options += `<option value="${c.name}">${c.name}</option>`;
                        });
                        $('#serviceCategory').html(options);
                    }
                });
            }

            // ===== LOAD SERVICES =====
            function loadServices(category = '') {
                $('#serviceName').html('<option value="">Loading services...</option>');
                
                $.ajax({
                    url: '../../backend/api/services.php',
                    type: 'GET',
                    data: { gender: selectedTheme },
                    dataType: 'json',
                    success: function(data) {
                        let options = '<option value="">-- Select Service --</option>';
                        let filtered = data;
                        
                        if (category) {
                            filtered = data.filter(s => s.category === category);
                        }
                        
                        if (filtered.length === 0) {
                            options += '<option value="" disabled>No services found in this category</option>';
                        } else {
                            filtered.forEach(s => {
                                let price = parseFloat(s.price).toFixed(2);
                                let genderIcon = s.gender_category === 'male' ? '♂️' : s.gender_category === 'female' ? '♀️' : '⚥';
                                options += `<option value="${s.id}" data-price="${s.price}" data-category="${s.category}" data-duration="${s.duration}">
                                    ${genderIcon} ${s.name} - Rs. ${price} (${s.duration} min)
                                </option>`;
                            });
                        }
                        
                        $('#serviceName').html(options);
                    },
                    error: function() {
                        let options = '<option value="">-- Select Service --</option>';
                        $('#serviceName').html(options);
                    }
                });
            }

            // ===== LOAD STAFF =====
            function loadStaff() {
                $('#preferredStaff').html('<option value="">Loading staff...</option>');
                
                $.ajax({
                    url: '../../backend/api/team.php',
                    type: 'GET',
                    data: { gender: selectedTheme },
                    dataType: 'json',
                    success: function(data) {
                        let options = '<option value="">-- Any Staff --</option>';
                        data.forEach(s => {
                            let name = s.full_name || 'Staff Member';
                            let spec = s.specialization ? ' - ' + s.specialization : '';
                            options += `<option value="${s.id}">${name}${spec}</option>`;
                        });
                        $('#preferredStaff').html(options);
                    },
                    error: function() {
                        let options = '<option value="">-- Any Staff --</option>';
                        $('#preferredStaff').html(options);
                    }
                });
            }

            // ===== INITIAL LOAD =====
            loadCategories();
            loadServices();
            loadStaff();

            // ===== CATEGORY FILTER =====
            $('#serviceCategory').change(function() {
                let category = $(this).val();
                loadServices(category);
            });

            // ===== SERVICE SELECT =====
            $('#serviceName').change(function() {
                let price = $(this).find(':selected').data('price') || 0;
                $('#servicePrice').val(price);
                calculateTotal();
                updateSummary();
            });

            // ===== DISCOUNT =====
            $('#discount').on('keyup change', function() {
                calculateTotal();
                updateSummary();
            });

            // ===== CALCULATE TOTAL =====
            function calculateTotal() {
                let price = parseFloat($('#servicePrice').val()) || 0;
                let discount = parseFloat($('#discount').val()) || 0;
                let total = price - (price * discount / 100);
                $('#totalAmount').val(total.toFixed(2));
            }

            // ===== STATUS SELECT =====
            $('.status-option').click(function() {
                $('.status-option').removeClass('active');
                $(this).addClass('active');
                $('#appointmentStatus').val($(this).data('status'));
                updateSummary();
            });

            // ===== PAYMENT STATUS =====
            $('.payment-status-option').click(function() {
                $('.payment-status-option').removeClass('active');
                $(this).addClass('active');
                $('#paymentStatus').val($(this).data('status'));
                updateSummary();
            });

            // ===== UPDATE SUMMARY =====
            function updateSummary() {
                let name = $('#customerName').val() || '-';
                let service = $('#serviceName option:selected').text() || '-';
                let staff = $('#preferredStaff option:selected').text() || '-';
                let date = $('#appointmentDate').val() || '-';
                let time = $('#appointmentTime option:selected').text() || '-';
                let status = $('#appointmentStatus').val() || 'pending';
                let paymentMethod = $('#paymentMethod option:selected').text() || '-';
                let paymentStatus = $('#paymentStatus').val() || 'unpaid';
                let total = $('#totalAmount').val() || '0.00';

                $('#summaryCustomer').text(name);
                $('#summaryService').text(service);
                $('#summaryStaff').text(staff);
                $('#summaryDateTime').text(date + ' ' + time);
                $('#summaryStatus').text(status.charAt(0).toUpperCase() + status.slice(1));
                $('#summaryPayment').text(paymentMethod);
                $('#summaryPaymentStatus').text(paymentStatus.charAt(0).toUpperCase() + paymentStatus.slice(1));
                $('#summaryTotal').text('Rs. ' + total);
            }

            // ===== REAL-TIME UPDATE =====
            $('#customerName, #appointmentDate, #appointmentTime, #paymentMethod, #preferredStaff').on('change keyup', function() {
                updateSummary();
            });

            // ===== SUBMIT =====
            $('#bookingForm').submit(function(e) {
                e.preventDefault();

                <?php if(!isset($_SESSION['user_id'])): ?>
                    alert('Please login to book an appointment');
                    window.location.href = 'login.php';
                    return;
                <?php endif; ?>

                let data = {
                    customer_name: $('#customerName').val(),
                    mobile: $('#mobileNumber').val(),
                    email: $('#emailAddress').val(),
                    gender: $('#gender').val(),
                    dob: $('#dob').val(),
                    date: $('#appointmentDate').val(),
                    time: $('#appointmentTime').val(),
                    service_id: $('#serviceName').val(),
                    staff_id: $('#preferredStaff').val(),
                    status: $('#appointmentStatus').val(),
                    price: $('#servicePrice').val(),
                    discount: $('#discount').val(),
                    total: $('#totalAmount').val(),
                    payment_method: $('#paymentMethod').val(),
                    payment_status: $('#paymentStatus').val(),
                    notes: $('#notes').val(),
                    source: $('#bookingSource').val()
                };

                $.ajax({
                    url: '../../backend/api/book-appointment.php',
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        let res = typeof response === 'string' ? JSON.parse(response) : response;
                        if(res.message) {
                            alert('✅ ' + res.message);
                            $('#bookingForm')[0].reset();
                            calculateTotal();
                            updateSummary();
                            // Reset status
                            $('.status-option').removeClass('active');
                            $('.status-option.pending').addClass('active');
                            $('#appointmentStatus').val('pending');
                            $('.payment-status-option').removeClass('active');
                            $('.payment-status-option.unpaid').addClass('active');
                            $('#paymentStatus').val('unpaid');
                        } else {
                            alert('❌ ' + (res.error || 'Something went wrong'));
                        }
                    },
                    error: function() {
                        alert('❌ Please login to book an appointment');
                        window.location.href = 'login.php';
                    }
                });
            });

            // ===== RESET =====
            $('#bookingForm').on('reset', function() {
                setTimeout(function() {
                    $('.status-option').removeClass('active');
                    $('.status-option.pending').addClass('active');
                    $('#appointmentStatus').val('pending');
                    $('.payment-status-option').removeClass('active');
                    $('.payment-status-option.unpaid').addClass('active');
                    $('#paymentStatus').val('unpaid');
                    calculateTotal();
                    updateSummary();
                }, 100);
            });

            // ===== INITIAL UPDATE =====
            calculateTotal();
            updateSummary();
        });
    </script>
</body>
</html>
