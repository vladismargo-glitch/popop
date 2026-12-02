<?php
namespace Controller;

use Service\Accounts;
use Src\Auth\Auth;
use Src\Request;
use Src\View;

final class SiteController
{
    public function index(): View
    {
        return new View('site.index');
    }

    public function signup(Request $request): View|string
    {
        if ($request->method === 'POST') {
            $error = (new Accounts())->create($request->all(), 'guest');
            if ($error !== null) {
                http_response_code(422);
                return new View('site.signup', ['message' => $error]);
            }
            app()->route->redirect('/login');
            return '';
        }
        return new View('site.signup');
    }

    public function login(Request $request): View|string
    {
        if ($request->method === 'GET' || $request->method === 'HEAD') {
            return new View('site.login', ['restored' => $request->get('restored') === '1']);
        }
        if (Auth::attempt($request->all())) {
            app()->route->redirect('/');
            return '';
        }
        http_response_code(422);
        return new View('site.login', ['message' => 'Неправильные логин или пароль']);
    }

    public function logout(): void
    {
        Auth::logout();
        app()->route->redirect('/login');
    }
}
