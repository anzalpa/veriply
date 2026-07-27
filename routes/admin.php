<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\OrganisationController;
use App\Http\Controllers\Admin\OrganisationUserController;
use App\Http\Controllers\Admin\OrganisationCompanyController;

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::resource('organisations', OrganisationController::class);

        Route::resource('organisations.companies', OrganisationCompanyController::class)
            ->only(['index', 'create', 'store']);

        Route::resource('organisations.users', OrganisationUserController::class)
            ->only(['index', 'create', 'store']);
    });
