<?php

declare(strict_types=1);

use App\Http\Controllers\Organisation\CompanyController;
use App\Http\Controllers\Organisation\ConsigneeController;
use App\Http\Controllers\Organisation\SettingsController;
use App\Http\Controllers\Organisation\SupplierController;
use App\Http\Controllers\Organisation\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:organisation-admin'])
    ->prefix('organisation')
    ->name('organisation.')
    ->group(function (): void {
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::resource('companies', CompanyController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::resource('consignees', ConsigneeController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

        Route::resource('suppliers', SupplierController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

        Route::resource('users', UserController::class)->only(['index', 'create', 'store']);
    });
