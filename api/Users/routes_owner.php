<?php

use Illuminate\Support\Facades\Route;
use Api\Users\Controllers\UserController;

Route::patch('/users/{id}', [UserController::class, 'update']);
Route::get('/users/{id}', [UserController::class, 'getById']);
