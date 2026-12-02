<h2>Карточка сотрудника для аккаунта</h2>
<p><?= htmlspecialchars($user->login) ?></p>
<?php if ($message !== null): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>
<form method="post" action="<?= app()->route->getUrl('/users/employee') ?>" class="card">
    <input type="hidden" name="csrf_token" value="<?= app()->auth::generateCSRF() ?>">
    <input type="hidden" name="id" value="<?= (int) $user->id ?>">
    <label class="form-group">
        <span class="form-label">Сотрудник</span>
        <select name="employee_id" class="form-control">
            <option value="">Без карточки</option>
            <?php foreach ($employees as $employee): ?>
                <option value="<?= (int) $employee->id ?>" <?= $user->employee_id == $employee->id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($employee->full_name) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <div class="btn-group">
        <button class="btn btn-success" type="submit">Сохранить</button>
        <a class="btn btn-secondary" href="<?= app()->route->getUrl('/users') ?>">Отмена</a>
    </div>
</form>
