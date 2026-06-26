<?php

class Documents {
    private static bool $schema_checked = false;

    public static function types(): array {
        return [
            'diploma'                  => 'Скан диплома',
            'id_card'                  => 'Удостоверение (лицевая)',
            'id_card_back'             => 'Удостоверение (оборотная)',
            'criminal_record'          => 'Справка о несудимости',
            'narc_registry'            => 'Справка учёта наркологии',
            'psych_registry'           => 'Справка учёта психиатрии',
            'narc_psych'               => 'Учёт нарко/психо (архив)',
            'labor_contract'           => 'Скан трудового договора',
            'hire_application'         => 'Заявление о приёме',
            'dismissal_application'    => 'Заявление об увольнении',
            'dismissal_order'          => 'Приказ об увольнении',
            'material_responsibility'  => 'Договор мат. ответственности',
            'nda'                      => 'Договор о неразглашении',
            'additional_order'         => 'Доп. приказ / соглашение',
            'salary_bonus_doc'         => 'Документ по бонусам',
        ];
    }

    public static function ensureSchema(): void {
        if (self::$schema_checked) return;
        self::$schema_checked = true;

        $pdo = DB::connect();
        if (DB::driver() === 'sqlite') {
            $sql = "CREATE TABLE IF NOT EXISTS employee_documents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                employee_id INTEGER NOT NULL,
                doc_type TEXT NOT NULL,
                file_path TEXT NOT NULL,
                original_name TEXT,
                label TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            )";
        } else {
            $sql = "CREATE TABLE IF NOT EXISTS employee_documents (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                employee_id INT UNSIGNED NOT NULL,
                doc_type VARCHAR(50) NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                original_name VARCHAR(255) DEFAULT NULL,
                label VARCHAR(255) DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_emp_doc (employee_id, doc_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        }
        $pdo->exec($sql);

        $dir = __DIR__ . '/../uploads/documents';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        self::ensureEmploymentColumn();
    }

    public static function ensureEmploymentColumn(): void {
        self::ensureSchema();
        $pdo = DB::connect();
        if (DB::driver() === 'sqlite') {
            $cols = [];
            foreach ($pdo->query('PRAGMA table_info(employee_documents)')->fetchAll() as $c) {
                $cols[$c['name']] = true;
            }
            if (!isset($cols['employment_id'])) {
                $pdo->exec('ALTER TABLE employee_documents ADD COLUMN employment_id INTEGER NULL');
            }
        } else {
            $stmt = $pdo->query("SHOW COLUMNS FROM employee_documents LIKE 'employment_id'");
            if (!$stmt->fetch()) {
                $pdo->exec('ALTER TABLE employee_documents ADD COLUMN employment_id INT UNSIGNED NULL AFTER employee_id');
            }
        }
    }

    public static function forEmployment(int $employeeId, int $employmentId): array {
        self::ensureSchema();
        $pdo = DB::connect();
        $stmt = $pdo->prepare(
            'SELECT * FROM employee_documents WHERE employee_id = ? AND employment_id = ? ORDER BY doc_type, id'
        );
        $stmt->execute([$employeeId, $employmentId]);
        return $stmt->fetchAll();
    }

    public static function personalForEmployee(int $employeeId): array {
        self::ensureSchema();
        $pdo = DB::connect();
        $stmt = $pdo->prepare(
            'SELECT * FROM employee_documents WHERE employee_id = ? AND (employment_id IS NULL OR employment_id = 0) ORDER BY doc_type, id'
        );
        $stmt->execute([$employeeId]);
        return $stmt->fetchAll();
    }

    public static function forEmployee(int $employeeId): array {
        self::ensureSchema();
        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT * FROM employee_documents WHERE employee_id = ? ORDER BY doc_type, id');
        $stmt->execute([$employeeId]);
        return $stmt->fetchAll();
    }

