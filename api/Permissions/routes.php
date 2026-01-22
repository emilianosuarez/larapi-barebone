<?php

use Illuminate\Support\Facades\Route;
use Api\Permissions\Controllers\PermissionController;

Route::get('/permissions', [PermissionController::class, 'getAll']);
Route::get('/permissions/{id}', [PermissionController::class, 'getById']);
Route::post('/permissions', [PermissionController::class, 'create']);
Route::patch('/permissions/{id}', [PermissionController::class, 'update']);
Route::delete('/permissions/{id}', [PermissionController::class, 'delete']);
