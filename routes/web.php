<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/password', [AuthController::class, 'showChangePassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');

    Route::get('/', [ResultController::class, 'index'])->name('results.index');
    Route::get('/results/export', [ResultController::class, 'exportCsv'])->name('results.export');
    Route::get('/report-card', [ResultController::class, 'reportCard'])->name('results.report-card');

    Route::resource('results', ResultController::class)->except(['index', 'destroy']);

    Route::middleware('admin')->group(function (): void {
        Route::delete('/results/{result}', [ResultController::class, 'destroy'])->name('results.destroy');

        Route::get('/teachers', [UserController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/create', [UserController::class, 'create'])->name('teachers.create');
        Route::post('/teachers', [UserController::class, 'store'])->name('teachers.store');
        Route::get('/teachers/{teacher}/edit', [UserController::class, 'edit'])->name('teachers.edit');
        Route::put('/teachers/{teacher}', [UserController::class, 'update'])->name('teachers.update');
        Route::patch('/teachers/{teacher}/toggle-status', [UserController::class, 'toggleStatus'])->name('teachers.toggle-status');
    });
});
