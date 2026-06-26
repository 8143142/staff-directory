<?php
$title = APP_NAME;
if (!isset($employee)) {
    $employee = null;
}
$selected_id = (int)($_GET['id'] ?? 0);
if (!$selected_id && !empty($result['items'])) {
    $selected_id = (int)$result['items'][0]['id'];
}
if (empty($employee) && $selected_id) {
    $employee = Employees::get($selected_id);
}
if (!isset($documents)) {
    $documents = ($employee ?? null) ? Documents::forEmployee((int)$employee['id']) : [];
}

function viewerUrl(array $overrides = []): string {
    global $search_params, $selected_id;
    $status = array_key_exists('status', $overrides) ? $overrides['status'] : ($search_params['status'] ?? '');
    $params = array_filter([
        'search'         => ($overrides['search'] ?? $search_params['search'] ?? '') ?: null,
        'status'         => $status !== '' ? $status : null,
        'department'     => ($overrides['department'] ?? $search_params['department'] ?? '') ?: null,
        'edu_university' => ($overrides['edu_university'] ?? $search_params['edu_university'] ?? '') ?: null,
        'edu_specialty'  => ($overrides['edu_specialty'] ?? $search_params['edu_specialty'] ?? '') ?: null,
        'orderby'        => ($search_params['orderby'] ?? 'last_name') !== 'last_name' ? $search_params['orderby'] : null,
        'id'             => $overrides['id'] ?? ($selected_id ?: null),
        'p'              => ($overrides['p'] ?? $search_params['page'] ?? 1) > 1 ? (int)($overrides['p'] ?? $search_params['page']) : null,
    ], fn($v) => $v !== null && $v !== '');
    $q = http_build_query($params);
    return APP_URL . '/index.php' . ($q ? '?' . $q : '');
}

$exportQs = http_build_query(array_filter([
    'page' => 'export', 'type' => 'all',
    'search' => $search_params['search'] ?: null,
    'status' => $search_params['status'] ?: null,
    'department' => $search_params['department'] ?: null,
    'edu_university' => $search_params['edu_university'] ?: null,
    'edu_specialty' => $search_params['edu_specialty'] ?: null,
]));

$status_tabs = [
    ''           => ['label' => 'Все', 'count' => $stats['total'] ?? 0],
    'active'     => ['label' => 'Работают', 'count' => $stats['active'] ?? 0],
    'on_leave'   => ['label' => 'В отпуске', 'count' => $stats['on_leave'] ?? 0],
    'probation'  => ['label' => 'Испытание', 'count' => $stats['probation'] ?? 0],
    'dismissed'  => ['label' => 'Уволены', 'count' => $stats['dismissed'] ?? 0],
];
?>
<div class="viewer-shell">
    <div class="viewer-toolbar">
        <nav class="viewer-tabs" aria-label="Фильтр по статусу">
            <?php foreach ($status_tabs as $key => $tab): ?>
                <a href="<?= viewerUrl(['status' => $key, 'id' => null, 'p' => 1]) ?>"
                   class="viewer-tab <?= ($search_params['status'] ?? '') === (string)$key ? 'is-active' : '' ?>">
                    <?= htmlspecialchars($tab['label']) ?>
                    <span class="viewer-tab-count"><?= (int)$tab['count'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="viewer-toolbar-actions">
            <form class="viewer-search" method="get" action="<?= APP_URL ?>/index.php">
                <?php if ($search_params['status']): ?>
                    <input type="hidden" name="status" value="<?= htmlspecialchars($search_params['status']) ?>">
                <?php endif; ?>
                <?php if ($search_params['department']): ?>
                    <input type="hidden" name="department" value="<?= htmlspecialchars($search_params['department']) ?>">
                <?php endif; ?>
                <input type="search" name="search" value="<?= htmlspecialchars($search_params['search']) ?>"
                       placeholder="Поиск по ФИО, должности…" class="viewer-search-input">
            </form>
            <details class="viewer-filters">
                <summary>Фильтры</summary>
                <form method="get" class="viewer-filters-form">
                    <?php if ($search_params['status']): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($search_params['status']) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="search" value="<?= htmlspecialchars($search_params['search']) ?>">
                    <label>Отдел
                        <select name="department" onchange="this.form.submit()">
                            <option value="">Все</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= htmlspecialchars($dept) ?>" <?= $search_params['department'] === $dept ? 'selected' : '' ?>><?= htmlspecialchars($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <?php if (!Permissions::isAccountant() && !Permissions::isLawyer()): ?>
                    <label>ВУЗ
                        <select name="edu_university" onchange="this.form.submit()">
                            <option value="">Все</option>
                            <?php foreach ($universities as $u): ?>
                                <option value="<?= htmlspecialchars($u) ?>" <?= $search_params['edu_university'] === $u ? 'selected' : '' ?>><?= htmlspecialchars($u) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <?php endif; ?>
                    <a href="<?= APP_URL ?>/index.php" class="btn btn-sm btn-outline">Сбросить</a>
                </form>
            </details>
            <a href="<?= APP_URL ?>/index.php?<?= $exportQs ?>" class="btn btn-sm btn-outline viewer-export">↓ Excel</a>
        </div>
    </div>

    <div class="viewer-layout" id="viewerLayout">
        <aside class="viewer-sidebar" id="viewerSidebar">
            <?php if (empty($result['items'])): ?>
                <div class="viewer-empty-list">
                    <p>Сотрудники не найдены</p>
                </div>
            <?php else: ?>
                <div class="viewer-list">
                    <?php foreach ($result['items'] as $emp):
                        $av = Employees::avatarUrl($emp);
                        $isActive = (int)$emp['id'] === $selected_id;
                    ?>
                    <a href="<?= viewerUrl(['id' => (int)$emp['id']]) ?>"
                       class="viewer-list-item <?= $isActive ? 'is-active' : '' ?>">
                        <div class="viewer-list-avatar">
                            <?php if ($av): ?>
                                <img src="<?= $av ?>" alt="">
                            <?php else: ?>
                                <span><?= htmlspecialchars(Employees::initials($emp)) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="viewer-list-body">
                            <div class="viewer-list-name"><?= htmlspecialchars(Employees::fullName($emp)) ?></div>
                            <div class="viewer-list-meta">
                                <?= htmlspecialchars($emp['position'] ?: '—') ?>
                                <?php if ($emp['department']): ?>
                                    <span class="viewer-list-dot">·</span>
                                    <?= htmlspecialchars($emp['department']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php if ($result['pages'] > 1): ?>
                <div class="viewer-pagination">
                    <?php for ($i = 1; $i <= min($result['pages'], 10); $i++): ?>
                        <a href="<?= viewerUrl(['p' => $i, 'id' => $selected_id]) ?>"
                           class="viewer-page <?= $i === $result['page'] ? 'is-active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </aside>

        <section class="viewer-panel" id="viewerPanel">
            <?php if ($employee): ?>
                <?php include __DIR__ . '/partials/viewer_detail.php'; ?>
            <?php else: ?>
                <div class="viewer-panel-empty">
                    <p>Выберите сотрудника из списка</p>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
