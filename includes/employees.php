<?php

require_once __DIR__ . '/documents.php';
require_once __DIR__ . '/employments.php';

class Employees {
    private static bool $schema_checked = false;
    private static bool $probation_checked = false;

    private static function columnDefs(): array {
        return [
            'avatar_path'              => 'TEXT',
            'gender'                   => 'TEXT',
            'nationality'              => 'TEXT',
            'birth_place'              => 'TEXT',
            'birth_date'               => 'TEXT',
            'marital_status'           => 'TEXT',
            'home_address'             => 'TEXT',
            'children_count'           => 'TEXT',
            'children_other'           => 'TEXT',
            'languages'                => 'TEXT',
            'kazakh_written'           => 'INTEGER',
            'has_drivers_license'      => 'TEXT',
            'license_category'         => 'TEXT',
            'has_car'                  => 'TEXT',
            'car_fuel'                 => 'TEXT',
            'work_schedule'            => 'TEXT',
            'law_enforcement'          => 'TEXT',
            'military_service'         => 'TEXT',
            'sports_achievements'      => 'TEXT',
            'other_skills'             => 'TEXT',
            'actual_address'           => 'TEXT',
            'river_bank'               => 'TEXT',
            'registration_address'     => 'TEXT',
            'whatsapp_phone'           => 'TEXT',
            'employer_too'             => 'TEXT',
            'vacation_from'            => 'TEXT',
            'vacation_to'              => 'TEXT',
            'vacation_pay'             => 'REAL',
            'computer_skills'          => 'TEXT',
            'skills_1c'                => 'TEXT',
            'phone_type'               => 'TEXT',
            'is_party_representative'  => 'INTEGER',
            'religion'                 => 'TEXT',
            'long_business_trips'      => 'TEXT',
            'loans_info'               => 'TEXT',
            'has_kaspi_account'        => 'INTEGER',
            'has_enforcement_proceeding' => 'TEXT',
            'enforcement_debt_amount'  => 'REAL',
            'salary_card_bank'         => 'TEXT',
            'attitude_alcohol'         => 'TEXT',
            'attitude_smoking'         => 'TEXT',
            'attitude_drugs'           => 'TEXT',
            'salary_tranche_3'         => 'REAL',
            'salary_tranche_4'         => 'REAL',
            'salary_bonus_orders'      => 'TEXT',
            'accountable_assets'       => 'TEXT',
            'advances_balance'         => 'TEXT',
            'relatives_json'           => 'TEXT',
            'edu_university'           => 'TEXT',
            'edu_specialty'            => 'TEXT',
            'edu_qualification'        => 'TEXT',
            'diploma_number'           => 'TEXT',
            'edu_start_year'           => 'INTEGER',
            'edu_end_year'             => 'INTEGER',
            'salary_tranche_1'         => 'REAL',
            'salary_tranche_2'         => 'REAL',
            'salary_extra'             => 'REAL',
            'salary_total'             => 'REAL',
            'id_number'                => 'TEXT',
            'id_issued_by'             => 'TEXT',
            'id_issued_date'           => 'TEXT',
            'kazakh_clan'              => 'TEXT',
            'contract_number'          => 'TEXT',
            'contract_date'            => 'TEXT',
            'material_resp_number'     => 'TEXT',
            'material_resp_date'       => 'TEXT',
            'nda_number'               => 'TEXT',
            'nda_date'                 => 'TEXT',
            'hire_order_number'        => 'TEXT',
            'hire_order_date'          => 'TEXT',
            'dismissal_order_number'   => 'TEXT',
            'dismissal_order_date'     => 'TEXT',
        ];
    }

