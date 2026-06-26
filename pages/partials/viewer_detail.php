<?php
$avatar = Employees::avatarUrl($employee);
$docMap = [];
foreach ($documents as $d) {
    if (!empty($d['employment_id'])) continue;
    if (Permissions::canSeeDocType($d['doc_type'])) {
        $docMap[$d['doc_type']][] = $d;
    }
}
$employments = Employments::displayList($employee);
$rels = $employee['relatives'] ?? [];
$vf = fn($v) => $v ? htmlspecialchars((string)$v) : '—';
$vfdate = fn($d) => Employees::formatDate($d);
$showContact = Permissions::canSeeSection('personal');
$showPersonal = Permissions::canSeeSection('personal');
$showSalary = Permissions::canSeeSection('salary');
$showEducation = Permissions::canSeeSection('education');
$showIdCard = Permissions::canSeeSection('id_card');
$showLoans = Permissions::canSeeSection('loans');
$showEnforcement = Permissions::canSeeSection('enforcement');
$showContracts = Permissions::canSeeSection('contracts_orders');
$showRelatives = Permissions::canSeeSection('relatives') && !empty($rels);
$showNotes = Permissions::canSeeSection('notes') && ($employee['notes'] ?? '');
$showStatusExtra = Permissions::isDirector();
$showAssetsSection = Permissions::isAccountant() && (
    Permissions::canSeeSection('accountable_assets') || Permissions::canSeeSection('advances')
);
$salaryPremium = Employees::salaryPremiumAmount($employee);
$salaryTotal = Employees::computedSalaryTotal($employee);
$nsKuzetTenure = Employees::nsKuzetTenure($employee, $employments);

$statusClass = match ($employee['status'] ?? '') {
    'active' => 'vf-status-active',
    'dismissed' => 'vf-status-dismissed',
    'on_leave' => 'vf-status-leave',
    'probation' => 'vf-status-probation',
    default => '',
};

