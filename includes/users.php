<?php

class Users {
    public static function all(): array {
        $pdo  = DB::connect();
        $stmt = $pdo->query('SELECT id, username, full_name, role, is_active, created_at, last_login FROM users ORDER BY role, username');
        return $stmt->fetchAll();
    }

    public static function get(int $id): ?array {
        $pdo  = DB::connect();
        $stmt = $pdo->prepare('SELECT id, username, full_name, role, is_active, created_at, last_login FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int|array {
        $username  = trim($data['username'] ?? '');
        $password  = $data['password'] ?? '';
        $full_name = trim($data['full_name'] ?? '');
        $role      = Permissions::isValidRole($data['role'] ?? '') ? $data['role'] : 'director';

        if ($username === '' || $password === '') {
            return ['error' => 'Логин и пароль обязательны.'];
        }
        if (strlen($password) < 6) {
            return ['error' => 'Пароль должен быть не менее 6 символов.'];
        }

        $pdo = DB::connect();
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $check->execute([$username]);
        if ($check->fetch()) {
            return ['error' => 'Пользователь с таким логином уже существует.'];
        }

        $pdo->prepare(
            'INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)'
        )->execute([$username, password_hash($password, PASSWORD_DEFAULT), $full_name, $role]);

        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $data): bool|array {
        $full_name = trim($data['full_name'] ?? '');
        $role      = Permissions::isValidRole($data['role'] ?? '') ? $data['role'] : 'director';
        $is_active = isset($data['is_active']) ? 1 : 0;

        $pdo = DB::connect();
        $sets   = 'full_name = ?, role = ?, is_active = ?';
        $values = [$full_name, $role, $is_active];

        if (!empty($data['password'])) {
            if (strlen($data['password']) < 6) {
                return ['error' => 'Пароль должен быть не менее 6 символов.'];
            }
            $sets    .= ', password_hash = ?';
            $values[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $values[] = $id;
        return $pdo->prepare("UPDATE users SET {$sets} WHERE id = ?")->execute($values);
    }

    public static function delete(int $id): bool {
        if ($id === ($_SESSION['user_id'] ?? 0)) {
            return false;
        }
        $pdo = DB::connect();
        return $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }

    public static function changePassword(int $userId, string $current, string $new, string $confirm): true|array {
        if (strlen($new) < 6) {
            return ['error' => 'Новый пароль должен быть не менее 6 символов.'];
        }
        if ($new !== $confirm) {
            return ['error' => 'Новый пароль и подтверждение не совпадают.'];
        }

        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? AND is_active = 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['error' => 'Пользователь не найден.'];
        }
        if (!password_verify($current, $row['password_hash'])) {
            return ['error' => 'Текущий пароль указан неверно.'];
        }
        if (password_verify($new, $row['password_hash'])) {
            return ['error' => 'Новый пароль должен отличаться от текущего.'];
        }

        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);

        return true;
    }

    /** Сброс пароля администратором (без текущего пароля) */
    public static function resetPassword(int $userId, string $new): true|array {
        if (strlen($new) < 6) {
            return ['error' => 'Пароль должен быть не менее 6 символов.'];
        }
        $pdo = DB::connect();
        $check = $pdo->prepare('SELECT id FROM users WHERE id = ?');
        $check->execute([$userId]);
        if (!$check->fetch()) {
            return ['error' => 'Пользователь не найден.'];
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
        return true;
    }
}
