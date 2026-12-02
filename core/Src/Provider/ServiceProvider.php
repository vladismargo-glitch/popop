<?php
namespace Src\Provider;

use Src\Application;

interface ServiceProvider
{
    public function register(Application $app): void;
}
