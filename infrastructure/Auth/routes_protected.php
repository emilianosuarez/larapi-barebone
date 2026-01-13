<?php

use Illuminate\Support\Facades\Route;
use Infrastructure\Auth\Controllers\LoginController;

Route::post('/logout', [LoginController::class, 'logout']);
