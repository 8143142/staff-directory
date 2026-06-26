<?php

require_once __DIR__ . '/documents.php';

class Employments {
    private static bool $schema_checked = false;

    public static function employmentDocTypes(): array {
        return [
            'labor_contract', 'hire_application', 'dismissal_application', 'dismissal_order',
            'material_responsibility', 'nda', 'additional_order', 'salary_bonus_doc',
        ];
    }

    public static function ensureSchema(): void {
        if (self::$schema_checked) return;
        self::$schema_checked = true;

        $pdo = DB::connect();
        if (DB::driver() === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS employee_employments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                employee_id INTEGER NOT NULL,
                employer_too TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'active',
                position TEXT,
                department TEXT,
                work_schedule TEXT,
                hire_date TEXT,
                dismissal_date TEXT,
                vacation_from TEXT,
                vacation_to TEXT,
                vacation_pay REAL,
                salary_tranche_1 REAL,
                salary_tranche_2 REAL,
                salary_tranche_3 REAL,
                salary_tranche_4 REAL,
                salary_extra REAL,
                salary_bonus_orders TEXT,
                salary_total REAL,
                salary_card_bank TEXT,
                accountable_assets TEXT,
                advances_balance TEXT,
                contract_number TEXT,
                contract_date TEXT,
                material_resp_number TEXT,
                material_resp_date TEXT,
                nda_number TEXT,
                nda_date TEXT,
                hire_order_number TEXT,
                hire_order_date TEXT,
                dismissal_order_number TEXT,
                dismissal_order_date TEXT,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS employee_employments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                employee_id INT UNSIGNED NOT NULL,
                employer_too VARCHAR(200) NOT NULL DEFAULT '',
                status ENUM('active','dismissed','on_leave','probation') NOT NULL DEFAULT 'active',
                position VARCHAR(200) DEFAULT NULL,
                department VARCHAR(200) DEFAULT NULL,
                work_schedule VARCHAR(200) DEFAULT NULL,
                hire_date DATE DEFAULT NULL,
                dismissal_date DATE DEFAULT NULL,
                vacation_from DATE DEFAULT NULL,
                vacation_to DATE DEFAULT NULL,
                vacation_pay DECIMAL(12,2) DEFAULT NULL,
                salary_tranche_1 DECIMAL(12,2) DEFAULT NULL,
                salary_tranche_2 DECIMAL(12,2) DEFAULT NULL,
                salary_tranche_3 DECIMAL(12,2) DEFAULT NULL,
                salary_tranche_4 DECIMAL(12,2) DEFAULT NULL,
                salary_extra DECIMAL(12,2) DEFAULT NULL,
                salary_bonus_orders TEXT DEFAULT NULL,
                salary_total DECIMAL(12,2) DEFAULT NULL,
                salary_card_bank VARCHAR(100) DEFAULT NULL,
                accountable_assets TEXT DEFAULT NULL,
                advances_balance TEXT DEFAULT NULL,
                contract_number VARCHAR(50) DEFAULT NULL,
                contract_date DATE DEFAULT NULL,
                material_resp_number VARCHAR(50) DEFAULT NULL,
                material_resp_date DATE DEFAULT NULL,
                nda_number VARCHAR(50) DEFAULT NULL,
                nda_date DATE DEFAULT NULL,
                hire_order_number VARCHAR(50) DEFAULT NULL,
                hire_order_date DATE DEFAULT NULL,
                dismissal_order_number VARCHAR(50) DEFAULT NULL,
                dismissal_order_date DATE DEFAULT NULL,
                sort_order SMALLINT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_emp (employee_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        Documents::ensureEmploymentColumn();
        self::ensureEmploymentColumns();
        self::migrateLegacyEmployees();
        self::ensureTenureFresh();
    }

    /** Ежедневное обновление стажа NS Kuzet в каталоге и экспорте. */
    public static function ensureTenureFresh(): void {
        $dir = dirname(__DIR__) . '/data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $marker = $dir . '/.tenure_sync';
        $today = date('Y-m-d');
        if (is_readable($marker) && trim((string)file_get_contents($marker)) === $today) {
            return;
        }
        self::syncAllTenures();
        @file_put_contents($marker, $today);
    }

    public static function syncAllTenures(): void {
        try {
            $pdo = DB::connect();
            $ids = $pdo->query('SELECT id FROM employees')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $eid) {
                self::syncTenureOnly((int)$eid);
            }
        } catch (Throwable $e) {
            // ignore
        }
    }

    public static function syncTenureOnly(int $employeeId): void {
        if ($employeeId <= 0) {
            return;
        }
        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT * FROM employee_employments WHERE employee_id = ? ORDER BY sort_order, id');
        $stmt->execute([$employeeId]);
        $list = $stmt->fetchAll() ?: [];
        $fallback = null;
        if (!$list) {
            $row = $pdo->prepare('SELECT hire_date FROM employees WHERE id = ?');
            $row->execute([$employeeId]);
            $fallback = $row->fetchColumn() ?: null;
        }
        $tenure = self::formatNsKuzetTenure($list, $fallback ?: null);
        $pdo->prepare('UPDATE employees SET work_experience = ? WHERE id = ?')->execute([$tenure, $employeeId]);
    }

    private static function ensureEmploymentColumns(): void {
        $pdo = DB::connect();
        $driver = DB::driver();
        $cols = [
            'salary_bonus_doc_type' => $driver === 'sqlite' ? 'TEXT' : 'VARCHAR(20)',
        ];
        if ($driver === 'sqlite') {
            $existing = [];
            foreach ($pdo->query('PRAGMA table_info(employee_employments)')->fetchAll() as $c) {
                $existing[$c['name']] = true;
            }
            foreach ($cols as $col => $type) {
                if (!isset($existing[$col])) {
                    $pdo->exec("ALTER TABLE employee_employments ADD COLUMN {$col} {$type} NULL");
                }
            }
        } else {
            foreach ($cols as $col => $type) {
                $stmt = $pdo->query("SHOW COLUMNS FROM employee_employments LIKE '{$col}'");
                if (!$stmt->fetch()) {
                    $pdo->exec("ALTER TABLE employee_employments ADD COLUMN {$col} {$type} NULL");
                }
            }
        }
    }

    public static function forEmployee(int $employeeId): array {
        self::ensureSchema();
        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT * FROM employee_employments WHERE employee_id = ? ORDER BY sort_order, id');
        $stmt->execute([$employeeId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['documents'] = Documents::forEmployment($employeeId, (int)$row['id']);
            $row['salary_premium'] = Employees::salaryPremiumAmount($row);
        }
        unset($row);
        return $rows;
    }

    public static function get(int $id): ?array {
        self::ensureSchema();
        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT * FROM employee_employments WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        $row['documents'] = Documents::forEmployment((int)$row['employee_id'], (int)$row['id']);
        $row['salary_premium'] = Employees::salaryPremiumAmount($row);
        return $row;
    }

    public static function getToos(): array {
        self::ensureSchema();
        $pdo = DB::connect();
        return $pdo->query(
            "SELECT DISTINCT employer_too FROM employee_employments WHERE employer_too IS NOT NULL AND employer_too != '' ORDER BY employer_too"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function activeForEmployee(int $employeeId): array {
        return array_values(array_filter(
            self::forEmployee($employeeId),
            fn($e) => in_array($e['status'] ?? '', ['active', 'probation', 'on_leave'], true)
        ));
    }

    public static function saveAll(int $employeeId, array $post, array $files): int|array {
        self::ensureSchema();

        if (!empty($post['employments_submitted']) && empty($post['employments'])) {
            return ['error' => 'Данные по ТОО не дошли до сервера. Уменьшите размер файлов или обратитесь к администратору.'];
        }

        $blocks = $post['employments'] ?? [];
        if (!is_array($blocks)) {
            $blocks = [];
        }
        $blocks = array_values(array_filter($blocks, 'is_array'));
        if (!$blocks) {
            if (!empty($post['employments_submitted'])) {
                return ['error' => 'Блоки ТОО не получены. Обновите страницу (Ctrl+Shift+R) и залейте index.php, assets/js/app.js на сервер.'];
            }
            return 0;
        }

        $keptIds = [];
        $sort = 0;
        foreach ($blocks as $idx => $block) {
            $too = trim((string)($block['employer_too'] ?? ''));
            $blockId = (int)($block['id'] ?? 0);

            if ($too === '' && $blockId <= 0) {
                if (self::blockHasUserData($block)) {
                    return ['error' => 'Укажите название ТОО для каждой добавленной карточки.'];
                }
                continue;
            }

            if ($too === '' && $blockId > 0) {
                return ['error' => 'Название ТОО не может быть пустым.'];
            }

            $row = self::buildRow($block, $sort++);
            $blockId = self::resolveEmploymentId($employeeId, $blockId, $too);
            try {
                if ($blockId > 0) {
                    self::update($blockId, $employeeId, $row);
                    $empId = $blockId;
                } else {
                    $empId = self::insert($employeeId, $row);
                }
            } catch (Throwable $e) {
                return ['error' => 'Не удалось сохранить ТОО «' . $too . '». Проверьте, что таблица employee_employments создана на сервере.'];
            }

            $keptIds[] = (int)$empId;

            $r = self::handleDocumentUploads($employeeId, $empId, $idx, $files, $post);
            if (is_array($r)) {
                return $r;
            }
        }

        if (!$keptIds) {
            return ['error' => 'Заполните название хотя бы одного ТОО и нажмите «Сохранить».'];
        }

        $keptIds = array_values(array_unique(array_map('intval', $keptIds)));
        self::dedupeByToo($employeeId, $keptIds);
        self::deleteExcept($employeeId, $keptIds);
        self::syncEmployeeSummary($employeeId);

        return count($keptIds);
    }

    /** Список ТОО для отображения: из БД или сводка из employees */
    public static function displayList(array $employee): array {
        $id = (int)($employee['id'] ?? 0);
        if ($id > 0) {
            $list = self::forEmployee($id);
            if ($list) {
                return $list;
            }
        }
        $fromRow = $employee['employments'] ?? [];
        if ($fromRow) {
            return $fromRow;
        }
        return self::legacyList($employee);
    }

    public static function legacyList(array $employee): array {
        $too = trim((string)($employee['employer_too'] ?? ''));
        $pos = trim((string)($employee['position'] ?? ''));
        $hire = $employee['hire_date'] ?? '';
        if ($too === '' && $pos === '' && $hire === '') {
            return [];
        }
        return [[
            'id' => 0,
            'employer_too' => $too,
            'status' => $employee['status'] ?? 'active',
            'position' => $employee['position'] ?? '',
            'department' => $employee['department'] ?? '',
            'work_schedule' => $employee['work_schedule'] ?? '',
            'hire_date' => $employee['hire_date'] ?? '',
            'dismissal_date' => $employee['dismissal_date'] ?? '',
            'vacation_from' => $employee['vacation_from'] ?? '',
            'vacation_to' => $employee['vacation_to'] ?? '',
            'vacation_pay' => $employee['vacation_pay'] ?? '',
            'salary_tranche_1' => $employee['salary_tranche_1'] ?? '',
            'salary_tranche_2' => $employee['salary_tranche_2'] ?? '',
            'salary_tranche_3' => $employee['salary_tranche_3'] ?? '',
            'salary_extra' => $employee['salary_extra'] ?? '',
            'salary_bonus_orders' => $employee['salary_bonus_orders'] ?? '',
            'salary_total' => $employee['salary_total'] ?? '',
            'salary_card_bank' => $employee['salary_card_bank'] ?? '',
            'accountable_assets' => $employee['accountable_assets'] ?? '',
            'advances_balance' => $employee['advances_balance'] ?? '',
            'contract_number' => $employee['contract_number'] ?? '',
            'contract_date' => $employee['contract_date'] ?? '',
            'material_resp_number' => $employee['material_resp_number'] ?? '',
            'material_resp_date' => $employee['material_resp_date'] ?? '',
            'nda_number' => $employee['nda_number'] ?? '',
            'nda_date' => $employee['nda_date'] ?? '',
            'hire_order_number' => $employee['hire_order_number'] ?? '',
            'hire_order_date' => $employee['hire_order_date'] ?? '',
            'dismissal_order_number' => $employee['dismissal_order_number'] ?? '',
            'dismissal_order_date' => $employee['dismissal_order_date'] ?? '',
            'documents' => [],
            'salary_premium' => Employees::salaryPremiumAmount($employee),
        ]];
    }

    private static function normToo(string $too): string {
        $too = trim($too);
        return function_exists('mb_strtolower') ? mb_strtolower($too) : strtolower($too);
    }

    public static function aggregateStatus(array $list): string {
        $working = array_values(array_filter(
            $list,
            fn($e) => in_array($e['status'] ?? '', ['active', 'probation', 'on_leave'], true)
        ));
        if (!$working) {
            return 'dismissed';
        }
        foreach ($working as $e) {
            if (($e['status'] ?? '') === 'active') {
                return 'active';
            }
        }
        foreach ($working as $e) {
            if (($e['status'] ?? '') === 'probation') {
                return 'probation';
            }
        }
        return 'on_leave';
    }

    public static function pickPrimary(array $list): array {
        $active = array_values(array_filter(
            $list,
            fn($e) => in_array($e['status'] ?? '', ['active', 'probation', 'on_leave'], true)
        ));
        $pool = $active ?: array_values($list);
        usort($pool, fn($a, $b) => self::employmentSortKey($b) <=> self::employmentSortKey($a));
        return $pool[0];
    }

    private static function employmentSortKey(array $e): int {
        $st = $e['status'] ?? '';
        if ($st === 'dismissed') {
            $date = $e['dismissal_date'] ?? $e['hire_date'] ?? '';
        } else {
            $date = $e['hire_date'] ?? $e['dismissal_date'] ?? '';
        }
        if ($date) {
            $ts = strtotime((string)$date);
            if ($ts) {
                return $ts;
            }
        }
        return (int)($e['id'] ?? 0);
    }

    private static function blockHasUserData(array $block): bool {
        unset($block['id'], $block['status']);
        foreach ($block as $v) {
            if (trim((string)$v) !== '') {
                return true;
            }
        }
        return false;
    }

    public static function syncEmployeeSummary(int $employeeId): void {
        self::ensureSchema();
        $list = self::forEmployee($employeeId);
        if (!$list) {
            return;
        }

        $active = array_values(array_filter(
            $list,
            fn($e) => in_array($e['status'] ?? '', ['active', 'probation', 'on_leave'], true)
        ));
        $primary = self::pickPrimary($list);
        $status = self::aggregateStatus($list);

        $totalSalary = 0;
        foreach ($active as $e) {
            $totalSalary += (float)($e['salary_total'] ?? 0);
        }

        $tenure = self::formatNsKuzetTenure($list);

        $pdo = DB::connect();
        $pdo->prepare(
            'UPDATE employees SET
                status = ?, position = ?, department = ?, work_schedule = ?,
                hire_date = ?, dismissal_date = ?, employer_too = ?,
                vacation_from = ?, vacation_to = ?, vacation_pay = ?,
                salary_tranche_1 = ?, salary_tranche_2 = ?, salary_tranche_3 = ?, salary_tranche_4 = ?,
                salary_extra = ?, salary_bonus_orders = ?, salary_total = ?,
                salary_card_bank = ?, accountable_assets = ?, advances_balance = ?,
                contract_number = ?, contract_date = ?,
                material_resp_number = ?, material_resp_date = ?,
                nda_number = ?, nda_date = ?,
                hire_order_number = ?, hire_order_date = ?,
                dismissal_order_number = ?, dismissal_order_date = ?,
                work_experience = ?
             WHERE id = ?'
        )->execute([
            $status,
            $primary['position'] ?? null,
            $primary['department'] ?? null,
            $primary['work_schedule'] ?? null,
            $primary['hire_date'] ?? null,
            ($status === 'dismissed') ? ($primary['dismissal_date'] ?? null) : null,
            $primary['employer_too'] ?? null,
            ($primary['status'] ?? '') === 'on_leave' ? ($primary['vacation_from'] ?? null) : null,
            ($primary['status'] ?? '') === 'on_leave' ? ($primary['vacation_to'] ?? null) : null,
            ($primary['status'] ?? '') === 'on_leave' ? ($primary['vacation_pay'] ?? null) : null,
            $primary['salary_tranche_1'] ?? null,
            $primary['salary_tranche_2'] ?? null,
            $primary['salary_tranche_3'] ?? null,
            $primary['salary_tranche_4'] ?? null,
            $primary['salary_extra'] ?? null,
            $primary['salary_bonus_orders'] ?? null,
            $active ? $totalSalary : ($primary['salary_total'] ?? null),
            $primary['salary_card_bank'] ?? null,
            $primary['accountable_assets'] ?? null,
            $primary['advances_balance'] ?? null,
            $primary['contract_number'] ?? null,
            $primary['contract_date'] ?? null,
            $primary['material_resp_number'] ?? null,
            $primary['material_resp_date'] ?? null,
            $primary['nda_number'] ?? null,
            $primary['nda_date'] ?? null,
            $primary['hire_order_number'] ?? null,
            $primary['hire_order_date'] ?? null,
            ($primary['status'] ?? '') === 'dismissed' ? ($primary['dismissal_order_number'] ?? null) : null,
            ($primary['status'] ?? '') === 'dismissed' ? ($primary['dismissal_order_date'] ?? null) : null,
            $tenure,
            $employeeId,
        ]);
    }

    /** Стаж в NS Kuzet: от самой ранней даты приёма по ТОО. */
    public static function computeNsKuzetTenure(array $employments, ?string $fallbackHireDate = null): ?array {
        $starts = [];
        foreach ($employments as $e) {
            if (!empty($e['hire_date'])) {
                $starts[] = (string)$e['hire_date'];
            }
        }
        if (!$starts && $fallbackHireDate) {
            $starts[] = $fallbackHireDate;
        }
        if (!$starts) {
            return null;
        }

        $fromDate = min($starts);
        $active = array_values(array_filter(
            $employments,
            fn($e) => in_array($e['status'] ?? '', ['active', 'probation', 'on_leave'], true)
        ));

        if ($active) {
            $toDate = date('Y-m-d');
        } else {
            $ends = [];
            foreach ($employments as $e) {
                if (!empty($e['dismissal_date'])) {
                    $ends[] = (string)$e['dismissal_date'];
                } elseif (!empty($e['hire_date'])) {
                    $ends[] = (string)$e['hire_date'];
                }
            }
            $toDate = $ends ? max($ends) : date('Y-m-d');
        }

        try {
            $start = new DateTime($fromDate);
            $end = new DateTime($toDate);
        } catch (Throwable $e) {
            return null;
        }
        if ($end < $start) {
            return null;
        }

        $diff = $start->diff($end);
        return [
            'years' => (int)$diff->y,
            'months' => (int)$diff->m,
            'from' => $fromDate,
            'to' => $toDate,
        ];
    }

    public static function formatNsKuzetTenure(array $employments, ?string $fallbackHireDate = null): ?string {
        $t = self::computeNsKuzetTenure($employments, $fallbackHireDate);
        if (!$t) {
            return null;
        }
        $duration = self::formatTenureDuration($t['years'], $t['months']);
        return $duration . ' (с ' . Employees::formatDate($t['from']) . ')';
    }

    private static function formatTenureDuration(int $years, int $months): string {
        $parts = [];
        if ($years > 0) {
            $parts[] = $years . ' ' . self::ruPlural($years, 'год', 'года', 'лет');
        }
        if ($months > 0 || !$parts) {
            $parts[] = $months . ' ' . self::ruPlural($months, 'месяц', 'месяца', 'месяцев');
        }
        return implode(' ', $parts);
    }

    private static function ruPlural(int $n, string $one, string $few, string $many): string {
        $n = abs($n) % 100;
        $n1 = $n % 10;
        if ($n > 10 && $n < 20) {
            return $many;
        }
        if ($n1 > 1 && $n1 < 5) {
            return $few;
        }
        if ($n1 === 1) {
            return $one;
        }
        return $many;
    }

    public static function ensureProbationAutoPromote(): void {
        self::ensureSchema();
        $pdo = DB::connect();
        try {
            if (DB::driver() === 'sqlite') {
                $pdo->exec(
                    "UPDATE employee_employments SET status = 'active'
                     WHERE status = 'probation' AND hire_date IS NOT NULL AND hire_date != ''
                       AND date(hire_date) <= date('now','-3 months')"
                );
            } else {
                $pdo->exec(
                    "UPDATE employee_employments SET status = 'active'
                     WHERE status = 'probation' AND hire_date IS NOT NULL
                       AND hire_date <= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)"
                );
            }
            $ids = $pdo->query('SELECT DISTINCT employee_id FROM employee_employments')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $eid) {
                self::syncEmployeeSummary((int)$eid);
            }
        } catch (Throwable $e) {
            // ignore
        }
    }

    private static function buildRow(array $b, int $sort): array {
        $st = trim((string)($b['status'] ?? 'active'));
        $status = array_key_exists($st, Employees::statuses()) ? $st : 'active';
        $t1 = self::money($b['salary_tranche_1'] ?? '');
        $t2 = self::money($b['salary_tranche_2'] ?? '');
        $t3 = self::money($b['salary_premium'] ?? '');
        $bonuses = self::money($b['salary_extra'] ?? '');

        return [
            'employer_too'           => trim($b['employer_too'] ?? ''),
            'status'                 => $status,
            'position'               => self::str($b['position'] ?? ''),
            'department'             => self::str($b['department'] ?? ''),
            'work_schedule'          => self::str($b['work_schedule'] ?? ''),
            'hire_date'              => self::date($b['hire_date'] ?? ''),
            'dismissal_date'         => $status === 'dismissed' ? self::date($b['dismissal_date'] ?? '') : null,
            'vacation_from'          => $status === 'on_leave' ? self::date($b['vacation_from'] ?? '') : null,
            'vacation_to'            => $status === 'on_leave' ? self::date($b['vacation_to'] ?? '') : null,
            'vacation_pay'           => $status === 'on_leave' ? self::money($b['vacation_pay'] ?? '') : null,
            'salary_tranche_1'       => $t1,
            'salary_tranche_2'       => $t2,
            'salary_tranche_3'       => $t3,
            'salary_tranche_4'       => null,
            'salary_extra'           => $bonuses,
            'salary_bonus_doc_type'  => self::sanitizeBonusDocType($b['salary_bonus_doc_type'] ?? ''),
            'salary_bonus_orders'    => self::str($b['salary_bonus_orders'] ?? ''),
            'salary_total'           => ($t2 ?? 0) + ($t3 ?? 0) + ($bonuses ?? 0),
            'salary_card_bank'       => self::str($b['salary_card_bank'] ?? ''),
            'accountable_assets'     => self::str($b['accountable_assets'] ?? ''),
            'advances_balance'       => self::str($b['advances_balance'] ?? ''),
            'contract_number'        => self::str($b['contract_number'] ?? ''),
            'contract_date'          => self::date($b['contract_date'] ?? ''),
            'material_resp_number'   => self::str($b['material_resp_number'] ?? ''),
            'material_resp_date'     => self::date($b['material_resp_date'] ?? ''),
            'nda_number'             => null,
            'nda_date'               => self::date($b['nda_date'] ?? ''),
            'hire_order_number'      => self::str($b['hire_order_number'] ?? ''),
            'hire_order_date'        => self::date($b['hire_order_date'] ?? ''),
            'dismissal_order_number' => $status === 'dismissed' ? self::str($b['dismissal_order_number'] ?? '') : null,
            'dismissal_order_date'   => $status === 'dismissed' ? self::date($b['dismissal_order_date'] ?? '') : null,
            'sort_order'             => $sort,
        ];
    }

    private static function resolveEmploymentId(int $employeeId, int $blockId, string $too): int {
        if ($blockId > 0) {
            return $blockId;
        }
        if ($too === '') {
            return 0;
        }
        return self::findIdByToo($employeeId, $too);
    }

    private static function findIdByToo(int $employeeId, string $too): int {
        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT id FROM employee_employments WHERE employee_id = ? AND employer_too = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$employeeId, $too]);
        return (int)$stmt->fetchColumn();
    }

