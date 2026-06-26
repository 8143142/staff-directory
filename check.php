<?php
/**
 * Диагностика и миграция ТОО — откройте /check.php на сервере
 * Удалите файл после успешной настройки.
 */
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/employees.php';

$checks = [];
$migrateMsg = null;
$migrateOk = false;

// PHP
$checks[] = ['ok' => true, 'label' => 'PHP ' . PHP_VERSION];
$checks[] = ['ok' => extension_loaded('pdo'), 'label' => 'Расширение PDO'];
$checks[] = ['ok' => DB_MODE === 'mysql' ? extension_loaded('pdo_mysql') : extension_loaded('pdo_sqlite'), 'label' => 'Драйвер БД: ' . DB_MODE];

$db_ok = false;
$db_msg = '';
$pdo = null;
try {
    $pdo = DB::connect();
    $db_ok = true;
    $db_msg = 'Подключение к БД (' . DB_MODE . ') — OK';
} catch (Throwable $e) {
    $db_msg = $e->getMessage();
}
$checks[] = ['ok' => $db_ok, 'label' => $db_msg];

$tableOk = false;
$tableCnt = 0;
$indexOk = false;
$empFileOk = file_exists(__DIR__ . '/includes/employments.php');
$empFileNew = false;
if ($empFileOk) {
    $empFileNew = str_contains(file_get_contents(__DIR__ . '/includes/employments.php') ?: '', 'displayList');
}
$indexContent = is_readable(__DIR__ . '/index.php') ? (file_get_contents(__DIR__ . '/index.php') ?: '') : '';
$indexOk = str_contains($indexContent, 'employments_submitted') || str_contains(file_get_contents(__DIR__ . '/includes/employees.php') ?: '', 'employments_submitted');
$formOk = false;
if (is_readable(__DIR__ . '/pages/employee_form.php')) {
    $formOk = str_contains(file_get_contents(__DIR__ . '/pages/employee_form.php') ?: '', 'employments_submitted');
}

if ($db_ok) {
    try {
        if (isset($_GET['migrate']) && $_GET['migrate'] === '1') {
            Employments::ensureSchema();
            $migrateOk = true;
            $migrateMsg = 'Миграция выполнена: таблица employee_employments создана, старые данные перенесены.';
        }
        $pdo->query('SELECT 1 FROM employee_employments LIMIT 1');
        $tableOk = true;
        $tableCnt = (int)$pdo->query('SELECT COUNT(*) FROM employee_employments')->fetchColumn();
    } catch (Throwable $e) {
        if ($migrateOk) {
            $migrateMsg .= ' Проверка таблицы: ' . $e->getMessage();
        }
    }
}

$checks[] = ['ok' => $empFileOk && $empFileNew, 'label' => 'includes/employments.php (новая версия с ТОО)'];
$checks[] = ['ok' => $indexOk, 'label' => 'Сохранение ТОО подключено в employees.php'];
$checks[] = ['ok' => $formOk, 'label' => 'employee_form.php с блоком ТОО'];
$prodConfig = is_readable(__DIR__ . '/config.production.php');
$checks[] = ['ok' => DB_MODE === 'mysql', 'label' => 'Режим БД: mysql' . (DB_MODE === 'sqlite' ? ' — ОШИБКА! Залейте config.production.php' : '')];
$checks[] = ['ok' => $prodConfig || DB_MODE === 'mysql', 'label' => 'config.production.php на сервере' . ($prodConfig ? '' : ' — НЕТ!')];
$checks[] = ['ok' => $tableOk, 'label' => 'Таблица employee_employments' . ($tableOk ? " — OK (записей: {$tableCnt})" : ' — НЕТ!')];
$checks[] = ['ok' => is_writable(__DIR__ . '/uploads'), 'label' => 'Папка uploads доступна для записи'];

$all_ok = !in_array(false, array_column($checks, 'ok'), true);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Диагностика — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=14">
</head>
<body class="login-page">
<div class="login-box" style="max-width:560px">
    <h1>Диагностика ТОО</h1>
    <p class="hint" style="margin-bottom:1rem">Версия приложения: <strong><?= defined('APP_BUILD') ? APP_BUILD : 'старая' ?></strong>
    <?php if (defined('APP_BUILD') && APP_BUILD === '20250626-too'): ?> — актуальная<?php else: ?> — <span style="color:#dc2626">залейте config.php с сервера</span><?php endif; ?></p>

    <?php if ($migrateMsg): ?>
        <div class="alert <?= $tableOk ? 'alert-success' : 'alert-error' ?>"><?= htmlspecialchars($migrateMsg) ?></div>
    <?php endif; ?>

    <?php foreach ($checks as $c): ?>
        <div class="alert <?= $c['ok'] ? 'alert-success' : 'alert-error' ?>" style="margin-bottom:.5rem">
            <?= $c['ok'] ? '✓' : '✗' ?> <?= htmlspecialchars($c['label']) ?>
        </div>
    <?php endforeach; ?>

    <?php if ($db_ok && !$tableOk): ?>
        <p style="margin-top:1rem">
            <a href="?migrate=1" class="btn btn-primary btn-block">Создать таблицу employee_employments</a>
        </p>
        <p class="hint">Или выполните файл <strong>sql/employments.sql</strong> в phpMyAdmin.</p>
    <?php elseif ($all_ok): ?>
        <p class="alert alert-success" style="margin-top:1rem">Всё готово. Сохранение ТОО должно работать.</p>
        <p><a href="<?= APP_URL ?>/index.php" class="btn btn-outline btn-block">Перейти в каталог</a></p>
    <?php else: ?>
        <div style="margin-top:1rem;font-size:.9rem;color:#64748b">
            <p><strong>Что залить через FileZilla в /var/www/staff-directory/:</strong></p>
            <ol style="padding-left:1.2rem;line-height:1.7">
                <li><code>config.php</code> и <strong><code>config.production.php</code></strong> ← обязательно!</li>
                <li><code>index.php</code></li>
                <li><code>check.php</code></li>
                <li><code>includes/employments.php</code></li>
                <li><code>includes/employees.php</code></li>
                <li><code>includes/migrate.php</code></li>
                <li><code>includes/documents.php</code></li>
                <li><code>pages/employee_form.php</code> и <code>pages/view.php</code></li>
                <li><code>pages/partials/</code> (вся папка)</li>
                <li><code>assets/js/app.js</code> и <code>assets/css/style.css</code></li>
            </ol>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
