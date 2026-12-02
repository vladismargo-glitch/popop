<?php
namespace Service;

use Illuminate\Database\UniqueConstraintViolationException;
use Model\User;
use Src\Validator\Validator;

final class Accounts
{
    public function create(array $data, string $role, ?int $employeeId = null): ?string
    {
        $validator = new Validator($data, [
            'name' => ['required', 'length:1,120'],
            'login' => ['required', 'length:3,80'],
            'password' => ['required'],
        ]);
        if ($validator->fails()) {
            return $validator->message();
        }

        $password = $data['password'];
        if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            return 'Пароль должен содержать от 8 до 72 байт.';
        }
        if (!preg_match('/\A[\p{L}\d._-]+\z/uD', $data['login'])) {
            return 'Логин может содержать буквы, цифры, точку, дефис и подчёркивание.';
        }
        if (!in_array($role, User::ROLES, true)) {
            return 'Выберите допустимую роль.';
        }

        try {
            User::create([
                'name' => $data['name'], 'login' => $data['login'],
                'password' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role, 'employee_id' => $employeeId,
            ]);
        } catch (UniqueConstraintViolationException) {
            return 'Пользователь с таким логином уже существует или карточка сотрудника уже связана с другим аккаунтом.';
        }
        return null;
    }
}