    private static function dedupeByToo(int $employeeId, array $preferIds = []): void {
        $pdo = DB::connect();
        $list = self::forEmployee($employeeId);
        $groups = [];
        foreach ($list as $e) {
            $too = self::normToo((string)($e['employer_too'] ?? ''));
            if ($too === '') {
                continue;
            }
            $groups[$too][] = $e;
        }
        foreach ($groups as $rows) {
            if (count($rows) < 2) {
                continue;
            }
            usort($rows, function ($a, $b) use ($preferIds) {
                $aId = (int)$a['id'];
                $bId = (int)$b['id'];
                $aPref = in_array($aId, $preferIds, true) ? 1 : 0;
                $bPref = in_array($bId, $preferIds, true) ? 1 : 0;
                if ($aPref !== $bPref) {
                    return $bPref <=> $aPref;
                }
                return $bId <=> $aId;
            });
            $keep = (int)$rows[0]['id'];
            for ($i = 1; $i < count($rows); $i++) {
                $dropId = (int)$rows[$i]['id'];
                if ($dropId === $keep) {
                    continue;
                }
                foreach ($rows[$i]['documents'] ?? [] as $d) {
                    Documents::delete((int)$d['id']);
                }
                $pdo->prepare('DELETE FROM employee_employments WHERE id = ? AND employee_id = ?')
                    ->execute([$dropId, $employeeId]);
            }
        }
    }

