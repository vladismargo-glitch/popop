<?php
namespace Middlewares;

use Src\Auth\Auth;
use Src\HttpException;
use Src\Request;

final class RoleMiddleware
{
    public function handle(Request $request, string $role): void
    {
        $user = Auth::user();
        if ($user === null || (!$user->hasRole($role) && !$user->hasRole('admin'))) {
            throw new HttpException('Недостаточно прав', 403);
        }
    }
}
