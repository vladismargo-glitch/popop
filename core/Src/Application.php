<?php
namespace Src;

use Src\Auth\Auth;

final class Application
{
    public readonly Route $route;
    public readonly Auth $auth;

    public function __construct(public readonly Settings $settings)
    {
        foreach ($settings->app['providers'] as $provider) {
            (new $provider())->register($this);
        }
    }

    public function setRoute(Route $route): void
    {
        $this->route = $route;
    }

    public function setAuth(Auth $auth): void
    {
        $this->auth = $auth;
    }

    public function run(): void
    {
        $this->route->start();
    }
}
