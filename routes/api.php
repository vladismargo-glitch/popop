<?php
use Controller\ApiController;
use Src\Route;

Route::group('/api', static function (): void {
    Route::add('POST', '/login', [ApiController::class, 'login']);
    Route::add('GET', '/employees', [ApiController::class, 'employees'])->middleware('bearer', 'role:hr');
});
