<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CriterionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\EvaluationPeriodController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SawCalculationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkloadController;
use Illuminate\Support\Facades\Route;

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('login.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard (Semua Role)
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Matriks SAW (Semua Role)
    Route::get('/calculations', [SawCalculationController::class, 'index'])->name('calculations.index');
    Route::get('/calculations/{period}', [SawCalculationController::class, 'show'])->name('calculations.show');

    // Admin Only Master Data & User Management Routes (declare create/template before {id} wildcards)
    Route::middleware('role:admin')->group(function () {
        // Criteria, Cut-Offs & ROC Management
        Route::post('/criteria/cutoffs', [CriterionController::class, 'updateCutoffs'])->name('criteria.cutoffs.update');
        Route::post('/criteria/{criterion}/toggle-status', [CriterionController::class, 'toggleStatus'])->name('criteria.toggle-status');
        Route::post('/criteria/{criterion}/move-up', [CriterionController::class, 'moveUp'])->name('criteria.move-up');
        Route::post('/criteria/{criterion}/move-down', [CriterionController::class, 'moveDown'])->name('criteria.move-down');
        Route::post('/criteria/{criterion}/sub-criteria', [CriterionController::class, 'storeSubCriterion'])->name('criteria.sub-criteria.store');
        Route::delete('/sub-criteria/{subCriterion}', [CriterionController::class, 'destroySubCriterion'])->name('sub-criteria.destroy');
        Route::resource('criteria', CriterionController::class)->only(['store', 'update', 'destroy']);

        // Mitra Master Management
        Route::get('/mitras/template', [MitraController::class, 'downloadTemplate'])->name('mitras.template');
        Route::post('/mitras/import', [MitraController::class, 'importCsv'])->name('mitras.import');
        Route::post('/mitras/{id}/restore', [MitraController::class, 'restore'])->name('mitras.restore');
        Route::post('/mitras/{mitra}/toggle-status', [MitraController::class, 'toggleStatus'])->name('mitras.toggle-status');
        Route::resource('mitras', MitraController::class)->only(['store', 'update', 'destroy']);

        // Period CRUD Management
        Route::post('/periods/{period}/toggle-status', [EvaluationPeriodController::class, 'toggleStatus'])->name('periods.toggle-status');
        Route::resource('periods', EvaluationPeriodController::class)->except(['index', 'show']);

        // Manajemen Akun & Role User
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    // Penetapan Peserta Mitra Kegiatan (Admin & Ketua Tim)
    Route::middleware('role:admin,ketua_tim')->group(function () {
        Route::post('/periods/{period}/assign-mitras', [EvaluationPeriodController::class, 'assignMitras'])->name('periods.assign-mitras');
    });

    // Penilaian & Eksekusi SAW (Admin, Ketua Tim, Pegawai)
    Route::middleware('role:admin,ketua_tim,pegawai')->group(function () {
        Route::post('/evaluations/bulk', [EvaluationController::class, 'storeBulk'])->name('evaluations.store-bulk');
        Route::post('/calculations/{period}/process', [SawCalculationController::class, 'process'])->name('calculations.process');
    });

    // Akses Lihat Halaman Penilaian (Admin, Viewer, Ketua Tim, Pegawai)
    Route::middleware('role:admin,viewer,ketua_tim,pegawai')->group(function () {
        Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
    });

    // Akses Read-Only Master, Kriteria, & Periode (Admin & Viewer)
    Route::middleware('role:admin,viewer')->group(function () {
        Route::get('/criteria', [CriterionController::class, 'index'])->name('criteria.index');
        Route::get('/mitras', [MitraController::class, 'index'])->name('mitras.index');
        Route::get('/mitras/{mitra}', [MitraController::class, 'show'])->whereNumber('mitra')->name('mitras.show');
        Route::get('/periods', [EvaluationPeriodController::class, 'index'])->name('periods.index');
    });

    // Akses Kalender & Beban Kerja (Admin, Viewer, Pegawai)
    Route::middleware('role:admin,viewer,pegawai')->group(function () {
        Route::get('/workloads', [WorkloadController::class, 'index'])->name('workloads.index');
    });

    // Akses Laporan & Perangkingan Akhir (Semua Role)
    Route::middleware('role:admin,viewer,ketua_tim,pegawai')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/cumulative/print', [ReportController::class, 'printCumulative'])->name('reports.cumulative.print');
        Route::get('/reports/cumulative/export-csv', [ReportController::class, 'exportCumulativeCsv'])->name('reports.cumulative.export-csv');
        Route::get('/reports/{period}/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/reports/{period}/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export-csv');
    });
});