    private static function insert(int $employeeId, array $row): int {
        $pdo = DB::connect();
        $cols = array_keys($row);
        $cols[] = 'employee_id';
        $vals = array_values($row);
        $vals[] = $employeeId;
        $places = implode(', ', array_fill(0, count($cols), '?'));
        $pdo->prepare('INSERT INTO employee_employments (' . implode(', ', $cols) . ') VALUES (' . $places . ')')
            ->execute($vals);
        return (int)$pdo->lastInsertId();
    }

    private static function update(int $id, int $employeeId, array $row): void {
        $pdo = DB::connect();
        $sets = implode(', ', array_map(fn($k) => "{$k} = ?", array_keys($row)));
        $vals = array_values($row);
        $vals[] = $id;
        $vals[] = $employeeId;
        $pdo->prepare("UPDATE employee_employments SET {$sets} WHERE id = ? AND employee_id = ?")->execute($vals);
    }

    private static function deleteExcept(int $employeeId, array $keepIds): void {
        $keepIds = array_values(array_unique(array_map('intval', $keepIds)));
        $pdo = DB::connect();
        $list = self::forEmployee($employeeId);
        foreach ($list as $e) {
            if (!in_array((int)$e['id'], $keepIds, true)) {
                foreach ($e['documents'] ?? [] as $d) {
                    Documents::delete((int)$d['id']);
                }
                $pdo->prepare('DELETE FROM employee_employments WHERE id = ? AND employee_id = ?')
                    ->execute([(int)$e['id'], $employeeId]);
            }
        }
    }

