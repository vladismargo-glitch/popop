<?php
$currentUserId = app()->auth::user()->getId();
$roles = [
    'admin' => 'Администратор',
    'hr' => 'HR-специалист',
    'guest' => 'Гость',
];
?>
<h2>Управление пользователями</h2>

<a href="<?= app()->route->getUrl('/users/create') ?>" class="btn btn-success">Добавить пользователя</a>

<?php if (isset($message)): ?>
    <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<table class="table">
    <thead>
    <th>Имя</th>
    <th>Логин</th>
    <th>Роль</th>
    <th>Карточка сотрудника</th>
    <th>Назначить роль</th>
    <th>Действия</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $user): ?>
        <?php
        $canManage = !$user->hasRole('admin') && (int) $user->id !== $currentUserId;
        $isHr = $user->hasRole('hr');
        ?>
        <tr>
            <td><?= htmlspecialchars($user->name) ?></td>
            <td><?= htmlspecialchars($user->login) ?></td>
            <td><?= htmlspecialchars($roles[$user->role] ?? $user->role) ?></td>
            <td>
                <?= htmlspecialchars($user->employee?->full_name ?? 'Без карточки') ?>
                <a class="btn btn-secondary btn-sm" href="<?= app()->route->getUrl('/users/employee?id=' . (int) $user->id) ?>">Изменить связь</a>
            </td>
            <td>
                <?php if ($canManage): ?>
                    <form action="<?= app()->route->getUrl('/users/set-role') ?>" method="post" style="display: inline-block;">
                        <input type="hidden" name="csrf_token" value="<?= app()->auth::generateCSRF() ?>">
                        <input type="hidden" name="id" value="<?= $user->id ?>">
                        <input type="hidden" name="role" value="<?= $isHr ? 'guest' : 'hr' ?>">
                        <button type="submit" class="btn <?= $isHr ? 'btn-warning' : 'btn-info' ?> btn-sm">
                            <?= $isHr ? 'Снять HR' : 'Назначить HR' ?>
                        </button>
                    </form>
                <?php else: ?>
                    <span class="text-muted">—</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($canManage): ?>
                    <form action="<?= app()->route->getUrl('/users/destroy') ?>" method="post" style="display: inline-block;">
                        <input type="hidden" name="csrf_token" value="<?= app()->auth::generateCSRF() ?>">
                        <input type="hidden" name="id" value="<?= $user->id ?>">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Удалить пользователя?')">Удалить</button>
                    </form>
                <?php else: ?>
                    <span class="text-muted">Нельзя удалить</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div style="margin-top: 15px;">
    <a href="<?= app()->route->getUrl('/') ?>" class="btn btn-secondary">На главную</a>
</div>
