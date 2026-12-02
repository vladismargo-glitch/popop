<h2>История сотрудника</h2>
<p><?= htmlspecialchars($employee->full_name) ?></p>

<h3>Должности и подразделения</h3>
<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Должность</th><th>Подразделение</th><th>Начало</th><th>Окончание</th></tr></thead>
        <tbody>
        <?php foreach ($positions as $period): ?>
        <tr>
            <td><?= htmlspecialchars($period->position) ?></td>
            <td><?= htmlspecialchars($period->department_name ?? 'Без подразделения') ?></td>
            <td><?= htmlspecialchars($period->start_date) ?></td>
            <td><?= htmlspecialchars($period->end_date ?? 'Текущая должность') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h3>Статусы</h3>
<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Статус</th><th>Дата назначения</th></tr></thead>
        <tbody>
        <?php foreach ($statuses as $status): ?>
        <tr><td><?= htmlspecialchars($status->status_name) ?></td><td><?= htmlspecialchars($status->set_date) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<a class="btn btn-secondary" href="<?= app()->route->getUrl('/employees') ?>">К списку сотрудников</a>
