USE elegance_salon;

CREATE TABLE IF NOT EXISTS user_memberships (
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

-- Fix old records that were auto-activated without admin approval
UPDATE user_memberships SET status = 'pending', payment_status = 'pending'
WHERE status = 'active' AND payment_status = 'pending' AND approved_at IS NULL;
