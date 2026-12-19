<h2>Сотрудники</h2>
<div class="btn-group">
    <a href="<?= app()->route->getUrl('/employees/create') ?>" class="btn btn-success">Добавить сотрудника</a>
    <a href="<?= app()->route->getUrl('/employees/average') ?>" class="btn btn-secondary">Средний возраст</a>
    <?php if (app()->auth::user()->hasRole('admin')): ?>
        <a href="<?= app()->route->getUrl('/employees/export') ?>" class="btn btn-info">Экспорт в CSV</a>
    <?php endif; ?>
</div>
<form method="get" class="filter-form" action="<?= app()->route->getUrl('/employees') ?>">
    <input type="search" name="q" maxlength="120" placeholder="ФИО или должность" aria-label="ФИО или должность"
           value="<?= htmlspecialchars($search) ?>" class="form-control">
    <select name="department_id" aria-label="Подразделение" class="form-control">
        <option value="">Все подразделения</option>
        <?php foreach ($departments as $dept): ?>
            <option value="<?= (int) $dept->id ?>" <?= $departmentId == $dept->id ? 'selected' : '' ?>>
                <?= htmlspecialchars($dept->name) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="type" aria-label="Состав" class="form-control">
        <option value="">Любой состав</option>
        <?php foreach (\Model\Department::TYPES as $key => $label): ?>
            <option value="<?= $key ?>" <?= $type === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <label><input type="checkbox" name="group" value="department" <?= $grouped ? 'checked' : '' ?>> По подразделениям</label>
    <button class="btn btn-primary" type="submit">Найти</button>
    <a href="<?= app()->route->getUrl('/employees') ?>" class="btn btn-secondary">Сбросить</a>
</form>
<?php if ($groups === []): ?>
    <p>Сотрудники по заданным условиям не найдены.</p>
<?php endif; ?>
<?php foreach ($groups as $group): ?>
    <?php if ($group['title'] !== ''): ?><h3><?= htmlspecialchars($group['title']) ?></h3><?php endif; ?>
    <?php if ($group['employees']->isEmpty()): ?>
        <p>Сотрудники по заданным условиям не найдены.</p>
        <?php continue; ?>
    <?php endif; ?>
    <div class="table-responsive">
    <table class="table">
        <thead><tr><th>ФИО</th><th>Дата рождения</th><th>Должность</th><th>Подразделение</th><th>Статус</th><th>Действия</th></tr></thead>
        <tbody>
        <?php foreach ($group['employees'] as $employee): ?>
            <tr>
                <td>
                    <?php if ($employee->photo_exists): ?>
                        <img src="<?= app()->route->getUrl('/employees/photo?id=' . (int) $employee->id) ?>"
                             width="40" height="40" class="employee-thumb" alt="" loading="lazy">
                    <?php endif; ?>
                    <?= htmlspecialchars($employee->full_name) ?>
                </td>
                <td><?= date('d.m.Y', strtotime($employee->birth_date)) ?></td>
                <td><?= htmlspecialchars($employee->position) ?></td>
                <td><?= htmlspecialchars($employee->department?->name ?? 'Без подразделения') ?></td>
                <td><?= htmlspecialchars($employee->current_status ?? 'Работает') ?></td>
                <td>
                    <a href="<?= app()->route->getUrl('/employees/edit?id=' . (int) $employee->id) ?>" class="btn btn-warning btn-sm">Изменить</a>
                    <?php if ($employee->current_status !== 'Уволен'): ?>
                        <a href="<?= app()->route->getUrl('/employees/transfer?id=' . (int) $employee->id) ?>" class="btn btn-info btn-sm">Перевести</a>
                    <?php endif; ?>
                    <a href="<?= app()->route->getUrl('/employees/history?id=' . (int) $employee->id) ?>" class="btn btn-secondary btn-sm">История</a>
                    <form action="<?= app()->route->getUrl('/employees/destroy') ?>" method="post" class="inline-form"
                          onsubmit="return confirm('Удалить карточку сотрудника?')">
                        <input type="hidden" name="csrf_token" value="<?= app()->auth::generateCSRF() ?>">
                        <input type="hidden" name="id" value="<?= (int) $employee->id ?>">
                        <button class="btn btn-danger btn-sm" type="submit">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endforeach; ?>
