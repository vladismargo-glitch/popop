<?php
namespace Model;

use Illuminate\Database\Eloquent\Model;
use Src\Auth\IdentityInterface;

class User extends Model implements IdentityInterface
{
    public const ROLES = ['guest', 'hr', 'admin'];
    public $timestamps = false;

    protected $fillable = ['name', 'login', 'password', 'role', 'employee_id'];
    protected $hidden = ['password'];

    public function findIdentity(int $id): ?self
    {
        return self::find($id);
    }

    public function getId(): int
    {
        return (int) $this->id;
    }

    public function attemptIdentity(array $credentials): ?self
    {
        $login = $credentials['login'] ?? null;
        $password = $credentials['password'] ?? null;
        if (!is_string($login) || !is_string($password) || $login === '' || $password === ''
            || strlen($login) > 160 || strlen($password) > 72 || str_contains($password, "\0")) {
            return null;
        }

        $user = self::where('login', $login)->first();
        if ($user === null) {
            return null;
        }
        $hash = $user->password;
        // Старые аккаунты переходят на password_hash при первом успешном входе.
        if (preg_match('/\A[0-9a-f]{32}\z/D', $hash)) {
            if (!hash_equals($hash, md5($password))) {
                return null;
            }
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            self::whereKey($user->id)->where('password', $hash)->update(['password' => $newHash]);
            return $user;
        }
        return password_verify($password, $hash) ? $user : null;
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }
}
