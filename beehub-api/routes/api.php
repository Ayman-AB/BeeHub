<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DemandeCongeController;
use App\Http\Controllers\EvenementController;
use App\Http\Controllers\EmployeController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::middleware('role:ADMIN,EMPLOYE')->group(function () {
        Route::get('/evenements', [EvenementController::class, 'index']);
        Route::get('/evenements/{evenement}', [EvenementController::class, 'show']);
    });

    Route::middleware('role:ADMIN')->group(function () {
        Route::post('/evenements', [EvenementController::class, 'store']);
        Route::put('/evenements/{evenement}', [EvenementController::class, 'update']);
        Route::patch('/evenements/{evenement}', [EvenementController::class, 'update']);
        Route::delete('/evenements/{evenement}', [EvenementController::class, 'destroy']);
    });

    Route::middleware('role:ADMIN,EMPLOYE')->group(function () {
        Route::get('/demandes-conge', [DemandeCongeController::class, 'index']);
    });

    Route::middleware('role:EMPLOYE')->group(function () {
        Route::post('/demandes-conge', [DemandeCongeController::class, 'store']);
    });

    Route::middleware('role:ADMIN')->group(function () {
        Route::patch('/demandes-conge/{demandeConge}', [DemandeCongeController::class, 'decide']);
    });

    // Employé : ses propres infos (doit être déclaré avant la resource)
    Route::get('/employes/me', [EmployeController::class, 'me'])->middleware('role:EMPLOYE');

    // Admin : CRUD employés
    Route::middleware('role:ADMIN')->group(function () {
        Route::apiResource('employes', EmployeController::class);
    });
});
