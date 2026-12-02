<?php
use Src\Route;

Route::add(['GET', 'POST'], '/signup', [Controller\SiteController::class, 'signup']);
Route::add(['GET', 'POST'], '/login', [Controller\SiteController::class, 'login']);
Route::add('POST', '/logout', [Controller\SiteController::class, 'logout'])->middleware('auth');

Route::add('GET', '/', [Controller\SiteController::class, 'index'])->middleware('auth');

Route::add('GET', '/employees', [Controller\EmployeeController::class, 'index'])->middleware('auth', 'role:hr');
Route::add('GET', '/employees/create', [Controller\EmployeeController::class, 'create'])->middleware('auth', 'role:hr');
Route::add(['POST'], '/employees/store', [Controller\EmployeeController::class, 'store'])->middleware('auth', 'role:hr');
Route::add('GET', '/employees/edit', [Controller\EmployeeController::class, 'edit'])->middleware('auth', 'role:hr');
Route::add(['POST'], '/employees/update', [Controller\EmployeeController::class, 'update'])->middleware('auth', 'role:hr');
Route::add(['POST'], '/employees/destroy', [Controller\EmployeeController::class, 'destroy'])->middleware('auth', 'role:hr');
Route::add('GET', '/employees/history', [Controller\EmployeeController::class, 'history'])->middleware('auth', 'role:hr');
Route::add('GET', '/employees/average', [Controller\EmployeeController::class, 'averageAge'])->middleware('auth', 'role:hr');
Route::add('GET', '/employees/transfer', [Controller\EmployeeController::class, 'transferForm'])->middleware('auth', 'role:hr');
Route::add(['POST'], '/employees/transfer', [Controller\EmployeeController::class, 'transfer'])->middleware('auth', 'role:hr');
Route::add('GET', '/employees/photo', [Controller\EmployeeController::class, 'photo'])->middleware('auth', 'role:hr');
Route::add('GET', '/employees/export', [Controller\EmployeeController::class, 'export'])->middleware('auth', 'role:admin');
Route::add('GET', '/admin/export-logs', [Controller\AdminController::class, 'exportLogs'])->middleware('auth', 'role:admin');

Route::add('GET', '/departments', [Controller\DepartmentController::class, 'index'])->middleware('auth', 'role:hr');
Route::add('GET', '/departments/create', [Controller\DepartmentController::class, 'create'])->middleware('auth', 'role:hr');
Route::add(['POST'], '/departments/store', [Controller\DepartmentController::class, 'store'])->middleware('auth', 'role:hr');
Route::add(['POST'], '/departments/destroy', [Controller\DepartmentController::class, 'destroy'])->middleware('auth', 'role:admin'); // только admin

Route::add('GET', '/users', [Controller\UserController::class, 'index'])->middleware('auth', 'role:admin');
Route::add(['GET', 'POST'], '/users/employee', [Controller\UserController::class, 'linkEmployee'])->middleware('auth', 'role:admin');
Route::add('GET', '/users/create', [Controller\UserController::class, 'create'])->middleware('auth', 'role:admin');
Route::add(['POST'], '/users/store', [Controller\UserController::class, 'store'])->middleware('auth', 'role:admin');
Route::add(['POST'], '/users/destroy', [Controller\UserController::class, 'destroy'])->middleware('auth', 'role:admin');
Route::add('GET', '/admin/activity', [Controller\AdminController::class, 'activity'])->middleware('auth', 'role:admin');
Route::add(['POST'], '/users/set-role', [Controller\UserController::class, 'setRole'])->middleware('auth', 'role:admin');
Route::add('GET', '/admin/activity-report', [Controller\AdminController::class, 'activityReport'])->middleware('auth', 'role:admin');
Route::add('GET', '/admin/backup-file', [Controller\AdminController::class, 'snapshot'])->middleware('auth', 'role:admin');
Route::add(['GET', 'POST'], '/admin/restore', [Controller\AdminController::class, 'restore'])->middleware('auth', 'role:admin');
Route::add('GET', '/admin/backup', [Controller\AdminController::class, 'backup'])->middleware('auth', 'role:admin');
Route::add('GET', '/admin/settings', [Controller\AdminController::class, 'settings'])->middleware('auth', 'role:admin');
Route::add(['POST'], '/admin/save-settings', [Controller\AdminController::class, 'saveSettings'])->middleware('auth', 'role:admin');