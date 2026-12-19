<?php
$editing = $employee->exists;
$fields = [
    'last_name' => ['Фамилия', 'text', 80],
    'first_name' => ['Имя', 'text', 80],
    'patronymic' => ['Отчество', 'text', 80],
    'birth_date' => ['Дата рождения', 'date', 0],
    'position' => ['Должность', 'text', 120],
];
?>
<h2><?= $editing ? 'Редактировать сотрудника' : 'Добавить сотрудника' ?></h2>
<?php if ($message !== null): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>
<form method="post" action="<?= app()->route->getUrl($editing ? '/employees/update' : '/employees/store') ?>"
      enctype="multipart/form-data" class="card">
    <input type="hidden" name="csrf_token" value="<?= app()->auth::generateCSRF() ?>">
    <?php if ($editing): ?>
        <input type="hidden" name="id" value="<?= (int) $employee->id ?>">
    <?php endif; ?>
    <?php foreach ($fields as $name => [$label, $kind, $length]): ?>
        <label class="form-group">
            <span class="form-label"><?= $label ?></span>
            <input name="<?= $name ?>" type="<?= $kind ?>" class="form-control"
                   value="<?= htmlspecialchars((string) $employee->getAttribute($name)) ?>"
                   <?= $length > 0 ? 'maxlength="' . $length . '"' : '' ?> <?= $name !== 'patronymic' ? 'required' : '' ?>>
        </label>
    <?php endforeach; ?>
    <label class="form-group">
        <span class="form-label">Пол</span>
        <select name="gender" class="form-control" required>
            <option value="">Выберите</option>
            <option value="female" <?= $employee->gender === 'female' ? 'selected' : '' ?>>Женский</option>
            <option value="male" <?= $employee->gender === 'male' ? 'selected' : '' ?>>Мужской</option>
        </select>
    </label>
    <label class="form-group">
        <span class="form-label">Адрес прописки</span>
        <textarea name="address" class="form-control" maxlength="255" rows="2" required><?= htmlspecialchars((string) $employee->address) ?></textarea>
    </label>
    <label class="form-group">
        <span class="form-label">Подразделение</span>
        <select name="department_id" class="form-control">
            <option value="">Без подразделения</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= (int) $department->id ?>" <?= $employee->department_id == $department->id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($department->name) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php if ($editing): ?>
        <label class="form-group">
            <span class="form-label">Статус сотрудника</span>
            <select name="status_id" class="form-control" required>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= (int) $status->id ?>" <?= $statusId === (int) $status->id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($status->status_name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php else: ?>
        <label class="form-group">
            <span class="form-label">Статус сотрудника</span>
            <input class="form-control" value="Работает" readonly>
        </label>
    <?php endif; ?>
    <label class="form-group">
        <span class="form-label">Фотография (JPEG или PNG, до 2 МБ)</span>
        <input type="file" name="photo" accept="image/jpeg,image/png" class="form-control">
    </label>
    <?php if ($editing && $employee->photo()->exists()): ?>
        <img src="<?= app()->route->getUrl('/employees/photo?id=' . (int) $employee->id) ?>"
             width="100" alt="Текущая фотография сотрудника">
    <?php endif; ?>
    <div class="btn-group">
        <button type="submit" class="btn btn-success">Сохранить</button>
        <a href="<?= app()->route->getUrl('/employees') ?>" class="btn btn-secondary">Отмена</a>
    </div>
</form>
