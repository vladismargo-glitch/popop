<?php
$user = app()->auth::user();
$siteName = htmlspecialchars(\Model\Setting::get('site_name', 'Отдел кадров'));
$hr = $user?->hasRole('hr') || $user?->hasRole('admin');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $siteName ?></title>
    <link href="<?= app()->route->getUrl('/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar">
    <div class="container nav-container">
        <a class="navbar-brand" href="<?= app()->route->getUrl('/') ?>"><?= $siteName ?></a>
        <ul class="navbar-nav">
            <?php if ($hr): ?>
                <li><a href="<?= app()->route->getUrl('/employees') ?>">Сотрудники</a></li>
                <li><a href="<?= app()->route->getUrl('/departments') ?>">Подразделения</a></li>
                <li><a href="<?= app()->route->getUrl('/employees/average') ?>">Статистика</a></li>
            <?php endif; ?>
            <?php if ($user?->hasRole('admin')): ?>
                <li><a href="<?= app()->route->getUrl('/users') ?>">Пользователи</a></li>
                <li><a href="<?= app()->route->getUrl('/admin/activity') ?>">Активность</a></li>
                <li><a href="<?= app()->route->getUrl('/admin/settings') ?>">Настройки</a></li>
                <li><a href="<?= app()->route->getUrl('/admin/restore') ?>">Резервные копии</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <?php if ($user): ?>
                <span><?= htmlspecialchars($user->name) ?></span>
                <form action="<?= app()->route->getUrl('/logout') ?>" method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= app()->auth::generateCSRF() ?>">
                    <button class="btn btn-secondary btn-sm" type="submit">Выход</button>
                </form>
            <?php else: ?>
                <a href="<?= app()->route->getUrl('/login') ?>" class="btn btn-primary btn-sm">Вход</a>
                <a href="<?= app()->route->getUrl('/signup') ?>" class="btn btn-success btn-sm">Регистрация</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container"><?= $content ?></main>
</body>
</html>
