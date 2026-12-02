<?php
namespace Src;

use FastRoute\DataGenerator\MarkBased;
use FastRoute\Dispatcher\MarkBased as Dispatcher;
use FastRoute\RouteCollector;
use FastRoute\RouteParser\Std;
use Src\Traits\SingletonTrait;

final class Middleware
{
    use SingletonTrait;

    private RouteCollector $middlewareCollector;

    private function __construct()
    {
        $this->middlewareCollector = new RouteCollector(new Std(), new MarkBased());
    }

    public function add(string|array $method, string $route, array $middlewares): void
    {
        $this->middlewareCollector->addRoute($method, $route, $middlewares);
    }

    public function go(string $method, string $uri, Request $request, bool $api = false): ?Request
    {
        $config = app()->settings->app;
        foreach ($config[$api ? 'apiMiddleware' : 'routeAppMiddleware'] as $class) {
            $request = (new $class())->handle($request);
        }

        $dispatcher = new Dispatcher($this->middlewareCollector->getData());
        $result = $dispatcher->dispatch($method, $uri);
        if ($result[0] === Dispatcher::FOUND) {
            foreach ($result[1] as $middleware) {
                [$name, $argument] = array_pad(explode(':', $middleware, 2), 2, null);
                $class = $config['routeMiddleware'][$name];
                if ((new $class())->handle($request, $argument) === false) {
                    return null;
                }
            }
        }
        return $request;
    }
}
