-- Elegance Salon MySQL Schema
CREATE DATABASE IF NOT EXISTS `elegance_salon` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `elegance_salon`;

CREATE TABLE IF NOT EXISTS `themes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `gender_category` ENUM('male','female') NOT NULL UNIQUE,
  `primary_color` VARCHAR(20) NOT NULL,
  `secondary_color` VARCHAR(20) NOT NULL,
  `logo` VARCHAR(80) NOT NULL,
  `banner_image` VARCHAR(500) NOT NULL,
  `description` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(180) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `gender` ENUM('male','female','other') NOT NULL DEFAULT 'female',
  `role` ENUM('admin','user','stylist','receptionist','customer') NOT NULL DEFAULT 'user',
  `profile_picture` VARCHAR(500) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_users_role_active` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `service_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `gender` ENUM('male','female','unisex') NOT NULL DEFAULT 'unisex'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `duration` INT NOT NULL DEFAULT 30,
  `category` VARCHAR(120) NULL,
  `gender_category` ENUM('male','female','unisex') NOT NULL DEFAULT 'unisex',
  `staff_role` VARCHAR(120) NULL,
  `products_used` TEXT NULL,
  `benefits` TEXT NULL,
  `image` VARCHAR(500) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  INDEX `idx_services_gender_active` (`gender_category`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `team` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `specialization` VARCHAR(150) NULL,
  `experience_years` INT NOT NULL DEFAULT 0,
  `salary` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `shift_start` VARCHAR(20) NOT NULL DEFAULT '09:00',
  `shift_end` VARCHAR(20) NOT NULL DEFAULT '18:00',
  `bio` TEXT NULL,
  INDEX `idx_team_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `appointments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NOT NULL,
  `staff_id` INT UNSIGNED NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` VARCHAR(20) NOT NULL,
  `status` ENUM('pending','confirmed','completed','cancelled','rescheduled') NOT NULL DEFAULT 'pending',
  `notes` TEXT NULL,
  `booking_source` VARCHAR(50) NOT NULL DEFAULT 'website',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_apt_date_status` (`appointment_date`, `status`),
  INDEX `idx_apt_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED NULL,
  `invoice_number` VARCHAR(80) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('cash','card','online') NOT NULL DEFAULT 'cash',
  `payment_status` ENUM('paid','unpaid','partial') NOT NULL DEFAULT 'unpaid',
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pay_user_status` (`user_id`, `payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `inventory` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `product_name` VARCHAR(150) NOT NULL,
  `category` VARCHAR(100) NULL,
  `quantity` INT NOT NULL DEFAULT 0,
  `low_stock_threshold` INT NOT NULL DEFAULT 5,
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `supplier` VARCHAR(150) NULL,
  `last_restocked` DATE NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `membership_plans` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `duration_months` INT NOT NULL DEFAULT 1,
  `discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `features` TEXT NULL,
  `benefits` TEXT NULL,
  `offer_title` VARCHAR(160) NULL,
  `offer_valid_until` DATE NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_memberships` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'cash',
  `payment_status` ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `status` ENUM('pending','active','rejected','expired','cancelled') NOT NULL DEFAULT 'pending',
  `admin_note` TEXT NULL,
  `approved_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_um_user_status` (`user_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `service_id` INT UNSIGNED NULL,
  `title` VARCHAR(160) NOT NULL,
  `description` TEXT NULL,
  `image` VARCHAR(500) NOT NULL,
  `category` VARCHAR(120) NOT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_gallery_status_cat` (`status`, `category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `gallery_likes` (
  `user_id` INT UNSIGNED NOT NULL,
  `gallery_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`user_id`, `gallery_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `gallery_saves` (
  `user_id` INT UNSIGNED NOT NULL,
  `gallery_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`user_id`, `gallery_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `feedback` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` INT NOT NULL DEFAULT 5,
  `comment` TEXT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `feedback_submissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `customer_name` VARCHAR(150) NOT NULL,
  `contact_info` VARCHAR(180) NULL,
  `service_id` INT UNSIGNED NULL,
  `staff_id` INT UNSIGNED NULL,
  `rating` INT NOT NULL DEFAULT 5,
  `comments` TEXT NOT NULL,
  `visit_date` DATE NULL,
  `recommend` ENUM('yes','no') NULL,
  `status` ENUM('new','approved','hidden') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(180) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `preferred_contact` VARCHAR(40) NULL,
  `status` ENUM('new','read','replied','closed') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ai_generations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `membership_id` INT UNSIGNED NULL,
  `style_id` INT UNSIGNED NULL,
  `gallery_id` INT UNSIGNED NULL,
  `original_image` VARCHAR(500) NOT NULL,
  `generated_image` VARCHAR(500) NOT NULL,
  `prompt` TEXT NOT NULL,
  `gender` VARCHAR(30) NOT NULL,
  `face_shape` VARCHAR(40) NOT NULL,
  `hair_length` VARCHAR(40) NOT NULL,
  `style_name` VARCHAR(150) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(80) PRIMARY KEY,
  `setting_value` TEXT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
