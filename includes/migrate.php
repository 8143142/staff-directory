<?php

class Migrate {
    private static bool $done = false;

    public static function run(): void {
        if (self::$done) {
            return;
        }
        self::$done = true;
        self::migrateUserRoles();
        if (class_exists('Employments')) {
            Employments::ensureSchema();
        }
    }

    private static function migrateUserRoles(): void {
        $pdo = DB::connect();
        if (DB::driver() === 'sqlite') {
            $row = $pdo->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='users'")->fetch();
            $sql = $row['sql'] ?? '';
            if ($sql && str_contains($sql, "CHECK(role IN ('admin','viewer'))")) {
                $pdo->exec('PRAGMA foreign_keys = OFF');
                $pdo->exec("CREATE TABLE users_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    username TEXT NOT NULL UNIQUE,
                    password_hash TEXT NOT NULL,
                    full_name TEXT NOT NULL DEFAULT '',
                    role TEXT NOT NULL DEFAULT 'director',
                    is_active INTEGER NOT NULL DEFAULT 1,
                    created_at TEXT NOT NULL DEFAULT (datetime('now')),
                    last_login TEXT DEFAULT NULL
                )");
                $pdo->exec('INSERT INTO users_new SELECT * FROM users');
                $pdo->exec('DROP TABLE users');
                $pdo->exec('ALTER TABLE users_new RENAME TO users');
                $pdo->exec('PRAGMA foreign_keys = ON');
            }
            return;
        }

        try {
            $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','director','lawyer','accountant','viewer') NOT NULL DEFAULT 'director'");
        } catch (PDOException $e) {
            if (!str_contains($e->getMessage(), 'Duplicate') && !str_contains($e->getMessage(), 'already')) {
                // ENUM уже расширен или другая СУБД
            }
        }
    }
}