    public static function byType(int $employeeId, string $type): array {
        return array_values(array_filter(
            self::forEmployee($employeeId),
            fn($d) => $d['doc_type'] === $type
        ));
    }

    public static function get(int $docId): ?array {
        self::ensureSchema();
        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT * FROM employee_documents WHERE id = ?');
        $stmt->execute([$docId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function url(array $doc): string {
        $base = rtrim(APP_URL, '/');
        if (Auth::check() && Permissions::isReadOnly()) {
            return $base . '/index.php?page=doc&id=' . (int)$doc['id'];
        }
        return $base . '/uploads/documents/' . rawurlencode(basename($doc['file_path']));
    }

    public static function stream(int $docId): void {
        self::ensureSchema();
        $doc = self::get($docId);
        if (!$doc) {
            http_response_code(404);
            die('Документ не найден.');
        }
        if (!Permissions::canSeeDocType($doc['doc_type'])) {
            http_response_code(403);
            die('Доступ к этому документу запрещён.');
        }
        $path = __DIR__ . '/../uploads/documents/' . basename($doc['file_path']);
        if (!is_file($path)) {
            http_response_code(404);
            die('Файл не найден.');
        }
        $name = $doc['original_name'] ?: basename($path);
        $mime = mime_content_type($path) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . rawurlencode($name) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public static function upload(int $employeeId, string $type, array $file, ?string $label = null, ?int $employmentId = null): true|array {
        self::ensureSchema();
        if (!array_key_exists($type, self::types())) {
            return ['error' => 'Неизвестный тип документа.'];
        }
        if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return true;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['error' => 'Ошибка загрузки файла.'];
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return ['error' => 'Файл не распознан.'];
        }
        if (($file['size'] ?? 0) > 15 * 1024 * 1024) {
            return ['error' => 'Максимальный размер файла — 15 МБ.'];
        }

        $orig = basename($file['name'] ?? 'file');
        $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = ['pdf','doc','docx','jpg','jpeg','png','webp','gif','tif','tiff','bmp','xls','xlsx','txt','rtf','heic'];
        if ($ext === '' || !in_array($ext, $allowed, true)) {
            return ['error' => 'Недопустимый формат файла: ' . htmlspecialchars($orig)];
        }

        $filename = 'doc-' . $employeeId . '-' . $type . '-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = __DIR__ . '/../uploads/documents/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['error' => 'Не удалось сохранить файл.'];
        }

        // Одиночные типы — заменяем предыдущий файл в той же привязке (ТОО / сотрудник)
        if (!in_array($type, ['additional_order', 'diploma'], true)) {
            $existing = self::forEmployee($employeeId);
            foreach ($existing as $old) {
                if ($old['doc_type'] !== $type) continue;
                $oldEmp = isset($old['employment_id']) ? (int)$old['employment_id'] : 0;
                $newEmp = $employmentId ?? 0;
                if ($oldEmp === $newEmp) {
                    self::delete((int)$old['id']);
                }
            }
        }

        $pdo = DB::connect();
        $pdo->prepare(
            'INSERT INTO employee_documents (employee_id, employment_id, doc_type, file_path, original_name, label) VALUES (?,?,?,?,?,?)'
        )->execute([$employeeId, $employmentId, $type, $filename, $orig, $label]);

        return true;
    }

    public static function delete(int $docId): bool {
        self::ensureSchema();
        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT * FROM employee_documents WHERE id = ?');
        $stmt->execute([$docId]);
        $doc = $stmt->fetch();
        if (!$doc) return false;

        $path = __DIR__ . '/../uploads/documents/' . basename($doc['file_path']);
        if (is_file($path)) @unlink($path);
        return $pdo->prepare('DELETE FROM employee_documents WHERE id = ?')->execute([$docId]);
    }

    public static function deleteAllForEmployee(int $employeeId): void {
        foreach (self::forEmployee($employeeId) as $doc) {
            self::delete((int)$doc['id']);
        }
    }
}
