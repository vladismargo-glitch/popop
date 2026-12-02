<?php
declare(strict_types=1);

use Src\HttpException;
use Src\JsonResponse;

try {
    $app = require dirname(__DIR__) . '/core/bootstrap.php';
    if (!$app->route->isApi()) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'use_strict_mode' => true,
        ]);
    }
    $app->run();
} catch (Throwable $exception) {
    $expected = $exception instanceof HttpException;
    $status = $expected ? $exception->getCode() : 500;
    $message = $expected ? $exception->getMessage() : 'Внутренняя ошибка сервера';
    if (!$expected) {
        error_log((string) $exception);
    }
    if (isset($app) && $app->route->isApi()) {
        (new JsonResponse(['error' => $message], $status))->send();
    } else {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
    }
}
