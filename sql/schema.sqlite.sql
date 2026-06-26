-- SQLite схема (автономный режим)

CREATE TABLE IF NOT EXISTS users (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  username      TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  full_name     TEXT NOT NULL DEFAULT '',
  role          TEXT NOT NULL DEFAULT 'director',
  is_active     INTEGER NOT NULL DEFAULT 1,
  created_at    TEXT NOT NULL DEFAULT (datetime('now')),
  last_login    TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS employees (
  id               INTEGER PRIMARY KEY AUTOINCREMENT,
  last_name        TEXT NOT NULL,
  first_name       TEXT NOT NULL,
  middle_name      TEXT DEFAULT NULL,
  birth_year       INTEGER DEFAULT NULL,
  education        TEXT DEFAULT NULL,
  position         TEXT DEFAULT NULL,
  department       TEXT DEFAULT NULL,
  work_experience  TEXT DEFAULT NULL,
  hire_date        TEXT DEFAULT NULL,
  dismissal_date   TEXT DEFAULT NULL,
  status           TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active','dismissed','on_leave','probation')),
  phone            TEXT DEFAULT NULL,
  email            TEXT DEFAULT NULL,
  notes            TEXT DEFAULT NULL,
  created_at       TEXT NOT NULL DEFAULT (datetime('now')),
  updated_at       TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_emp_status ON employees(status);
CREATE INDEX IF NOT EXISTS idx_emp_department ON employees(department);
CREATE INDEX IF NOT EXISTS idx_emp_last_name ON employees(last_name);
