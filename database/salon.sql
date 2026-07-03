CREATE DATABASE IF NOT EXISTS elegance_salon
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE elegance_salon;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS team;
DROP TABLE IF EXISTS inventory;
DROP TABLE IF EXISTS gallery;
DROP TABLE IF EXISTS user_memberships;
DROP TABLE IF EXISTS membership_plans;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS service_categories;
DROP TABLE IF EXISTS themes;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  gender ENUM('male', 'female', 'other') DEFAULT 'female',
  role ENUM('admin', 'user', 'stylist', 'receptionist') NOT NULL DEFAULT 'user',
  profile_picture VARCHAR(500) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE service_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  gender ENUM('male', 'female', 'unisex') NOT NULL DEFAULT 'unisex',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(160) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  duration INT UNSIGNED NOT NULL DEFAULT 30,
  category VARCHAR(120) DEFAULT NULL,
  gender_category ENUM('male', 'female', 'unisex') NOT NULL DEFAULT 'unisex',
  staff_role VARCHAR(120) DEFAULT NULL,
  products_used TEXT,
  benefits TEXT,
  image VARCHAR(500) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_services_category_id FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE team (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  specialization VARCHAR(160) DEFAULT NULL,
  experience_years INT UNSIGNED NOT NULL DEFAULT 0,
  salary DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  shift_start TIME DEFAULT '09:00:00',
  shift_end TIME DEFAULT '18:00:00',
  bio TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_team_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE appointments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED DEFAULT NULL,
  appointment_date DATE NOT NULL,
  appointment_time TIME NOT NULL,
  status ENUM('pending', 'confirmed', 'completed', 'cancelled', 'rescheduled') NOT NULL DEFAULT 'pending',
  notes TEXT,
  booking_source ENUM('website','walk-in','phone','app') DEFAULT 'website',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_appointments_customer_id FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_appointments_service_id FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
  CONSTRAINT fk_appointments_staff_id FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  appointment_id INT UNSIGNED DEFAULT NULL,
  invoice_number VARCHAR(80) NOT NULL UNIQUE,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  payment_method ENUM('cash', 'card', 'online') NOT NULL DEFAULT 'cash',
  payment_status ENUM('paid', 'unpaid', 'partial') NOT NULL DEFAULT 'unpaid',
  payment_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_appointment_id FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE inventory (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_name VARCHAR(160) NOT NULL,
  category VARCHAR(120) DEFAULT NULL,
  quantity INT NOT NULL DEFAULT 0,
  low_stock_threshold INT NOT NULL DEFAULT 5,
  unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  supplier VARCHAR(160) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE membership_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  duration_months INT UNSIGNED NOT NULL DEFAULT 1,
  discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  features LONGTEXT NULL,
  benefits TEXT,
  offer_title VARCHAR(160) NULL,
  offer_valid_until DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_memberships (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  payment_method VARCHAR(40) DEFAULT 'cash',
  payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
  status ENUM('pending','active','rejected','expired','cancelled') DEFAULT 'pending',
  admin_note VARCHAR(255) NULL,
  approved_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_memberships_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_memberships_plan_id FOREIGN KEY (plan_id) REFERENCES membership_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gallery (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  service_id INT UNSIGNED DEFAULT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT,
  image VARCHAR(500) NOT NULL,
  category VARCHAR(120) DEFAULT NULL,
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_gallery_service_id FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE feedback (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
  comment TEXT,
  is_approved TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_feedback_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE themes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  gender_category ENUM('male', 'female') NOT NULL UNIQUE,
  primary_color VARCHAR(20) NOT NULL,
  secondary_color VARCHAR(20) NOT NULL,
  logo VARCHAR(255) DEFAULT NULL,
  banner_image VARCHAR(500) DEFAULT NULL,
  description TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO themes (id, name, gender_category, primary_color, secondary_color, logo, banner_image, description) VALUES
(1, 'Men Salon', 'male', '#f5c76a', '#151515', 'bi-scissors', 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=1200', 'Precision grooming and styling for the modern gentleman.'),
(2, 'Women Salon', 'female', '#ff6b8b', '#9b59b6', 'bi-flower2', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=1200', 'Luxury hair, makeup, and beauty care treatments tailored just for you.');

INSERT INTO users (id, full_name, email, password, phone, gender, role) VALUES
(1, 'Admin User', 'admin@elegancesalon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', '0300-0000001', 'female', 'admin'),
(2, 'Ayesha Khan', 'ayesha@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', '0300-0000002', 'female', 'user'),
(3, 'Sara Stylist', 'sara@elegancesalon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', '0300-0000003', 'female', 'stylist'),
(4, 'Ali Barber', 'ali@elegancesalon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', '0300-0000004', 'male', 'stylist'),
(5, 'Reception Desk', 'reception@elegancesalon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', '0300-0000005', 'female', 'receptionist');

INSERT INTO service_categories (id, name, gender) VALUES
(1, 'Hair Services', 'unisex'),
(2, 'Skin Care', 'unisex'),
(3, 'Makeup Services', 'female'),
(4, 'Beard Services', 'male'),
(5, 'Nails', 'female'),
(6, 'Waxing', 'female');

INSERT INTO services (id, category_id, name, description, price, duration, category, gender_category, staff_role, products_used, benefits, image) VALUES
(1, 1, 'Hair Cut', 'Professional haircut tailored to your style.', 500.00, 45, 'Hair Services', 'male', 'Barber', 'Shampoo, Hair Gel', 'Clean and stylish appearance', 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=600'),
(2, 3, 'Bridal Makeup', 'Complete bridal makeover with premium products.', 25000.00, 180, 'Makeup', 'female', 'Beautician', 'Professional Makeup Products', 'Long-lasting bridal look', 'https://images.unsplash.com/photo-1519419161489-e2c8a87b2f4f?w=600'),
(3, 4, 'Beard Trim', 'Beard shaping and precision trimming.', 300.00, 20, 'Beard & Shaving', 'male', 'Barber', 'Beard Oil, Trimmer', 'Neat beard appearance', 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?w=600'),
(4, 2, 'Facial', 'Deep cleansing and rejuvenating facial treatment.', 1500.00, 60, 'Face Care', 'male', 'Barber', 'Facial Kit', 'Fresh and glowing skin', 'https://images.unsplash.com/photo-1558618666-fcd25c85f2e8?w=600'),
(5, 5, 'Manicure', 'Hand cleaning and creative nail art.', 2000.00, 45, 'Hand & Foot Care', 'female', 'Nail Technician', 'Scrub, Lotion', 'Healthy and beautiful nails', 'https://images.unsplash.com/photo-1595476108010-b4d1f102b1b1?w=600'),
(6, 6, 'Full Arms Wax', 'Hair removal from both arms.', 1500.00, 30, 'Waxing', 'female', 'Beautician', 'Wax, Aloe Gel', 'Smooth skin', 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=600'),
(7, 1, 'Hair Styling', 'Styling hair using professional products.', 800.00, 30, 'Hair Services', 'male', 'Barber', 'Hair Wax, Gel, Spray', 'Trendy look', 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?w=600'),
(8, 1, 'Hair Spa', 'Restorative hair spa with deep conditioning.', 2500.00, 90, 'Hair Services', 'female', 'Hair Specialist', 'Spa Treatment Kit', 'Shiny and manageable hair', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=600'),
(9, 3, 'Party Makeup', 'Makeup for parties and special events.', 5000.00, 90, 'Makeup', 'female', 'Makeup Artist', 'Foundation, Eyeshadow, Lipstick', 'Event-ready glamorous look', 'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=600'),
(10, 5, 'Pedicure', 'Foot cleaning and nail care treatment.', 2500.00, 60, 'Hand & Foot Care', 'female', 'Nail Technician', 'Foot Scrub, Cream', 'Soft and healthy feet', 'https://images.unsplash.com/photo-1519014816548-bf5fe059798b?w=600'),
(11, 1, 'Hair Cut', 'Elegant haircut and styling for women.', 1000.00, 50, 'Hair Services', 'female', 'Stylist', 'Shampoo, Serum', 'Fresh stylish look', 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=600'),
(12, 1, 'Hair Color', 'Professional hair coloring and highlights.', 2500.00, 120, 'Hair Services', 'male', 'Barber', 'Hair Color Cream', 'Bold new look', 'https://images.unsplash.com/photo-1622286342621-4bd786c24465?w=600'),
(13, 1, 'Hair Coloring', 'Premium hair coloring for women.', 3500.00, 120, 'Hair Services', 'female', 'Hair Specialist', 'Color Cream, Toner', 'Vibrant beautiful color', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=600'),
(14, 4, 'Hot Towel Shave', 'Classic hot towel straight razor shave.', 700.00, 30, 'Beard & Shaving', 'male', 'Barber', 'Razor, Hot Towel', 'Smooth clean shave', 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?w=600');

INSERT INTO team (user_id, specialization, experience_years, commission_rate, shift_start, shift_end, bio) VALUES
(3, 'Hair, makeup, and bridal styling', 6, 15.00, '10:00:00', '19:00:00', 'Senior stylist focused on bridal and event looks.'),
(4, 'Men grooming and beard styling', 5, 12.50, '09:00:00', '18:00:00', 'Barber specializing in modern cuts and grooming.'),
(5, 'Front desk and customer support', 2, 0.00, '09:00:00', '17:00:00', 'Reception and appointment coordination.');

INSERT INTO appointments (customer_id, service_id, staff_id, appointment_date, appointment_time, status, notes, booking_source) VALUES
(2, 1, 3, CURDATE(), '11:00:00', 'pending', 'First visit.', 'website'),
(2, 4, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'confirmed', 'Sensitive skin.', 'website');

INSERT INTO payments (user_id, appointment_id, invoice_number, amount, discount, total_amount, payment_method, payment_status) VALUES
(2, 1, 'INV-1001', 500.00, 0.00, 500.00, 'cash', 'unpaid'),
(2, 2, 'INV-1002', 1500.00, 0.00, 1500.00, 'card', 'paid');

INSERT INTO inventory (product_name, category, quantity, low_stock_threshold, unit_price, supplier) VALUES
('Keratin Shampoo', 'Hair Care', 18, 5, 12.00, 'Beauty Supply Co'),
('Hair Color Cream', 'Hair Color', 4, 6, 8.50, 'ColorPro'),
('Facial Cleanser', 'Skin Care', 12, 5, 10.00, 'Glow Labs'),
('Nail Polish Set', 'Nails', 3, 5, 18.00, 'Nail House');

INSERT INTO membership_plans (name, description, price, duration_months, features, benefits) VALUES
('Silver Glow', 'Basic monthly salon care plan.', 49.00, 1, 'One haircut, 10% off services, priority booking', 'One haircut, 10% off services, priority booking'),
('Gold Elegance', 'Best value for regular customers.', 99.00, 1, 'Two services, 15% off products, priority booking, dashboard access', 'Two services, 15% off products, priority booking, dashboard access'),
('Platinum Elite', 'Ultimate luxury with AI hairstyle visualization.', 199.00, 1, 'AI Try-On, VIP booking, 25% off services, priority stylists, dashboard access', 'AI Try-On, VIP booking, 25% off services, priority stylists, dashboard access'),
('Bridal Premium', 'Premium event preparation package.', 249.00, 3, 'Trial makeup, bridal consultation, 20% off add-ons', 'Trial makeup, bridal consultation, 20% off add-ons');

INSERT INTO gallery (service_id, title, description, image, category, status, is_featured) VALUES
(2, 'Bridal Makeup Look', 'Soft glam bridal transformation.', 'https://images.unsplash.com/photo-1519419161489-e2c8a87b2f4f?w=600', 'Makeup', 'active', 1),
(3, 'Beard Styling', 'Precision beard and haircut combo.', 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?w=600', 'Beard Styling', 'active', 1),
(1, 'Men Haircut', 'Classic modern men haircut.', 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=600', 'Men''s Haircuts', 'active', 1),
(5, 'Nail Art & Beauty Care', 'Luxury nail art session.', 'https://images.unsplash.com/photo-1595476108010-b4d1f102b1b1?w=600', 'Manicure & Pedicure', 'active', 1),
(11, 'Women Hairstyle', 'Elegant layered hairstyle.', 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=600', 'Hairstyles', 'active', 1),
(12, 'Hair Color Transformation', 'Bold hair color for men.', 'https://images.unsplash.com/photo-1622286342621-4bd786c24465?w=600', 'Hair Coloring', 'active', 0),
(13, 'Women Hair Coloring', 'Premium hair color result.', 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=600', 'Hair Coloring', 'active', 0),
(9, 'Party Makeup Glam', 'Glamorous party makeup look.', 'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=600', 'Makeup', 'active', 0);

INSERT INTO feedback (user_id, rating, comment, is_approved) VALUES
(2, 5, 'Lovely service and friendly staff.', 1);
