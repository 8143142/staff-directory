<?php
/**
 * Общие настройки приложения.
 *
 * На СЕРВЕРЕ: используется config.production.php (MySQL).
 * НЕ заливайте этот файл поверх сервера без config.production.php!
 *
 * Локально: если config.production.php нет — работает SQLite.
 */
define('APP_NAME', 'База сотрудников');
define('SESSION_NAME', 'staff_dir_session');
define('APP_BUILD', '20250626-too');

if (is_readable(__DIR__ . '/config.production.php')) {
    require __DIR__ . '/config.production.php';
    return;
}

// --- Локальная разработка (SQLite) ---
define('DB_MODE', 'sqlite');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 10005);
define('DB_NAME', 'staff_directory');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_CHARSET', 'utf8mb4');

define('SQLITE_PATH', __DIR__ . '/data/staff.db');
define('APP_URL', '');
