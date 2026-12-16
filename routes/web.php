<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('can:supplier')->group(function () {
        Route::get('applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('applications/create', [ApplicationController::class, 'create'])->name('applications.create');
        Route::post('applications', [ApplicationController::class, 'store'])->name('applications.store');
    });

    Route::middleware('can:operator')->group(function () {
        Route::inertia('review', 'Dashboard')->name('review.index');
    });

    Route::middleware('can:buyer')->group(function () {
        Route::inertia('directory', 'Dashboard')->name('directory.index');
    });
});

require __DIR__.'/settings.php';
