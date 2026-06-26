<?php

class Export {
    public static function csv(array $items, string $filename, array $columns): void {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, array_values($columns), ';');

        foreach ($items as $row) {
            $line = [];
            foreach (array_keys($columns) as $key) {
                $line[] = $row[$key] ?? '';
            }
            fputcsv($out, $line, ';');
        }
        fclose($out);
        exit;
    }

    public static function allColumns(): array {
        return [
            'last_name' => 'Фамилия',
            'first_name' => 'Имя',
            'middle_name' => 'Отчество',
            'gender' => 'Пол',
            'birth_date' => 'Дата рождения',
            'birth_place' => 'Место рождения',
            'nationality' => 'Национальность',
            'kazakh_clan' => 'Ру',
            'marital_status' => 'Семейное положение',
            'children' => 'Дети до 18',
            'actual_address' => 'Фактический адрес',
            'river_bank' => 'Берег',
            'registration_address' => 'Адрес прописки',
            'kazakh_written' => 'Казахский письменно',
            'languages' => 'Иностранные языки',
            'phone' => 'Телефон',
            'whatsapp_phone' => 'WhatsApp',
            'phone_type' => 'Тип телефона',
            'email' => 'Email',
            'has_drivers_license' => 'Права',
            'license_category' => 'Категория прав',
            'has_car' => 'Авто',
            'car_fuel' => 'Топливо',
            'work_schedule' => 'График работы',
            'employer_too' => 'ТОО',
            'law_enforcement' => 'Работа в органах',
            'military_service' => 'Служба в армии',
            'sports_achievements' => 'Спорт',
            'other_skills' => 'Навыки / интересы',
            'computer_skills' => 'Компьютер',
            'skills_1c' => '1С',
            'religion' => 'Вероисповедание',
            'is_party_representative' => 'Представитель партии',
            'long_business_trips' => 'Командировки',
            'loans_info' => 'Кредиты',
            'has_kaspi_account' => 'Счёт Kaspi Gold',
            'has_enforcement_proceeding' => 'Исполнительное производство',
            'enforcement_debt_amount' => 'Сумма задолженностей',
            'salary_card_bank' => 'Зарплатная карта',
            'attitude_alcohol' => 'Алкоголь',
            'attitude_smoking' => 'Курение',
            'attitude_drugs' => 'Наркотики',
            'relatives' => 'Родственники',
            'position' => 'Должность',
            'department' => 'Отдел',
            'work_experience' => 'Опыт работы NS Kuzet',
            'status' => 'Статус',
            'hire_date' => 'Дата приёма',
            'dismissal_date' => 'Дата увольнения',
            'vacation_from' => 'Отпуск с',
            'vacation_to' => 'Отпуск по',
            'vacation_pay' => 'Отпускные',
            'salary_tranche_1' => 'Мин. по договору',
            'salary_tranche_2' => 'Офиц. 1 транш',
            'salary_premium' => 'Премия (2–3 транш)',
            'salary_extra' => 'Бонусы',
            'salary_bonus_doc_type' => 'Основание бонусов',
            'salary_bonus_orders' => 'Уточнение по бонусам',
            'salary_total' => 'Суммарная зарплата',
            'accountable_assets' => 'Подотчётные ТМЦ',
            'advances_balance' => 'Авансы',
            'edu_university' => 'ВУЗ',
            'edu_specialty' => 'Специальность',
            'edu_qualification' => 'Квалификация',
            'diploma_number' => '№ диплома',
            'edu_start_year' => 'Год поступления',
            'edu_end_year' => 'Год окончания',
            'id_number' => 'Удостоверение №',
            'id_issued_by' => 'Кем выдано',
            'id_issued_date' => 'Дата выдачи',
            'contract_number' => 'Трудовой договор №',
            'contract_date' => 'Договор от',
            'material_resp_number' => 'Мат. ответственность №',
            'material_resp_date' => 'Мат. ответственность от',
            'nda_date' => 'Неразглашение (дата)',
            'hire_order_number' => 'Приказ о приёме №',
            'hire_order_date' => 'Приказ о приёме от',
            'dismissal_order_number' => 'Приказ об увольнении №',
            'dismissal_order_date' => 'Приказ об увольнении от',
            'notes' => 'Примечания',
        ];
    }

    public static function educationColumns(): array {
        return [
            'last_name' => 'Фамилия',
            'first_name' => 'Имя',
            'middle_name' => 'Отчество',
            'edu_university' => 'ВУЗ',
            'edu_specialty' => 'Специальность',
            'edu_qualification' => 'Квалификация',
            'diploma_number' => '№ диплома',
            'edu_start_year' => 'Год поступления',
            'edu_end_year' => 'Год окончания',
            'position' => 'Должность',
            'department' => 'Отдел',
        ];
    }

    /** Колонки экспорта для роли «Юрист» */
    public static function lawyerColumns(): array {
        return [
            'last_name' => 'Фамилия',
            'first_name' => 'Имя',
            'middle_name' => 'Отчество',
            'position' => 'Должность',
            'department' => 'Отдел',
            'status' => 'Статус',
            'id_number' => 'Удостоверение №',
            'id_issued_by' => 'Кем выдано',
            'id_issued_date' => 'Дата выдачи',
            'has_enforcement_proceeding' => 'Исполнительное производство',
            'enforcement_debt_amount' => 'Сумма задолженностей',
        ];
    }

    /** Колонки экспорта для роли «Бухгалтер» */
    public static function accountantColumns(): array {
        return [
            'last_name' => 'Фамилия',
            'first_name' => 'Имя',
            'middle_name' => 'Отчество',
            'position' => 'Должность',
            'department' => 'Отдел',
            'status' => 'Статус',
            'hire_date' => 'Дата приёма',
            'dismissal_date' => 'Дата увольнения',
            'vacation_from' => 'Отпуск с',
            'vacation_to' => 'Отпуск по',
            'vacation_pay' => 'Отпускные',
            'salary_tranche_1' => 'Мин. по договору',
            'salary_tranche_2' => 'Офиц. 1 транш',
            'salary_premium' => 'Премия (2–3 транш)',
            'salary_extra' => 'Бонусы',
            'salary_bonus_doc_type' => 'Основание бонусов',
            'salary_bonus_orders' => 'Уточнение по бонусам',
            'salary_total' => 'Суммарная зарплата',
            'salary_card_bank' => 'Зарплатная карта',
            'accountable_assets' => 'Подотчётные ТМЦ',
            'advances_balance' => 'Авансы',
            'employer_too' => 'ТОО',
            'id_number' => 'Удостоверение №',
            'id_issued_by' => 'Кем выдано',
            'id_issued_date' => 'Дата выдачи',
            'contract_number' => 'Трудовой договор №',
            'contract_date' => 'Договор от',
            'material_resp_number' => 'Мат. ответственность №',
            'material_resp_date' => 'Мат. ответственность от',
            'nda_date' => 'Неразглашение (дата)',
            'hire_order_number' => 'Приказ о приёме №',
            'hire_order_date' => 'Приказ о приёме от',
            'dismissal_order_number' => 'Приказ об увольнении №',
            'dismissal_order_date' => 'Приказ об увольнении от',
        ];
    }

    public static function prepareRow(array $e): array {
        $rows = self::prepareRows($e);
        return $rows[0] ?? [];
    }

    public static function prepareRows(array $e): array {
        $employments = $e['employments'] ?? [];
        if (empty($employments) && !empty($e['id'])) {
            $employments = Employments::forEmployee((int)$e['id']);
        }
        if (empty($employments)) {
            return [self::buildRow($e, null)];
        }
        $rows = [];
        foreach ($employments as $emp) {
            $rows[] = self::buildRow($e, $emp);
        }
        return $rows;
    }

    private static function buildRow(array $e, ?array $emp): array {
        $src = $emp ?? $e;
        $allEmployments = $e['employments'] ?? null;
        if ($allEmployments === null && !empty($e['id'])) {
            $allEmployments = Employments::forEmployee((int)$e['id']);
        }
        $allEmployments = $allEmployments ?? [];
        $children = $e['children_count'] ?? '';
        if ($children === 'other') $children = $e['children_other'] ?? 'Другое';
        $rels = Employees::decodeRelatives($e['relatives_json'] ?? null);
        if (isset($e['relatives'])) $rels = $e['relatives'];
        $relStr = [];
        foreach ($rels as $r) {
            $relStr[] = (Employees::relativeTypes()[$r['type']] ?? $r['type']) . ': ' . ($r['name'] ?? '') . ' ' . ($r['phone'] ?? '');
        }
        return [
            'last_name' => $e['last_name'] ?? '',
            'first_name' => $e['first_name'] ?? '',
            'middle_name' => $e['middle_name'] ?? '',
            'gender' => Employees::label(Employees::genders(), $e['gender'] ?? null),
            'birth_date' => Employees::formatDate($e['birth_date'] ?? null),
            'birth_place' => $e['birth_place'] ?? '',
            'nationality' => $e['nationality'] ?? '',
            'kazakh_clan' => $e['kazakh_clan'] ?? '',
            'marital_status' => Employees::label(Employees::maritalStatuses(), $e['marital_status'] ?? null),
            'children' => (string)$children,
            'actual_address' => $e['actual_address'] ?? $e['home_address'] ?? '',
            'river_bank' => Employees::label(Employees::riverBanks(), $e['river_bank'] ?? null),
            'registration_address' => $e['registration_address'] ?? '',
            'kazakh_written' => !empty($e['kazakh_written']) ? 'Да' : 'Нет',
            'languages' => $e['languages'] ?? '',
            'phone' => $e['phone'] ?? '',
            'whatsapp_phone' => $e['whatsapp_phone'] ?? '',
            'phone_type' => Employees::label(Employees::phoneTypes(), $e['phone_type'] ?? null),
            'email' => $e['email'] ?? '',
            'has_drivers_license' => Employees::label(Employees::yesNoOptions(), $e['has_drivers_license'] ?? null),
            'license_category' => $e['license_category'] ?? '',
            'has_car' => Employees::label(Employees::yesNoOptions(), $e['has_car'] ?? null),
            'car_fuel' => Employees::label(Employees::carFuels(), $e['car_fuel'] ?? null),
            'work_schedule' => $src['work_schedule'] ?? '',
            'employer_too' => $src['employer_too'] ?? '',
            'law_enforcement' => $e['law_enforcement'] ?? '',
            'military_service' => $e['military_service'] ?? '',
            'sports_achievements' => $e['sports_achievements'] ?? '',
            'other_skills' => $e['other_skills'] ?? '',
            'computer_skills' => Employees::label(Employees::skillLevels(), $e['computer_skills'] ?? null),
            'skills_1c' => Employees::label(Employees::skillLevels(), $e['skills_1c'] ?? null),
            'religion' => $e['religion'] ?? '',
            'is_party_representative' => !empty($e['is_party_representative']) ? 'Да' : 'Нет',
            'long_business_trips' => Employees::label(Employees::longTripsOptions(), $e['long_business_trips'] ?? null),
            'loans_info' => $e['loans_info'] ?? '',
            'has_kaspi_account' => !empty($e['has_kaspi_account']) ? 'Да' : 'Нет',
            'has_enforcement_proceeding' => Employees::label(Employees::yesNoOptions(), $e['has_enforcement_proceeding'] ?? null),
            'enforcement_debt_amount' => $e['enforcement_debt_amount'] ?? '',
            'salary_card_bank' => $src['salary_card_bank'] ?? '',
            'attitude_alcohol' => Employees::label(Employees::attitudeOptions(), $e['attitude_alcohol'] ?? null),
            'attitude_smoking' => Employees::label(Employees::attitudeOptions(), $e['attitude_smoking'] ?? null),
            'attitude_drugs' => Employees::label(Employees::attitudeOptions(), $e['attitude_drugs'] ?? null),
            'relatives' => implode('; ', $relStr),
            'position' => $src['position'] ?? '',
            'department' => $src['department'] ?? '',
            'work_experience' => Employees::nsKuzetTenure($e, $allEmployments) ?? ($e['work_experience'] ?? ''),
            'status' => Employees::label(Employees::statuses(), $src['status'] ?? null),
            'hire_date' => Employees::formatDate($src['hire_date'] ?? null),
            'dismissal_date' => Employees::formatDate($src['dismissal_date'] ?? null),
            'vacation_from' => Employees::formatDate($src['vacation_from'] ?? null),
            'vacation_to' => Employees::formatDate($src['vacation_to'] ?? null),
            'vacation_pay' => $src['vacation_pay'] ?? '',
            'salary_tranche_1' => $src['salary_tranche_1'] ?? '',
            'salary_tranche_2' => $src['salary_tranche_2'] ?? '',
            'salary_premium' => Employees::salaryPremiumAmount($src) ?? '',
            'salary_extra' => $src['salary_extra'] ?? '',
            'salary_bonus_doc_type' => Employees::label(Employees::bonusDocTypeOptions(), $src['salary_bonus_doc_type'] ?? null),
            'salary_bonus_orders' => $src['salary_bonus_orders'] ?? '',
            'salary_total' => Employees::computedSalaryTotal($src) ?: '',
            'accountable_assets' => $src['accountable_assets'] ?? '',
            'advances_balance' => $src['advances_balance'] ?? '',
            'edu_university' => $e['edu_university'] ?? '',
            'edu_specialty' => $e['edu_specialty'] ?? '',
            'edu_qualification' => $e['edu_qualification'] ?? '',
            'diploma_number' => $e['diploma_number'] ?? '',
            'edu_start_year' => $e['edu_start_year'] ?? '',
            'edu_end_year' => $e['edu_end_year'] ?? '',
            'id_number' => $e['id_number'] ?? '',
            'id_issued_by' => $e['id_issued_by'] ?? '',
            'id_issued_date' => Employees::formatDate($e['id_issued_date'] ?? null),
            'contract_number' => $src['contract_number'] ?? '',
            'contract_date' => Employees::formatDate($src['contract_date'] ?? null),
            'material_resp_number' => $src['material_resp_number'] ?? '',
            'material_resp_date' => Employees::formatDate($src['material_resp_date'] ?? null),
            'nda_date' => Employees::formatDate($src['nda_date'] ?? null),
            'hire_order_number' => $src['hire_order_number'] ?? '',
            'hire_order_date' => Employees::formatDate($src['hire_order_date'] ?? null),
            'dismissal_order_number' => $src['dismissal_order_number'] ?? '',
            'dismissal_order_date' => Employees::formatDate($src['dismissal_order_date'] ?? null),
            'notes' => $e['notes'] ?? '',
        ];
    }
}
