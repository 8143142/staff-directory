-- База данных сотрудников MNU
-- Создайте БД и выполните этот скрипт в phpMyAdmin или через mysql CLI

CREATE DATABASE IF NOT EXISTS staff_directory
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE staff_directory;

-- Пользователи системы (админы и просмотр)
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(150) NOT NULL DEFAULT '',
  role          ENUM('admin', 'director', 'lawyer', 'accountant', 'viewer') NOT NULL DEFAULT 'director',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login    DATETIME     DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Сотрудники
CREATE TABLE IF NOT EXISTS employees (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  last_name        VARCHAR(100) NOT NULL,
  first_name       VARCHAR(100) NOT NULL,
  middle_name      VARCHAR(100) DEFAULT NULL,
  birth_year       SMALLINT UNSIGNED DEFAULT NULL,
  education        TEXT DEFAULT NULL,
  position         VARCHAR(200) DEFAULT NULL,
  department       VARCHAR(200) DEFAULT NULL,
  work_experience  VARCHAR(100) DEFAULT NULL COMMENT 'Стаж работы',
  hire_date        DATE DEFAULT NULL,
  dismissal_date   DATE DEFAULT NULL,
  status           ENUM('active', 'dismissed', 'on_leave', 'probation') NOT NULL DEFAULT 'active',
  phone            VARCHAR(50)  DEFAULT NULL,
  email            VARCHAR(150) DEFAULT NULL,
  notes            TEXT DEFAULT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  INDEX idx_status (status),
  INDEX idx_department (department),
  INDEX idx_last_name (last_name),
  INDEX idx_full_name (last_name, first_name, middle_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Администратор по умолчанию: admin / admin123
-- Смените пароль сразу после первого входа!
INSERT INTO users (username, password_hash, full_name, role)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Администратор', 'admin')
ON DUPLICATE KEY UPDATE username = username;