    private static function ensureSchema(): void {
        if (self::$schema_checked) return;
        self::$schema_checked = true;

        $pdo = DB::connect();
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $existing = [];
            foreach ($pdo->query('PRAGMA table_info(employees)')->fetchAll() as $c) {
                $existing[$c['name']] = true;
            }
            foreach (self::columnDefs() as $col => $type) {
                if (!isset($existing[$col])) {
                    $pdo->exec("ALTER TABLE employees ADD COLUMN {$col} {$type} NULL");
                }
            }
            // миграция birth_year -> birth_date
            if (isset($existing['birth_year'])) {
                $pdo->exec("UPDATE employees SET birth_date = birth_year || '-01-01' WHERE birth_date IS NULL AND birth_year IS NOT NULL");
            }
        } else {
            $mysqlTypes = [
                'avatar_path' => 'VARCHAR(255)', 'gender' => 'VARCHAR(20)', 'nationality' => 'VARCHAR(100)',
                'birth_place' => 'VARCHAR(200)', 'birth_date' => 'DATE', 'marital_status' => 'VARCHAR(30)',
                'home_address' => 'TEXT', 'children_count' => 'VARCHAR(10)', 'children_other' => 'VARCHAR(50)',
                'languages' => 'TEXT', 'kazakh_written' => 'TINYINT(1)', 'has_drivers_license' => 'VARCHAR(5)',
                'license_category' => 'VARCHAR(20)', 'has_car' => 'VARCHAR(5)', 'car_fuel' => 'VARCHAR(20)',
                'work_schedule' => 'VARCHAR(200)', 'law_enforcement' => 'TEXT', 'military_service' => 'TEXT',
                'sports_achievements' => 'TEXT', 'other_skills' => 'TEXT', 'actual_address' => 'TEXT',
                'river_bank' => 'VARCHAR(20)', 'registration_address' => 'TEXT', 'whatsapp_phone' => 'VARCHAR(50)',
                'employer_too' => 'VARCHAR(200)', 'vacation_from' => 'DATE', 'vacation_to' => 'DATE',
                'vacation_pay' => 'DECIMAL(12,2)', 'computer_skills' => 'VARCHAR(50)', 'skills_1c' => 'VARCHAR(50)',
                'phone_type' => 'VARCHAR(20)', 'is_party_representative' => 'TINYINT(1)', 'religion' => 'VARCHAR(100)',
                'long_business_trips' => 'VARCHAR(30)', 'loans_info' => 'TEXT', 'has_kaspi_account' => 'TINYINT(1)',
                'has_enforcement_proceeding' => 'VARCHAR(5)', 'enforcement_debt_amount' => 'DECIMAL(12,2)',
                'salary_card_bank' => 'VARCHAR(100)', 'attitude_alcohol' => 'VARCHAR(30)', 'attitude_smoking' => 'VARCHAR(30)',
                'attitude_drugs' => 'VARCHAR(30)', 'salary_tranche_3' => 'DECIMAL(12,2)', 'salary_tranche_4' => 'DECIMAL(12,2)',
                'salary_bonus_orders' => 'TEXT', 'accountable_assets' => 'TEXT', 'advances_balance' => 'TEXT',
                'relatives_json' => 'TEXT', 'edu_university' => 'VARCHAR(200)',
                'edu_specialty' => 'VARCHAR(200)', 'edu_qualification' => 'VARCHAR(200)', 'diploma_number' => 'VARCHAR(100)',
                'edu_start_year' => 'SMALLINT', 'edu_end_year' => 'SMALLINT', 'salary_tranche_1' => 'DECIMAL(12,2)',
                'salary_tranche_2' => 'DECIMAL(12,2)', 'salary_extra' => 'DECIMAL(12,2)', 'salary_total' => 'DECIMAL(12,2)',
                'id_number' => 'VARCHAR(50)', 'id_issued_by' => 'VARCHAR(200)', 'id_issued_date' => 'DATE',
                'kazakh_clan' => 'VARCHAR(100)', 'contract_number' => 'VARCHAR(50)', 'contract_date' => 'DATE',
                'material_resp_number' => 'VARCHAR(50)', 'material_resp_date' => 'DATE', 'nda_number' => 'VARCHAR(50)',
                'nda_date' => 'DATE', 'hire_order_number' => 'VARCHAR(50)', 'hire_order_date' => 'DATE',
                'dismissal_order_number' => 'VARCHAR(50)', 'dismissal_order_date' => 'DATE',
            ];
            foreach ($mysqlTypes as $col => $type) {
                $stmt = $pdo->query("SHOW COLUMNS FROM employees LIKE '{$col}'");
                if (!$stmt->fetch()) {
                    $pdo->exec("ALTER TABLE employees ADD COLUMN {$col} {$type} NULL");
                }
            }
        }
        Documents::ensureSchema();
    }

    /** Автоперевод "испытание" -> "работает" после 3 месяцев (по записям ТОО) */
    private static function ensureProbationAutoPromote(): void {
        if (self::$probation_checked) return;
        self::$probation_checked = true;
        Employments::ensureProbationAutoPromote();
    }

    public static function statuses(): array {
        return [
            'active'    => 'Работает',
            'dismissed' => 'Уволен',
            'on_leave'  => 'В отпуске / декрет',
            'probation' => 'Испытательный срок',
        ];
    }

    public static function genders(): array {
        return ['male' => 'Мужской', 'female' => 'Женский'];
    }

    public static function maritalStatuses(): array {
        return [
            'single'   => 'Холост / не замужем',
            'married'  => 'Женат / замужем',
            'divorced' => 'Разведён(а)',
            'widowed'  => 'Вдовец / вдова',
        ];
    }

    public static function relativeTypes(): array {
        return [
            'wife'   => 'Жена',
            'husband'=> 'Муж',
            'mother' => 'Мать',
            'father' => 'Отец',
            'other'  => 'Другое',
        ];
    }

    public static function childrenOptions(): array {
        return ['0'=>'0','1'=>'1','2'=>'2','3'=>'3','4'=>'4','5'=>'5','other'=>'Другое'];
    }

    public static function yesNoOptions(): array {
        return ['yes' => 'Да', 'no' => 'Нет'];
    }

    public static function bonusDocTypeOptions(): array {
        return [
            'order'      => 'Приказ',
            'regulation' => 'Положение',
            'other'      => 'Другое',
        ];
    }

    public static function formatBonusBasis(?array $emp): string {
        if (!$emp) {
            return '';
        }
        $type = $emp['salary_bonus_doc_type'] ?? '';
        $label = self::label(self::bonusDocTypeOptions(), $type);
        $note = trim((string)($emp['salary_bonus_orders'] ?? ''));
        if ($type === 'other' && $note !== '') {
            return $label . ': ' . $note;
        }
        return $label ?: $note;
    }

    public static function riverBanks(): array {
        return ['left' => 'Левый берег', 'right' => 'Правый берег'];
    }

    public static function phoneTypes(): array {
        return ['ios' => 'iOS (Apple)', 'android' => 'Android'];
    }

    public static function carFuels(): array {
        return ['petrol' => 'Бензин', 'gas' => 'Газ', 'both' => 'Бензин и газ'];
    }

    public static function longTripsOptions(): array {
        return ['yes' => 'Да', 'no' => 'Нет', 'limited' => 'С ограничениями'];
    }

    public static function skillLevels(): array {
        return [
            'none'     => 'Не владеет',
            'basic'    => 'Базовый',
            'good'     => 'Уверенный',
            'advanced' => 'Продвинутый',
        ];
    }

    public static function attitudeOptions(): array {
        return [
            'negative' => 'Отрицательное',
            'neutral'  => 'Нейтральное',
            'positive' => 'Положительное',
            'abstains' => 'Воздерживается',
        ];
    }

    public static function licenseCategories(): array {
        return ['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', 'E' => 'E', 'BC' => 'BC'];
    }

    public static function salaryLabels(): array {
        return [
            'salary_tranche_1' => 'Мин. зарплата по договору',
            'salary_tranche_2' => 'Зарплата официальная 1 транш',
            'salary_premium'   => 'Премия (2 и 3 транш)',
            'salary_extra'     => 'Бонусы',
            'salary_total'     => 'Суммарная зарплата',
        ];
    }

    public static function salaryPremiumAmount(array $e): ?float {
        $t3 = $e['salary_tranche_3'] ?? null;
        $t4 = $e['salary_tranche_4'] ?? null;
        if (($t3 === null || $t3 === '') && ($t4 === null || $t4 === '')) {
            return null;
        }
        return round((float)($t3 ?? 0) + (float)($t4 ?? 0), 2);
    }

    public static function computedSalaryTotal(array $e): float {
        return round(
            (float)($e['salary_tranche_2'] ?? 0)
            + (float)($e['salary_tranche_3'] ?? 0) + (float)($e['salary_tranche_4'] ?? 0)
            + (float)($e['salary_extra'] ?? 0),
            2
        );
    }

    public static function educationLabel(array $edu): string {
        $parts = array_filter([
            trim((string)($edu['edu_university'] ?? '')),
            trim((string)($edu['edu_specialty'] ?? '')),
            trim((string)($edu['edu_qualification'] ?? '')),
        ]);
        $label = implode(' — ', $parts);
        $num = trim((string)($edu['diploma_number'] ?? ''));
        if ($num !== '') {
            $label .= ($label !== '' ? ' ' : '') . '(№' . $num . ')';
        }
        $start = trim((string)($edu['edu_start_year'] ?? ''));
        $end = trim((string)($edu['edu_end_year'] ?? ''));
        if ($start !== '' || $end !== '') {
            $label .= ($label !== '' ? ' ' : '') . $start . '–' . $end;
        }
        return $label !== '' ? $label : 'Диплом';
    }

    public static function formatDocRef(?string $number, ?string $date): string {
        $num = trim((string)($number ?? ''));
        $d = self::formatDate($date);
        if ($num !== '' && $d !== '—') {
            return $num . ' от ' . $d;
        }
        if ($num !== '') {
            return $num;
        }
        return $d;
    }

    public static function parseEducationsFromPost(array $post): array {
        $blocks = $post['educations'] ?? [];
        if (!is_array($blocks)) {
            return [];
        }
        return array_values(array_filter($blocks, 'is_array'));
    }

    public static function getDepartments(): array {
        self::ensureSchema();
        $pdo = DB::connect();
        return $pdo->query(
            "SELECT DISTINCT department FROM employees WHERE department IS NOT NULL AND department != '' ORDER BY department"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function getUniversities(): array {
        self::ensureSchema();
        $pdo = DB::connect();
        return $pdo->query(
            "SELECT DISTINCT edu_university FROM employees WHERE edu_university IS NOT NULL AND edu_university != '' ORDER BY edu_university"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function getSpecialties(): array {
        self::ensureSchema();
        $pdo = DB::connect();
        return $pdo->query(
            "SELECT DISTINCT edu_specialty FROM employees WHERE edu_specialty IS NOT NULL AND edu_specialty != '' ORDER BY edu_specialty"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function getEmployerToos(): array {
        Employments::ensureSchema();
        return Employments::getToos();
    }

    public static function get(int $id): ?array {
        self::ensureProbationAutoPromote();
        self::ensureSchema();
        Employments::ensureSchema();
        $pdo = DB::connect();
        $stmt = $pdo->prepare('SELECT * FROM employees WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $row['relatives'] = self::decodeRelatives($row['relatives_json'] ?? null);
            Employments::ensureSchema();
            $row['employments'] = Employments::forEmployee($id);
        }
        return $row ?: null;
    }

    public static function search(array $params): array {
        self::ensureProbationAutoPromote();
        self::ensureSchema();
        Employments::ensureSchema();
        $pdo = DB::connect();
        $where = ['1=1'];
        $binds = [];

        if (!empty($params['search'])) {
            $where[] = '(last_name LIKE ? OR first_name LIKE ? OR middle_name LIKE ?
                OR position LIKE ? OR department LIKE ? OR edu_university LIKE ? OR edu_specialty LIKE ?
                OR phone LIKE ? OR email LIKE ? OR notes LIKE ? OR id_number LIKE ?)';
            $like = '%' . $params['search'] . '%';
            for ($i = 0; $i < 11; $i++) $binds[] = $like;
        }
        if (!empty($params['status'])) { $where[] = 'status = ?'; $binds[] = $params['status']; }
        if (!empty($params['department'])) { $where[] = 'department = ?'; $binds[] = $params['department']; }
        if (!empty($params['edu_university'])) { $where[] = 'edu_university = ?'; $binds[] = $params['edu_university']; }
        if (!empty($params['edu_specialty'])) { $where[] = 'edu_specialty = ?'; $binds[] = $params['edu_specialty']; }

        $allowed = ['last_name','first_name','birth_date','hire_date','department','status','edu_university','created_at'];
        $orderby = in_array($params['orderby'] ?? '', $allowed, true) ? $params['orderby'] : 'last_name';
        $order = strtoupper($params['order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

        $page = max(1, (int)($params['page'] ?? 1));
        $per_page = max(1, min(500, (int)($params['per_page'] ?? 20)));
        $offset = ($page - 1) * $per_page;
        $where_sql = implode(' AND ', $where);

        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE {$where_sql}");
        $count_stmt->execute($binds);
        $total = (int)$count_stmt->fetchColumn();

        $data_stmt = $pdo->prepare(
            "SELECT * FROM employees WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT {$per_page} OFFSET {$offset}"
        );
        $data_stmt->execute($binds);

        return [
            'items' => $data_stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'pages' => (int)ceil($total / $per_page),
        ];
    }

    public static function save(array $data, int $id = 0): int|array {
        self::ensureSchema();

        $hasLicense = self::sanitizeYesNo($data['has_drivers_license'] ?? '');
        $hasCar = self::sanitizeYesNo($data['has_car'] ?? '');

        $eduBlocks = self::parseEducationsFromPost($data);
        if ($eduBlocks) {
            $first = $eduBlocks[0];
            foreach (['edu_university', 'edu_specialty', 'edu_qualification', 'diploma_number', 'edu_start_year', 'edu_end_year'] as $k) {
                if (array_key_exists($k, $first)) {
                    $data[$k] = $first[$k];
                }
            }
        }

        $fields = [
            'last_name'              => trim($data['last_name'] ?? ''),
            'first_name'             => trim($data['first_name'] ?? ''),
            'middle_name'            => trim($data['middle_name'] ?? '') ?: null,
            'gender'                 => self::sanitizeEnum($data['gender'] ?? '', array_keys(self::genders())),
            'nationality'            => self::nullIfEmpty($data['nationality'] ?? ''),
            'birth_place'            => self::nullIfEmpty($data['birth_place'] ?? ''),
            'birth_date'             => self::sanitizeDate($data['birth_date'] ?? ''),
            'marital_status'         => self::sanitizeEnum($data['marital_status'] ?? '', array_keys(self::maritalStatuses())),
            'home_address'           => self::nullIfEmpty($data['actual_address'] ?? $data['home_address'] ?? ''),
            'actual_address'         => self::nullIfEmpty($data['actual_address'] ?? ''),
            'river_bank'             => self::sanitizeEnum($data['river_bank'] ?? '', array_keys(self::riverBanks())),
            'registration_address'   => self::nullIfEmpty($data['registration_address'] ?? ''),
            'children_count'         => self::sanitizeEnum($data['children_count'] ?? '', array_keys(self::childrenOptions())),
            'children_other'         => ($data['children_count'] ?? '') === 'other' ? self::nullIfEmpty($data['children_other'] ?? '') : null,
            'languages'              => self::nullIfEmpty($data['languages'] ?? ''),
            'kazakh_written'         => self::sanitizeCheckbox($data['kazakh_written'] ?? ''),
            'has_drivers_license'    => $hasLicense,
            'license_category'       => $hasLicense === 'yes' ? self::nullIfEmpty($data['license_category'] ?? '') : null,
            'has_car'                => $hasCar,
            'car_fuel'               => $hasCar === 'yes' ? self::sanitizeEnum($data['car_fuel'] ?? '', array_keys(self::carFuels())) : null,
            'law_enforcement'        => self::nullIfEmpty($data['law_enforcement'] ?? ''),
            'military_service'       => self::nullIfEmpty($data['military_service'] ?? ''),
            'sports_achievements'    => self::nullIfEmpty($data['sports_achievements'] ?? ''),
            'other_skills'           => self::nullIfEmpty($data['other_skills'] ?? ''),
            'whatsapp_phone'         => self::nullIfEmpty($data['whatsapp_phone'] ?? ''),
            'computer_skills'        => self::sanitizeEnum($data['computer_skills'] ?? '', array_keys(self::skillLevels())),
            'skills_1c'              => self::sanitizeEnum($data['skills_1c'] ?? '', array_keys(self::skillLevels())),
            'phone_type'             => self::sanitizeEnum($data['phone_type'] ?? '', array_keys(self::phoneTypes())),
            'is_party_representative'=> self::sanitizeCheckbox($data['is_party_representative'] ?? ''),
            'religion'               => self::nullIfEmpty($data['religion'] ?? ''),
            'long_business_trips'    => self::sanitizeEnum($data['long_business_trips'] ?? '', array_keys(self::longTripsOptions())),
            'loans_info'             => self::nullIfEmpty($data['loans_info'] ?? ''),
            'has_kaspi_account'      => self::sanitizeCheckbox($data['has_kaspi_account'] ?? ''),
            'has_enforcement_proceeding' => self::sanitizeEnum($data['has_enforcement_proceeding'] ?? '', array_keys(self::yesNoOptions())),
            'enforcement_debt_amount' => ($data['has_enforcement_proceeding'] ?? '') === 'yes'
                ? self::sanitizeMoney($data['enforcement_debt_amount'] ?? '')
                : null,
            'attitude_alcohol'       => self::sanitizeEnum($data['attitude_alcohol'] ?? '', array_keys(self::attitudeOptions())),
            'attitude_smoking'       => self::sanitizeEnum($data['attitude_smoking'] ?? '', array_keys(self::attitudeOptions())),
            'attitude_drugs'         => self::sanitizeEnum($data['attitude_drugs'] ?? '', array_keys(self::attitudeOptions())),
            'relatives_json'         => self::encodeRelatives($data),
            'edu_university'         => self::nullIfEmpty($data['edu_university'] ?? ''),
            'edu_specialty'          => self::nullIfEmpty($data['edu_specialty'] ?? ''),
            'edu_qualification'      => self::nullIfEmpty($data['edu_qualification'] ?? ''),
            'diploma_number'         => self::nullIfEmpty($data['diploma_number'] ?? ''),
            'edu_start_year'         => self::sanitizeYear($data['edu_start_year'] ?? ''),
            'edu_end_year'           => self::sanitizeYear($data['edu_end_year'] ?? ''),
            'phone'                  => self::nullIfEmpty($data['phone'] ?? ''),
            'email'                  => self::nullIfEmpty($data['email'] ?? ''),
            'id_number'              => self::nullIfEmpty($data['id_number'] ?? ''),
            'id_issued_by'           => self::nullIfEmpty($data['id_issued_by'] ?? ''),
            'id_issued_date'         => self::sanitizeDate($data['id_issued_date'] ?? ''),
            'kazakh_clan'            => self::nullIfEmpty($data['kazakh_clan'] ?? ''),
            'notes'                  => self::nullIfEmpty($data['notes'] ?? ''),
        ];

        if ($fields['last_name'] === '' || $fields['first_name'] === '') {
            return ['error' => 'Фамилия и имя обязательны для заполнения.'];
        }

        $pdo = DB::connect();
        $employeeId = $id;
        if ($id > 0) {
            $sets = implode(', ', array_map(fn($k) => "{$k} = ?", array_keys($fields)));
            $vals = array_values($fields);
            $vals[] = $id;
            $pdo->prepare("UPDATE employees SET {$sets} WHERE id = ?")->execute($vals);
        } else {
            $cols = implode(', ', array_keys($fields));
            $places = implode(', ', array_fill(0, count($fields), '?'));
            $pdo->prepare("INSERT INTO employees ({$cols}) VALUES ({$places})")->execute(array_values($fields));
            $employeeId = (int)$pdo->lastInsertId();
        }

        if (!empty($data['employments_submitted'])) {
            Employments::ensureSchema();
            $empSave = Employments::saveAll($employeeId, $data, $_FILES ?? []);
            if (is_array($empSave) && isset($empSave['error'])) {
                return $empSave;
            }
            if ((int)$empSave === 0) {
                return ['error' => 'ТОО не сохранились. Откройте check.php → «Создать таблицу». Залейте includes/employments.php на сервер.'];
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['flash_success'] = 'Сохранено записей ТОО: ' . (int)$empSave;
            }
        }

        return $employeeId;
    }

    public static function delete(int $id): bool {
        self::ensureSchema();
        $emp = self::get($id);
        $pdo = DB::connect();
        $ok = $pdo->prepare('DELETE FROM employees WHERE id = ?')->execute([$id]);
        if ($ok) {
            if (!empty($emp['avatar_path'])) self::deleteAvatarFile($emp['avatar_path']);
            Documents::deleteAllForEmployee($id);
            $pdo->prepare('DELETE FROM employee_employments WHERE employee_id = ?')->execute([$id]);
        }
        return $ok;
    }

    public static function fullName(array $e): string {
        return implode(' ', array_filter([$e['last_name'], $e['first_name'], $e['middle_name'] ?? '']));
    }

    public static function stats(): array {
        self::ensureProbationAutoPromote();
        self::ensureSchema();
        Employments::ensureSchema();
        $pdo = DB::connect();
        $stats = ['total' => 0];
        foreach ($pdo->query('SELECT status, COUNT(*) as cnt FROM employees GROUP BY status')->fetchAll() as $row) {
            $stats[$row['status']] = (int)$row['cnt'];
            $stats['total'] += (int)$row['cnt'];
        }
        return $stats;
    }

    public static function initials(array $e): string {
        $first = trim((string)($e['first_name'] ?? ''));
        $last  = trim((string)($e['last_name'] ?? ''));
        $parts = [];
        if ($first !== '') $parts[] = mb_substr($first, 0, 1, 'UTF-8');
        if ($last !== '')  $parts[] = mb_substr($last, 0, 1, 'UTF-8');
        return $parts ? mb_strtoupper(implode('', $parts), 'UTF-8') : '?';
    }

    public static function avatarUrl(?array $e): ?string {
        if (!$e || empty($e['avatar_path'])) return null;
        return rtrim(APP_URL, '/') . '/uploads/' . rawurlencode(basename($e['avatar_path']));
    }

    public static function handleAvatarUpload(int $employeeId, array $file): true|array {
        self::ensureSchema();
        if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return true;
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) return ['error' => 'Ошибка загрузки фото.'];
        if (($file['size'] ?? 0) > 3 * 1024 * 1024) return ['error' => 'Фото до 3 МБ.'];

        $info = @getimagesize($file['tmp_name']);
        if (!$info) return ['error' => 'Загрузите изображение JPG/PNG/WEBP.'];
        $ext = match (strtolower($info['mime'])) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', default => null,
        };
        if (!$ext) return ['error' => 'Формат фото: JPG/PNG/WEBP.'];

        $dir = __DIR__ . '/../uploads';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $current = self::get($employeeId);
        if (!empty($current['avatar_path'])) self::deleteAvatarFile($current['avatar_path']);

        $filename = 'emp-' . $employeeId . '-' . time() . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            return ['error' => 'Не удалось сохранить фото.'];
        }
        DB::connect()->prepare('UPDATE employees SET avatar_path = ? WHERE id = ?')->execute([$filename, $employeeId]);
        return true;
    }

    public static function handleAllDocumentUploads(int $employeeId, array $files, array $post): true|array {
        $single = ['doc_id_card_front'=>'id_card','doc_id_card_back'=>'id_card_back','doc_criminal'=>'criminal_record',
            'doc_narc'=>'narc_registry','doc_psych'=>'psych_registry'];
        foreach ($single as $key => $type) {
            if (!empty($files[$key])) {
                $r = Documents::upload($employeeId, $type, $files[$key]);
                if (is_array($r)) return $r;
            }
        }
        if (!empty($files['doc_diploma']['name']) && is_array($files['doc_diploma']['name'])) {
            $educations = self::parseEducationsFromPost($post);
            foreach ($files['doc_diploma']['name'] as $i => $name) {
                if ($name === '') continue;
                $file = [
                    'name' => $name,
                    'type' => $files['doc_diploma']['type'][$i] ?? '',
                    'tmp_name' => $files['doc_diploma']['tmp_name'][$i] ?? '',
                    'error' => $files['doc_diploma']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files['doc_diploma']['size'][$i] ?? 0,
                ];
                $label = self::educationLabel($educations[$i] ?? []);
                $r = Documents::upload($employeeId, 'diploma', $file, $label);
                if (is_array($r)) return $r;
            }
        }
        return true;
    }

    public static function label(array $map, ?string $key): string {
        if (!$key) return '—';
        return $map[$key] ?? $key;
    }

    public static function formatDate(?string $d): string {
        if (!$d) return '—';
        $ts = strtotime($d);
        return $ts ? date('d.m.Y', $ts) : $d;
    }

    public static function formatMoney($v): string {
        if ($v === null || $v === '') return '—';
        return number_format((float)$v, 0, '.', ' ') . ' ₸';
    }

    /** Опыт работы NS Kuzet — по датам приёма в ТОО. */
    public static function nsKuzetTenure(array $employee, ?array $employments = null): ?string {
        if ($employments === null) {
            if (!empty($employee['employments'])) {
                $employments = $employee['employments'];
            } elseif (!empty($employee['id'])) {
                $employments = Employments::forEmployee((int)$employee['id']);
            } else {
                $employments = [];
            }
        }
        return Employments::formatNsKuzetTenure($employments, $employee['hire_date'] ?? null);
    }

    public static function formatLanguages(array $e): string {
        $parts = [];
        if (!empty($e['kazakh_written'])) {
            $parts[] = 'Казахский — письменно';
        }
        if (!empty($e['languages'])) {
            $parts[] = trim((string)$e['languages']);
        }
        return $parts ? implode("\n", $parts) : '—';
    }

    public static function decodeRelatives(?string $json): array {
        if (!$json) return [];
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }

    private static function encodeRelatives(array $data): ?string {
        $types = $data['relative_type'] ?? [];
        $names = $data['relative_name'] ?? [];
        $phones = $data['relative_phone'] ?? [];
        $out = [];
        foreach ($types as $i => $type) {
            $type = trim((string)$type);
            $name = trim((string)($names[$i] ?? ''));
            $phone = trim((string)($phones[$i] ?? ''));
            if ($type === '' && $name === '' && $phone === '') continue;
            $out[] = ['type' => $type, 'name' => $name, 'phone' => $phone];
        }
        return $out ? json_encode($out, JSON_UNESCAPED_UNICODE) : null;
    }

    private static function deleteAvatarFile(string $filename): void {
        $path = __DIR__ . '/../uploads/' . basename($filename);
        if (is_file($path)) @unlink($path);
    }

    private static function nullIfEmpty($v): ?string {
        $v = trim((string)$v);
        return $v === '' ? null : $v;
    }

    private static function sanitizeEnum(string $val, array $allowed): ?string {
        return in_array($val, $allowed, true) ? $val : null;
    }

    private static function sanitizeYear($year): ?int {
        $year = (int)$year;
        return ($year >= 1950 && $year <= (int)date('Y') + 1) ? $year : null;
    }

    private static function sanitizeDate($date): ?string {
        if (empty($date)) return null;
        $ts = strtotime($date);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private static function sanitizeMoney($val): ?float {
        if ($val === '' || $val === null) return null;
        $val = str_replace([' ', ','], ['', '.'], (string)$val);
        return is_numeric($val) ? round((float)$val, 2) : null;
    }

    private static function sanitizeCheckbox($val): int {
        return !empty($val) && $val !== '0' ? 1 : 0;
    }

    private static function sanitizeYesNo(string $val): ?string {
        return in_array($val, ['yes', 'no'], true) ? $val : null;
    }

    private static function sanitizeStatus(string $status): string {
        return array_key_exists($status, self::statuses()) ? $status : 'active';
    }
}
