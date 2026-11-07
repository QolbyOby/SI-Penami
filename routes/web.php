<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CriterionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\EvaluationPeriodController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SawCalculationController;
use Illuminate\Support\Facades\Route;

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // SAW Calculations & Transparency
    Route::get('/calculations', [SawCalculationController::class, 'index'])->name('calculations.index');
    Route::get('/calculations/{period}', [SawCalculationController::class, 'show'])->name('calculations.show');

    // Reports & Official Printing
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{period}/print', [ReportController::class, 'print'])->name('reports.print');
    Route::get('/reports/{period}/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export-csv');

    // Admin Only Management Routes
    Route::middleware('role:admin')->group(function () {
        // Criteria & ROC Management
        Route::post('/criteria/{criterion}/toggle-status', [CriterionController::class, 'toggleStatus'])->name('criteria.toggle-status');
        Route::post('/criteria/{criterion}/move-up', [CriterionController::class, 'moveUp'])->name('criteria.move-up');
        Route::post('/criteria/{criterion}/move-down', [CriterionController::class, 'moveDown'])->name('criteria.move-down');
        Route::post('/criteria/{criterion}/sub-criteria', [CriterionController::class, 'storeSubCriterion'])->name('criteria.sub-criteria.store');
        Route::delete('/sub-criteria/{subCriterion}', [CriterionController::class, 'destroySubCriterion'])->name('sub-criteria.destroy');
        Route::resource('criteria', CriterionController::class);

        // Mitra Management
        Route::get('/mitras/template', [MitraController::class, 'downloadTemplate'])->name('mitras.template');
        Route::post('/mitras/import', [MitraController::class, 'importCsv'])->name('mitras.import');
        Route::post('/mitras/{id}/restore', [MitraController::class, 'restore'])->name('mitras.restore');
        Route::post('/mitras/{mitra}/toggle-status', [MitraController::class, 'toggleStatus'])->name('mitras.toggle-status');
        Route::resource('mitras', MitraController::class);

        // Evaluation Periods
        Route::post('/periods/{period}/toggle-status', [EvaluationPeriodController::class, 'toggleStatus'])->name('periods.toggle-status');
        Route::resource('periods', EvaluationPeriodController::class);

        // Scoring / Evaluation Matrix
        Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
        Route::post('/evaluations/bulk', [EvaluationController::class, 'storeBulk'])->name('evaluations.store-bulk');
        Route::get('/evaluations/{period}/template', [EvaluationController::class, 'downloadTemplate'])->name('evaluations.template');
        Route::post('/evaluations/import', [EvaluationController::class, 'importCsv'])->name('evaluations.import');

        // Execute Calculation Engine
        Route::post('/calculations/{period}/process', [SawCalculationController::class, 'process'])->name('calculations.process');
    });
});
