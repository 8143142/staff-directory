<?php
/** @var int $idx */
/** @var array $emp */
/** @var array $statuses */
/** @var array $departments */
/** @var array $tooList */
$emp = $emp ?? [];
$idx = (int)($idx ?? 0);
$empId = (int)($emp['id'] ?? 0);
$pfx = 'employments[' . $idx . ']';
$filePfx = 'emp_' . $idx . '_';
$docMap = [];
foreach ($emp['documents'] ?? [] as $d) {
    $docMap[$d['doc_type']][] = $d;
}
$st = trim((string)($emp['status'] ?? 'active'));
$premium = $emp['salary_premium'] ?? Employees::salaryPremiumAmount($emp);

if (!function_exists('empDocUpload')) {
function empDocUpload(string $inputName, string $inputId, string $scanLabel, string $docLabel, array $existing = [], ?string $ocrKind = null): void {
    echo '<div class="form-group doc-upload-field">';
    echo '<label>' . htmlspecialchars($scanLabel) . '</label>';
    echo '<div class="doc-attachments-list">';
    foreach ($existing as $d) {
        echo '<div class="doc-existing diploma-existing">';
        echo '<span class="diploma-existing-label">' . htmlspecialchars($docLabel) . '</span>';
        echo '<a href="' . Documents::url($d) . '" target="_blank">' . htmlspecialchars($d['original_name'] ?: 'файл') . '</a>';
        echo '<button type="submit" form="delDoc' . (int)$d['id'] . '" class="btn btn-sm btn-danger">×</button></div>';
    }
    echo '</div>';
    $ocr = $ocrKind ? ' data-ocr-kind="' . htmlspecialchars($ocrKind) . '"' : '';
    echo '<div class="upload-group">';
    echo '<input type="file" class="file-input-hidden doc-file-input" name="' . htmlspecialchars($inputName) . '" id="' . htmlspecialchars($inputId) . '" accept="image/*,application/pdf,.pdf" data-doc-label="' . htmlspecialchars($docLabel) . '"' . $ocr . '>';
    echo '<div class="upload-buttons">';
    echo '<label for="' . htmlspecialchars($inputId) . '" class="btn btn-file btn-pick-file">📁 Файл</label>';
    echo '<label class="btn btn-camera">📷 Камера<input type="file" accept="image/*" capture="environment" class="camera-input" data-target="' . htmlspecialchars($inputId) . '"' . $ocr . ' hidden></label>';
    echo '</div></div></div>';
}
}
?>
<article class="employment-card" data-emp-index="<?= $idx ?>">
    <header class="employment-card-head">
        <h3 class="employment-card-title"><?= htmlspecialchars($emp['employer_too'] ?? '') ?: 'Новое ТОО' ?></h3>
        <span class="badge badge-<?= htmlspecialchars($st) ?> employment-status-badge"><?= htmlspecialchars($statuses[$st] ?? $st) ?></span>
        <button type="button" class="btn btn-sm btn-outline employment-remove" title="Удалить запись">×</button>
    </header>
    <input type="hidden" name="<?= $pfx ?>[id]" value="<?= $empId ?>">

    <div class="form-row">
        <div class="form-group form-group-wide"><label>ТОО <span class="req">*</span></label>
            <input type="text" name="<?= $pfx ?>[employer_too]" class="employment-too-input" list="too-list" required
                   value="<?= htmlspecialchars($emp['employer_too'] ?? '') ?>" placeholder="Название ТОО"></div>
        <div class="form-group"><label>Статус</label>
            <select name="<?= $pfx ?>[status]" class="employment-status-select">
            <?php foreach ($statuses as $k => $v): ?>
                <option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
            </select></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Должность</label>
            <input type="text" name="<?= $pfx ?>[position]" value="<?= htmlspecialchars($emp['position'] ?? '') ?>"></div>
        <div class="form-group"><label>Отдел</label>
            <input type="text" name="<?= $pfx ?>[department]" list="dept-list" value="<?= htmlspecialchars($emp['department'] ?? '') ?>"></div>
        <div class="form-group"><label>График работы</label>
            <input type="text" name="<?= $pfx ?>[work_schedule]" value="<?= htmlspecialchars($emp['work_schedule'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Дата приёма</label>
            <input type="date" name="<?= $pfx ?>[hire_date]" value="<?= htmlspecialchars($emp['hire_date'] ?? '') ?>"></div>
        <div class="form-group employment-dismissal-only"><label>Дата увольнения</label>
            <input type="date" name="<?= $pfx ?>[dismissal_date]" value="<?= htmlspecialchars($emp['dismissal_date'] ?? '') ?>"></div>
    </div>
    <div class="employment-vacation-only">
        <div class="form-row">
            <div class="form-group"><label>Отпуск с</label>
                <input type="date" name="<?= $pfx ?>[vacation_from]" value="<?= htmlspecialchars($emp['vacation_from'] ?? '') ?>"></div>
            <div class="form-group"><label>Отпуск по</label>
                <input type="date" name="<?= $pfx ?>[vacation_to]" value="<?= htmlspecialchars($emp['vacation_to'] ?? '') ?>"></div>
            <div class="form-group"><label>Отпускные (₸)</label>
                <input type="number" step="0.01" name="<?= $pfx ?>[vacation_pay]" value="<?= htmlspecialchars($emp['vacation_pay'] ?? '') ?>"></div>
        </div>
    </div>

    <h4 class="sub-heading">Зарплата в этом ТОО</h4>
    <div class="form-row salary-row employment-salary-row">
        <div class="form-group"><label>Мин. по договору (₸)</label>
            <input type="number" step="0.01" name="<?= $pfx ?>[salary_tranche_1]" class="emp-salary-1" value="<?= htmlspecialchars($emp['salary_tranche_1'] ?? '') ?>">
            <div class="hint">Не входит в сумму — только для справки</div></div>
        <div class="form-group"><label>Офиц. 1 транш (₸)</label>
            <input type="number" step="0.01" name="<?= $pfx ?>[salary_tranche_2]" class="emp-salary-2" value="<?= htmlspecialchars($emp['salary_tranche_2'] ?? '') ?>"></div>
        <div class="form-group"><label>Премия 2–3 транш (₸)</label>
            <input type="number" step="0.01" name="<?= $pfx ?>[salary_premium]" class="emp-salary-premium" value="<?= $premium !== null ? htmlspecialchars((string)$premium) : '' ?>"></div>
    </div>
    <div class="form-row salary-row">
        <div class="form-group"><label>Бонусы (₸)</label>
            <input type="number" step="0.01" name="<?= $pfx ?>[salary_extra]" class="emp-salary-extra" value="<?= htmlspecialchars($emp['salary_extra'] ?? '') ?>"></div>
        <div class="form-group"><label>Основание бонусов</label>
            <select name="<?= $pfx ?>[salary_bonus_doc_type]" class="bonus-doc-type-select">
                <option value="">—</option>
                <?php foreach (Employees::bonusDocTypeOptions() as $k => $v): ?>
                    <option value="<?= $k ?>" <?= ($emp['salary_bonus_doc_type'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-group bonus-other-note"<?= ($emp['salary_bonus_doc_type'] ?? '') === 'other' ? '' : ' style="display:none"' ?>>
            <label>Уточнение (другое)</label>
            <input type="text" name="<?= $pfx ?>[salary_bonus_orders]" value="<?= htmlspecialchars($emp['salary_bonus_orders'] ?? '') ?>" placeholder="Опишите основание"></div>
    </div>
    <div class="form-row">
        <div class="form-group form-group-wide">
            <?php empDocUpload(
                $filePfx . 'bonus_doc',
                $filePfx . 'bonus_doc',
                'Документ по бонусам',
                'Документ по бонусам',
                $docMap['salary_bonus_doc'] ?? []
            ); ?>
        </div>
        <div class="form-group"><label>Сумма (₸)</label>
            <input type="text" readonly class="salary-total emp-salary-total" value="<?= htmlspecialchars($emp['salary_total'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Зарплатная карта (банк)</label>
            <input type="text" name="<?= $pfx ?>[salary_card_bank]" value="<?= htmlspecialchars($emp['salary_card_bank'] ?? '') ?>"></div>
        <div class="form-group"><label>Подотчётные ТМЦ</label>
            <textarea name="<?= $pfx ?>[accountable_assets]" rows="2"><?= htmlspecialchars($emp['accountable_assets'] ?? '') ?></textarea></div>
        <div class="form-group"><label>Авансы</label>
            <textarea name="<?= $pfx ?>[advances_balance]" rows="2"><?= htmlspecialchars($emp['advances_balance'] ?? '') ?></textarea></div>
    </div>

    <h4 class="sub-heading">Договоры и приказы</h4>
    <div class="form-row">
        <div class="form-group"><label>Трудовой договор №</label>
            <input type="text" name="<?= $pfx ?>[contract_number]" value="<?= htmlspecialchars($emp['contract_number'] ?? '') ?>"></div>
        <div class="form-group"><label>от</label>
            <input type="date" name="<?= $pfx ?>[contract_date]" value="<?= htmlspecialchars($emp['contract_date'] ?? '') ?>"></div>
    </div>
    <?php empDocUpload($filePfx . 'labor_contract', $filePfx . 'labor_contract', 'Скан трудового договора', 'Трудовой договор', $docMap['labor_contract'] ?? [], 'labor_contract'); ?>

    <div class="form-row">
        <div class="form-group"><label>Мат. ответственность №</label>
            <input type="text" name="<?= $pfx ?>[material_resp_number]" value="<?= htmlspecialchars($emp['material_resp_number'] ?? '') ?>"></div>
        <div class="form-group"><label>от</label>
            <input type="date" name="<?= $pfx ?>[material_resp_date]" value="<?= htmlspecialchars($emp['material_resp_date'] ?? '') ?>"></div>
    </div>
    <?php empDocUpload($filePfx . 'material', $filePfx . 'material', 'Скан мат. ответственности', 'Мат. ответственность', $docMap['material_responsibility'] ?? [], 'material_responsibility'); ?>

    <div class="form-row">
        <div class="form-group form-group-wide"><label>Неразглашение — дата</label>
            <input type="date" name="<?= $pfx ?>[nda_date]" value="<?= htmlspecialchars($emp['nda_date'] ?? '') ?>"></div>
    </div>
    <?php empDocUpload($filePfx . 'nda', $filePfx . 'nda', 'Скан неразглашения', 'Неразглашение', $docMap['nda'] ?? [], 'nda'); ?>

    <div class="form-row">
        <div class="form-group"><label>Приказ о приёме №</label>
            <input type="text" name="<?= $pfx ?>[hire_order_number]" value="<?= htmlspecialchars($emp['hire_order_number'] ?? '') ?>"></div>
        <div class="form-group"><label>от</label>
            <input type="date" name="<?= $pfx ?>[hire_order_date]" value="<?= htmlspecialchars($emp['hire_order_date'] ?? '') ?>"></div>
    </div>
    <?php empDocUpload($filePfx . 'hire_app', $filePfx . 'hire_app', 'Заявление о приёме', 'Заявление о приёме', $docMap['hire_application'] ?? [], 'hire_application'); ?>

    <div class="employment-dismissal-only">
        <div class="form-row">
            <div class="form-group"><label>Приказ об увольнении №</label>
                <input type="text" name="<?= $pfx ?>[dismissal_order_number]" value="<?= htmlspecialchars($emp['dismissal_order_number'] ?? '') ?>"></div>
            <div class="form-group"><label>от</label>
                <input type="date" name="<?= $pfx ?>[dismissal_order_date]" value="<?= htmlspecialchars($emp['dismissal_order_date'] ?? '') ?>"></div>
        </div>
        <?php empDocUpload($filePfx . 'dismissal_app', $filePfx . 'dismissal_app', 'Заявление об увольнении', 'Заявление об увольнении', $docMap['dismissal_application'] ?? [], 'dismissal_application'); ?>
        <?php empDocUpload($filePfx . 'dismissal_order', $filePfx . 'dismissal_order', 'Приказ об увольнении', 'Приказ об увольнении', $docMap['dismissal_order'] ?? [], 'dismissal_order'); ?>
    </div>

    <h4 class="sub-heading">Доп. приказы</h4>
    <div class="employment-additional-docs" data-emp-idx="<?= $idx ?>">
        <?php foreach ($docMap['additional_order'] ?? [] as $di => $d): ?>
        <div class="form-row additional-doc-row">
            <div class="form-group"><label>Название</label>
                <input type="text" name="emp_additional_label[<?= $idx ?>][]" value="<?= htmlspecialchars($d['label'] ?? '') ?>"></div>
            <div class="form-group"><label>Файл</label>
                <div class="doc-upload-field">
                    <div class="doc-attachments-list"></div>
                    <div class="upload-group">
                        <input type="file" class="file-input-hidden doc-file-input" name="emp_<?= $idx ?>_additional[]" accept="image/*,application/pdf,.pdf" data-doc-label="Доп. документ">
                        <div class="upload-buttons">
                            <label class="btn btn-file btn-pick-file">📁 Файл</label>
                            <label class="btn btn-camera">📷 Камера<input type="file" accept="image/*" capture="environment" class="camera-input" hidden></label>
                        </div>
                    </div>
                </div></div>
        </div>
        <?php endforeach; ?>
        <div class="form-row additional-doc-row">
            <div class="form-group"><label>Название</label>
                <input type="text" name="emp_additional_label[<?= $idx ?>][]" placeholder="Доплата, перевод..."></div>
            <div class="form-group"><label>Файл</label>
                <div class="doc-upload-field">
                    <div class="doc-attachments-list"></div>
                    <div class="upload-group">
                        <input type="file" class="file-input-hidden doc-file-input" name="emp_<?= $idx ?>_additional[]" accept="image/*,application/pdf,.pdf" data-doc-label="Доп. документ">
                        <div class="upload-buttons">
                            <label class="btn btn-file btn-pick-file">📁 Файл</label>
                            <label class="btn btn-camera">📷 Камера<input type="file" accept="image/*" capture="environment" class="camera-input" hidden></label>
                        </div>
                    </div>
                </div></div>
        </div>
    </div>
    <button type="button" class="btn btn-add btn-add-emp-doc" data-emp-idx="<?= $idx ?>">+ Документ к этому ТОО</button>
</article>
