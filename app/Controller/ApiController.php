<?php
namespace Controller;

use Illuminate\Database\Capsule\Manager;
use Model\ApiToken;
use Service\EmployeeDirectory;
use Src\Auth\Auth;
use Src\JsonResponse;
use Src\Request;

final class ApiController
{
    public function login(Request $request): JsonResponse
    {
        $user = Auth::authenticate($request->all());
        if ($user === null) {
            return new JsonResponse(['error' => 'Неправильные логин или пароль'], 401);
        }

        $secret = bin2hex(random_bytes(32));
        Manager::connection()->transaction(static function () use ($secret, $user): void {
            ApiToken::where('user_id', $user->getId())->where('expires_at', '<=', date('Y-m-d H:i:s'))->delete();
            ApiToken::create([
                'user_id' => $user->getId(),
                'token_hash' => hash('sha256', $secret),
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ]);
        });
        return new JsonResponse(['token_type' => 'Bearer', 'access_token' => $secret, 'expires_in' => 3600]);
    }

    public function employees(Request $request): JsonResponse
    {
        $page = filter_var($request->get('page') ?? '1', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 1_000_000],
        ]);
        if ($page === false) {
            return new JsonResponse(['error' => 'Некорректный номер страницы'], 400);
        }
        $query = (new EmployeeDirectory())->query($request);
        $total = (clone $query)->count();
        $data = $query->forPage($page, 100)->get()->map(static fn ($employee) => [
            'id' => $employee->id,
            'full_name' => $employee->full_name,
            'position' => $employee->position,
            'department' => $employee->department?->only(['id', 'name', 'type']),
        ]);
        return new JsonResponse([
            'data' => $data->values()->all(),
            'page' => $page,
            'total' => $total,
        ]);
    }
}
