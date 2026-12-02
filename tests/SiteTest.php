<?php
declare(strict_types=1);

use Controller\SiteController;
use Illuminate\Database\Capsule\Manager;
use Model\User;
use Model\UserLog;
use PHPUnit\Framework\TestCase;
use Src\Auth\Auth;
use Src\Request;

final class SiteTest extends TestCase
{
    protected function setUp(): void
    {
        Manager::connection()->disconnect();
        (require dirname(__DIR__) . '/database/schema.php')(Manager::schema());
        Auth::init(new User());
        $_SESSION = [];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        http_response_code(200);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        unset($_SERVER['REQUEST_METHOD']);
        header_remove();
    }

    public function testRegistrationStoresGuestAndHashesPassword(): void
    {
        $password = 'тестовый&<пароль>';
        $response = (new SiteController())->signup(new Request([
            'name' => 'Мария', 'login' => 'test.hr', 'password' => $password, 'role' => 'admin',
        ], 'POST'));
        $user = User::where('login', 'test.hr')->first();

        self::assertSame('', $response);
        self::assertSame(303, http_response_code());
        self::assertSame('guest', $user->role);
        self::assertNotSame($password, $user->password);
        self::assertTrue(password_verify($password, $user->password));
    }

    public function testRegistrationRejectsDuplicateAndMissingFields(): void
    {
        $controller = new SiteController();
        $data = ['name' => 'Мария', 'login' => 'test.hr', 'password' => 'ValidPassword'];
        $controller->signup(new Request($data, 'POST'));

        $duplicate = $controller->signup(new Request($data, 'POST'));
        self::assertSame(422, http_response_code());
        self::assertStringContainsString('уже существует', $duplicate->render());

        $missing = $controller->signup(new Request(['login' => 'other'], 'POST'));
        self::assertSame(422, http_response_code());
        self::assertStringContainsString('Заполните поле', $missing->render());
        self::assertSame(1, User::count());
    }

    public function testLoginAcceptsValidCredentialsAndLogsEvent(): void
    {
        $user = $this->user();
        $response = (new SiteController())->login(new Request([
            'login' => $user->login, 'password' => 'ValidPassword',
        ], 'POST'));

        self::assertSame('', $response);
        self::assertSame(303, http_response_code());
        self::assertSame($user->getId(), Auth::user()->getId());
        self::assertSame('login', UserLog::first()->action);
    }

    public function testLoginRejectsWrongPassword(): void
    {
        $user = $this->user();
        $response = (new SiteController())->login(new Request([
            'login' => $user->login, 'password' => 'WrongPassword',
        ], 'POST'));

        self::assertSame(422, http_response_code());
        self::assertStringContainsString('Неправильные логин или пароль', $response->render());
        self::assertFalse(Auth::check());
        self::assertSame(0, UserLog::count());
    }

    public function testLoginUpgradesLegacyPasswordHash(): void
    {
        $user = $this->user(md5('ValidPassword'));
        self::assertTrue(Auth::attempt(['login' => $user->login, 'password' => 'ValidPassword']));
        self::assertTrue(password_verify('ValidPassword', $user->fresh()->password));
    }

    private function user(?string $hash = null): User
    {
        return User::create([
            'name' => 'Ирина', 'login' => 'test.hr', 'role' => 'hr',
            'password' => $hash ?? password_hash('ValidPassword', PASSWORD_DEFAULT),
        ]);
    }
}
