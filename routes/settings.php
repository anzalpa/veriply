<?php

declare(strict_types=1);

use App\Http\Controllers\Settings\GeneralController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('settings', '/settings/general');

    Route::get('settings/general', [GeneralController::class, 'edit'])->name('settings.general');
});
