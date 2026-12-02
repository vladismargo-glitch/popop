<h2>Резервное копирование и восстановление</h2>
<div class="card">
    <p>Переносимая копия содержит кадровые карточки, историю, фотографии, пользователей, настройки и журнал.</p>
    <div class="btn-group">
        <a class="btn btn-primary" href="<?= app()->route->getUrl('/admin/backup-file') ?>">Скачать переносимую копию JSON</a>
        <a class="btn btn-secondary" href="<?= app()->route->getUrl('/admin/backup') ?>">Скачать копию в формате СУБД</a>
    </div>
</div>

<h3>Восстановление из переносимой копии</h3>
<?php if (isset($message)): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data" action="<?= app()->route->getUrl('/admin/restore') ?>" class="card">
    <input type="hidden" name="csrf_token" value="<?= app()->auth::generateCSRF() ?>">
    <label class="form-group">
        <span class="form-label">Файл JSON</span>
        <input type="file" name="backup" class="form-control" accept=".json,application/json" required>
    </label>
    <label class="form-group">
        <input type="checkbox" name="confirm_restore" value="yes" required>
        Подтверждаю замену данных копией. После восстановления потребуется снова войти в систему.
    </label>
    <div class="btn-group"><button class="btn btn-danger" type="submit">Восстановить из копии</button></div>
</form>
