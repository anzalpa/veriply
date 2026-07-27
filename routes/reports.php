<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Reports\ReportCategoryController;

Route::middleware(['auth'])->group(function () {
    Route::redirect('reports', '/reports/resin');

    Route::get('reports/resin', [ReportCategoryController::class, 'resin'])->name('reports.resin');
    Route::get('reports/quality', [ReportCategoryController::class, 'quality'])->name('reports.quality');
    Route::get('reports/product', [ReportCategoryController::class, 'product'])->name('reports.product');
});
