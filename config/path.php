<?php
return [
    'root' => trim(getenv('APP_BASE_PATH') ?: '', '/'),
    'classes' => [
        'app',
        'core'
    ],
    'routes' => 'routes',
    'views' => 'views'
];