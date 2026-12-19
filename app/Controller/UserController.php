<?php
namespace Controller;

use Illuminate\Database\UniqueConstraintViolationException;
use Model\Employee;
use Model\User;
use Service\Accounts;
use Src\Auth\Auth;
use Src\HttpException;
use Src\Request;
use Src\View;

final class UserController
{
    public function index(): View
    {
        return new View('user.index', ['users' => User::with('employee')->orderBy('login')->get()]);
    }

    public function create(): View
    {
        return new View('user.create', ['employees' => $this->availableEmployees()]);
    }

    public function store(Request $request): ?View
    {
        $role = $request->get('role');
        $employeeId = $this->employeeId($request);
        if ($employeeId === false) {
            $error = 'Выберите существующую карточку сотрудника.';
        } elseif (!is_string($role)) {
            $error = 'Выберите роль.';
        } else {
            $accounts = new Accounts();
            $error = $accounts->create($request->all(), $role, $employeeId);
        }
        if ($error !== null) {
            http_response_code(422);
            return new View('user.create', ['employees' => $this->availableEmployees(), 'message' => $error]);
        }
        app()->route->redirect('/users');
        return null;
    }

    public function linkEmployee(Request $request): ?View
    {
        $user = $this->user($request);
        $message = null;
        if ($request->method === 'POST') {
            $employeeId = $this->employeeId($request);
            if ($employeeId === false) {
                $message = 'Выберите существующую карточку сотрудника.';
            } else {
                try {
                    $user->update(['employee_id' => $employeeId]);
                    app()->route->redirect('/users');
                    return null;
                } catch (UniqueConstraintViolationException) {
                    $message = 'Эта карточка уже связана с другим аккаунтом.';
                }
            }
            http_response_code(422);
        }

        return new View('user.employee', [
            'user' => $user, 'employees' => $this->availableEmployees($user), 'message' => $message,
        ]);
    }

    public function setRole(Request $request): void
    {
        $user = $this->manageableUser($request);
        $role = $request->get('role');
        if (!in_array($role, User::ROLES, true)) {
            throw new HttpException('Недопустимая роль', 422);
        }
        $user->update(['role' => $role]);
        app()->route->redirect('/users');
    }

    public function destroy(Request $request): void
    {
        $this->manageableUser($request)->delete();
        app()->route->redirect('/users');
    }

    private function manageableUser(Request $request): User
    {
        $user = $this->user($request);
        if ($user->id === Auth::user()->getId() || $user->hasRole('admin')) {
            throw new HttpException('Эту учётную запись нельзя изменить этим действием', 403);
        }
        return $user;
    }

    private function user(Request $request): User
    {
        $id = filter_var($request->get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return User::find($id ?: null) ?? throw new HttpException('Пользователь не найден', 404);
    }

    private function availableEmployees(?User $user = null)
    {
        $linkedEmployees = User::query()->whereNotNull('employee_id')->select('employee_id');
        if ($user !== null) {
            $linkedEmployees->where('id', '<>', $user->id);
        }

        return Employee::query()
            ->whereNotIn('id', $linkedEmployees)
            ->orderBy('last_name')->orderBy('first_name')->get();
    }

    private function employeeId(Request $request): int|false|null
    {
        $value = $request->get('employee_id');
        if ($value === null || $value === '') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id !== false && Employee::whereKey($id)->exists() ? $id : false;
    }
}
