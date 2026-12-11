-- EcoKampala MySQL schema (InnoDB, utf8mb4)
-- Inspect before applying. No destructive operations included.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS divisions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS zones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  division_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(30) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_zone_div_name (division_id, name),
  CONSTRAINT fk_zone_division FOREIGN KEY (division_id) REFERENCES divisions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('resident','collector','depot_operator','admin','authority') NOT NULL DEFAULT 'resident',
  full_name VARCHAR(150) NOT NULL,
  mobile VARCHAR(20) NOT NULL UNIQUE,
  email VARCHAR(150) NULL,
  password_hash VARCHAR(255) NOT NULL,
  mobile_verified_at DATETIME NULL,
  status ENUM('active','pending','suspended') NOT NULL DEFAULT 'pending',
  profile_photo_path VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS residents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  division_id INT UNSIGNED NULL,
  zone_id INT UNSIGNED NULL,
  household_type VARCHAR(50) NULL,
  household_size TINYINT UNSIGNED NULL,
  preferred_language ENUM('en','lug') NOT NULL DEFAULT 'en',
  resident_level VARCHAR(50) DEFAULT 'Bronze',
  kilograms_recycled DECIMAL(10,2) NOT NULL DEFAULT 0,
  pickups_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_resident_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_resident_division FOREIGN KEY (division_id) REFERENCES divisions(id),
  CONSTRAINT fk_resident_zone FOREIGN KEY (zone_id) REFERENCES zones(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS collector_crews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  truck_number VARCHAR(50) NULL,
  driver_name VARCHAR(150) NULL,
  contact_phone VARCHAR(20) NULL,
  zone_id INT UNSIGNED NULL,
  rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0,
  rating_count INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_crew_zone FOREIGN KEY (zone_id) REFERENCES zones(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS collectors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  crew_id INT UNSIGNED NULL,
  preferred_language ENUM('en','lug') NOT NULL DEFAULT 'en',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_collector_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_collector_crew FOREIGN KEY (crew_id) REFERENCES collector_crews(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS otp_codes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NULL,
  purpose ENUM('verify_mobile','password_reset','login_sms','mobile_change') NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_otp_mobile_purpose (mobile, purpose, created_at),
  CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pickup_schedules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  zone_id INT UNSIGNED NOT NULL,
  crew_id INT UNSIGNED NULL,
  pickup_date DATE NOT NULL,
  time_window VARCHAR(50) NOT NULL,
  waste_type VARCHAR(80) NOT NULL,
  status ENUM('scheduled','en_route','completed','missed','delayed','cancelled') NOT NULL DEFAULT 'scheduled',
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_schedule_zone_date (zone_id, pickup_date),
  CONSTRAINT fk_schedule_zone FOREIGN KEY (zone_id) REFERENCES zones(id),
  CONSTRAINT fk_schedule_crew FOREIGN KEY (crew_id) REFERENCES collector_crews(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pickup_alerts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  pickup_id INT UNSIGNED NOT NULL,
  channel ENUM('sms','voice','push') NOT NULL DEFAULT 'sms',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_alert (resident_id, pickup_id, channel),
  CONSTRAINT fk_alert_resident FOREIGN KEY (resident_id) REFERENCES residents(id),
  CONSTRAINT fk_alert_pickup FOREIGN KEY (pickup_id) REFERENCES pickup_schedules(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS report_categories (
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS waste_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference_code VARCHAR(30) NOT NULL UNIQUE,
  resident_id INT UNSIGNED NOT NULL,
  assigned_crew_id INT UNSIGNED NULL,
  category_id TINYINT UNSIGNED NOT NULL,
  location_text VARCHAR(255) NOT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  landmark VARCHAR(255) NULL,
  description VARCHAR(140) NOT NULL,
  sms_updates TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('submitted','assigned','in_progress','resolved','rejected') NOT NULL DEFAULT 'submitted',
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  resolution_note VARCHAR(255) NULL,
  resolution_photo_path VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_report_resident (resident_id, submitted_at),
  INDEX idx_report_status (status, submitted_at),
  CONSTRAINT fk_report_resident FOREIGN KEY (resident_id) REFERENCES residents(id),
  CONSTRAINT fk_report_crew FOREIGN KEY (assigned_crew_id) REFERENCES collector_crews(id),
  CONSTRAINT fk_report_category FOREIGN KEY (category_id) REFERENCES report_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS report_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_photo_report FOREIGN KEY (report_id) REFERENCES waste_reports(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS depots (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  address VARCHAR(255) NOT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  opening_hours VARCHAR(100) NULL,
  accepts_batteries TINYINT(1) NOT NULL DEFAULT 0,
  cash_payment_available TINYINT(1) NOT NULL DEFAULT 0,
  contact_phone VARCHAR(20) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS depot_materials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  depot_id INT UNSIGNED NOT NULL,
  material_name VARCHAR(100) NOT NULL,
  points_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
  payout_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_material_depot FOREIGN KEY (depot_id) REFERENCES depots(id) ON DELETE CASCADE,
  INDEX idx_material_depot (depot_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS depot_verifiers (
  depot_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (depot_id, user_id),
  CONSTRAINT fk_verifier_depot FOREIGN KEY (depot_id) REFERENCES depots(id) ON DELETE CASCADE,
  CONSTRAINT fk_verifier_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_verifier_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dropoff_verifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  depot_id INT UNSIGNED NOT NULL,
  verified_by_user_id INT UNSIGNED NOT NULL,
  material_name VARCHAR(100) NOT NULL,
  weight_kg DECIMAL(10,2) NOT NULL,
  points_awarded INT UNSIGNED NOT NULL DEFAULT 0,
  payout_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('verified','rejected') NOT NULL DEFAULT 'verified',
  verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reference_code VARCHAR(30) NOT NULL UNIQUE,
  CONSTRAINT fk_dropoff_resident FOREIGN KEY (resident_id) REFERENCES residents(id),
  CONSTRAINT fk_dropoff_depot FOREIGN KEY (depot_id) REFERENCES depots(id),
  CONSTRAINT fk_dropoff_verifier FOREIGN KEY (verified_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rewards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(255) NULL,
  points_cost INT UNSIGNED NOT NULL,
  fulfillment_method VARCHAR(100) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS points_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  type ENUM('earn','redeem','adjust') NOT NULL,
  points INT NOT NULL,
  source_type VARCHAR(50) NOT NULL,
  source_id INT UNSIGNED NULL,
  description VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_points_resident (resident_id, created_at),
  CONSTRAINT fk_points_resident FOREIGN KEY (resident_id) REFERENCES residents(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS redemptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  reward_id INT UNSIGNED NOT NULL,
  points_spent INT UNSIGNED NOT NULL,
  status ENUM('pending','approved','fulfilled','cancelled') NOT NULL DEFAULT 'pending',
  reference_code VARCHAR(30) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_redemption_resident FOREIGN KEY (resident_id) REFERENCES residents(id),
  CONSTRAINT fk_redemption_reward FOREIGN KEY (reward_id) REFERENCES rewards(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS crew_ratings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  crew_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(255) NULL,
  tip_amount DECIMAL(10,2) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rating_resident FOREIGN KEY (resident_id) REFERENCES residents(id),
  CONSTRAINT fk_rating_crew FOREIGN KEY (crew_id) REFERENCES collector_crews(id),
  INDEX idx_rating_crew (crew_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contacts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NULL,
  type ENUM('collector','lc1','division_officer','support','kcca','other') NOT NULL,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  zone_id INT UNSIGNED NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_contact_resident FOREIGN KEY (resident_id) REFERENCES residents(id),
  CONSTRAINT fk_contact_zone FOREIGN KEY (zone_id) REFERENCES zones(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS call_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  contact_id INT UNSIGNED NULL,
  contact_name VARCHAR(150) NOT NULL,
  phone_number VARCHAR(30) NOT NULL,
  direction ENUM('outgoing','incoming','missed') NOT NULL DEFAULT 'outgoing',
  status VARCHAR(30) NOT NULL DEFAULT 'initiated',
  duration_seconds INT UNSIGNED NULL,
  call_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_call_resident FOREIGN KEY (resident_id) REFERENCES residents(id),
  CONSTRAINT fk_call_contact FOREIGN KEY (contact_id) REFERENCES contacts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notification_preferences (
  resident_id INT UNSIGNED PRIMARY KEY,
  channel ENUM('sms','voice','push') NOT NULL DEFAULT 'sms',
  language ENUM('en','lug') NOT NULL DEFAULT 'en',
  evening_reminder TINYINT(1) NOT NULL DEFAULT 1,
  truck_en_route TINYINT(1) NOT NULL DEFAULT 1,
  missed_pickup_updates TINYINT(1) NOT NULL DEFAULT 1,
  rewards_statements TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_pref_resident FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  type VARCHAR(50) NOT NULL DEFAULT 'general',
  related_type VARCHAR(50) NULL,
  related_id INT UNSIGNED NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  INDEX idx_notif_resident (resident_id, is_read, created_at),
  CONSTRAINT fk_notif_resident FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS support_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NULL,
  topic VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  reply_mobile VARCHAR(20) NOT NULL,
  photo_path VARCHAR(255) NULL,
  status ENUM('open','in_progress','closed') NOT NULL DEFAULT 'open',
  reference_code VARCHAR(30) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_resident FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS collection_stops (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  schedule_id INT UNSIGNED NOT NULL,
  resident_id INT UNSIGNED NULL,
  stop_order INT UNSIGNED NOT NULL DEFAULT 1,
  address VARCHAR(255) NOT NULL,
  landmark VARCHAR(255) NULL,
  resident_photo_path VARCHAR(255) NULL,
  status ENUM('pending','collected','problem') NOT NULL DEFAULT 'pending',
  problem_type VARCHAR(50) NULL,
  problem_note VARCHAR(255) NULL,
  completed_at DATETIME NULL,
  CONSTRAINT fk_stop_schedule FOREIGN KEY (schedule_id) REFERENCES pickup_schedules(id) ON DELETE CASCADE,
  CONSTRAINT fk_stop_resident FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL,
  INDEX idx_stop_schedule (schedule_id, stop_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS delay_alerts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  crew_id INT UNSIGNED NOT NULL,
  schedule_id INT UNSIGNED NULL,
  reason VARCHAR(150) NOT NULL,
  delay_minutes INT UNSIGNED NOT NULL,
  message VARCHAR(255) NULL,
  sms_dispatched TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_delay_crew FOREIGN KEY (crew_id) REFERENCES collector_crews(id),
  CONSTRAINT fk_delay_schedule FOREIGN KEY (schedule_id) REFERENCES pickup_schedules(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_user_id INT UNSIGNED NOT NULL,
  action VARCHAR(64) NOT NULL,
  entity_type VARCHAR(40) NOT NULL,
  entity_id INT UNSIGNED NULL,
  details_json TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_audit_time (created_at),
  INDEX idx_admin_audit_entity (entity_type, entity_id),
  CONSTRAINT fk_admin_audit_admin FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