$docTypes = [
    'labor_contract' => 'Трудовой договор',
    'hire_application' => 'Заявление о приёме',
    'id_card' => 'Удостоверение (лицевая)',
    'id_card_back' => 'Удостоверение (оборотная)',
    'diploma' => 'Диплом',
    'material_responsibility' => 'Мат. ответственность',
    'nda' => 'Неразглашение',
    'criminal_record' => 'Несудимость',
    'narc_registry' => 'Наркология',
    'psych_registry' => 'Психиатрия',
    'dismissal_application' => 'Заявление об увольнении',
    'dismissal_order' => 'Приказ об увольнении',
];
$hasDocs = !empty($docMap['additional_order']);
if (!$hasDocs) {
    foreach ($docTypes as $type => $_) {
        if (!empty($docMap[$type])) {
            $hasDocs = true;
            break;
        }
    }
}
?>
<article class="vf-profile">
    <button type="button" class="viewer-mobile-back" id="viewerMobileBack" aria-label="К списку">← Список</button>

    <header class="vf-hero">
        <div class="vf-hero-main">
            <h1 class="vf-name"><?= htmlspecialchars(Employees::fullName($employee)) ?></h1>
            <dl class="vf-quick-grid">
                <?php if ($showSalary): ?>
                <div class="vf-quick-item">
                    <dt>Зарплата</dt>
                    <dd><?= Employees::formatMoney($salaryTotal ?: null) ?></dd>
                </div>
                <?php endif; ?>
                <?php if ($showContact): ?>
                <div class="vf-quick-item">
                    <dt>Телефон</dt>
                    <dd><?php if ($employee['phone']): ?>
                        <a href="tel:<?= $vf($employee['phone']) ?>"><?= $vf($employee['phone']) ?></a>
                    <?php else: ?>—<?php endif; ?></dd>
                </div>
                <?php if ($employee['whatsapp_phone'] ?? ''): ?>
                <div class="vf-quick-item">
                    <dt>WhatsApp</dt>
                    <dd><a href="https://wa.me/<?= preg_replace('/\D/', '', $employee['whatsapp_phone']) ?>"><?= $vf($employee['whatsapp_phone']) ?></a></dd>
                </div>
                <?php endif; ?>
                <div class="vf-quick-item">
                    <dt>Эл. почта</dt>
                    <dd><?php if ($employee['email']): ?>
                        <a href="mailto:<?= $vf($employee['email']) ?>"><?= $vf($employee['email']) ?></a>
                    <?php else: ?>—<?php endif; ?></dd>
                </div>
                <?php endif; ?>
                <div class="vf-quick-item">
                    <dt>Отдел</dt>
                    <dd><?= $vf($employee['department'] ?? null) ?></dd>
                </div>
                <div class="vf-quick-item">
                    <dt>Должность</dt>
                    <dd><?= $vf($employee['position'] ?? null) ?></dd>
                </div>
                <?php if ($showContracts): ?>
                <div class="vf-quick-item">
                    <dt>Дата приёма</dt>
                    <dd><?= $vfdate($employee['hire_date'] ?? null) ?></dd>
                </div>
                <?php if ($nsKuzetTenure): ?>
                <div class="vf-quick-item">
                    <dt>Опыт работы NS Kuzet</dt>
                    <dd><?= $vf($nsKuzetTenure) ?></dd>
                </div>
                <?php endif; ?>
                <?php if ($employee['status'] === 'dismissed'): ?>
                <div class="vf-quick-item">
                    <dt>Дата увольнения</dt>
                    <dd><?= $vfdate($employee['dismissal_date'] ?? null) ?></dd>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </dl>
        </div>
        <div class="vf-photo-wrap avatar-clickable" <?php if ($avatar): ?>data-lightbox="<?= $avatar ?>"<?php endif; ?>>
            <?php if ($avatar): ?>
                <img class="vf-photo" src="<?= $avatar ?>" alt="">
            <?php else: ?>
                <div class="vf-photo vf-photo-placeholder">
                    <span><?= htmlspecialchars(Employees::initials($employee)) ?></span>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <div class="vf-status-card <?= $statusClass ?>">
        <div class="vf-status-head">
            <span class="vf-status-badge badge badge-<?= htmlspecialchars($employee['status']) ?>">
                <?= $statuses[$employee['status']] ?? $employee['status'] ?>
            </span>
            <?php if ($employee['department']): ?>
                <span class="vf-status-sub"><?= $vf($employee['department']) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($showStatusExtra): ?>
        <div class="vf-status-meta">
            <?php if ($nsKuzetTenure): ?>
                <span>Опыт работы NS Kuzet: <?= $vf($nsKuzetTenure) ?></span>
            <?php endif; ?>
            <?php if ($employee['edu_university']): ?>
                <span><?= $vf($employee['edu_university']) ?></span>
            <?php endif; ?>
            <?php if ($employee['birth_date']): ?>
                <span>Д.р. <?= $vfdate($employee['birth_date']) ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="vf-sections">
        <?php if ($showPersonal): ?>
        <details class="vf-section" open>
            <summary>Личные данные</summary>
            <dl class="vf-info-grid">
                <dt>Пол</dt><dd><?= $vf(Employees::label(Employees::genders(), $employee['gender'] ?? null)) ?></dd>
                <dt>Дата рождения</dt><dd><?= $vfdate($employee['birth_date'] ?? null) ?></dd>
                <dt>Место рождения</dt><dd><?= $vf($employee['birth_place'] ?? null) ?></dd>
                <dt>Национальность</dt><dd><?= $vf($employee['nationality'] ?? null) ?></dd>
                <dt>Ру</dt><dd><?= $vf($employee['kazakh_clan'] ?? null) ?></dd>
                <dt>Семейное положение</dt><dd><?= $vf(Employees::label(Employees::maritalStatuses(), $employee['marital_status'] ?? null)) ?></dd>
                <dt>Дети до 18</dt><dd><?php
                    $ch = $employee['children_count'] ?? '';
                    echo $ch === 'other' ? $vf($employee['children_other'] ?? 'Другое') : $vf($ch);
                ?></dd>
                <dt>Фактический адрес</dt><dd><?= $vf($employee['actual_address'] ?? $employee['home_address'] ?? null) ?></dd>
                <dt>Берег</dt><dd><?= $vf(Employees::label(Employees::riverBanks(), $employee['river_bank'] ?? null)) ?></dd>
                <dt>Адрес прописки</dt><dd><?= $vf($employee['registration_address'] ?? null) ?></dd>
                <dt>Языки</dt><dd><?= nl2br(htmlspecialchars(Employees::formatLanguages($employee))) ?></dd>
                <dt>Тип телефона</dt><dd><?= $vf(Employees::label(Employees::phoneTypes(), $employee['phone_type'] ?? null)) ?></dd>
            </dl>
        </details>
        <?php endif; ?>

        <?php if ($showEnforcement): ?>
        <details class="vf-section" open>
            <summary>Исполнительное производство</summary>
            <dl class="vf-info-grid">
                <dt>Имеется ли исполнительное производство</dt>
                <dd><?= $vf(Employees::label(Employees::yesNoOptions(), $employee['has_enforcement_proceeding'] ?? null)) ?></dd>
                <?php if (($employee['has_enforcement_proceeding'] ?? '') === 'yes'): ?>
                <dt>Сумма задолженностей</dt>
                <dd><?= Employees::formatMoney($employee['enforcement_debt_amount'] ?? null) ?></dd>
                <?php endif; ?>
            </dl>
        </details>
        <?php endif; ?>

        <?php if ($showLoans): ?>
        <details class="vf-section" open>
            <summary>Кредиты и рассрочки</summary>
            <dl class="vf-info-grid">
                <dt>Кредиты / рассрочки</dt>
                <dd><?= ($employee['loans_info'] ?? '') ? nl2br($vf($employee['loans_info'])) : '—' ?></dd>
            </dl>
        </details>
        <?php endif; ?>

        <?php if ($showSalary || $showContracts || $showAssetsSection): ?>
            <?php if ($employments): ?>
                <?php foreach ($employments as $employment): ?>
                <?php
                $empSt = $employment['status'] ?? 'active';
                $empTitle = trim($employment['employer_too'] ?? '') ?: 'ТОО';
                $empPremium = Employees::salaryPremiumAmount($employment);
                $empTotal = Employees::computedSalaryTotal($employment);
                $empDocs = [];
                foreach ($employment['documents'] ?? [] as $d) {
                    if (Permissions::canSeeDocType($d['doc_type'])) {
                        $empDocs[$d['doc_type']][] = $d;
                    }
                }
                ?>
                <details class="vf-section" <?= Permissions::isAccountant() ? 'open' : '' ?>>
                    <summary><?= htmlspecialchars($empTitle) ?> — <?= htmlspecialchars($statuses[$empSt] ?? $empSt) ?></summary>
                    <dl class="vf-info-grid">
                        <?php if ($employment['position'] ?? ''): ?><dt>Должность</dt><dd><?= $vf($employment['position']) ?></dd><?php endif; ?>
                        <?php if ($employment['department'] ?? ''): ?><dt>Отдел</dt><dd><?= $vf($employment['department']) ?></dd><?php endif; ?>
                        <?php if ($showContracts): ?>
                        <dt>Дата приёма</dt><dd><?= $vfdate($employment['hire_date'] ?? null) ?></dd>
                        <?php if ($empSt === 'on_leave'): ?>
                        <dt>Отпуск</dt><dd><?= $vfdate($employment['vacation_from'] ?? null) ?> — <?= $vfdate($employment['vacation_to'] ?? null) ?></dd>
                        <dt>Отпускные</dt><dd><?= Employees::formatMoney($employment['vacation_pay'] ?? null) ?></dd>
                        <?php endif; ?>
                        <?php if ($employment['work_schedule'] ?? ''): ?>
                        <dt>График</dt><dd><?= $vf($employment['work_schedule']) ?></dd>
                        <?php endif; ?>
                        <dt>Трудовой договор</dt><dd><?= $vf(trim(($employment['contract_number'] ?? '') . ' от ' . Employees::formatDate($employment['contract_date'] ?? null))) ?></dd>
                        <dt>Приказ о приёме</dt><dd><?= $vf(trim(($employment['hire_order_number'] ?? '') . ' от ' . Employees::formatDate($employment['hire_order_date'] ?? null))) ?></dd>
                        <dt>Мат. ответственность</dt><dd><?= $vf(trim(($employment['material_resp_number'] ?? '') . ' от ' . Employees::formatDate($employment['material_resp_date'] ?? null))) ?></dd>
                        <dt>Неразглашение</dt><dd><?= $vf(Employees::formatDate($employment['nda_date'] ?? null)) ?></dd>
                        <?php if ($empSt === 'dismissed'): ?>
                        <dt>Дата увольнения</dt><dd><?= $vfdate($employment['dismissal_date'] ?? null) ?></dd>
                        <dt>Приказ об увольнении</dt><dd><?= $vf(trim(($employment['dismissal_order_number'] ?? '') . ' от ' . Employees::formatDate($employment['dismissal_order_date'] ?? null))) ?></dd>
                        <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($showSalary): ?>
                        <dt>Мин. по договору</dt><dd><?= Employees::formatMoney($employment['salary_tranche_1'] ?? null) ?></dd>
                        <dt>Офиц. 1 транш</dt><dd><?= Employees::formatMoney($employment['salary_tranche_2'] ?? null) ?></dd>
                        <dt>Премия (2–3 транш)</dt><dd><?= Employees::formatMoney($empPremium) ?></dd>
                        <dt>Бонусы</dt><dd><?= Employees::formatMoney($employment['salary_extra'] ?? null) ?></dd>
                        <?php
                        $bonusBasis = Employees::formatBonusBasis($employment);
                        if ($bonusBasis !== ''): ?>
                        <dt>Основание бонусов</dt><dd><?= $vf($bonusBasis) ?></dd>
                        <?php endif;
                        $bonusDocs = array_filter($employment['documents'] ?? [], fn($d) => ($d['doc_type'] ?? '') === 'salary_bonus_doc' && Permissions::canSeeDocType($d['doc_type']));
                        if ($bonusDocs): ?>
                        <dt>Документ по бонусам</dt>
                        <dd><?php foreach ($bonusDocs as $d): ?>
                            <a href="<?= Documents::url($d) ?>" target="_blank" rel="noopener"><?= $vf($d['original_name'] ?: 'файл') ?></a>
                        <?php endforeach; ?></dd>
                        <?php endif; ?>
                        <dt class="vf-total-label">Сумма в ТОО</dt><dd class="vf-total-value"><?= Employees::formatMoney($empTotal ?: null) ?></dd>
                        <?php if ($employment['salary_card_bank'] ?? ''): ?>
                        <dt>Зарплатная карта</dt><dd><?= $vf($employment['salary_card_bank']) ?></dd>
                        <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($showAssetsSection): ?>
                        <dt>Подотчётные ТМЦ</dt>
                        <dd><?= ($employment['accountable_assets'] ?? '') ? nl2br($vf($employment['accountable_assets'])) : '—' ?></dd>
                        <dt>Авансы</dt>
                        <dd><?= ($employment['advances_balance'] ?? '') ? nl2br($vf($employment['advances_balance'])) : '—' ?></dd>
                        <?php endif; ?>
                    </dl>
                    <?php if (!empty($empDocs)): ?>
                    <div class="vf-docs vf-docs-inline">
                        <?php
                        $empDocLabels = [
                            'labor_contract' => 'Трудовой договор',
                            'hire_application' => 'Заявление о приёме',
                            'material_responsibility' => 'Мат. ответственность',
                            'nda' => 'Неразглашение',
                            'dismissal_application' => 'Заявление об увольнении',
                            'dismissal_order' => 'Приказ об увольнении',
                        ];
                        foreach ($empDocLabels as $type => $label):
                            foreach ($empDocs[$type] ?? [] as $d): ?>
                            <a class="vf-doc-chip" href="<?= Documents::url($d) ?>" target="_blank" rel="noopener">📎 <?= htmlspecialchars($label) ?></a>
                        <?php endforeach; endforeach;
                        foreach ($empDocs['additional_order'] ?? [] as $d): ?>
                            <a class="vf-doc-chip" href="<?= Documents::url($d) ?>" target="_blank" rel="noopener">📎 <?= htmlspecialchars($d['label'] ?: 'Доп. документ') ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </details>
                <?php endforeach; ?>
            <?php else: ?>
        <?php if ($showSalary): ?>
        <details class="vf-section" <?= Permissions::isAccountant() ? 'open' : '' ?>>
            <summary>Зарплата</summary>
            <dl class="vf-info-grid">
                <dt>Мин. по договору</dt><dd><?= Employees::formatMoney($employee['salary_tranche_1'] ?? null) ?></dd>
                <dt>Офиц. 1 транш</dt><dd><?= Employees::formatMoney($employee['salary_tranche_2'] ?? null) ?></dd>
                <dt>Премия (2–3 транш)</dt><dd><?= Employees::formatMoney($salaryPremium) ?></dd>
                <dt>Бонусы</dt><dd><?= Employees::formatMoney($employee['salary_extra'] ?? null) ?></dd>
                <?php
                $legacyBonus = Employees::formatBonusBasis($employee);
                if ($legacyBonus !== ''): ?>
                <dt>Основание бонусов</dt><dd><?= $vf($legacyBonus) ?></dd>
                <?php endif; ?>
                <dt class="vf-total-label">Суммарная</dt><dd class="vf-total-value"><?= Employees::formatMoney($salaryTotal ?: null) ?></dd>
            </dl>
        </details>
        <?php endif; ?>
        <?php if ($showContracts): ?>
        <details class="vf-section" <?= Permissions::isAccountant() ? 'open' : '' ?>>
            <summary>Работа, договоры и приказы</summary>
            <dl class="vf-info-grid">
                <dt>Дата приёма</dt><dd><?= $vfdate($employee['hire_date'] ?? null) ?></dd>
                <dt>ТОО</dt><dd><?= $vf($employee['employer_too'] ?? null) ?></dd>
            </dl>
        </details>
        <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($showEducation): ?>
        <details class="vf-section">
            <summary>Образование</summary>
            <dl class="vf-info-grid">
                <dt>ВУЗ</dt><dd><?= $vf($employee['edu_university'] ?? null) ?></dd>
                <dt>Специальность</dt><dd><?= $vf($employee['edu_specialty'] ?? null) ?></dd>
                <dt>Квалификация</dt><dd><?= $vf($employee['edu_qualification'] ?? null) ?></dd>
                <dt>№ диплома</dt><dd><?= $vf($employee['diploma_number'] ?? null) ?></dd>
                <dt>Годы</dt><dd><?= $vf(trim(($employee['edu_start_year'] ?? '') . ' — ' . ($employee['edu_end_year'] ?? ''))) ?></dd>
            </dl>
            <?php if (!empty($docMap['diploma'])): ?>
            <div class="vf-docs vf-docs-inline">
                <?php foreach ($docMap['diploma'] as $d): ?>
                <a class="vf-doc-chip" href="<?= Documents::url($d) ?>" target="_blank" rel="noopener">
                    📎 <?= htmlspecialchars($d['label'] ?: ($d['original_name'] ?: 'Диплом')) ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </details>
        <?php endif; ?>

        <?php if ($showIdCard): ?>
        <details class="vf-section" <?= (Permissions::isAccountant() || Permissions::isLawyer()) ? 'open' : '' ?>>
            <summary>Удостоверение</summary>
            <dl class="vf-info-grid">
                <dt>Номер</dt><dd><?= $vf($employee['id_number'] ?? null) ?></dd>
                <dt>Кем выдано</dt><dd><?= $vf($employee['id_issued_by'] ?? null) ?></dd>
                <dt>Дата выдачи</dt><dd><?= $vfdate($employee['id_issued_date'] ?? null) ?></dd>
            </dl>
        </details>
        <?php endif; ?>

        <?php if ($showPersonal): ?>
        <details class="vf-section">
            <summary>Транспорт и навыки</summary>
            <dl class="vf-info-grid">
                <dt>Права</dt><dd><?= $vf(Employees::label(Employees::yesNoOptions(), $employee['has_drivers_license'] ?? null)) ?></dd>
                <?php if (($employee['has_drivers_license'] ?? '') === 'yes'): ?>
                <dt>Категория</dt><dd><?= $vf($employee['license_category'] ?? null) ?></dd>
                <?php endif; ?>
                <dt>Авто</dt><dd><?= $vf(Employees::label(Employees::yesNoOptions(), $employee['has_car'] ?? null)) ?></dd>
                <?php if (($employee['has_car'] ?? '') === 'yes'): ?>
                <dt>Топливо</dt><dd><?= $vf(Employees::label(Employees::carFuels(), $employee['car_fuel'] ?? null)) ?></dd>
                <?php endif; ?>
                <dt>Работа в органах</dt><dd><?= nl2br($vf($employee['law_enforcement'] ?? null)) ?></dd>
                <dt>Служба в армии</dt><dd><?= nl2br($vf($employee['military_service'] ?? null)) ?></dd>
                <dt>Спорт</dt><dd><?= nl2br($vf($employee['sports_achievements'] ?? null)) ?></dd>
                <dt>Навыки / интересы</dt><dd><?= nl2br($vf($employee['other_skills'] ?? null)) ?></dd>
                <dt>Компьютер</dt><dd><?= $vf(Employees::label(Employees::skillLevels(), $employee['computer_skills'] ?? null)) ?></dd>
                <dt>1С</dt><dd><?= $vf(Employees::label(Employees::skillLevels(), $employee['skills_1c'] ?? null)) ?></dd>
                <dt>Вероисповедание</dt><dd><?= $vf($employee['religion'] ?? null) ?></dd>
                <dt>Представитель партии</dt><dd><?= !empty($employee['is_party_representative']) ? 'Да' : 'Нет' ?></dd>
                <dt>Командировки</dt><dd><?= $vf(Employees::label(Employees::longTripsOptions(), $employee['long_business_trips'] ?? null)) ?></dd>
                <dt>Счёт Kaspi Gold</dt><dd><?= !empty($employee['has_kaspi_account']) ? 'Да' : 'Нет' ?></dd>
                <dt>Алкоголь</dt><dd><?= $vf(Employees::label(Employees::attitudeOptions(), $employee['attitude_alcohol'] ?? null)) ?></dd>
                <dt>Курение</dt><dd><?= $vf(Employees::label(Employees::attitudeOptions(), $employee['attitude_smoking'] ?? null)) ?></dd>
                <dt>Наркотики</dt><dd><?= $vf(Employees::label(Employees::attitudeOptions(), $employee['attitude_drugs'] ?? null)) ?></dd>
            </dl>
        </details>
        <?php endif; ?>

        <?php if ($showRelatives): ?>
        <details class="vf-section">
            <summary>Родственники</summary>
            <ul class="vf-relatives">
                <?php foreach ($rels as $r): ?>
                <li>
                    <strong><?= $vf(Employees::label(Employees::relativeTypes(), $r['type'] ?? null)) ?></strong>
                    <?= $vf($r['name'] ?? '') ?>
                    <?php if (!empty($r['phone'])): ?> — <a href="tel:<?= $vf($r['phone']) ?>"><?= $vf($r['phone']) ?></a><?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </details>
        <?php endif; ?>

        <?php if ($hasDocs && Permissions::canSeeSection('documents')): ?>
        <details class="vf-section" <?= Permissions::isLawyer() ? 'open' : '' ?>>
            <summary>Документы</summary>
            <div class="vf-docs">
                <?php
                foreach ($docTypes as $type => $label):
                    if (empty($docMap[$type])) continue;
                    foreach ($docMap[$type] as $d): ?>
                    <a class="vf-doc-chip" href="<?= Documents::url($d) ?>" target="_blank" rel="noopener">
                        📎 <?= htmlspecialchars($label) ?>
                    </a>
                <?php endforeach; endforeach;
                foreach ($docMap['additional_order'] ?? [] as $d): ?>
                    <a class="vf-doc-chip" href="<?= Documents::url($d) ?>" target="_blank" rel="noopener">
                        📎 <?= htmlspecialchars($d['label'] ?: 'Доп. документ') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </details>
        <?php endif; ?>

        <?php if ($showNotes): ?>
        <details class="vf-section">
            <summary>Примечания</summary>
            <p class="vf-notes"><?= nl2br(htmlspecialchars($employee['notes'])) ?></p>
        </details>
        <?php endif; ?>
    </div>

    <footer class="vf-footer-meta">
        <a href="<?= APP_URL ?>/index.php?page=export&type=all&id=<?= (int)$employee['id'] ?>" class="vf-export-link">Скачать карточку (Excel)</a>
    </footer>
</article>
