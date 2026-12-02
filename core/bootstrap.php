<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';

function app(): Src\Application
{
    global $app;
    return $app;
}

$config = dirname(__DIR__) . '/config';
return $GLOBALS['app'] = new Src\Application(new Src\Settings([
    'app' => require $config . '/app.php',
    'db' => require $config . '/db.php',
    'path' => require $config . '/path.php',
]));
