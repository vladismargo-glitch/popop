<?php
return [
    'auth' => Src\Auth\Auth::class,
    'identity' => Model\User::class,
    'providers' => [
        Src\Provider\DatabaseProvider::class,
        Src\Provider\AuthProvider::class,
        Src\Provider\RouteProvider::class,
    ],
    'routeMiddleware' => [
        'auth' => Middlewares\AuthMiddleware::class,
        'role' => Middlewares\RoleMiddleware::class,
        'bearer' => Middlewares\BearerMiddleware::class,
    ],
    'validators' => [
        'required' => Validators\RequireValidator::class,
        'email' => Validators\EmailValidator::class,
        'date' => Validators\DateValidator::class,
        'age' => Validators\AgeValidator::class,
        'length' => Validators\LengthValidator::class,
        'choice' => Validators\ChoiceValidator::class,
        'department' => Validators\DepartmentValidator::class,
        'photo' => Validators\PhotoValidator::class,
    ],
    'routeAppMiddleware' => [
        Middlewares\TrimMiddleware::class,
        Middlewares\SpecialCharsMiddleware::class,
        Middlewares\CSRFMiddleware::class,
    ],
    'apiMiddleware' => [
        Middlewares\TrimMiddleware::class,
        Middlewares\SpecialCharsMiddleware::class,
    ],
];
