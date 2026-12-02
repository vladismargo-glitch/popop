<?php
declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Model\User;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$options = getopt('', ['admin-login:', 'admin-name:', 'demo']);
$password = getenv('HR_ADMIN_PASSWORD');
$login = $options['admin-login'] ?? null;
if ($login !== null && (!is_string($login) || trim($login) === '' || strlen($login) > 160
    || !is_string($password) || strlen($password) < 8 || strlen($password) > 72)) {
    fwrite(STDERR, "Укажите логин и пароль HR_ADMIN_PASSWORD длиной от 8 до 72 байт.\n");
    exit(1);
}
$name = $options['admin-name'] ?? 'Администратор';
if (!is_string($name) || trim($name) === '' || mb_strlen($name) > 120) {
    fwrite(STDERR, "Недопустимое имя администратора.\n");
    exit(1);
}

$config = require dirname(__DIR__) . '/config/db.php';
if ($config['driver'] === 'sqlite' && $config['database'] !== ':memory:' && !is_file($config['database'])) {
    $directory = dirname($config['database']);
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Каталог базы данных недоступен');
    }
    if (!touch($config['database'])) {
        throw new RuntimeException('Не удалось создать файл базы данных');
    }
}

require dirname(__DIR__) . '/core/bootstrap.php';
(require dirname(__DIR__) . '/database/schema.php')(Manager::schema());
echo "Схема базы данных готова.\n";

if ($login !== null) {
    $user = User::firstOrCreate(['login' => trim($login)], [
        'name' => trim($name), 'role' => 'admin', 'password' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    if (!$user->wasRecentlyCreated) {
        fwrite(STDERR, "Такой логин уже есть. Существующая учётная запись сохранена.\n");
        exit(1);
    }
    echo "Администратор создан.\n";
}
if (isset($options['demo'])) {
    (require dirname(__DIR__) . '/database/demo.php')();
    echo "Демонстрационные подразделения и карточки готовы.\n";
}
