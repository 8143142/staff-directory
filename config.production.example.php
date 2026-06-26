<?php
/**
 * Скопируйте в config.production.php на сервере и укажите свои данные MySQL.
 */
define('DB_MODE', 'mysql');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'staff_directory');
define('DB_USER', 'staff_user');
define('DB_PASS', 'CHANGE_ME');
define('DB_CHARSET', 'utf8mb4');

define('SQLITE_PATH', __DIR__ . '/data/staff.db');
define('APP_URL', '');
