-- ============================================================
-- QR Event Attendance & Meal Validation System
-- Database Schema (MySQL / MariaDB)
-- ============================================================

CREATE DATABASE IF NOT EXISTS qr_event_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE qr_event_system;

-- ------------------------------------------------------------
-- Users: super_admins, admins, scan operators
--   super_admin  – manages admins and their access, sees everything
--   admin        – manages the events they created (scoped)
--   operator     – can only scan for events they're assigned to
-- created_by lets a super_admin see who created each admin, and
-- each admin see the operators they set up themselves.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(120) DEFAULT NULL,
  role          ENUM('super_admin','admin','operator') NOT NULL DEFAULT 'operator',
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by    INT DEFAULT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Events
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS events (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(150) NOT NULL,
  description   TEXT,
  venue         VARCHAR(150),
  start_date    DATE NOT NULL,
  end_date      DATE NOT NULL,
  status        ENUM('active','cancelled','completed') NOT NULL DEFAULT 'active',
  created_by    INT DEFAULT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Sessions belonging to an event (Breakfast / Lunch / Dinner ...)
-- Times apply to every calendar day within the event's date range
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS event_sessions (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  event_id      INT NOT NULL,
  session_name  VARCHAR(60) NOT NULL,
  session_type  ENUM('morning','afternoon','evening','custom') NOT NULL DEFAULT 'custom',
  start_time    TIME NOT NULL,
  end_time      TIME NOT NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  sort_order    INT DEFAULT 0,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Attendees (no login - identified only by their unique QR code)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attendees (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  event_id      INT NOT NULL,
  full_name     VARCHAR(150) NOT NULL,
  email         VARCHAR(120),
  phone         VARCHAR(30),
  category      VARCHAR(50) DEFAULT 'General',
  unique_code   VARCHAR(64) NOT NULL UNIQUE,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Attendance / validation log
-- one row per attendee + session + calendar day (prevents re-use)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attendance (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  attendee_id       INT NOT NULL,
  event_id          INT NOT NULL,
  session_id        INT NOT NULL,
  attendance_date   DATE NOT NULL,
  scanned_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  scanned_by        INT DEFAULT NULL,
  UNIQUE KEY uniq_attendance (attendee_id, session_id, attendance_date),
  FOREIGN KEY (attendee_id) REFERENCES attendees(id) ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (session_id) REFERENCES event_sessions(id) ON DELETE CASCADE,
  FOREIGN KEY (scanned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Which operator is allowed to scan for which event
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS operator_assignments (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  operator_id   INT NOT NULL,
  event_id      INT NOT NULL,
  assigned_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_assignment (operator_id, event_id),
  FOREIGN KEY (operator_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Persistent "remember me" tokens.
-- Lets users stay signed in across days without re-logging in.
-- token_hash stores sha256(random_selector) so the raw cookie
-- value is never persisted in plaintext.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS remember_tokens (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  selector      VARCHAR(32) NOT NULL UNIQUE,
  token_hash    VARCHAR(128) NOT NULL,
  expires_at    DATETIME NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- NOTE: no default super-admin is inserted here on purpose.
-- Open install.php in the browser after importing this schema -
-- it will let you create the first super-admin account securely
-- (the password is hashed live with PHP's password_hash(),
-- so no plaintext or fixed hash ever ships in this file).
-- ------------------------------------------------------------
