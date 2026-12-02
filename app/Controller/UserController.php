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

    public function store(Request $request): View|string
    {
        $role = $request->get('role');
        $employeeId = $this->employeeId($request);
        $error = match (true) {
            $employeeId === false => 'Выберите существующую карточку сотрудника.',
            !is_string($role) => 'Выберите роль.',
            default => (new Accounts())->create($request->all(), $role, $employeeId),
        };
        if ($error !== null) {
            http_response_code(422);
            return new View('user.create', ['employees' => $this->availableEmployees(), 'message' => $error]);
        }
        app()->route->redirect('/users');
        return '';
    }

    public function linkEmployee(Request $request): View|string
    {
        $user = User::find($request->get('id')) ?? throw new HttpException('Пользователь не найден', 404);
        $message = null;
        if ($request->method === 'POST') {
            $employeeId = $this->employeeId($request);
            if ($employeeId === false) {
                $message = 'Выберите существующую карточку сотрудника.';
            } else {
                try {
                    $user->update(['employee_id' => $employeeId]);
                    app()->route->redirect('/users');
                    return '';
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
        $user = User::find($request->get('id'));
        if (!$user) {
            throw new HttpException('Пользователь не найден', 404);
        }
        if ($user->id === Auth::user()->getId() || $user->hasRole('admin')) {
            throw new HttpException('Эту учётную запись нельзя изменить этим действием', 403);
        }
        return $user;
    }

    private function availableEmployees(?User $user = null)
    {
        return Employee::query()
            ->whereNotIn('id', User::query()->whereNotNull('employee_id')
                ->when($user, static fn ($query) => $query->where('id', '<>', $user->id))->select('employee_id'))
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
