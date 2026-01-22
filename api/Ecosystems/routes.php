<?php

use Illuminate\Support\Facades\Route;
use Api\Ecosystems\Controllers\EcosystemController;

Route::get('/ecosystems', [EcosystemController::class, 'getAll']);
Route::get('/ecosystems/{id}', [EcosystemController::class, 'getById']);
Route::post('/ecosystems', [EcosystemController::class, 'create']);
Route::patch('/ecosystems/{id}', [EcosystemController::class, 'update']);
Route::delete('/ecosystems/{id}', [EcosystemController::class, 'delete']);
