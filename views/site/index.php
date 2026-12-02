<?php $currentUser = app()->auth::user(); ?>
<h2>Отдел кадров</h2>
<div class="card">
    <p>Здравствуйте, <?= htmlspecialchars($currentUser->name) ?>!</p>
    <?php if ($currentUser->hasRole('guest')): ?>
        <p>Ваша учётная запись зарегистрирована. Для доступа к кадровым карточкам администратор должен назначить вам роль сотрудника отдела кадров.</p>
    <?php else: ?>
        <div class="btn-group">
            <a href="<?= app()->route->getUrl('/employees') ?>" class="btn btn-primary">Сотрудники</a>
            <a href="<?= app()->route->getUrl('/departments') ?>" class="btn btn-primary">Подразделения</a>
            <?php if ($currentUser->hasRole('admin')): ?>
                <a href="<?= app()->route->getUrl('/users') ?>" class="btn btn-primary">Пользователи</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
