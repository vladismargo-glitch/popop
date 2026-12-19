<h2>Статистика активности пользователей</h2>

<div class="action-buttons">
    <a href="<?= app()->route->getUrl('/admin/activity-report') ?>" class="btn btn-primary">Экспортировать отчёт в CSV</a>
    <a href="<?= app()->route->getUrl('/admin/export-logs') ?>" class="btn btn-secondary">Экспортировать журнал аудита</a>
</div>
<h3>Сводка по пользователям</h3>
<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Пользователь</th><th>Логин</th><th>Входы</th><th>Выходы</th><th>Последнее событие</th></tr></thead>
        <tbody>
        <?php foreach ($summary as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row->user_name) ?></td>
            <td><?= htmlspecialchars($userLogins[$row->user_id] ?? '—') ?></td>
            <td><?= (int) $row->logins ?></td>
            <td><?= (int) $row->logouts ?></td>
            <td><?= htmlspecialchars($row->last_event) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="activity-header">
    <h3>Последние 100 записей</h3>

</div>

<table class="table">
    <thead>
    <th>Пользователь</th>
    <th>Логин</th>
    <th>Действие</th>
    <th>IP адрес</th>
    <th>Время</th>
    </thead>
    <tbody>
    <?php foreach ($logs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log->user_name) ?></td>
            <td><?= htmlspecialchars($userLogins[$log->user_id] ?? '—') ?></td>
            <td>
                <?php if ($log->action == 'login'): ?>
                    <span class="action-login">Вход</span>
                <?php else: ?>
                    <span class="action-logout">Выход</span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($log->ip_address ?? '-') ?></td>
            <td><?= date('d.m.Y H:i:s', strtotime($log->created_at)) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="back-link">
    <a href="<?= app()->route->getUrl('/') ?>" class="btn btn-secondary">← На главную</a>
</div>
