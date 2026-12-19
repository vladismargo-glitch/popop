<?php
namespace Controller;

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Query\Builder;
use Model\Setting;
use Model\User;
use Model\UserLog;
use Service\BackupSnapshot;
use Service\CsvExport;
use Src\Auth\Auth;
use Src\HttpException;
use Src\Request;
use Src\Validator\Validator;
use Src\View;

final class AdminController
{
    private const DEFAULTS = [
        'site_name' => 'Отдел кадров',
        'site_email' => 'hr@example.test',
        'site_phone' => '+7 (000) 000-00-00',
        'site_address' => '',
    ];

    public function activity(): View
    {
        return new View('admin.activity', [
            'summary' => $this->activitySummary()->get(),
            'logs' => UserLog::orderByDesc('id')->limit(100)->get(),
            'userLogins' => User::pluck('login', 'id'),
        ]);
    }

    public function activityReport(): void
    {
        $userLogins = User::pluck('login', 'id');
        $rows = $this->activitySummary()->cursor()->map(static fn ($row): array => [
            $row->user_name, $userLogins[$row->user_id] ?? '', $row->logins, $row->logouts, $row->last_event,
        ]);
        CsvExport::send('activity_report_' . date('Y-m-d'), [
            'Пользователь', 'Логин', 'Входы', 'Выходы', 'Последнее событие',
        ], $rows);
    }

    private function activitySummary(): Builder
    {
        return UserLog::query()->toBase()
            ->select('user_id', 'user_name')
            ->selectRaw('COUNT(CASE WHEN action = ? THEN 1 END) AS logins', ['login'])
            ->selectRaw('COUNT(CASE WHEN action = ? THEN 1 END) AS logouts', ['logout'])
            ->selectRaw('MAX(created_at) AS last_event')
            ->groupBy('user_id', 'user_name')->orderByDesc('last_event')->orderBy('user_id');
    }

    public function snapshot(): void
    {
        (new BackupSnapshot())->download();
    }

    public function restore(Request $request): ?View
    {
        if ($request->method === 'GET' || $request->method === 'HEAD') {
            return new View('admin.restore');
        }

        $file = $request->files()['backup'] ?? [];
        $confirmed = $request->get('confirm_restore') === 'yes';
        $uploaded = ($file['error'] ?? null) === UPLOAD_ERR_OK;
        $path = $file['tmp_name'] ?? null;
        if (!$confirmed || !$uploaded || !is_string($path) || !is_uploaded_file($path)) {
            http_response_code(422);
            return new View('admin.restore', ['message' => 'Выберите файл допустимого размера и подтвердите замену данных.']);
        }

        try {
            $backup = new BackupSnapshot();
            $backup->restore($path);
        } catch (HttpException $error) {
            http_response_code($error->getCode());
            return new View('admin.restore', ['message' => $error->getMessage()]);
        }

        Auth::logout();
        app()->route->redirect('/login?restored=1');
        return null;
    }

    public function exportLogs(): void
    {
        $rows = UserLog::lazyById()->map(static fn (UserLog $log): array => [
            $log->id, $log->user_id, $log->user_name, $log->action, $log->ip_address, $log->created_at,
        ]);
        CsvExport::send('audit_log_' . date('Y-m-d_H-i-s'), [
            'ID', 'ID пользователя', 'Пользователь', 'Действие', 'IP адрес', 'Дата и время',
        ], $rows);
    }

    public function backup(): void
    {
        $db = Manager::connection();
        $pdo = $db->getPdo();
        $date = date('Y-m-d_H-i-s');
        if ($db->getDriverName() === 'sqlite') {
            $directory = dirname(__DIR__, 2) . '/storage';
            if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
                throw new \RuntimeException('Backup directory unavailable');
            }
            $file = $directory . '/backup-' . bin2hex(random_bytes(16)) . '.sqlite';
            try {
                $pdo->exec('VACUUM INTO ' . $pdo->quote($file));
                $this->backupHeaders('application/vnd.sqlite3', "backup_$date.sqlite");
                readfile($file);
            } finally {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            return;
        }

        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_COLUMN);
        $output = fopen('php://temp', 'w+b');
        try {
            fwrite($output, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
            $pdo->beginTransaction();
            foreach ($tables as $table) {
                $quote = chr(96);
                $identifier = $quote . str_replace($quote, $quote . $quote, $table) . $quote;
                $create = $pdo->query("SHOW CREATE TABLE $identifier")->fetch(\PDO::FETCH_ASSOC);
                fwrite($output, "DROP TABLE IF EXISTS $identifier;\n" . $create['Create Table'] . ";\n");
                $rows = $pdo->query("SELECT * FROM $identifier");
                while (($row = $rows->fetch(\PDO::FETCH_NUM)) !== false) {
                    $values = array_map(static fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value), $row);
                    fwrite($output, "INSERT INTO $identifier VALUES (" . implode(', ', $values) . ");\n");
                }
            }
            $pdo->commit();
            fwrite($output, "SET FOREIGN_KEY_CHECKS=1;\n");
            rewind($output);
            $this->backupHeaders('application/sql', "backup_$date.sql");
            fpassthru($output);
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            fclose($output);
        }
    }

    private function backupHeaders(string $type, string $filename): void
    {
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
    }

    public function settings(): View
    {
        $settings = [];
        foreach (self::DEFAULTS as $field => $default) {
            $settings[$field] = Setting::get($field, $default);
        }
        return new View('admin.settings', compact('settings'));
    }

    public function saveSettings(Request $request): ?View
    {
        $settings = array_intersect_key($request->all(), self::DEFAULTS);
        $validator = new Validator($settings, [
            'site_name' => ['required', 'length:1,120'],
            'site_email' => ['required', 'length:1,254', 'email'],
            'site_phone' => ['length:1,30'],
            'site_address' => ['length:1,255'],
        ]);
        if ($validator->fails()) {
            http_response_code(422);
            return new View('admin.settings', [
                'settings' => array_filter($settings, 'is_string'), 'message' => $validator->message(), 'type' => 'danger',
            ]);
        }
        Manager::connection()->transaction(static function () use ($settings): void {
            foreach ($settings as $field => $value) {
                Setting::set($field, $value);
            }
        });
        app()->route->redirect('/admin/settings');
        return null;
    }
}
