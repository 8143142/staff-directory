<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($title ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=22">
</head>
<body<?= Auth::check() && Auth::isReadOnly() ? ' class="viewer-mode"' : '' ?>>
<?php if (Auth::check()): ?>
<?php $user = $user ?? Auth::user(); ?>
<header class="app-header">
    <div class="header-inner">
        <a href="<?= APP_URL ?>/index.php" class="logo"><?= APP_NAME ?></a>
        <button type="button" class="nav-toggle" id="navToggle" aria-label="Открыть меню" aria-expanded="false">☰</button>
        <div class="header-menu" id="headerMenu">
            <nav class="main-nav">
                <a href="<?= APP_URL ?>/index.php" class="<?= ($page ?? '') === 'directory' ? 'active' : '' ?>">Каталог</a>
                <?php if (Auth::isAdmin()): ?>
                    <a href="<?= APP_URL ?>/index.php?page=add">+ Добавить</a>
                    <a href="<?= APP_URL ?>/index.php?page=users" class="<?= ($page ?? '') === 'users' ? 'active' : '' ?>">Пользователи</a>
                <?php endif; ?>
            </nav>
            <div class="user-menu">
                <span class="user-name"><?= htmlspecialchars(($user['full_name'] ?? '') ?: ($user['username'] ?? '')) ?></span>
                <span class="user-role badge badge-<?= htmlspecialchars($user['role'] ?? '') ?>"><?= Auth::roleLabel($user['role'] ?? '') ?></span>
                <a href="<?= APP_URL ?>/index.php?page=account" class="btn btn-sm btn-outline">Пароль</a>
                <form method="post" class="logout-form">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="btn btn-sm btn-outline">Выйти</button>
                </form>
            </div>
        </div>
    </div>
</header>
<?php endif; ?>
<main class="app-main<?= Auth::check() && Auth::isReadOnly() ? ' viewer-main' : '' ?>">
