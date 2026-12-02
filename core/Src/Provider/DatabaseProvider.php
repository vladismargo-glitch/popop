<?php
namespace Src\Provider;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Events\Dispatcher;
use Src\Application;

final class DatabaseProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $database = new Manager();
        $database->addConnection($app->settings->getDbSetting());
        $database->setEventDispatcher(new Dispatcher(new Container()));
        $database->setAsGlobal();
        $database->bootEloquent();
    }
}
