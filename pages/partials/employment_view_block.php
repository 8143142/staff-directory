<?php
/** @var array $emp */
/** @var array $statuses */
$emp = $emp ?? [];
$empDocMap = [];
foreach ($emp['documents'] ?? [] as $d) {
    $empDocMap[$d['doc_type']][] = $d;
}
$st = $emp['status'] ?? 'active';
$tooTitle = trim($emp['employer_too'] ?? '') ?: 'ТОО';
$premium = Employees::salaryPremiumAmount($emp);
$empTotal = Employees::computedSalaryTotal($emp);
$v = $v ?? fn($x) => $x ? htmlspecialchars((string)$x) : '—';
$vdate = $vdate ?? fn($d) => Employees::formatDate($d);
$showSalary = $showSalary ?? true;
$showContracts = $showContracts ?? true;
?>
<div class="profile-card employment-view-card">
    <h2><?= htmlspecialchars($tooTitle) ?>
        <span class="badge badge-<?= htmlspecialchars($st) ?> badge-sm"><?= htmlspecialchars($statuses[$st] ?? $st) ?></span>
    </h2>
    <dl class="info-list">
        <?php if ($emp['position'] ?? ''): ?><dt>Должность</dt><dd><?= $v($emp['position']) ?></dd><?php endif; ?>
        <?php if ($emp['department'] ?? ''): ?><dt>Отдел</dt><dd><?= $v($emp['department']) ?></dd><?php endif; ?>
        <?php if ($emp['work_schedule'] ?? ''): ?><dt>График</dt><dd><?= $v($emp['work_schedule']) ?></dd><?php endif; ?>
        <dt>Дата приёма</dt><dd><?= $vdate($emp['hire_date'] ?? null) ?></dd>
        <?php if ($st === 'on_leave'): ?>
        <dt>Отпуск</dt><dd><?= $vdate($emp['vacation_from'] ?? null) ?> — <?= $vdate($emp['vacation_to'] ?? null) ?></dd>
        <dt>Отпускные</dt><dd><?= Employees::formatMoney($emp['vacation_pay'] ?? null) ?></dd>
        <?php endif; ?>
        <?php if ($st === 'dismissed'): ?>
        <dt>Дата увольнения</dt><dd><?= $vdate($emp['dismissal_date'] ?? null) ?></dd>
        <?php endif; ?>
        <?php if ($showSalary): ?>
        <dt>Мин. по договору</dt><dd><?= Employees::formatMoney($emp['salary_tranche_1'] ?? null) ?></dd>
        <dt>Офиц. 1 транш</dt><dd><?= Employees::formatMoney($emp['salary_tranche_2'] ?? null) ?></dd>
        <dt>Премия (2–3 транш)</dt><dd><?= Employees::formatMoney($premium) ?></dd>
        <dt>Бонусы</dt><dd><?= Employees::formatMoney($emp['salary_extra'] ?? null) ?></dd>
        <?php
        $bonusBasis = Employees::formatBonusBasis($emp);
        if ($bonusBasis !== ''): ?>
        <dt>Основание бонусов</dt><dd><?= $v($bonusBasis) ?></dd>
        <?php endif; ?>
        <dt class="total-label">Сумма в ТОО</dt><dd class="total-value"><?= Employees::formatMoney($empTotal ?: null) ?></dd>
        <?php if ($emp['salary_card_bank'] ?? ''): ?>
        <dt>Зарплатная карта</dt><dd><?= $v($emp['salary_card_bank']) ?></dd>
        <?php endif; ?>
        <?php if ($emp['accountable_assets'] ?? ''): ?>
        <dt>Подотчётные ТМЦ</dt><dd><?= nl2br($v($emp['accountable_assets'])) ?></dd>
        <?php endif; ?>
        <?php if ($emp['advances_balance'] ?? ''): ?>
        <dt>Авансы</dt><dd><?= nl2br($v($emp['advances_balance'])) ?></dd>
        <?php endif; ?>
        <?php endif; ?>
        <?php if ($showContracts): ?>
        <dt>Трудовой договор</dt><dd><?= $v(trim(($emp['contract_number'] ?? '') . ' от ' . Employees::formatDate($emp['contract_date'] ?? null))) ?></dd>
        <dt>Приказ о приёме</dt><dd><?= $v(trim(($emp['hire_order_number'] ?? '') . ' от ' . Employees::formatDate($emp['hire_order_date'] ?? null))) ?></dd>
        <dt>Мат. ответственность</dt><dd><?= $v(trim(($emp['material_resp_number'] ?? '') . ' от ' . Employees::formatDate($emp['material_resp_date'] ?? null))) ?></dd>
        <dt>Неразглашение</dt><dd><?= $v(Employees::formatDate($emp['nda_date'] ?? null)) ?></dd>
        <?php if ($st === 'dismissed'): ?>
        <dt>Приказ об увольнении</dt><dd><?= $v(trim(($emp['dismissal_order_number'] ?? '') . ' от ' . Employees::formatDate($emp['dismissal_order_date'] ?? null))) ?></dd>
        <?php endif; ?>
        <?php endif; ?>
    </dl>
    <?php if (!empty($empDocMap)): ?>
    <div class="doc-links">
        <?php
        $labels = [
            'labor_contract' => 'Трудовой договор',
            'hire_application' => 'Заявление о приёме',
            'material_responsibility' => 'Мат. ответственность',
            'nda' => 'Неразглашение',
            'dismissal_application' => 'Заявление об увольнении',
            'dismissal_order' => 'Приказ об увольнении',
            'salary_bonus_doc' => 'Документ по бонусам',
        ];
        foreach ($labels as $type => $label):
            foreach ($empDocMap[$type] ?? [] as $d): ?>
            <a href="<?= Documents::url($d) ?>" target="_blank" class="doc-chip">📎 <?= htmlspecialchars($label) ?></a>
        <?php endforeach; endforeach;
        foreach ($empDocMap['additional_order'] ?? [] as $d): ?>
            <a href="<?= Documents::url($d) ?>" target="_blank" class="doc-chip">📎 <?= htmlspecialchars($d['label'] ?: 'Доп. документ') ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
