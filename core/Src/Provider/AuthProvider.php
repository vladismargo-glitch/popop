<?php
namespace Src\Provider;

use Src\Application;

final class AuthProvider implements ServiceProvider
{
    public function register(Application $app): void
    {
        $config = $app->settings->app;
        $auth = new $config['auth']();
        $auth::init(new $config['identity']());
        $app->setAuth($auth);
    }
}
