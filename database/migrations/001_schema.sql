-- TRONIC.LK Spin & Win. Personal fields (*_enc) are AES-256-GCM ciphertext;
-- *_hash fields are keyed hashes used only to find duplicates.

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin','staff') NOT NULL DEFAULT 'staff',
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- best_percent is NULL until the player has finished spinning.
CREATE TABLE players (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  player_type ENUM('student','undergraduate','worker') NOT NULL,
  shop ENUM('3dshop','pcb','makerspace') NOT NULL,
  name_enc TEXT NOT NULL,
  organisation_enc TEXT NOT NULL,
  mobile_enc TEXT NOT NULL,
  email_enc TEXT NOT NULL,
  mobile_hash CHAR(64) NOT NULL UNIQUE,
  email_hash CHAR(64) NOT NULL UNIQUE,
  device_hash CHAR(64) NOT NULL,
  device2_hash CHAR(64) NOT NULL,
  fingerprint_hash CHAR(64) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  spins_used TINYINT UNSIGNED NOT NULL DEFAULT 0,
  best_percent TINYINT UNSIGNED NULL,
  code_enc TEXT NULL,
  code_hash CHAR(64) NULL UNIQUE,
  code_expires_at DATETIME NULL,
  redeemed_at DATETIME NULL,
  redeemed_by INT UNSIGNED NULL,
  order_reference VARCHAR(80) NULL,
  consent_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_device (device_hash),
  KEY idx_device2 (device2_hash),
  KEY idx_fp (fingerprint_hash, ip_hash),
  KEY idx_created (created_at),
  FOREIGN KEY (redeemed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE spins (
  player_id INT UNSIGNED NOT NULL,
  spin_no TINYINT UNSIGNED NOT NULL,
  percent TINYINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (player_id, spin_no),
  FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- percent 0 is "Try again". max_hits 0 means unlimited.
CREATE TABLE prizes (
  percent TINYINT UNSIGNED PRIMARY KEY,
  weight DECIMAL(6,2) NOT NULL,
  max_hits INT UNSIGNED NOT NULL DEFAULT 0,
  hits INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO prizes (percent, weight, max_hits) VALUES
  (0, 20, 0), (20, 66, 0), (40, 11, 0), (60, 2.2, 0), (80, 0.6, 20), (100, 0.2, 5);

CREATE TABLE events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(30) NOT NULL,
  details VARCHAR(190) NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_type_time (type, created_at)
) ENGINE=InnoDB;

CREATE TABLE admin_activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  details VARCHAR(500) NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_time (created_at),
  FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE rate_limits (
  rkey CHAR(64) PRIMARY KEY,
  hits INT UNSIGNED NOT NULL,
  reset_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE system_settings (
  skey VARCHAR(60) PRIMARY KEY,
  svalue TEXT NULL
) ENGINE=InnoDB;
