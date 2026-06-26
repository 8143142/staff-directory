<?php
$is_edit = !empty($employee['id']);
$title = ($is_edit ? 'Редактирование' : 'Новый сотрудник') . ' — ' . APP_NAME;
$relatives = $employee['relatives'] ?? Employees::decodeRelatives($employee['relatives_json'] ?? null);
if (empty($relatives)) $relatives = [['type'=>'','name'=>'','phone'=>'']];
$salaryPremium = Employees::salaryPremiumAmount($employee ?? []);
$educationBlocks = [];
if (!empty($employee['educations']) && is_array($employee['educations'])) {
    $educationBlocks = array_values(array_filter($employee['educations'], 'is_array'));
} elseif (!empty($_POST['educations']) && is_array($_POST['educations'])) {
    $educationBlocks = array_values(array_filter($_POST['educations'], 'is_array'));
}
if (!$educationBlocks) {
    $educationBlocks = [[
        'edu_university' => $employee['edu_university'] ?? '',
        'edu_specialty' => $employee['edu_specialty'] ?? '',
        'edu_qualification' => $employee['edu_qualification'] ?? '',
        'diploma_number' => $employee['diploma_number'] ?? '',
        'edu_start_year' => $employee['edu_start_year'] ?? '',
        'edu_end_year' => $employee['edu_end_year'] ?? '',
    ]];
}
$employments = $employee['employments'] ?? [];
if (empty($employments) && !empty($employee['id'])) {
    $employments = Employments::forEmployee((int)$employee['id']);
}
if (empty($employments)) {
    $legacy = Employments::legacyList($employee);
    $employments = $legacy ?: [[]];
}
$tooList = Employees::getEmployerToos();
$docMap = [];
foreach ($documents ?? [] as $d) {
    if (empty($d['employment_id'])) {
        $docMap[$d['doc_type']][] = $d;
    }
}

function docField(string $key, string $label, array $docMap, bool $dismissedOnly = false): void {
    if ($dismissedOnly) echo '<div class="dismissal-only">';
    $docs = $docMap[$key] ?? [];
    echo '<div class="form-group doc-field"><label>' . htmlspecialchars($label) . '</label>';
    if ($docs) {
        foreach ($docs as $d) {
            echo '<div class="doc-existing"><a href="' . Documents::url($d) . '" target="_blank">' . htmlspecialchars($d['original_name'] ?: $d['file_path']) . '</a>';
            echo '<button type="submit" form="delDoc' . (int)$d['id'] . '" class="btn btn-sm btn-danger">×</button></div>';
        }
    }
    $inputName = match($key) {
        'id_card' => 'doc_id_card_front', 'id_card_back' => 'doc_id_card_back',
        'criminal_record' => 'doc_criminal',
        'narc_registry' => 'doc_narc', 'psych_registry' => 'doc_psych', 'labor_contract' => 'doc_labor_contract',
        'hire_application' => 'doc_hire_app', 'dismissal_application' => 'doc_dismissal_app',
        'dismissal_order' => 'doc_dismissal_order', 'material_responsibility' => 'doc_material',
        'nda' => 'doc_nda', 'additional_order' => 'doc_additional[]', default => 'doc_additional[]',
    };
    $inputId = 'file_' . preg_replace('/[^a-z0-9_]/', '_', $key) . '_' . substr(md5($label), 0, 6);

    if ($key === 'additional_order') {
        echo '<div class="upload-group additional-upload">';
        echo '<input type="file" class="file-input-hidden" name="doc_additional[]" id="' . $inputId . '" accept="image/*,application/pdf,.pdf" data-ocr-kind="additional_order">';
        echo '<div class="upload-buttons">';
        echo '<label for="' . $inputId . '" class="btn btn-file">📁 Файл</label>';
        echo '<label class="btn btn-camera">📷 Камера<input type="file" accept="image/*" capture="environment" class="camera-input" data-target="' . $inputId . '" data-ocr-kind="additional_order" hidden></label>';
        echo '</div></div>';
    } else {
        echo '<div class="upload-group">';
        echo '<input type="file" class="file-input-hidden" name="' . $inputName . '" id="' . $inputId . '" accept="image/*,application/pdf,.pdf" data-ocr-kind="' . htmlspecialchars($key) . '">';
        echo '<div class="upload-buttons">';
        echo '<label for="' . $inputId . '" class="btn btn-file">📁 Выбрать файл</label>';
        echo '<label class="btn btn-camera">📷 Снять<input type="file" accept="image/*" capture="environment" class="camera-input" data-target="' . $inputId . '" data-ocr-kind="' . htmlspecialchars($key) . '" hidden></label>';
        echo '</div></div>';
    }
    echo '<div class="hint">JPG, PNG, PDF — автозаполнение полей. Камера на телефоне. До 15 МБ</div></div>';
    if ($dismissedOnly) echo '</div>';
}
?>
<div class="page-header">
    <h1><?= $is_edit ? 'Редактирование сотрудника' : 'Новый сотрудник' ?></h1>
    <a href="<?= APP_URL ?>/index.php" class="btn btn-outline">← Назад</a>