    private static function handleDocumentUploads(int $employeeId, int $employmentId, int $idx, array $files, array $post): true|array {
        $prefix = 'emp_' . $idx . '_';
        $map = [
            $prefix . 'labor_contract' => 'labor_contract',
            $prefix . 'hire_app' => 'hire_application',
            $prefix . 'dismissal_app' => 'dismissal_application',
            $prefix . 'dismissal_order' => 'dismissal_order',
            $prefix . 'material' => 'material_responsibility',
            $prefix . 'nda' => 'nda',
            $prefix . 'bonus_doc' => 'salary_bonus_doc',
        ];
        foreach ($map as $key => $type) {
            if (!empty($files[$key])) {
                $r = Documents::upload($employeeId, $type, $files[$key], null, $employmentId);
                if (is_array($r)) return $r;
            }
        }

        $addKey = 'emp_' . $idx . '_additional';
        if (!empty($files[$addKey]['name']) && is_array($files[$addKey]['name'])) {
            $labels = $post['emp_additional_label'][$idx] ?? [];
            foreach ($files[$addKey]['name'] as $i => $name) {
                if ($name === '') continue;
                $file = [
                    'name' => $name,
                    'type' => $files[$addKey]['type'][$i] ?? '',
                    'tmp_name' => $files[$addKey]['tmp_name'][$i] ?? '',
                    'error' => $files[$addKey]['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files[$addKey]['size'][$i] ?? 0,
                ];
                $label = trim($labels[$i] ?? '') ?: 'Доп. документ';
                $r = Documents::upload($employeeId, 'additional_order', $file, $label, $employmentId);
                if (is_array($r)) return $r;
            }
        }
        return true;
    }

    private static function resyncAllSummaries(): void {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            $pdo = DB::connect();
            $ids = $pdo->query('SELECT DISTINCT employee_id FROM employee_employments')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $eid) {
                self::syncEmployeeSummary((int)$eid);
            }
        } catch (Throwable $e) {
            // ignore
        }
    }

    private static function migrateLegacyEmployees(): void {
        $pdo = DB::connect();
        $emps = $pdo->query('SELECT * FROM employees')->fetchAll();
        foreach ($emps as $e) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM employee_employments WHERE employee_id = ?');
            $stmt->execute([(int)$e['id']]);
            if ((int)$stmt->fetchColumn() > 0) continue;

            $hasWork = ($e['employer_too'] ?? '') || ($e['hire_date'] ?? '') || ($e['position'] ?? '') || ($e['contract_number'] ?? '');
            if (!$hasWork) continue;

            $premium = Employees::salaryPremiumAmount($e);
            $pdo->prepare(
                'INSERT INTO employee_employments (
                    employee_id, employer_too, status, position, department, work_schedule,
                    hire_date, dismissal_date, vacation_from, vacation_to, vacation_pay,
                    salary_tranche_1, salary_tranche_2, salary_tranche_3, salary_tranche_4,
                    salary_extra, salary_bonus_orders, salary_total, salary_card_bank,
                    accountable_assets, advances_balance,
                    contract_number, contract_date, material_resp_number, material_resp_date,
                    nda_number, nda_date, hire_order_number, hire_order_date,
                    dismissal_order_number, dismissal_order_date, sort_order
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0)'
            )->execute([
                (int)$e['id'],
                $e['employer_too'] ?: 'Основное ТОО',
                $e['status'] ?? 'active',
                $e['position'], $e['department'], $e['work_schedule'],
                $e['hire_date'], $e['dismissal_date'], $e['vacation_from'], $e['vacation_to'], $e['vacation_pay'],
                $e['salary_tranche_1'], $e['salary_tranche_2'], $premium ?: $e['salary_tranche_3'], null,
                $e['salary_extra'], $e['salary_bonus_orders'], $e['salary_total'], $e['salary_card_bank'],
                $e['accountable_assets'], $e['advances_balance'],
                $e['contract_number'], $e['contract_date'], $e['material_resp_number'], $e['material_resp_date'],
                $e['nda_number'], $e['nda_date'], $e['hire_order_number'], $e['hire_order_date'],
                $e['dismissal_order_number'], $e['dismissal_order_date'],
            ]);
            $empId = (int)$pdo->lastInsertId();

            $docStmt = $pdo->prepare(
                'UPDATE employee_documents SET employment_id = ? WHERE employee_id = ? AND employment_id IS NULL AND doc_type IN ('
                . implode(',', array_fill(0, count(self::employmentDocTypes()), '?')) . ')'
            );
            $docStmt->execute(array_merge([$empId, (int)$e['id']], self::employmentDocTypes()));
        }
    }

    private static function sanitizeBonusDocType($v): ?string {
        $v = trim((string)$v);
        return isset(Employees::bonusDocTypeOptions()[$v]) ? $v : null;
    }

    private static function str($v): ?string {
        $v = trim((string)$v);
        return $v === '' ? null : $v;
    }

    private static function date($v): ?string {
        if (empty($v)) return null;
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private static function money($v): ?float {
        if ($v === '' || $v === null) return null;
        $v = str_replace([' ', ','], ['', '.'], (string)$v);
        return is_numeric($v) ? round((float)$v, 2) : null;
    }
}
