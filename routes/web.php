<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminAuthController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Page de connexion (racine)
Route::get('/', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// Routes admin protégées
Route::middleware('admin.auth')->group(function () {
    // Dashboard principal
    Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
    
    // Routes pour la gestion des projets
    Route::put('/update/{id}', [AdminController::class, 'update'])->name('admin.update');
    Route::post('/run/update/{id}', [AdminController::class, 'update'])->name('admin.run.update');
    Route::post('/project/store', [AdminController::class, 'storeProject'])->name('admin.project.store');
    
    // Routes pour la gestion des abonnements
    Route::post('/project/{id}/renew', [AdminController::class, 'renewProjectSubscription'])->name('admin.project.renew');
    Route::post('/tenant/{tenantId}/renew-subscription', [AdminController::class, 'renewSubscription'])->name('admin.tenant.renew');
    Route::post('/tenant/{tenantId}/extend-subscription', [AdminController::class, 'extendSubscription'])->name('admin.tenant.extend');
    
    // Route pour le statut des projets (optionnel, pour debugging)
    Route::get('/project/{id}/status', [AdminController::class, 'getProjectStatus'])->name('admin.project.status');
});
