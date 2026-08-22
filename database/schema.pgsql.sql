-- ============================================================
-- QR Event Attendance & Meal Validation System
-- Postgres schema  (for Supabase or any other Postgres server)
--
-- On Supabase:
--   Project → SQL Editor → New query → paste this whole file → Run.
-- The file is idempotent enough to re-run: it uses IF NOT EXISTS
-- everywhere and skips ENUM types that already exist.
-- ============================================================

-- ------------------------------------------------------------
-- ENUM types (Postgres needs these declared up front)
-- ------------------------------------------------------------
DO $$ BEGIN
    CREATE TYPE user_role AS ENUM ('super_admin','admin','operator');
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    CREATE TYPE user_status AS ENUM ('active','inactive');
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    CREATE TYPE event_status AS ENUM ('active','cancelled','completed');
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    CREATE TYPE session_type AS ENUM ('morning','afternoon','evening','custom');
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

-- ------------------------------------------------------------
-- users: super_admins, admins, scan operators
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id          SERIAL PRIMARY KEY,
  username    VARCHAR(50)  NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  full_name   VARCHAR(100) NOT NULL,
  email       VARCHAR(120),
  role        user_role   NOT NULL DEFAULT 'operator',
  status      user_status NOT NULL DEFAULT 'active',
  created_by  INTEGER REFERENCES users(id) ON DELETE SET NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- events
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS events (
  id          SERIAL PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  description TEXT,
  venue       VARCHAR(150),
  start_date  DATE NOT NULL,
  end_date    DATE NOT NULL,
  status      event_status NOT NULL DEFAULT 'active',
  created_by  INTEGER REFERENCES users(id) ON DELETE SET NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- MySQL has "ON UPDATE CURRENT_TIMESTAMP" for free. In Postgres we do it
-- with a trigger so events.updated_at stays fresh on every UPDATE.
CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
  NEW.updated_at = CURRENT_TIMESTAMP;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_events_updated_at ON events;
CREATE TRIGGER trg_events_updated_at
BEFORE UPDATE ON events
FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- ------------------------------------------------------------
-- event_sessions (Breakfast / Lunch / Dinner windows)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS event_sessions (
  id            SERIAL PRIMARY KEY,
  event_id      INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
  session_name  VARCHAR(60) NOT NULL,
  session_type  session_type NOT NULL DEFAULT 'custom',
  start_time    TIME NOT NULL,
  end_time      TIME NOT NULL,
  is_active     SMALLINT NOT NULL DEFAULT 1,
  sort_order    INTEGER DEFAULT 0,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- attendees (no login — identified only by their QR code)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attendees (
  id           SERIAL PRIMARY KEY,
  event_id     INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
  full_name    VARCHAR(150) NOT NULL,
  email        VARCHAR(120),
  phone        VARCHAR(30),
  category     VARCHAR(50) DEFAULT 'General',
  unique_code  VARCHAR(64) NOT NULL UNIQUE,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- attendance log — one row per attendee + session + calendar day
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attendance (
  id               SERIAL PRIMARY KEY,
  attendee_id      INTEGER NOT NULL REFERENCES attendees(id)       ON DELETE CASCADE,
  event_id         INTEGER NOT NULL REFERENCES events(id)          ON DELETE CASCADE,
  session_id       INTEGER NOT NULL REFERENCES event_sessions(id)  ON DELETE CASCADE,
  attendance_date  DATE NOT NULL,
  scanned_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  scanned_by       INTEGER REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT uniq_attendance UNIQUE (attendee_id, session_id, attendance_date)
);

-- ------------------------------------------------------------
-- operator_assignments
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS operator_assignments (
  id           SERIAL PRIMARY KEY,
  operator_id  INTEGER NOT NULL REFERENCES users(id)  ON DELETE CASCADE,
  event_id     INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
  assigned_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uniq_assignment UNIQUE (operator_id, event_id)
);

-- ------------------------------------------------------------
-- remember_tokens — 30-day persistent-login cookies
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS remember_tokens (
  id          SERIAL PRIMARY KEY,
  user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  selector    VARCHAR(32)  NOT NULL UNIQUE,
  token_hash  VARCHAR(128) NOT NULL,
  expires_at  TIMESTAMP NOT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- No default super-admin is inserted here — open install.php
-- once, and it will create the first super_admin securely.
-- ------------------------------------------------------------
