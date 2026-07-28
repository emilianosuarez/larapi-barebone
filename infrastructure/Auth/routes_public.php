<?php

use Illuminate\Support\Facades\Route;
use Infrastructure\Auth\Controllers\PasswordResetController;
use Infrastructure\Auth\Controllers\LoginController;

Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
Route::post('/login/refresh', [LoginController::class, 'refresh']);

Route::post('/password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:password-forgot');
Route::post('/password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset');
