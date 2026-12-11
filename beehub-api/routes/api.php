<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Employé : ses propres infos (doit être déclaré avant la resource)
    Route::get('/employes/me', [EmployeController::class, 'me'])->middleware('role:EMPLOYE');

    // Admin : CRUD employés
    Route::middleware('role:ADMIN')->group(function () {
        Route::apiResource('employes', EmployeController::class);
    });
});
