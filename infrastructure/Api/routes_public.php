<?php

use Illuminate\Support\Facades\Route;
use Infrastructure\Api\Controllers\DefaultApiController;

Route::get('/', [DefaultApiController::class, 'index']);
