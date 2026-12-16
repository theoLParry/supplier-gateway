<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('can:supplier')->group(function () {
        Route::inertia('applications', 'Dashboard')->name('applications.index');
    });

    Route::middleware('can:operator')->group(function () {
        Route::inertia('review', 'Dashboard')->name('review.index');
    });

    Route::middleware('can:buyer')->group(function () {
        Route::inertia('directory', 'Dashboard')->name('directory.index');
    });
});

require __DIR__.'/settings.php';
