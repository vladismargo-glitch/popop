<?php
namespace Src\Provider;

use Src\Application;
use Src\Route;

final class RouteProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $app->setRoute(Route::single()->setPrefix($app->settings->getRootPath()));
        require_once dirname(__DIR__, 3) . '/routes/web.php';
        require_once dirname(__DIR__, 3) . '/routes/api.php';
    }
}
