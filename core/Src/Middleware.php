<?php
namespace Src;

final class Middleware
{
    public function go(Request $request, array $middlewares, bool $api): ?Request
    {
        $config = app()->settings->app;
        foreach ($config[$api ? 'apiMiddleware' : 'routeAppMiddleware'] as $class) {
            $request = (new $class())->handle($request);
        }

        foreach ($middlewares as $middleware) {
            [$name, $argument] = array_pad(explode(':', $middleware, 2), 2, null);
            $class = $config['routeMiddleware'][$name];
            if ((new $class())->handle($request, $argument) === false) {
                return null;
            }
        }
        return $request;
    }
}
