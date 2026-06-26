<?php

class Auth {
    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
        }
    }

    public static function login(string $username, string $password): bool {
        $pdo  = DB::connect();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            $pdo->prepare('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?')->execute([$user['id']]);
            return true;
        }
        return false;
    }

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool {
        return isset($_SESSION['user_id']);
    }

    public static function isAdmin(): bool {
        return self::check() && $_SESSION['role'] === 'admin';
    }

    /** Любая роль только для чтения (каталог Huntflow) */
    public static function isReadOnly(): bool {
        return self::check() && Permissions::isReadOnly($_SESSION['role'] ?? '');
    }

    /** @deprecated Используйте isReadOnly() */
    public static function isViewer(): bool {
        return self::isReadOnly();
    }

    public static function requireLogin(): void {
        if (!self::check()) {
            header('Location: ' . APP_URL . '/index.php?page=login');
            exit;
        }
    }

    public static function requireAdmin(): void {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            die('Доступ запрещён. У вас нет прав для этого действия.');
        }
    }

    public static function user(): array {
        return [
            'id'        => $_SESSION['user_id'] ?? null,
            'username'  => $_SESSION['username'] ?? '',
            'full_name' => $_SESSION['full_name'] ?? '',
            'role'      => $_SESSION['role'] ?? '',
        ];
    }

    public static function roleLabel(string $role): string {
        return Permissions::roleLabel($role);
    }
}
