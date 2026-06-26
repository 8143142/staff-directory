<?php
$exportQs = http_build_query(array_filter([
    'page' => 'export',
    'type' => 'all',
    'search' => $search_params['search'] ?: null,
    'status' => $search_params['status'] ?: null,
    'department' => $search_params['department'] ?: null,
    'edu_university' => $search_params['edu_university'] ?: null,
    'edu_specialty' => $search_params['edu_specialty'] ?: null,
]));
$exportEduQs = http_build_query(array_filter([
    'page' => 'export',
    'type' => 'education',
    'edu_university' => $search_params['edu_university'] ?: null,
    'edu_specialty' => $search_params['edu_specialty'] ?: null,
    'search' => $search_params['search'] ?: null,
]));
?>
<div class="page-header">
    <h1>Каталог сотрудников</h1>
    <div class="header-actions">
        <a href="<?= APP_URL ?>/index.php?<?= $exportQs ?>" class="btn btn-outline">↓ Excel</a>
        <a href="<?= APP_URL ?>/index.php?<?= $exportEduQs ?>" class="btn btn-outline">↓ Excel (образование)</a>
        <?php if (Auth::isAdmin()): ?>
            <a href="<?= APP_URL ?>/index.php?page=add" class="btn btn-primary">+ Добавить</a>
        <?php endif; ?>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card"><span class="stat-num"><?= $stats['total'] ?? 0 ?></span><span class="stat-label">Всего</span></div>
    <div class="stat-card stat-active"><span class="stat-num"><?= $stats['active'] ?? 0 ?></span><span class="stat-label">Работают</span></div>
    <div class="stat-card stat-dismissed"><span class="stat-num"><?= $stats['dismissed'] ?? 0 ?></span><span class="stat-label">Уволены</span></div>
    <div class="stat-card stat-leave"><span class="stat-num"><?= ($stats['on_leave'] ?? 0) + ($stats['probation'] ?? 0) ?></span><span class="stat-label">Отпуск / испыт.</span></div>
</div>

<form class="filter-bar" method="get" id="filterForm">
    <div class="filter-search">
        <input type="text" name="search" value="<?= htmlspecialchars($search_params['search']) ?>"
               placeholder="Поиск по ФИО, должности, ВУЗу…" class="search-input">
    </div>
    <select name="status">
        <option value="">Все статусы</option>
        <?php foreach ($statuses as $key => $label): ?>
            <option value="<?= $key ?>" <?= $search_params['status'] === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <select name="department">
        <option value="">Все отделы</option>
        <?php foreach ($departments as $dept): ?>
            <option value="<?= htmlspecialchars($dept) ?>" <?= $search_params['department'] === $dept ? 'selected' : '' ?>><?= htmlspecialchars($dept) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="edu_university">
        <option value="">Все ВУЗы</option>
        <?php foreach ($universities as $u): ?>
            <option value="<?= htmlspecialchars($u) ?>" <?= $search_params['edu_university'] === $u ? 'selected' : '' ?>><?= htmlspecialchars($u) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="edu_specialty">
        <option value="">Все специальности</option>
        <?php foreach ($specialties as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $search_params['edu_specialty'] === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="orderby">
        <?php
        $sort_options = ['last_name'=>'По фамилии','hire_date'=>'По дате приёма','birth_date'=>'По дате рождения','department'=>'По отделу','edu_university'=>'По ВУЗу','status'=>'По статусу'];
        foreach ($sort_options as $val => $lbl): ?>
            <option value="<?= $val ?>" <?= $search_params['orderby'] === $val ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Найти</button>
    <a href="<?= APP_URL ?>/index.php" class="btn btn-outline">Сбросить</a>
</form>

<?php if (empty($result['items'])): ?>
    <div class="empty-state">
        <p>Сотрудники не найдены</p>
        <?php if (Auth::isAdmin()): ?>
            <a href="<?= APP_URL ?>/index.php?page=add" class="btn btn-primary">Добавить первого сотрудника</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="people-list">
        <?php foreach ($result['items'] as $emp): ?>
            <?php $avatar = Employees::avatarUrl($emp); ?>
            <a class="person-card" href="<?= APP_URL ?>/index.php?page=view&id=<?= $emp['id'] ?>">
                <div class="avatar avatar-lg avatar-clickable" <?php if ($avatar): ?>data-lightbox="<?= $avatar ?>" onclick="event.preventDefault();event.stopPropagation();"<?php endif; ?>>
                    <?php if ($avatar): ?><img class="avatar-img" src="<?= $avatar ?>" alt="">
                    <?php else: ?><span class="avatar-initials"><?= htmlspecialchars(Employees::initials($emp)) ?></span><?php endif; ?>
                </div>
                <div class="person-main">
                    <div class="person-top">
                        <div class="person-name"><?= htmlspecialchars(Employees::fullName($emp)) ?></div>
                        <span class="badge badge-<?= $emp['status'] ?>"><?= $statuses[$emp['status']] ?? $emp['status'] ?></span>
                    </div>
                    <div class="person-meta">
                        <?php if ($emp['employer_too'] ?? ''): ?>
                        <span class="meta-item"><?= htmlspecialchars($emp['employer_too']) ?></span>
                        <span class="dot">•</span>
                        <?php endif; ?>
                        <span class="meta-item"><?= htmlspecialchars($emp['position'] ?? '—') ?></span>
                        <span class="dot">•</span>
                        <span class="meta-item"><?= htmlspecialchars($emp['department'] ?? '—') ?></span>
                    </div>
                    <div class="person-sub">
                        <?php if ($emp['edu_university'] ?? ''): ?>
                            <span class="meta-item"><?= htmlspecialchars($emp['edu_university']) ?></span>
                            <span class="dot">•</span>
                        <?php endif; ?>
                        <span class="meta-item"><?= Employees::formatDate($emp['birth_date'] ?? null) !== '—' ? Employees::formatDate($emp['birth_date']) : '—' ?></span>
                        <?php if ($emp['salary_total'] ?? ''): ?>
                            <span class="dot">•</span>
                            <span class="meta-item"><?= Employees::formatMoney($emp['salary_total']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="person-actions">
                    <?php if (Auth::isAdmin()): ?>
                        <a class="btn btn-sm btn-outline" href="<?= APP_URL ?>/index.php?page=edit&id=<?= $emp['id'] ?>" onclick="event.stopPropagation();">Изменить</a>
                    <?php endif; ?>
                    <span class="chev">›</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($result['pages'] > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++):
            $params = array_filter([
                'search' => $search_params['search'] ?: null,
                'status' => $search_params['status'] ?: null,
                'department' => $search_params['department'] ?: null,
                'edu_university' => $search_params['edu_university'] ?: null,
                'edu_specialty' => $search_params['edu_specialty'] ?: null,
                'orderby' => $search_params['orderby'] !== 'last_name' ? $search_params['orderby'] : null,
                'p' => $i > 1 ? $i : null,
            ]);
            $url = APP_URL . '/index.php' . ($params ? '?' . http_build_query($params) : '');
        ?>
            <a href="<?= $url ?>" class="page-link <?= $i === $result['page'] ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <span class="page-info">Всего: <?= $result['total'] ?></span>
    </div>
    <?php endif; ?>
<?php endif; ?>
