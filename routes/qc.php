<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Qc\InvoiceController;
use App\Http\Controllers\Qc\LicenseController;
use App\Http\Controllers\Qc\SpeciesController;
use App\Http\Controllers\Qc\BookKeepController;
use App\Http\Controllers\Qc\SupplierController;
use App\Http\Controllers\Qc\ConsigneeController;
use App\Http\Controllers\Qc\DimensionReportController;
use App\Http\Controllers\Qc\CoreVeneerReportController;
use App\Http\Controllers\Qc\FaceVeneerReportController;
use App\Http\Controllers\Qc\BookKeepConsigneeController;
use App\Http\Controllers\Qc\StaticBendingReportController;

Route::middleware(['auth', 'verified', 'role:quality-controller'])
    ->prefix('qc')
    ->name('qc.')
    ->group(function (): void {
        Route::get('book-keep', [BookKeepController::class, 'index'])->name('book-keep.index');
        Route::post('book-keep', [BookKeepController::class, 'store'])->name('book-keep.store');
        Route::post('book-keep/invoices/parse', [InvoiceController::class, 'parse'])->name('book-keep.invoices.parse');
        Route::post('book-keep/invoices', [InvoiceController::class, 'store'])->name('book-keep.invoices.store');
        Route::post('book-keep/consignees', [BookKeepConsigneeController::class, 'store'])->name('book-keep.consignees.store');
        Route::post('book-keep/core-veneer-reports', [CoreVeneerReportController::class, 'store'])->name('book-keep.core-veneer-reports.store');
        Route::post('book-keep/face-veneer-reports', [FaceVeneerReportController::class, 'store'])->name('book-keep.face-veneer-reports.store');
        Route::post('book-keep/dimension-reports', [DimensionReportController::class, 'store'])->name('book-keep.dimension-reports.store');

        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

        Route::get('licenses/{license}', [LicenseController::class, 'show'])->name('licenses.show');
        Route::put('licenses/{license}', [LicenseController::class, 'update'])->name('licenses.update');

        Route::get('licenses/{license}/static-bending-reports', [StaticBendingReportController::class, 'index'])
            ->name('licenses.static-bending-reports.index');
        Route::get('licenses/{license}/static-bending-reports/create', [StaticBendingReportController::class, 'create'])
            ->name('licenses.static-bending-reports.create');
        Route::post('licenses/{license}/static-bending-reports', [StaticBendingReportController::class, 'store'])
            ->name('licenses.static-bending-reports.store');

        Route::scopeBindings()->group(function (): void {
            Route::get('companies/{company}/consignees', [ConsigneeController::class, 'index'])
                ->name('companies.consignees.index');
            Route::get('companies/{company}/consignees/create', [ConsigneeController::class, 'create'])
                ->name('companies.consignees.create');
            Route::post('companies/{company}/consignees', [ConsigneeController::class, 'store'])
                ->name('companies.consignees.store');
            Route::get('companies/{company}/consignees/{consignee}/edit', [ConsigneeController::class, 'edit'])
                ->name('companies.consignees.edit');
            Route::put('companies/{company}/consignees/{consignee}', [ConsigneeController::class, 'update'])
                ->name('companies.consignees.update');
            Route::delete('companies/{company}/consignees/{consignee}', [ConsigneeController::class, 'destroy'])
                ->name('companies.consignees.destroy');

            Route::get('companies/{company}/suppliers', [SupplierController::class, 'index'])
                ->name('companies.suppliers.index');
            Route::get('companies/{company}/suppliers/create', [SupplierController::class, 'create'])
                ->name('companies.suppliers.create');
            Route::post('companies/{company}/suppliers', [SupplierController::class, 'store'])
                ->name('companies.suppliers.store');
            Route::get('companies/{company}/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
                ->name('companies.suppliers.edit');
            Route::put('companies/{company}/suppliers/{supplier}', [SupplierController::class, 'update'])
                ->name('companies.suppliers.update');
            Route::delete('companies/{company}/suppliers/{supplier}', [SupplierController::class, 'destroy'])
                ->name('companies.suppliers.destroy');

            Route::get('companies/{company}/species', [SpeciesController::class, 'index'])
                ->name('companies.species.index');
            Route::post('companies/{company}/species', [SpeciesController::class, 'store'])
                ->name('companies.species.store');
            Route::put('companies/{company}/species/reorder', [SpeciesController::class, 'reorder'])
                ->name('companies.species.reorder');
            Route::put('companies/{company}/species/{species}', [SpeciesController::class, 'update'])
                ->name('companies.species.update');
            Route::delete('companies/{company}/species/{species}', [SpeciesController::class, 'destroy'])
                ->name('companies.species.destroy');
        });
    });
