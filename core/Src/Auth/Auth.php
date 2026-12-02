<?php
namespace Src\Auth;

use Model\Setting;
use Model\UserLog;
use Src\Session;

class Auth
{
    private static IdentityInterface $identity;
    private static ?IdentityInterface $bearerUser = null;

    public static function init(IdentityInterface $identity): void
    {
        self::$identity = $identity;
        self::$bearerUser = null;
    }

    public static function login(IdentityInterface $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        Session::clear('csrf_token');
        Session::set('id', $user->getId());
        Session::set('revision', Setting::get(Setting::SESSION_REVISION, '0'));
        self::log($user, 'login');
    }

    public static function authenticate(array $credentials): ?IdentityInterface
    {
        return self::$identity->attemptIdentity($credentials);
    }

    public static function attempt(array $credentials): bool
    {
        $user = self::authenticate($credentials);
        if ($user === null) {
            return false;
        }
        self::login($user);
        return true;
    }

    public static function useBearer(IdentityInterface $user): void
    {
        self::$bearerUser = $user;
    }

    public static function user(): ?IdentityInterface
    {
        $id = Session::get('id');
        if (self::$bearerUser !== null) {
            return self::$bearerUser;
        }
        if ($id === null || (Session::get('revision') ?? '0') !== Setting::get(Setting::SESSION_REVISION, '0')) {
            return null;
        }
        return self::$identity->findIdentity((int) $id);
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function logout(): bool
    {
        if ($user = self::user()) {
            self::log($user, 'logout');
        }
        self::$bearerUser = null;
        Session::clear('id');
        Session::clear('revision');
        Session::clear('csrf_token');
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        return true;
    }

    public static function generateCSRF(): string
    {
        $token = Session::get('csrf_token') ?? bin2hex(random_bytes(32));
        Session::set('csrf_token', $token);
        return $token;
    }

    private static function log(IdentityInterface $user, string $action): void
    {
        UserLog::create([
            'user_id' => $user->getId(),
            'user_name' => $user->name,
            'action' => $action,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}
