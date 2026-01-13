<?php

use Illuminate\Support\Facades\Route;
use Api\Users\Controllers\UserController;

Route::post('/users', [UserController::class, 'create']);
