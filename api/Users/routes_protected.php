<?php

use Illuminate\Support\Facades\Route;
use Api\Users\Controllers\UserController;

Route::get('/users', [UserController::class, 'getAll']);
Route::delete('/users/{id}', [UserController::class, 'delete']);

Route::post('/users/{id}/roles', [UserController::class, 'addRoles']);
Route::patch('/users/{id}/roles', [UserController::class, 'setRoles']);
Route::delete('/users/{id}/roles', [UserController::class, 'removeRoles']);
