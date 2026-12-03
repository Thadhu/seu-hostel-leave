-- South Eastern University | Hostel Leave Request System
-- Import this file in phpMyAdmin (or: mysql -u root -p < database.sql)

CREATE DATABASE IF NOT EXISTS seu_hostel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE seu_hostel;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role          ENUM('student','warden') NOT NULL DEFAULT 'student',
  student_id    VARCHAR(30)  NOT NULL UNIQUE,      -- university ID number (used for verification)
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  phone         VARCHAR(20)  NOT NULL,
  guardian_phone VARCHAR(20) NULL,
  faculty       VARCHAR(100) NULL,
  batch         VARCHAR(30)  NULL,
  hostel_block  VARCHAR(50)  NULL,
  room_no       VARCHAR(20)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_verified   TINYINT(1)   NOT NULL DEFAULT 0,   -- warden confirms the student ID
  verified_by   INT UNSIGNED NULL,
  verified_at   DATETIME     NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS leaves (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  leave_type     VARCHAR(40)  NOT NULL,
  from_date      DATE         NOT NULL,
  to_date        DATE         NOT NULL,
  destination    VARCHAR(150) NOT NULL,
  contact_during VARCHAR(20)  NOT NULL,
  reason         TEXT         NOT NULL,
  status         ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  warden_remark  VARCHAR(255) NULL,
  decided_by     INT UNSIGNED NULL,
  decided_at     DATETIME     NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  INDEX idx_status (status),
  INDEX idx_dates (from_date, to_date),
  CONSTRAINT fk_leave_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS movement_requests (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  movement_type  ENUM('early_departure','early_arrival','late_departure','late_arrival') NOT NULL,
  movement_at    DATETIME     NOT NULL,
  destination    VARCHAR(150) NOT NULL,
  reason         TEXT         NOT NULL,
  status         ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  warden_remark  VARCHAR(255) NULL,
  decided_by     INT UNSIGNED NULL,
  decided_at     DATETIME     NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_movement_user (user_id),
  INDEX idx_movement_status (status),
  INDEX idx_movement_at (movement_at),
  CONSTRAINT fk_movement_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Default warden account  ->  ID: WARDEN   Password: password
-- CHANGE THIS PASSWORD after the first login (see README).
INSERT IGNORE INTO users (role, student_id, full_name, email, phone, password_hash, is_verified)
VALUES ('warden', 'WARDEN', 'Hostel Warden', 'warden@seu.local', '0000000000',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);
