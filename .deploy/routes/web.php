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

Route::get('dashboard', \App\Http\Controllers\DashboardController::class)->middleware(['auth', 'project'])->name('dashboard');

Route::middleware(['auth', 'project'])->group(function () {
    Route::get('units/export', \App\Http\Controllers\UnitExportController::class)->name('units.export');
    Route::resource('units', \App\Http\Controllers\UnitController::class)->except(['show']);
    // Inventory: Tools & Consumables
    Route::get('inventories/{type}/export', \App\Http\Controllers\InventoryExportController::class)->name('inventories.export');
    Route::get('inventories/{type}', [\App\Http\Controllers\InventoryController::class, 'index'])->name('inventories.index');
    Route::get('inventories/{type}/create', [\App\Http\Controllers\InventoryController::class, 'create'])->name('inventories.create');
    Route::post('inventories/{type}', [\App\Http\Controllers\InventoryController::class, 'store'])->name('inventories.store');
    Route::get('inventories/{type}/{inventory}/edit', [\App\Http\Controllers\InventoryController::class, 'edit'])->name('inventories.edit');
    Route::put('inventories/{type}/{inventory}', [\App\Http\Controllers\InventoryController::class, 'update'])->name('inventories.update');
    Route::delete('inventories/{type}/{inventory}', [\App\Http\Controllers\InventoryController::class, 'destroy'])->name('inventories.destroy');
    Route::resource('devices', \App\Http\Controllers\DeviceController::class)->except(['show']);
    Route::resource('users', \App\Http\Controllers\UserController::class)->except(['show']);
    Route::resource('projects', \App\Http\Controllers\ProjectController::class)->except(['show']);
    Route::get('installations', [\App\Http\Controllers\InstallationController::class, 'index'])->name('installations.index');
    Route::get('installations/unit/{unit}', [\App\Http\Controllers\InstallationController::class, 'form'])->name('installations.form');
    Route::get('installations/unit/{unit}/detail', [\App\Http\Controllers\InstallationController::class, 'show'])->name('installations.show');
    Route::post('installations/unit/{unit}', [\App\Http\Controllers\InstallationController::class, 'save'])->name('installations.save');
    Route::get('installations/photo/{item}', [\App\Http\Controllers\InstallationController::class, 'photo'])->name('installations.photo');
    Route::delete('installations/{installation}', [\App\Http\Controllers\InstallationController::class, 'destroy'])->name('installations.destroy');
    Route::get('reports/installations/pdf', [\App\Http\Controllers\ReportController::class, 'installationsPdf'])->name('reports.installations.pdf');
    Route::get('reports/installations/xlsx', [\App\Http\Controllers\ReportController::class, 'installationsXlsx'])->name('reports.installations.xlsx');
    Route::get('reports/units/pdf', [\App\Http\Controllers\ReportController::class, 'unitsPdf'])->name('reports.units.pdf');
    Route::get('reports/units/{unit}/pdf', [\App\Http\Controllers\ReportController::class, 'unitPdf'])->name('reports.unit.pdf');
    Route::get('imports', [\App\Http\Controllers\ImportController::class, 'index'])->name('imports.index');
    Route::get('imports/template/{type}', [\App\Http\Controllers\ImportController::class, 'template'])->name('imports.template');
    Route::post('imports/check', [\App\Http\Controllers\ImportController::class, 'check'])->name('imports.check');
    Route::get('imports/preview', [\App\Http\Controllers\ImportController::class, 'preview'])->name('imports.preview');
    Route::post('imports/commit', [\App\Http\Controllers\ImportController::class, 'commit'])->name('imports.commit');
    Route::post('imports/cancel', [\App\Http\Controllers\ImportController::class, 'cancel'])->name('imports.cancel');

    Route::get('replacements', [\App\Http\Controllers\ReplacementController::class, 'index'])->name('replacements.index');
    Route::get('replacements/create', [\App\Http\Controllers\ReplacementController::class, 'create'])->name('replacements.create');
    Route::post('replacements', [\App\Http\Controllers\ReplacementController::class, 'store'])->name('replacements.store');
    Route::get('replacements/photo/{replacement}', [\App\Http\Controllers\ReplacementController::class, 'photo'])->name('replacements.photo');
    Route::delete('replacements/{replacement}', [\App\Http\Controllers\ReplacementController::class, 'destroy'])->name('replacements.destroy');
});

require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
