<?php
namespace Middlewares;

use Src\Auth\Auth;
use Src\Request;

final class AuthMiddleware
{
    public function handle(Request $request): bool
    {
        if (Auth::check()) {
            return true;
        }
        app()->route->redirect('/login');
        return false;
    }
}
