<?php
$title = Employees::fullName($employee) . ' — ' . APP_NAME;
$avatar = Employees::avatarUrl($employee);
$docMap = [];
$employments = Employments::displayList($employee);
foreach ($documents as $d) {
    if (empty($d['employment_id'])) {
        $docMap[$d['doc_type']][] = $d;
    }
}
$activeSalaryTotal = 0;
foreach ($employments as $emp) {
    if (in_array($emp['status'] ?? '', ['active', 'probation', 'on_leave'], true)) {
        $activeSalaryTotal += (float)(Employees::computedSalaryTotal($emp) ?: 0);
    }
}
$rels = $employee['relatives'] ?? [];
$nsKuzetTenure = Employees::nsKuzetTenure($employee, $employments);
function v($v) { return $v ? htmlspecialchars((string)$v) : '—'; }
function vdate($d) { return Employees::formatDate($d); }
?>
<div class="page-header">
    <div>
        <a href="<?= APP_URL ?>/index.php" class="back-link">← Каталог</a>
        <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
        <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>
        <div class="profile-title">
            <div class="avatar avatar-xl avatar-clickable" <?php if ($avatar): ?>data-lightbox="<?= $avatar ?>"<?php endif; ?>>
                <?php if ($avatar): ?><img class="avatar-img" src="<?= $avatar ?>" alt="">
                <?php else: ?><span class="avatar-initials"><?= htmlspecialchars(Employees::initials($employee)) ?></span><?php endif; ?>
            </div>
            <div>
                <h1><?= htmlspecialchars(Employees::fullName($employee)) ?></h1>
                <div class="profile-sub">
                    <span class="badge badge-<?= $employee['status'] ?> badge-lg"><?= $statuses[$employee['status']] ?? $employee['status'] ?></span>
                    <?php if ($employee['employer_too'] ?? ''): ?><span><?= v($employee['employer_too']) ?></span><?php endif; ?>
                    <?php if ($employee['position']): ?><span><?= v($employee['position']) ?></span><?php endif; ?>
                    <?php if ($employee['department']): ?><span class="dot">•</span><span><?= v($employee['department']) ?></span><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="header-actions">
        <a href="<?= APP_URL ?>/index.php?page=export&type=all&id=<?= (int)$employee['id'] ?>" class="btn btn-outline">Excel</a>
        <?php if (Auth::isAdmin()): ?>
            <a href="<?= APP_URL ?>/index.php?page=edit&id=<?= $employee['id'] ?>" class="btn btn-primary">Редактировать</a>
        <?php endif; ?>
    </div>
</div>

