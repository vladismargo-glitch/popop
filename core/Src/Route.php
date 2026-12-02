<?php
namespace Src;

use FastRoute\DataGenerator\MarkBased;
use FastRoute\Dispatcher\MarkBased as Dispatcher;
use FastRoute\RouteCollector;
use FastRoute\RouteParser\Std;
use Src\Traits\SingletonTrait;

final class Route
{
    use SingletonTrait;

    private string $currentRoute = '';
    private string|array $currentHttpMethod;
    private string $prefix = '';
    private string $groupPrefix = '';
    private RouteCollector $routeCollector;

    private function __construct()
    {
        $this->routeCollector = new RouteCollector(new Std(), new MarkBased());
    }

    public static function add(string|array $httpMethod, string $route, array $action): self
    {
        $router = self::single();
        $router->currentRoute = $router->groupPrefix . $route;
        $router->currentHttpMethod = $httpMethod;
        $router->routeCollector->addRoute($httpMethod, $router->currentRoute, $action);
        return $router;
    }

    public static function group(string $prefix, callable $callback): void
    {
        $router = self::single();
        $previous = $router->groupPrefix;
        $router->groupPrefix .= $prefix;
        try {
            $callback();
        } finally {
            $router->groupPrefix = $previous;
        }
    }

    public function setPrefix(string $value = ''): self
    {
        $this->prefix = $value;
        return $this;
    }

    public function redirect(string $url): void
    {
        header('Location: ' . $this->getUrl($url), true, ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? 303 : 302);
    }

    public function getUrl(string $url): string
    {
        return $this->prefix . $url;
    }

    private function path(): string
    {
        $uri = rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0]);
        return $this->prefix !== '' && !str_starts_with($uri, $this->prefix . '/')
            ? '' : substr($uri, strlen($this->prefix));
    }

    public function isApi(): bool
    {
        return $this->path() === '/api' || str_starts_with($this->path(), '/api/');
    }

    public function middleware(string ...$middlewares): self
    {
        Middleware::single()->add($this->currentHttpMethod, $this->currentRoute, $middlewares);
        return $this;
    }

    public function start(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $this->path();
        $dispatcher = new Dispatcher($this->routeCollector->getData());
        $info = $dispatcher->dispatch($method, $uri);
        if ($info[0] === Dispatcher::NOT_FOUND) {
            throw new HttpException('Страница не найдена', 404);
        }
        if ($info[0] === Dispatcher::METHOD_NOT_ALLOWED) {
            header('Allow: ' . implode(', ', $info[1]));
            throw new HttpException('Метод не поддерживается', 405);
        }

        $request = new Request();
        if ($this->isApi()) {
            $request->readJson();
        }
        $request = Middleware::single()->go($method, $uri, $request, $this->isApi());
        if ($request === null) {
            return;
        }

        [$class, $action] = $info[1];
        $response = (new $class())->$action(...[...array_values($info[2]), $request]);
        if ($response instanceof JsonResponse) {
            $response->send();
        } elseif ($response !== null) {
            echo $response;
        }
    }
}
