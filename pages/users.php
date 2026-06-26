<?php $title = 'Пользователи — ' . APP_NAME; ?>
<div class="page-header">
    <h1>Управление пользователями</h1>
</div>

<?php if (!empty($_GET['saved'])): ?>
    <div class="alert alert-success">Пользователь сохранён.</div>
<?php endif; ?>
<?php if (!empty($user_error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($user_error) ?></div>
<?php endif; ?>

<div class="users-grid">
    <div class="users-list">
        <h2>Список пользователей</h2>
        <div class="table-wrap users-table-wrap">
            <table class="data-table users-table">
                <thead>
                    <tr>
                        <th>Логин</th>
                        <th>Имя</th>
                        <th>Роль</th>
                        <th>Статус</th>
                        <th>Последний вход</th>
                        <th>Пароль</th>
                        <th class="users-th-actions">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users_list as $u): ?>
                    <tr class="users-row">
                        <td data-label="Логин"><span class="users-cell-value"><?= htmlspecialchars($u['username']) ?></span></td>
                        <td data-label="Имя"><span class="users-cell-value"><?= htmlspecialchars($u['full_name']) ?: '—' ?></span></td>
                        <td data-label="Роль"><span class="badge badge-<?= $u['role'] ?>"><?= Auth::roleLabel($u['role']) ?></span></td>
                        <td data-label="Статус"><?= $u['is_active'] ? '<span class="text-green">Активен</span>' : '<span class="text-red">Отключён</span>' ?></td>
                        <td data-label="Последний вход"><span class="users-cell-value"><?= $u['last_login'] ? date('d.m.Y H:i', strtotime($u['last_login'])) : '—' ?></span></td>
                        <td data-label="Пароль" class="users-td-password">
                            <?php if ($u['id'] === $user['id']): ?>
                                <a href="<?= APP_URL ?>/index.php?page=account" class="btn btn-sm btn-outline">Сменить</a>
                            <?php else: ?>
                                <form method="post" class="reset-pw-form" onsubmit="return confirm('Сбросить пароль пользователя <?= htmlspecialchars($u['username']) ?>?')">
                                    <input type="hidden" name="action" value="reset_user_password">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <input type="password" name="new_password" placeholder="Новый пароль" minlength="6" required class="reset-pw-input">
                                    <button type="submit" class="btn btn-sm btn-outline">Сбросить</button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td data-label="Действия" class="actions users-td-actions">
                            <?php if ($u['id'] !== $user['id']): ?>
                            <form method="post" class="users-delete-form" onsubmit="return confirm('Удалить пользователя?')">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger btn-block-mobile">Удалить</button>
                            </form>
                            <?php else: ?>
                                <span class="text-muted users-self-hint">Это вы</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="user-form-card">
        <h2>Добавить пользователя</h2>
        <form method="post">
            <input type="hidden" name="action" value="save_user">
            <div class="form-group">
                <label>Логин <span class="req">*</span></label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Пароль <span class="req">*</span></label>
                <input type="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label>Полное имя</label>
                <input type="text" name="full_name">
            </div>
            <div class="form-group">
                <label>Роль</label>
                <select name="role">
                    <?php foreach (Permissions::assignableRoles() as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Создать</button>
        </form>

        <div class="role-hint">
            <h3>Роли</h3>
            <p><strong>Администратор</strong> — полный доступ: сотрудники, документы, пользователи.</p>
            <p><strong>Директор</strong> — полный просмотр: личные данные, зарплата, образование, документы.</p>
            <p><strong>Юрист</strong> — удостоверение, исполнительное производство, все загруженные документы и справки. Без зарплаты, кредитов и личных данных.</p>
            <p><strong>Бухгалтер</strong> — зарплата, удостоверение, договоры и приказы, положения по бонусам, подотчётные ТМЦ и авансы. Без личных данных и справок.</p>
        </div>
    </div>
</div>
