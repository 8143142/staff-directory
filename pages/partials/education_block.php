<?php
/** @var int $idx */
/** @var array $edu */
$idx = (int)($idx ?? 0);
$edu = $edu ?? [];
$pfx = 'educations[' . $idx . ']';
$isFirst = $idx === 0;
?>
<article class="diploma-edu-block" data-edu-index="<?= $idx ?>">
    <?php if (!$isFirst): ?>
    <header class="diploma-edu-head">
        <h4 class="sub-heading">Диплом <?= $idx + 1 ?></h4>
        <button type="button" class="btn btn-sm btn-outline diploma-remove" title="Удалить">×</button>
    </header>
    <?php endif; ?>
    <div class="form-row">
        <div class="form-group"><label>ВУЗ</label>
            <input type="text" name="<?= $pfx ?>[edu_university]" class="edu-university" list="uni-list"
                   value="<?= htmlspecialchars($edu['edu_university'] ?? '') ?>"></div>
        <div class="form-group"><label>Специальность</label>
            <input type="text" name="<?= $pfx ?>[edu_specialty]" class="edu-specialty" list="spec-list"
                   value="<?= htmlspecialchars($edu['edu_specialty'] ?? '') ?>"></div>
        <div class="form-group"><label>Квалификация по диплому</label>
            <input type="text" name="<?= $pfx ?>[edu_qualification]" class="edu-qualification"
                   value="<?= htmlspecialchars($edu['edu_qualification'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>№ диплома</label>
            <input type="text" name="<?= $pfx ?>[diploma_number]" class="edu-diploma-number"
                   value="<?= htmlspecialchars($edu['diploma_number'] ?? '') ?>"></div>
        <div class="form-group"><label>Год поступления</label>
            <input type="number" name="<?= $pfx ?>[edu_start_year]" class="edu-start-year" min="1950" max="<?= date('Y') ?>"
                   value="<?= htmlspecialchars($edu['edu_start_year'] ?? '') ?>"></div>
        <div class="form-group"><label>Год окончания</label>
            <input type="number" name="<?= $pfx ?>[edu_end_year]" class="edu-end-year" min="1950" max="<?= date('Y') + 5 ?>"
                   value="<?= htmlspecialchars($edu['edu_end_year'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label>Скан диплома</label>
        <div class="doc-attachments-list"></div>
        <div class="upload-group additional-upload">
            <input type="file" class="file-input-hidden doc-diploma-input doc-file-input" name="doc_diploma[]"
                   id="file_diploma_<?= $idx ?>" accept="image/*,application/pdf,.pdf" data-ocr-kind="diploma" data-doc-label="Диплом">
            <div class="upload-buttons">
                <label for="file_diploma_<?= $idx ?>" class="btn btn-file btn-pick-file">📁 Файл</label>
                <label class="btn btn-camera">📷 Камера
                    <input type="file" accept="image/*" capture="environment" class="camera-input"
                           data-target="file_diploma_<?= $idx ?>" data-ocr-kind="diploma" hidden></label>
            </div>
        </div>
        <div class="hint">JPG, PNG, PDF — автозаполнение полей этого диплома</div>
    </div>
</article>
