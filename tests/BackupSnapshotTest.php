<?php
declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Model\Employee;
use Model\Setting;
use Model\User;
use PHPUnit\Framework\TestCase;
use Service\BackupSnapshot;
use Src\Auth\Auth;
use Src\HttpException;

final class BackupSnapshotTest extends TestCase
{
    protected function setUp(): void
    {
        Manager::connection()->disconnect();
        (require dirname(__DIR__) . '/database/schema.php')(Manager::schema());
        (require dirname(__DIR__) . '/database/demo.php')();
        $_SESSION = [];
        Auth::init(new User());
        Auth::login(User::create([
            'name' => 'Администратор', 'login' => 'snapshot-admin', 'role' => 'admin',
            'password' => password_hash('LocalTestPassword', PASSWORD_DEFAULT), 'employee_id' => 1,
        ]));
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        header_remove();
    }

    public function testRestoreRestoresDataAndInvalidatesPreviousSession(): void
    {
        $copy = $this->snapshot();
        Employee::firstOrFail()->update(['position' => 'Изменена']);
        $this->restore($copy);

        self::assertSame('Преподаватель', Employee::firstOrFail()->position);
        self::assertSame(1, (int) User::firstOrFail()->employee_id);
        self::assertFalse(Auth::check());
        self::assertNotSame('0', Setting::get(Setting::SESSION_REVISION));
    }

    public function testFailedRestoreRollsBackExistingRows(): void
    {
        $copy = json_decode($this->snapshot(), true, 16, JSON_THROW_ON_ERROR);
        $copy['tables']['users'][0]['employee_id'] = 9999;
        Employee::firstOrFail()->update(['position' => 'Сохранить при откате']);
        $error = null;
        try {
            $this->restore(json_encode($copy, JSON_THROW_ON_ERROR));
        } catch (HttpException $exception) {
            $error = $exception;
        }

        self::assertSame(422, $error?->getCode());
        self::assertSame('Сохранить при откате', Employee::firstOrFail()->position);
        self::assertTrue(Auth::check());
    }

    private function snapshot(): string
    {
        ob_start();
        try {
            (new BackupSnapshot())->download();
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function restore(string $content): void
    {
        $file = tempnam(sys_get_temp_dir(), 'popop-test-');
        try {
            file_put_contents($file, $content);
            (new BackupSnapshot())->restore($file);
        } finally {
            unlink($file);
        }
    }
}
