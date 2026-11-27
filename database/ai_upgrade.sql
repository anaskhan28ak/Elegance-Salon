USE elegance_salon;

CREATE TABLE IF NOT EXISTS gallery_styles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gallery_id INT UNSIGNED NULL,
  style_name VARCHAR(160) NOT NULL,
  category VARCHAR(120) NULL,
  gender ENUM('male', 'female', 'unisex') NOT NULL DEFAULT 'unisex',
  description TEXT NULL,
  reference_image VARCHAR(500) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_gallery_styles_gallery FOREIGN KEY (gallery_id) REFERENCES gallery(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ai_generations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  membership_id INT UNSIGNED NULL,
  style_id INT UNSIGNED NULL,
  gallery_id INT UNSIGNED NULL,
  original_image VARCHAR(500) NOT NULL,
  generated_image VARCHAR(500) NOT NULL,
  prompt TEXT NULL,
  gender VARCHAR(20) NULL,
  face_shape VARCHAR(40) NULL,
  hair_length VARCHAR(40) NULL,
  style_name VARCHAR(160) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ai_gen_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ai_gen_style FOREIGN KEY (style_id) REFERENCES gallery_styles(id) ON DELETE SET NULL,
  CONSTRAINT fk_ai_gen_gallery FOREIGN KEY (gallery_id) REFERENCES gallery(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gallery_likes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  gallery_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_gallery_like (user_id, gallery_id),
  CONSTRAINT fk_gl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_gl_gallery FOREIGN KEY (gallery_id) REFERENCES gallery(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gallery_saves (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  gallery_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_gallery_save (user_id, gallery_id),
  CONSTRAINT fk_gs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_gs_gallery FOREIGN KEY (gallery_id) REFERENCES gallery(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO membership_plans (id, name, description, price, duration_months, benefits) VALUES
(4, 'Platinum Elite', 'Ultimate luxury membership with exclusive AI hairstyle visualization.', 199.00, 1, 'AI Try-On, VIP booking, 25% off services, priority stylists, dashboard access');

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
('ai_enabled', '1'),
('openrouter_model', 'google/gemini-3.1-flash-image');

-- Fix admin password hash (password: password)
UPDATE users SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi'
WHERE email = 'admin@elegancesalon.com';
