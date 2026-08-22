-- ============================================================
-- Migration: adds per-session Active/Inactive control
-- Run this ONLY if you already installed the app before this
-- feature existed (i.e. your event_sessions table has no
-- is_active column yet). Safe to run once.
-- ============================================================

ALTER TABLE event_sessions
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER end_time;
