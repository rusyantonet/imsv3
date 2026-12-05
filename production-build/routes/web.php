<?php

use App\Http\Controllers\ProjectSelectController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('project.select')
        : redirect()->route('login');
})->name('home');

Route::middleware('auth')->group(function () {
    Route::get('project', [ProjectSelectController::class, 'index'])->name('project.select');
    Route::post('project', [ProjectSelectController::class, 'store'])->name('project.store');
});

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'project'])->name('dashboard');

Route::middleware(['auth', 'project'])->group(function () {
    Route::resource('units', \App\Http\Controllers\UnitController::class)->except(['show']);
    Route::resource('devices', \App\Http\Controllers\DeviceController::class)->except(['show']);
    Route::get('installations', [\App\Http\Controllers\InstallationController::class, 'index'])->name('installations.index');
    Route::get('installations/unit/{unit}', [\App\Http\Controllers\InstallationController::class, 'form'])->name('installations.form');
    Route::post('installations/unit/{unit}', [\App\Http\Controllers\InstallationController::class, 'save'])->name('installations.save');
    Route::get('installations/photo/{item}', [\App\Http\Controllers\InstallationController::class, 'photo'])->name('installations.photo');
    Route::delete('installations/{installation}', [\App\Http\Controllers\InstallationController::class, 'destroy'])->name('installations.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
