<?php $title = 'Вход — ' . APP_NAME; ?>
<div class="login-page">
    <div class="login-box">
        <h1><?= APP_NAME ?></h1>
        <p class="login-subtitle">Войдите в систему</p>
        <?php if (!empty($login_error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($login_error) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label>Логин</label>
                <input type="text" name="username" required autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Войти</button>
        </form>
    </div>
</div>
