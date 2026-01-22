<?php

use Illuminate\Support\Facades\Route;
use Api\Roles\Controllers\RoleController;

Route::get('/roles', [RoleController::class, 'getAll']);
Route::get('/roles/{id}', [RoleController::class, 'getById']);
Route::post('/roles', [RoleController::class, 'create']);
Route::patch('/roles/{id}', [RoleController::class, 'update']);
Route::delete('/roles/{id}', [RoleController::class, 'delete']);

Route::post('/roles/{id}/permissions', [RoleController::class, 'addPermissions']);
Route::delete('/roles/{id}/permissions', [RoleController::class, 'removePermissions']);
