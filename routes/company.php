<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Company\LicenseController;
use App\Http\Controllers\Company\SettingsController;
use App\Http\Controllers\Company\SupplierController;
use App\Http\Controllers\Company\ConsigneeController;
use App\Http\Controllers\Company\LicenseReportController;

Route::middleware(['auth', 'verified', 'role:organisation-admin'])
    ->prefix('company/{company}')
    ->name('company.')
    ->group(function (): void {
        Route::get('licenses', [LicenseController::class, 'index'])->name('licenses.index');
        Route::get('licenses/create', [LicenseController::class, 'create'])->name('licenses.create');
        Route::post('licenses', [LicenseController::class, 'store'])->name('licenses.store');
        Route::get('licenses/{license}', [LicenseController::class, 'show'])->name('licenses.show')->scopeBindings();
        Route::get('licenses/{license}/edit', [LicenseController::class, 'edit'])->name('licenses.edit')->scopeBindings();
        Route::put('licenses/{license}', [LicenseController::class, 'update'])->name('licenses.update')->scopeBindings();

        Route::get('licenses/{license}/reports/resin', [LicenseReportController::class, 'resin'])->name('licenses.reports.resin')->scopeBindings();
        Route::get('licenses/{license}/reports/quality', [LicenseReportController::class, 'quality'])->name('licenses.reports.quality')->scopeBindings();
        Route::get('licenses/{license}/reports/product', [LicenseReportController::class, 'product'])->name('licenses.reports.product')->scopeBindings();

        Route::get('consignees', [ConsigneeController::class, 'index'])->name('consignees.index');

        Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    });
