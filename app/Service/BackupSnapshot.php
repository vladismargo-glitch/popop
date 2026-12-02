<?php
namespace Service;

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\QueryException;
use Model\Setting;
use Src\HttpException;

final class BackupSnapshot
{
    public const FORMAT = 'popop-hr-v1';
    public const MAX_BYTES = 12 * 1024 * 1024;
    private const MAX_ROWS = 30_000;

    // Parent tables precede tables that reference them.
    private const TABLES = [
        'departments' => ['id', 'name', 'type'],
        'employees' => ['id', 'last_name', 'first_name', 'patronymic', 'gender', 'birth_date', 'address', 'position', 'department_id'],
        'employee_statuses' => ['id', 'status_name'],
        'users' => ['id', 'name', 'login', 'password', 'role', 'employee_id'],
        'position_histories' => ['id', 'employee_id', 'department_id', 'department_name', 'position', 'start_date', 'end_date'],
        'employee_status_links' => ['id', 'employee_id', 'status_id', 'set_date'],
        'employee_photos' => ['id', 'employee_id', 'mime', 'content'],
        'user_logs' => ['id', 'user_id', 'user_name', 'action', 'ip_address', 'created_at'],
        'settings' => ['id', 'key', 'value', 'description', 'created_at', 'updated_at'],
    ];

    public function download(): void
    {
        $db = Manager::connection();
        $output = fopen('php://temp', 'w+b');
        try {
            $db->transaction(function () use ($output, $db): void {
                $count = 0;
                fwrite($output, '{"format":"' . self::FORMAT . '","tables":{');
                foreach (self::TABLES as $table => $columns) {
                    if ($table !== array_key_first(self::TABLES)) {
                        fwrite($output, ',');
                    }
                    fwrite($output, json_encode($table, JSON_THROW_ON_ERROR) . ':[');
                    $query = $db->table($table)->select($columns);
                    if ($table === 'settings') {
                        $query->where('key', '<>', Setting::SESSION_REVISION);
                    }
                    $first = true;
                    foreach ($query->lazyById(50) as $row) {
                        $json = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                        if (++$count > self::MAX_ROWS || ftell($output) + strlen($json) + 32 > self::MAX_BYTES) {
                            throw new HttpException('Этот объём данных превышает предел переносимой копии. Используйте копию формата вашей СУБД.', 413);
                        }
                        fwrite($output, ($first ? '' : ',') . $json);
                        $first = false;
                    }
                    fwrite($output, ']');
                }
                fwrite($output, '}}');
            });
            rewind($output);
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="hr-backup-' . date('Y-m-d_H-i-s') . '.json"');
            header('Cache-Control: no-store');
            fpassthru($output);
        } finally {
            fclose($output);
        }
    }

    public function restore(string $filename): void
    {
        $content = file_get_contents($filename, false, null, 0, self::MAX_BYTES + 1);
        if ($content === false || strlen($content) > self::MAX_BYTES) {
            throw new HttpException('Размер копии превышает 12 МБ или файл недоступен.', 422);
        }

        try {
            $archive = json_decode($content, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new HttpException('Не удалось прочитать файл JSON.', 422);
        }
        unset($content);
        $tables = $this->validate($archive);
        $db = Manager::connection();

        try {
            $db->transaction(static function () use ($db, $tables): void {
                $db->table('api_tokens')->delete();
                foreach (array_reverse(array_keys(self::TABLES)) as $table) {
                    $db->table($table)->delete();
                }
                foreach (array_keys(self::TABLES) as $table) {
                    foreach (array_chunk($tables[$table], 50) as $rows) {
                        $db->table($table)->insert($rows);
                    }
                }
                Setting::set(Setting::SESSION_REVISION, bin2hex(random_bytes(24)));
            }, 3);
        } catch (QueryException $error) {
            error_log('Restore rejected by database: ' . $error->getCode());
            throw new HttpException('Данные копии несовместимы со схемой. База оставлена без изменений.', 422);
        }
    }

    private function validate(mixed $archive): array
    {
        $tables = $archive['tables'] ?? null;
        if (($archive['format'] ?? null) !== self::FORMAT || !is_array($tables)
            || count($tables) !== count(self::TABLES)) {
            throw new HttpException('Выберите переносимую JSON-копию «Отдела кадров».', 422);
        }
        $count = 0;
        $hasAdmin = false;
        $statusNames = [];
        foreach (self::TABLES as $table => $columns) {
            $rows = $tables[$table] ?? null;
            if (!is_array($rows) || !array_is_list($rows) || ($count += count($rows)) > self::MAX_ROWS) {
                throw new HttpException('В копии отсутствуют таблицы или превышен лимит записей.', 422);
            }
            foreach ($rows as $row) {
                if (!is_array($row) || count($row) !== count($columns)
                    || array_diff($columns, array_keys($row)) !== [] || !is_int($row['id']) || $row['id'] < 1) {
                    throw new HttpException('Структура записей в копии не соответствует формату.', 422);
                }
                foreach ($row as $value) {
                    if ($value !== null && !is_string($value) && !is_int($value)) {
                        throw new HttpException('Неверный тип данных в копии.', 422);
                    }
                }
                if ($table === 'users') {
                    $password = $row['password'];
                    if (!is_string($password) || !in_array($row['role'], \Model\User::ROLES, true)
                        || (!password_get_info($password)['algo'] && !preg_match('/\A[0-9a-f]{32}\z/D', $password))) {
                        throw new HttpException('В копии есть некорректная учётная запись.', 422);
                    }
                    $hasAdmin = $hasAdmin || $row['role'] === 'admin';
                }
                if ($table === 'employee_statuses') {
                    $statusNames[] = $row['status_name'];
                }
                if ($table === 'employee_photos' && (
                    !in_array($row['mime'], ['image/png', 'image/jpeg'], true)
                    || !is_string($row['content']) || base64_decode($row['content'], true) === false
                )) {
                    throw new HttpException('В копии есть некорректная фотография.', 422);
                }
                if ($table === 'settings' && $row['key'] === Setting::SESSION_REVISION) {
                    throw new HttpException('Недопустимый ключ настройки в копии.', 422);
                }
            }
        }
        if (!$hasAdmin || array_diff(\Model\EmployeeStatus::OPTIONS, $statusNames) !== []) {
            throw new HttpException('В копии должны присутствовать администратор и справочник статусов.', 422);
        }
        return $tables;
    }
}
