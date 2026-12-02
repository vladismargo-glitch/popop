# Отдел кадров

Учебный проект УП 09 для варианта 3. Приложение использует PHP, FastRoute, Illuminate Database и Illuminate Events.

## Запуск

Нужны PHP 8.2 или новее, Composer 2 и расширения PHP `pdo_sqlite`, `fileinfo`, `mbstring`. Для PHPUnit также нужны стандартные расширения XML. Для MySQL включите `pdo_mysql`.

```powershell
composer install
$env:HR_ADMIN_PASSWORD = Read-Host 'Пароль администратора для локальной базы' -MaskInput
php bin/setup.php --admin-login=admin --demo
Remove-Item Env:HR_ADMIN_PASSWORD
php -S 127.0.0.1:8080 -t public public/router.php
```

Откройте http://127.0.0.1:8080/ и войдите под созданной учётной записью. Команда `php bin/setup.php` ставит схему, а `--demo` добавляет вымышленные кадровые карточки. Без `--demo` база создаётся без карточек. Стандартный файл SQLite — `storage/hr.sqlite`. Для Apache назначьте `public/` корнем сайта и включите `mod_rewrite` с разрешением `AllowOverride FileInfo`. При развёртывании в подпапке задайте `APP_BASE_PATH` равным её пути.

Для существующей MySQL или MariaDB задайте `DB_DRIVER=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` и запустите `php bin/setup.php`. Сначала создайте пустую БД либо подключите копию своей БД. Для прежней схемы MySQL установщик расширит поле хеша и добавит уникальный индекс логина при его отсутствии. Дубликаты логинов в старой БД нужно устранить перед добавлением индекса. Старый хеш пароля обновляется при первом успешном входе.

В учебном окружении `jurapro/web-base` используйте `DB_HOST=db` и реквизиты БД из своего файла `.env`. Передайте `DB_*` PHP-контейнеру и выполните `composer install` и `php bin/setup.php` в нём.

## Доступ

| Роль | Возможности |
| --- | --- |
| Гость | Регистрация, вход, выход и личная страница |
| Сотрудник отдела кадров | Карточки сотрудников, поиск по ФИО и должности, фильтры по подразделению и составу, группировка, перевод, фотографии и статистика |
| Администратор | Возможности кадровика, создание учётных записей, назначение роли, журнал, настройки, CSV и резервное копирование |

## История и резервные копии

В списке сотрудников кнопка «История» показывает периоды работы по должностям и подразделениям, а также изменения статуса. При обновлении существующей базы команда `php bin/setup.php` добавляет начальные записи на дату обновления. Администратор связывает аккаунт с карточкой при создании пользователя или через «Изменить связь».

В разделе «Активность» доступны сводный отчёт и полный аудит в CSV. В меню «Резервные копии» доступно создание переносимой JSON-копии и восстановление из неё. Восстановление заменяет данные, завершает веб-сеансы и отзывает токены. Нативные копии SQLite и MySQL скачиваются отдельно для восстановления средствами СУБД. Для JSON-файлов до 12 МБ задайте в PHP `upload_max_filesize=12M` и `post_max_size=13M`.

## API

`POST /api/login` принимает JSON `{"login":"…","password":"…"}` и возвращает `token_type`, `access_token`, `expires_in` (3600 секунд).

`GET /api/employees` принимает заголовок `Authorization: Bearer <access_token>`. Роли `hr` и `admin` могут передать `q`, `department_id`, `type` (`teaching`, `support`, `administrative`) и `page`. В ответе до 100 сотрудников, номер страницы и общее число совпадений. Адрес, дата рождения и фотография в JSON не выдаются. Ошибки возвращаются в JSON с полем `error`.

Для проверки в PowerShell 7 используйте действующий логин и пароль кадровика:

```powershell
$base = 'http://127.0.0.1:8080'
$login = Read-Host 'Логин'
$password = Read-Host 'Пароль' -MaskInput
$body = @{login=$login; password=$password} | ConvertTo-Json
$auth = Invoke-RestMethod "$base/api/login" -Method Post -ContentType 'application/json' -Body $body
Invoke-RestMethod "$base/api/employees?type=teaching" -Headers @{Authorization="Bearer $($auth.access_token)"}
```

## Пакеты и тесты

В `packages/collect` находится пакет с операциями над массивами. Пакет из `packages/age-statistics` переиспользует коллекцию и вычисляет средний возраст по датам рождения. Основной проект получает оба пакета через Composer `path`-репозиторий. После изменения исходника пакета запустите `composer reinstall vladismargo-glitch/collect vladismargo-glitch/age-statistics`, чтобы обновить установленные копии.

```powershell
composer test
```

PHPUnit использует изолированную SQLite в памяти. Тесты охватывают регистрацию, вход, перенос старого формата хеша, поиск, статистику, кадровую историю и откат при некорректном восстановлении.

## Состав проекта

- `public/` — точка входа веб-приложения и статические ресурсы.
- `routes/`, `core/Src/` — маршруты, провайдеры, middleware, сессия и представления.
- `app/`, `views/` — контроллеры, сервисы, модели и HTML-шаблоны.
- `database/`, `bin/setup.php` — схема, демонстрационные записи и установка.
- `packages/`, `tests/` — Composer-пакеты и PHPUnit.

Публичная установка командой `composer create-project vladismargo-glitch/popop` доступна после регистрации обновлённого проекта в Packagist. Из рабочего каталога установка выполняется через `composer install`.
