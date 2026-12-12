<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CommandeClientController;
use App\Http\Controllers\DemandeCongeController;
use App\Http\Controllers\EvenementController;
use App\Http\Controllers\EmployeController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\StockController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/catalogue', [CatalogueController::class, 'index']);

// Toutes les routes authentifiees verifient aussi que le compte est actif
Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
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

    // Employe : ses propres infos (doit etre declare avant la resource)
    Route::get('/employes/me', [EmployeController::class, 'me'])->middleware('role:EMPLOYE');

    // Admin : CRUD employes
    Route::middleware('role:ADMIN')->group(function () {
        Route::apiResource('employes', EmployeController::class);
    });

    // Admin & Employe : catalogue produits et commandes client
    Route::middleware('role:ADMIN,EMPLOYE')->group(function () {
        Route::get('/produits', [ProduitController::class, 'index']);
        Route::get('/commandes-client', [CommandeClientController::class, 'index']);
        Route::post('/commandes-client', [CommandeClientController::class, 'store']);
        Route::get('/commandes-client/{commandeClient}', [CommandeClientController::class, 'show']);
    });

    // Admin : mise a jour du statut des commandes
    Route::middleware('role:ADMIN')->group(function () {
        Route::patch('/commandes-client/{commandeClient}/statut', [CommandeClientController::class, 'updateStatut']);
    });

    // Admin & Fournisseur : consultation des stocks ; Admin : mise a jour + ajout/suppression produits
    Route::middleware('role:ADMIN,FOURNISSEUR')->group(function () {
        Route::get('/stocks', [StockController::class, 'index']);
    });
    Route::middleware('role:ADMIN')->group(function () {
        Route::post('/produits', [ProduitController::class, 'store']);
        Route::delete('/produits/{produit}', [ProduitController::class, 'destroy']);
        Route::patch('/stocks/{produit}', [StockController::class, 'update']);
    });
});
