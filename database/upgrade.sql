USE elegance_salon;

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS feedback_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(120) NOT NULL,
  contact_info VARCHAR(160) NULL,
  service_id INT NULL,
  staff_id INT NULL,
  rating TINYINT NOT NULL,
  comments TEXT NOT NULL,
  visit_date DATE NULL,
  recommend ENUM('yes','no') NULL,
  status ENUM('new','approved','hidden') DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(40) NULL,
  subject VARCHAR(200) NULL,
  message TEXT NOT NULL,
  preferred_contact VARCHAR(40) NULL,
  status ENUM('new','read','replied','closed') DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE contact_messages
  ADD COLUMN IF NOT EXISTS preferred_contact VARCHAR(40) NULL AFTER message;

ALTER TABLE contact_messages
  ADD COLUMN IF NOT EXISTS status ENUM('new','read','replied','closed') DEFAULT 'new' AFTER preferred_contact;

ALTER TABLE contact_messages
  MODIFY status ENUM('new','read','replied','closed') DEFAULT 'new';

ALTER TABLE appointments
  ADD COLUMN IF NOT EXISTS booking_source ENUM('website','walk-in','phone','app') DEFAULT 'website' AFTER notes;

ALTER TABLE payments
  ADD COLUMN IF NOT EXISTS discount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER amount,
  ADD COLUMN IF NOT EXISTS total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER discount;

UPDATE payments
SET total_amount = amount
WHERE total_amount = 0.00 AND amount IS NOT NULL;

ALTER TABLE gallery
  ADD COLUMN IF NOT EXISTS service_id INT UNSIGNED NULL AFTER id,
  ADD COLUMN IF NOT EXISTS status ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER category,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

ALTER TABLE gallery
  MODIFY title VARCHAR(160) NULL,
  MODIFY image VARCHAR(500) NOT NULL,
  MODIFY category VARCHAR(120) NULL;

ALTER TABLE services
  ADD COLUMN IF NOT EXISTS category_id INT NULL AFTER id,
  ADD COLUMN IF NOT EXISTS staff_role VARCHAR(120) NULL AFTER gender_category,
  ADD COLUMN IF NOT EXISTS products_used TEXT NULL AFTER staff_role,
  ADD COLUMN IF NOT EXISTS benefits TEXT NULL AFTER products_used,
  ADD COLUMN IF NOT EXISTS image VARCHAR(500) NULL AFTER benefits;

ALTER TABLE services
  MODIFY category VARCHAR(120) NULL,
  MODIFY gender_category ENUM('male','female','unisex') DEFAULT 'unisex',
  MODIFY is_active TINYINT(1) DEFAULT 1;

ALTER TABLE team
  ADD COLUMN IF NOT EXISTS salary DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER experience_years;

ALTER TABLE membership_plans
  ADD COLUMN IF NOT EXISTS offer_title VARCHAR(160) NULL,
  ADD COLUMN IF NOT EXISTS offer_valid_until DATE NULL;

CREATE TABLE IF NOT EXISTS user_memberships (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  plan_id INT NOT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  payment_method VARCHAR(40) DEFAULT 'cash',
  payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
  status ENUM('pending','active','rejected','expired','cancelled') DEFAULT 'pending',
  admin_note VARCHAR(255) NULL,
  approved_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

ALTER TABLE user_memberships
  MODIFY start_date DATE NULL,
  MODIFY end_date DATE NULL,
  MODIFY status ENUM('pending','active','rejected','expired','cancelled') DEFAULT 'pending';

ALTER TABLE user_memberships
  ADD COLUMN IF NOT EXISTS payment_method VARCHAR(40) DEFAULT 'cash',
  ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS admin_note VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE membership_plans
  ADD COLUMN IF NOT EXISTS features LONGTEXT NULL,
  ADD COLUMN IF NOT EXISTS benefits TEXT NULL,
  ADD COLUMN IF NOT EXISTS discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS offer_title VARCHAR(160) NULL,
  ADD COLUMN IF NOT EXISTS offer_valid_until DATE NULL;

UPDATE membership_plans
SET features = benefits
WHERE (features IS NULL OR features = '') AND benefits IS NOT NULL AND benefits != '';

UPDATE membership_plans
SET benefits = features
WHERE (benefits IS NULL OR benefits = '') AND features IS NOT NULL AND features != '';

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
('salon_name', 'Elegance Salon'),
('address', 'ABC Salon, Gulshan-e-Iqbal, Karachi'),
('phone', '+92 300 1234567'),
('email', 'info@abcsalon.com'),
('weekday_hours', 'Monday - Saturday: 10:00 AM - 10:00 PM'),
('sunday_hours', 'Sunday: 12:00 PM - 8:00 PM');

CREATE TABLE IF NOT EXISTS themes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  gender_category ENUM('male', 'female') NOT NULL UNIQUE,
  primary_color VARCHAR(20) NOT NULL,
  secondary_color VARCHAR(20) NOT NULL,
  logo VARCHAR(255) NULL,
  banner_image VARCHAR(255) NULL,
  description TEXT NULL
);

INSERT IGNORE INTO themes (id, name, gender_category, primary_color, secondary_color, logo, banner_image, description) VALUES
(1, 'Men Salon', 'male', '#f5c76a', '#151515', 'bi-scissors', 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=1200', 'Precision grooming and styling for the modern gentleman.'),
(2, 'Women Salon', 'female', '#ff6b8b', '#9b59b6', 'bi-flower2', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=1200', 'Luxury hair, makeup, and beauty care treatments tailored just for you.');
