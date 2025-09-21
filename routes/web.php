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
     // Page des statistiques
    Route::get('/stats', [AdminController::class, 'showStats'])->name('admin.stats');
        
    // Routes pour la gestion des projets
    Route::put('/update/{id}', [AdminController::class, 'update'])->name('admin.update');
    Route::post('/run/update/{id}', [AdminController::class, 'update'])->name('admin.run.update');
    Route::post('/project/store', [AdminController::class, 'storeProject'])->name('admin.project.store');
    Route::delete('/project/{id}/delete', [AdminController::class, 'deleteProject'])->name('admin.project.delete');
    
    // Routes pour la gestion des abonnements
    Route::post('/project/{id}/renew', [AdminController::class, 'renewProjectSubscription'])->name('admin.project.renew');
    Route::post('/tenant/{tenantId}/renew-subscription', [AdminController::class, 'renewSubscription'])->name('admin.tenant.renew');
    Route::post('/tenant/{tenantId}/extend-subscription', [AdminController::class, 'extendSubscription'])->name('admin.tenant.extend');
    
    // Route pour la suppression de tenant
    Route::delete('/tenant/{tenantId}/delete', [AdminController::class, 'deleteTenant'])->name('admin.tenant.delete');
    
    // Route pour le statut des projets (optionnel, pour debugging)
    Route::get('/project/{id}/status', [AdminController::class, 'getProjectStatus'])->name('admin.project.status');
    
    // Route pour mettre à jour tous les projets d'un tenant
    Route::post('/update-all/{tenantId}', [AdminController::class, 'updateAllProjects'])->name('admin.updateAll');
    // Dans routes/web.php (groupe admin)      


    Route::post('/tenant/{tenantId}/update-email', [AdminController::class, 'updateTenantEmail'])
         ->name('admin.tenant.update.email')
         ->where('tenantId', '[0-9]+'); // S'assurer que tenantId est numérique

});
// Route de test pour vérifier que les routes POST fonctionnent
Route::post('/test-route', function() {
    return response()->json(['message' => 'Route POST fonctionne', 'timestamp' => now()]);
});
