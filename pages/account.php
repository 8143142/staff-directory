<?php $title = 'Смена пароля — ' . APP_NAME; ?>
<div class="page-header">
    <h1>Смена пароля</h1>
    <a href="<?= APP_URL ?>/index.php" class="btn btn-outline">← Назад</a>
</div>

<?php if (!empty($password_success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($password_success) ?></div>
<?php endif; ?>
<?php if (!empty($password_error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($password_error) ?></div>
<?php endif; ?>

<div class="account-grid">
    <div class="user-form-card account-card">
        <h2>Ваш аккаунт</h2>
        <p class="account-meta">
            <strong><?= htmlspecialchars(($user['full_name'] ?? '') ?: ($user['username'] ?? '')) ?></strong>
            <span class="badge badge-<?= htmlspecialchars($user['role'] ?? '') ?>"><?= Auth::roleLabel($user['role'] ?? '') ?></span>
        </p>
        <p class="hint">Логин: <code><?= htmlspecialchars($user['username'] ?? '') ?></code></p>

        <form method="post" class="account-form">
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label>Текущий пароль <span class="req">*</span></label>
                <input type="password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="form-group">
                <label>Новый пароль <span class="req">*</span></label>
                <input type="password" name="new_password" required minlength="6" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label>Подтверждение <span class="req">*</span></label>
                <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary">Сохранить пароль</button>
        </form>
    </div>
</div>
