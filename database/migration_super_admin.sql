-- ============================================================
-- Migration: super_admin role, operator ownership, remember-me
-- Run this ONLY if you already installed the app before these
-- features existed. Safe to run once.
--
--   1. Adds 'super_admin' to the users.role enum
--   2. Adds a nullable users.created_by (who created this account)
--   3. Adds the remember_tokens table for persistent login
--   4. Promotes your existing admin account to super_admin so you
--      keep full access after the upgrade (edit the WHERE clause
--      first if you have more than one admin and only want one
--      of them to become the super_admin)
-- ============================================================

USE qr_event_system;

ALTER TABLE users
  MODIFY COLUMN role ENUM('super_admin','admin','operator') NOT NULL DEFAULT 'operator';

ALTER TABLE users
  ADD COLUMN created_by INT DEFAULT NULL AFTER status,
  ADD CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS remember_tokens (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  selector      VARCHAR(32) NOT NULL UNIQUE,
  token_hash    VARCHAR(128) NOT NULL,
  expires_at    DATETIME NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Promote the earliest existing admin to super_admin so the app
-- stays usable after the migration. Comment this out if you'd
-- rather pick which admin becomes the super_admin manually.
UPDATE users
   SET role = 'super_admin'
 WHERE role = 'admin'
 ORDER BY id ASC
 LIMIT 1;
