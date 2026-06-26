<?php

class DB {
    private static ?PDO $pdo = null;

    public static function connect(): PDO {
        if (self::$pdo === null) {
            if (DB_MODE === 'sqlite') {
                $dir = dirname(SQLITE_PATH);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                self::$pdo = new PDO('sqlite:' . SQLITE_PATH, null, null, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::$pdo->exec('PRAGMA foreign_keys = ON');
            } else {
                $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            }
        }
        return self::$pdo;
    }

    public static function driver(): string {
        return self::connect()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public static function isInstalled(): bool {
        try {
            $pdo = self::connect();
            $pdo->query('SELECT 1 FROM users LIMIT 1');
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