</div>

<?php if (!empty($save_error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($save_error) ?></div>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<?php foreach ($documents ?? [] as $d): ?>
<form id="delDoc<?= (int)$d['id'] ?>" method="post" style="display:none">
    <input type="hidden" name="action" value="delete_doc">
    <input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>">
    <input type="hidden" name="employee_id" value="<?= (int)($employee['id'] ?? 0) ?>">
</form>
<?php endforeach; ?>

<form method="post" class="employee-form" enctype="multipart/form-data" id="employeeForm">
    <input type="hidden" name="employments_submitted" value="1">
    <input type="hidden" name="action" value="save_employee">
    <input type="hidden" name="id" value="<?= (int)($employee['id'] ?? 0) ?>">

    <!-- Личные данные -->
    <div class="form-section">
        <h2>Личные данные</h2>
        <div class="avatar-row">
            <?php $avatar = Employees::avatarUrl($employee); ?>
            <div class="avatar avatar-xl avatar-clickable" <?php if ($avatar): ?>data-lightbox="<?= $avatar ?>"<?php endif; ?>>
                <?php if ($avatar): ?>
                    <img class="avatar-img" src="<?= $avatar ?>" alt="">
                <?php else: ?>
                    <span class="avatar-initials"><?= htmlspecialchars(Employees::initials($employee)) ?></span>
                <?php endif; ?>
            </div>
            <div class="avatar-actions">
                <div class="form-group">
                    <label>Фото</label>
                    <div class="upload-group">
                        <input type="file" class="file-input-hidden" name="avatar" id="avatar_file" accept="image/*">
                        <div class="upload-buttons">
                            <label for="avatar_file" class="btn btn-file">📁 Выбрать</label>
                            <label class="btn btn-camera">📷 Снять
                                <input type="file" accept="image/*" capture="user" class="camera-input" data-target="avatar_file" hidden>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Фамилия <span class="req">*</span></label>
                <input type="text" name="last_name" value="<?= htmlspecialchars($employee['last_name'] ?? '') ?>" required></div>
            <div class="form-group"><label>Имя <span class="req">*</span></label>
                <input type="text" name="first_name" value="<?= htmlspecialchars($employee['first_name'] ?? '') ?>" required></div>
            <div class="form-group"><label>Отчество</label>
                <input type="text" name="middle_name" value="<?= htmlspecialchars($employee['middle_name'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Пол</label>
                <select name="gender"><option value="">—</option>
                <?php foreach (Employees::genders() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['gender']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group"><label>Дата рождения</label>
                <input type="date" name="birth_date" value="<?= htmlspecialchars($employee['birth_date'] ?? '') ?>"></div>
            <div class="form-group"><label>Место рождения</label>
                <input type="text" name="birth_place" value="<?= htmlspecialchars($employee['birth_place'] ?? '') ?>"></div>
            <div class="form-group"><label>Национальность</label>
                <input type="text" name="nationality" value="<?= htmlspecialchars($employee['nationality'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Ру</label>
                <input type="text" name="kazakh_clan" value="<?= htmlspecialchars($employee['kazakh_clan'] ?? '') ?>"></div>
            <div class="form-group"><label>Семейное положение</label>
                <select name="marital_status"><option value="">—</option>
                <?php foreach (Employees::maritalStatuses() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['marital_status']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group"><label>Дети до 18 лет</label>
                <select name="children_count" id="childrenCount"><option value="">—</option>
                <?php foreach (Employees::childrenOptions() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['children_count']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group children-other-wrap" id="childrenOtherWrap">
                <label>Укажите количество</label>
                <input type="text" name="children_other" value="<?= htmlspecialchars($employee['children_other'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group"><label>Фактический адрес проживания</label>
            <input type="text" name="actual_address" value="<?= htmlspecialchars($employee['actual_address'] ?? $employee['home_address'] ?? '') ?>"></div>
        <div class="form-row">
            <div class="form-group"><label>Берег</label>
                <select name="river_bank"><option value="">—</option>
                <?php foreach (Employees::riverBanks() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['river_bank']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group form-group-wide"><label>Адрес прописки</label>
                <input type="text" name="registration_address" value="<?= htmlspecialchars($employee['registration_address'] ?? '') ?>"></div>
        </div>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="kazakh_written" value="1" <?= !empty($employee['kazakh_written']) ? 'checked' : '' ?>>
                Казахский язык — письменно
            </label>
        </div>
        <div class="form-group"><label>Иностранные языки</label>
            <textarea name="languages" rows="2" placeholder="Английский — B2, ..."><?= htmlspecialchars($employee['languages'] ?? '') ?></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Телефон</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($employee['phone'] ?? '') ?>"></div>
            <div class="form-group"><label>WhatsApp</label>
                <input type="text" name="whatsapp_phone" value="<?= htmlspecialchars($employee['whatsapp_phone'] ?? '') ?>"></div>
            <div class="form-group"><label>Тип телефона</label>
                <select name="phone_type"><option value="">—</option>
                <?php foreach (Employees::phoneTypes() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['phone_type']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group"><label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($employee['email'] ?? '') ?>"></div>
        </div>
    </div>

    <!-- Транспорт -->
    <div class="form-section">
        <h2>Транспорт</h2>
        <div class="form-row">
            <div class="form-group"><label>Наличие прав</label>
                <select name="has_drivers_license" id="hasLicenseSelect"><option value="">—</option>
                <?php foreach (Employees::yesNoOptions() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['has_drivers_license']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group conditional-wrap" id="licenseCategoryWrap"><label>Категория прав</label>
                <select name="license_category"><option value="">—</option>
                <?php foreach (Employees::licenseCategories() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['license_category']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Наличие авто</label>
                <select name="has_car" id="hasCarSelect"><option value="">—</option>
                <?php foreach (Employees::yesNoOptions() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['has_car']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group conditional-wrap" id="carFuelWrap"><label>Топливо</label>
                <select name="car_fuel"><option value="">—</option>
                <?php foreach (Employees::carFuels() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['car_fuel']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
        </div>
    </div>

    <!-- Дополнительно -->
    <div class="form-section">
        <h2>Дополнительная информация</h2>
        <div class="form-row">
            <div class="form-group"><label>Работа в органах</label>
                <textarea name="law_enforcement" rows="2" placeholder="Где, когда, должность..."><?= htmlspecialchars($employee['law_enforcement'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Служба в армии</label>
                <textarea name="military_service" rows="2" placeholder="Срок, звание, подразделение..."><?= htmlspecialchars($employee['military_service'] ?? '') ?></textarea></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Спортивные достижения</label>
                <textarea name="sports_achievements" rows="2"><?= htmlspecialchars($employee['sports_achievements'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Другие навыки / интересы</label>
                <textarea name="other_skills" rows="2" placeholder="Поёт на гитаре, гадает на картах..."><?= htmlspecialchars($employee['other_skills'] ?? '') ?></textarea></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Знание компьютера</label>
                <select name="computer_skills"><option value="">—</option>
                <?php foreach (Employees::skillLevels() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['computer_skills']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group"><label>Знание 1С</label>
                <select name="skills_1c"><option value="">—</option>
                <?php foreach (Employees::skillLevels() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['skills_1c']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group"><label>Вероисповедание</label>
                <input type="text" name="religion" value="<?= htmlspecialchars($employee['religion'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_party_representative" value="1" <?= !empty($employee['is_party_representative']) ? 'checked' : '' ?>>
                    Представитель партии
                </label>
            </div>
            <div class="form-group"><label>Долгосрочные командировки</label>
                <select name="long_business_trips"><option value="">—</option>
                <?php foreach (Employees::longTripsOptions() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['long_business_trips']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label>Кредиты / рассрочки</label>
            <textarea name="loans_info" rows="2" placeholder="Банк, сумма, срок..."><?= htmlspecialchars($employee['loans_info'] ?? '') ?></textarea></div>
        <div class="form-row">
            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="has_kaspi_account" value="1" <?= !empty($employee['has_kaspi_account']) ? 'checked' : '' ?>>
                    Открыт счёт в Kaspi Gold
                </label>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Имеется ли исполнительное производство</label>
                <select name="has_enforcement_proceeding" id="hasEnforcementProceeding">
                    <option value="">—</option>
                    <?php foreach (Employees::yesNoOptions() as $k => $v): ?>
                        <option value="<?= $k ?>" <?= ($employee['has_enforcement_proceeding'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="form-group enforcement-debt-wrap"<?= ($employee['has_enforcement_proceeding'] ?? '') === 'yes' ? '' : ' style="display:none"' ?>>
                <label>Сумма задолженностей (₸)</label>
                <input type="number" step="0.01" name="enforcement_debt_amount" id="enforcementDebtAmount"
                       value="<?= htmlspecialchars($employee['enforcement_debt_amount'] ?? '') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Отношение к алкоголю</label>
                <select name="attitude_alcohol"><option value="">—</option>
                <?php foreach (Employees::attitudeOptions() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['attitude_alcohol']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group"><label>Отношение к курению</label>
                <select name="attitude_smoking"><option value="">—</option>
                <?php foreach (Employees::attitudeOptions() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['attitude_smoking']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
            <div class="form-group"><label>Отношение к наркотикам</label>
                <select name="attitude_drugs"><option value="">—</option>
                <?php foreach (Employees::attitudeOptions() as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($employee['attitude_drugs']??'')===$k?'selected':'' ?>><?= $v ?></option>
                <?php endforeach; ?></select></div>
        </div>
    </div>

    <!-- Родственники -->
    <div class="form-section">
        <h2>Контакты родственников</h2>
        <div id="relativesList">
            <?php foreach ($relatives as $r): ?>
            <div class="form-row relative-row">
                <div class="form-group"><label>Кто</label>
                    <select name="relative_type[]"><option value="">—</option>
                    <?php foreach (Employees::relativeTypes() as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= ($r['type']??'')===$k?'selected':'' ?>><?= $v ?></option>
                    <?php endforeach; ?></select></div>
                <div class="form-group"><label>ФИО</label>
                    <input type="text" name="relative_name[]" value="<?= htmlspecialchars($r['name'] ?? '') ?>"></div>
                <div class="form-group"><label>Телефон</label>
                    <input type="text" name="relative_phone[]" value="<?= htmlspecialchars($r['phone'] ?? '') ?>"></div>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-add" id="addRelative">+ Добавить родственника</button>
    </div>

    <!-- Удостоверение -->
    <div class="form-section">
        <h2>Удостоверение личности</h2>
        <div class="form-row">
            <div class="form-group"><label>Номер <span class="hint-inline">9 цифр, с оборота</span></label>
                <input type="text" name="id_number" inputmode="numeric" maxlength="9" pattern="\d{9}"
                       placeholder="123456789" value="<?= htmlspecialchars($employee['id_number'] ?? '') ?>"></div>
            <div class="form-group"><label>Кем выдано <span class="hint-inline">с оборота</span></label>
                <input type="text" name="id_issued_by" value="<?= htmlspecialchars($employee['id_issued_by'] ?? '') ?>"></div>
            <div class="form-group"><label>Дата выдачи <span class="hint-inline">с оборота</span></label>
                <input type="date" name="id_issued_date" value="<?= htmlspecialchars($employee['id_issued_date'] ?? '') ?>"></div>
        </div>
        <div class="id-scans-grid">
            <div class="id-scan-block">
                <p class="scan-label">Лицевая сторона</p>
                <p class="scan-desc">ФИО, дата рождения</p>
                <?php docField('id_card', 'Скан лицевой стороны', $docMap); ?>
            </div>
            <div class="id-scan-block">
                <p class="scan-label">Оборотная сторона</p>
                <p class="scan-desc">№ (9 цифр), кем выдано, дата выдачи</p>
                <?php docField('id_card_back', 'Скан оборотной стороны', $docMap); ?>
            </div>
        </div>
    </div>

    <!-- Образование -->
    <div class="form-section">
        <h2>Образование</h2>
        <p class="hint section-hint">У каждого диплома — свои поля (ВУЗ, специальность, квалификация). Кнопка «+ Ещё диплом» добавляет полный блок.</p>
        <?php foreach ($docMap['diploma'] ?? [] as $d): ?>
        <div class="doc-existing diploma-existing">
            <span class="diploma-existing-label"><?= htmlspecialchars($d['label'] ?: 'Диплом') ?></span>
            <a href="<?= Documents::url($d) ?>" target="_blank"><?= htmlspecialchars($d['original_name'] ?: 'файл') ?></a>
            <button type="submit" form="delDoc<?= (int)$d['id'] ?>" class="btn btn-sm btn-danger">×</button>
        </div>
        <?php endforeach; ?>
        <div id="diplomaDocs">
            <?php foreach ($educationBlocks as $idx => $edu): ?>
                <?php include __DIR__ . '/partials/education_block.php'; ?>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-add" id="addDiplomaDoc">+ Ещё диплом</button>
        <datalist id="uni-list"><?php foreach (Employees::getUniversities() as $u): ?><option value="<?= htmlspecialchars($u) ?>"><?php endforeach; ?></datalist>
        <datalist id="spec-list"><?php foreach (Employees::getSpecialties() as $s): ?><option value="<?= htmlspecialchars($s) ?>"><?php endforeach; ?></datalist>
    </div>

    <!-- Трудоустройство в ТОО -->
    <div class="form-section">
        <h2>Трудоустройство в ТОО</h2>
        <p class="hint section-hint">Можно добавить несколько ТОО: параллельная работа, перевод или прошлое место. У каждого ТОО — своя зарплата и документы.</p>
        <div class="form-row">
            <div class="form-group">
                <label>Опыт работы NS Kuzet</label>
                <div class="computed-field hint-block" id="nsKuzetTenurePreview"><?php
                    $nsTenure = Employees::nsKuzetTenure($employee, $employments);
                    echo $nsTenure ? htmlspecialchars($nsTenure) : '— (укажите дату приёма в блоке ТОО)';
                ?></div>
                <div class="hint">Считается автоматически от самой ранней даты приёма</div>
            </div>
        </div>
        <datalist id="too-list"><?php foreach ($tooList as $t): ?><option value="<?= htmlspecialchars($t) ?>"><?php endforeach; ?></datalist>
        <datalist id="dept-list"><?php foreach ($departments as $d): ?><option value="<?= htmlspecialchars($d) ?>"><?php endforeach; ?></datalist>
        <div id="employmentsList" data-status-labels="<?= htmlspecialchars(json_encode($statuses, JSON_UNESCAPED_UNICODE)) ?>">
            <?php foreach ($employments as $idx => $emp): ?>
                <?php include __DIR__ . '/partials/employment_block.php'; ?>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-add" id="addEmployment">+ Добавить ТОО</button>
    </div>

    <!-- Справки -->
    <div class="form-section">
        <h2>Справки</h2>
        <?php docField('criminal_record', 'Справка о несудимости', $docMap); ?>
        <?php docField('narc_registry', 'Справка учёта наркологии', $docMap); ?>
        <?php docField('psych_registry', 'Справка учёта психиатрии', $docMap); ?>
        <div class="form-group"><label>Примечания</label>
            <textarea name="notes" rows="3"><?= htmlspecialchars($employee['notes'] ?? '') ?></textarea></div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Сохранить</button>
        <a href="<?= APP_URL ?>/index.php" class="btn btn-outline">Отмена</a>
        <?php if ($is_edit): ?>
            <button type="button" class="btn btn-danger" onclick="confirmDelete(<?= (int)$employee['id'] ?>)">Удалить</button>
        <?php endif; ?>
    </div>
</form>

<form id="deleteForm" method="post" style="display:none">
    <input type="hidden" name="action" value="delete_employee">
    <input type="hidden" name="id" id="deleteId">
</form>

<template id="relativeTemplate">
    <div class="form-row relative-row">
        <div class="form-group"><label>Кто</label>
            <select name="relative_type[]"><option value="">—</option>
            <?php foreach (Employees::relativeTypes() as $k=>$v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group"><label>ФИО</label><input type="text" name="relative_name[]"></div>
        <div class="form-group"><label>Телефон</label><input type="text" name="relative_phone[]"></div>
    </div>
</template>

<template id="diplomaDocTemplate">
    <article class="diploma-edu-block" data-edu-index="0">
        <header class="diploma-edu-head">
            <h4 class="sub-heading">Новый диплом</h4>
            <button type="button" class="btn btn-sm btn-outline diploma-remove" title="Удалить">×</button>
        </header>
        <div class="form-row">
            <div class="form-group"><label>ВУЗ</label>
                <input type="text" name="educations[0][edu_university]" class="edu-university" list="uni-list"></div>
            <div class="form-group"><label>Специальность</label>
                <input type="text" name="educations[0][edu_specialty]" class="edu-specialty" list="spec-list"></div>
            <div class="form-group"><label>Квалификация по диплому</label>
                <input type="text" name="educations[0][edu_qualification]" class="edu-qualification"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>№ диплома</label>
                <input type="text" name="educations[0][diploma_number]" class="edu-diploma-number"></div>
            <div class="form-group"><label>Год поступления</label>
                <input type="number" name="educations[0][edu_start_year]" class="edu-start-year" min="1950" max="<?= date('Y') ?>"></div>
            <div class="form-group"><label>Год окончания</label>
                <input type="number" name="educations[0][edu_end_year]" class="edu-end-year" min="1950" max="<?= date('Y') + 5 ?>"></div>
        </div>
        <div class="form-group"><label>Скан диплома</label>
            <div class="doc-attachments-list"></div>
            <div class="upload-group additional-upload">
                <input type="file" class="file-input-hidden doc-diploma-input doc-file-input" name="doc_diploma[]" accept="image/*,application/pdf,.pdf" data-ocr-kind="diploma" data-doc-label="Диплом">
                <div class="upload-buttons">
                    <label class="btn btn-file btn-pick-file">📁 Файл</label>
                    <label class="btn btn-camera">📷 Камера<input type="file" accept="image/*" capture="environment" class="camera-input" data-ocr-kind="diploma" hidden></label>
                </div>
            </div>
        </div>
    </article>
</template>

<template id="additionalDocTemplate">
    <div class="form-row additional-doc-row">
        <div class="form-group"><label>Название</label>
            <input type="text" name="additional_label[]" placeholder="Доплата, перевод..."></div>
        <div class="form-group"><label>Файл</label>
            <div class="upload-group additional-upload">
                <input type="file" class="file-input-hidden doc-additional-input" name="doc_additional[]" accept="image/*,application/pdf,.pdf" data-ocr-kind="additional_order">
                <div class="upload-buttons">
                    <label class="btn btn-file btn-pick-file">📁 Файл</label>
                    <label class="btn btn-camera">📷 Камера<input type="file" accept="image/*" capture="environment" class="camera-input" data-ocr-kind="additional_order" hidden></label>
                </div>
            </div>
        </div>
    </div>
</template>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/ocr.js"></script>