<div class="profile-grid">
    <div class="profile-card">
        <h2>Личные данные</h2>
        <dl class="info-list">
            <dt>Пол</dt><dd><?= v(Employees::label(Employees::genders(), $employee['gender'] ?? null)) ?></dd>
            <dt>Дата рождения</dt><dd><?= vdate($employee['birth_date'] ?? null) ?></dd>
            <dt>Место рождения</dt><dd><?= v($employee['birth_place'] ?? null) ?></dd>
            <dt>Национальность</dt><dd><?= v($employee['nationality'] ?? null) ?></dd>
            <dt>Ру</dt><dd><?= v($employee['kazakh_clan'] ?? null) ?></dd>
            <dt>Семейное положение</dt><dd><?= v(Employees::label(Employees::maritalStatuses(), $employee['marital_status'] ?? null)) ?></dd>
            <dt>Дети до 18</dt><dd><?php
                $ch = $employee['children_count'] ?? '';
                echo $ch === 'other' ? v($employee['children_other'] ?? 'Другое') : v($ch);
            ?></dd>
            <dt>Фактический адрес</dt><dd><?= v($employee['actual_address'] ?? $employee['home_address'] ?? null) ?></dd>
            <dt>Берег</dt><dd><?= v(Employees::label(Employees::riverBanks(), $employee['river_bank'] ?? null)) ?></dd>
            <dt>Адрес прописки</dt><dd><?= v($employee['registration_address'] ?? null) ?></dd>
            <dt>Языки</dt><dd><?= nl2br(htmlspecialchars(Employees::formatLanguages($employee))) ?></dd>
            <dt>Телефон</dt><dd><?= $employee['phone'] ? '<a href="tel:'.v($employee['phone']).'">'.v($employee['phone']).'</a>' : '—' ?></dd>
            <dt>WhatsApp</dt><dd><?php if ($employee['whatsapp_phone'] ?? ''): ?>
                <a href="https://wa.me/<?= preg_replace('/\D/', '', $employee['whatsapp_phone']) ?>"><?= v($employee['whatsapp_phone']) ?></a>
            <?php else: ?>—<?php endif; ?></dd>
            <dt>Тип телефона</dt><dd><?= v(Employees::label(Employees::phoneTypes(), $employee['phone_type'] ?? null)) ?></dd>
            <dt>Email</dt><dd><?= $employee['email'] ? '<a href="mailto:'.v($employee['email']).'">'.v($employee['email']).'</a>' : '—' ?></dd>
        </dl>
    </div>

    <div class="profile-card">
        <h2>Транспорт</h2>
        <dl class="info-list">
            <dt>Права</dt><dd><?= v(Employees::label(Employees::yesNoOptions(), $employee['has_drivers_license'] ?? null)) ?></dd>
            <?php if (($employee['has_drivers_license'] ?? '') === 'yes'): ?>
            <dt>Категория</dt><dd><?= v($employee['license_category'] ?? null) ?></dd>
            <?php endif; ?>
            <dt>Авто</dt><dd><?= v(Employees::label(Employees::yesNoOptions(), $employee['has_car'] ?? null)) ?></dd>
            <?php if (($employee['has_car'] ?? '') === 'yes'): ?>
            <dt>Топливо</dt><dd><?= v(Employees::label(Employees::carFuels(), $employee['car_fuel'] ?? null)) ?></dd>
            <?php endif; ?>
        </dl>
    </div>

    <div class="profile-card">
        <h2>Дополнительно</h2>
        <dl class="info-list">
            <?php if ($nsKuzetTenure): ?>
            <dt>Опыт работы NS Kuzet</dt><dd><?= v($nsKuzetTenure) ?></dd>
            <?php endif; ?>
            <dt>Работа в органах</dt><dd><?= nl2br(v($employee['law_enforcement'] ?? null)) ?></dd>
            <dt>Служба в армии</dt><dd><?= nl2br(v($employee['military_service'] ?? null)) ?></dd>
            <dt>Спорт</dt><dd><?= nl2br(v($employee['sports_achievements'] ?? null)) ?></dd>
            <dt>Навыки / интересы</dt><dd><?= nl2br(v($employee['other_skills'] ?? null)) ?></dd>
            <dt>Компьютер</dt><dd><?= v(Employees::label(Employees::skillLevels(), $employee['computer_skills'] ?? null)) ?></dd>
            <dt>1С</dt><dd><?= v(Employees::label(Employees::skillLevels(), $employee['skills_1c'] ?? null)) ?></dd>
            <dt>Вероисповедание</dt><dd><?= v($employee['religion'] ?? null) ?></dd>
            <dt>Представитель партии</dt><dd><?= !empty($employee['is_party_representative']) ? 'Да' : 'Нет' ?></dd>
            <dt>Командировки</dt><dd><?= v(Employees::label(Employees::longTripsOptions(), $employee['long_business_trips'] ?? null)) ?></dd>
            <dt>Кредиты</dt><dd><?= nl2br(v($employee['loans_info'] ?? null)) ?></dd>
            <dt>Счёт Kaspi Gold</dt><dd><?= !empty($employee['has_kaspi_account']) ? 'Да' : 'Нет' ?></dd>
            <dt>Исполнительное производство</dt><dd><?= v(Employees::label(Employees::yesNoOptions(), $employee['has_enforcement_proceeding'] ?? null)) ?></dd>
            <?php if (($employee['has_enforcement_proceeding'] ?? '') === 'yes'): ?>
            <dt>Сумма задолженностей</dt><dd><?= Employees::formatMoney($employee['enforcement_debt_amount'] ?? null) ?></dd>
            <?php endif; ?>
            <dt>Алкоголь</dt><dd><?= v(Employees::label(Employees::attitudeOptions(), $employee['attitude_alcohol'] ?? null)) ?></dd>
            <dt>Курение</dt><dd><?= v(Employees::label(Employees::attitudeOptions(), $employee['attitude_smoking'] ?? null)) ?></dd>
            <dt>Наркотики</dt><dd><?= v(Employees::label(Employees::attitudeOptions(), $employee['attitude_drugs'] ?? null)) ?></dd>
        </dl>
    </div>

    <div class="profile-card">
        <h2>Образование</h2>
        <dl class="info-list">
            <dt>ВУЗ</dt><dd><?= v($employee['edu_university'] ?? null) ?></dd>
            <dt>Специальность</dt><dd><?= v($employee['edu_specialty'] ?? null) ?></dd>
            <dt>Квалификация</dt><dd><?= v($employee['edu_qualification'] ?? null) ?></dd>
            <dt>№ диплома</dt><dd><?= v($employee['diploma_number'] ?? null) ?></dd>
            <dt>Годы</dt><dd><?= v(($employee['edu_start_year']??'').' — '.($employee['edu_end_year']??'')) ?></dd>
        </dl>
        <?php renderDocLinks($docMap, 'diploma'); ?>
    </div>

    <div class="profile-card">
        <h2>Удостоверение</h2>
        <dl class="info-list">
            <dt>Номер</dt><dd><?= v($employee['id_number'] ?? null) ?></dd>
            <dt>Кем выдано</dt><dd><?= v($employee['id_issued_by'] ?? null) ?></dd>
            <dt>Дата выдачи</dt><dd><?= vdate($employee['id_issued_date'] ?? null) ?></dd>
        </dl>
        <?php renderDocLinks($docMap, 'id_card'); ?>
    </div>

    <?php if ($employments): ?>
        <?php if (count($employments) > 1 && $activeSalaryTotal > 0): ?>
        <div class="profile-card">
            <h2>Зарплата (все активные ТОО)</h2>
            <dl class="info-list">
                <dt class="total-label">Суммарная</dt>
                <dd class="total-value"><?= Employees::formatMoney($activeSalaryTotal) ?></dd>
            </dl>
        </div>
        <?php endif; ?>
        <?php foreach ($employments as $emp): ?>
            <?php include __DIR__ . '/partials/employment_view_block.php'; ?>
        <?php endforeach; ?>
    <?php else: ?>
    <div class="profile-card">
        <h2>Работа</h2>
        <dl class="info-list">
            <dt>Опыт работы NS Kuzet</dt><dd><?= v($nsKuzetTenure) ?></dd>
            <dt>Дата приёма</dt><dd><?= vdate($employee['hire_date'] ?? null) ?></dd>
        </dl>
    </div>
    <?php endif; ?>

    <?php if (!empty($rels)): ?>
    <div class="profile-card">
        <h2>Родственники</h2>
        <ul class="relatives-list">
            <?php foreach ($rels as $r): ?>
            <li>
                <strong><?= v(Employees::label(Employees::relativeTypes(), $r['type'] ?? null)) ?></strong>
                <?= v($r['name'] ?? '') ?>
                <?php if (!empty($r['phone'])): ?> — <a href="tel:<?= v($r['phone']) ?>"><?= v($r['phone']) ?></a><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="profile-card full-width">
        <h2>Документы</h2>
        <div class="docs-grid">
            <?php
            $types = ['id_card'=>'Удостоверение (лицевая)','id_card_back'=>'Удостоверение (оборотная)',
                'criminal_record'=>'Несудимость','narc_registry'=>'Наркология','psych_registry'=>'Психиатрия','narc_psych'=>'Нарко/психо',
                'diploma'=>'Диплом'];
            foreach ($types as $type => $label):
                if (empty($docMap[$type])) continue;
                foreach ($docMap[$type] as $d): ?>
                <a class="doc-chip" href="<?= Documents::url($d) ?>" target="_blank">📎 <?= $label ?>: <?= htmlspecialchars($d['original_name'] ?: 'файл') ?></a>
            <?php endforeach; endforeach;
            foreach ($docMap['additional_order'] ?? [] as $d): ?>
                <a class="doc-chip" href="<?= Documents::url($d) ?>" target="_blank">📎 <?= htmlspecialchars($d['label'] ?: 'Доп. документ') ?></a>
            <?php endforeach; ?>
        </div>
        <?php if (empty($documents)): ?><p class="text-muted">Документы не прикреплены</p><?php endif; ?>
    </div>

    <?php if ($employee['notes']): ?>
    <div class="profile-card full-width">
        <h2>Примечания</h2>
        <p class="text-block"><?= nl2br(htmlspecialchars($employee['notes'])) ?></p>
    </div>
    <?php endif; ?>
</div>

<div class="meta-info">
  Добавлен: <?= date('d.m.Y H:i', strtotime($employee['created_at'])) ?>
  <?php if ($employee['updated_at'] !== $employee['created_at']): ?>
    · Обновлён: <?= date('d.m.Y H:i', strtotime($employee['updated_at'])) ?>
  <?php endif; ?>
</div>

<?php
function renderDocLinks(array $docMap, string $type): void {
    if (empty($docMap[$type])) return;
    echo '<div class="doc-links">';
    foreach ($docMap[$type] as $d) {
        $title = ($type === 'diploma' && !empty($d['label']))
            ? $d['label']
            : ($d['original_name'] ?: 'файл');
        echo '<a href="' . Documents::url($d) . '" target="_blank" class="doc-chip">📎 ' . htmlspecialchars($title) . '</a>';
    }
    echo '</div>';
}
?>
